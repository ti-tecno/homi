<?php
// api/track.php — Registra las visitas a las guías públicas (lo llama track.js). Público, sin JWT.
// track.js manda siempre los acumulados de la visita; aquí se hace upsert por `view` y se
// conserva el máximo, así que no importa si un envío llega repetido o desordenado.
// Tablas: migrate_page_views.sql. Lectura para el panel: api/analytics.php.
require_once __DIR__ . '/config.php';
set_cors_headers();

// Servicio que convierte la IP en ciudad (se consulta una vez por IP nueva; la IP no se guarda).
// %s = IP. Vacío = no ubicar. Se puede cambiar desde config.php.
defined('GEO_LOOKUP_URL') || define('GEO_LOOKUP_URL', 'https://ipwho.is/%s?fields=success,country,region,city');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_err('Método no válido', 405);

// sendBeacon no espera respuesta: ante cualquier dato raro se contesta 204 y no se guarda nada
function done(): void { http_response_code(204); exit; }

$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
if ($ua === '' || preg_match('/bot|crawl|spider|preview|facebookexternalhit|whatsapp|headless|lighthouse|curl|wget|python/i', $ua)) done();

$in = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($in)) done();

$uuidRe  = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
$page    = (string)($in['page'] ?? '');
$view    = (string)($in['view'] ?? '');
$visitor = (string)($in['visitor'] ?? '');
if (!preg_match('/^[a-z0-9-]{1,80}$/', $page) || !preg_match($uuidRe, $view)) done();
if (!preg_match($uuidRe, $visitor)) $visitor = '';

$pdo = db();
$st  = $pdo->prepare('SELECT tenant_uuid FROM tracked_pages WHERE page_slug = ?');
$st->execute([$page]);
$tenant = $st->fetchColumn();
if (!$tenant) done();

// Topes: una visita no pasa de 2 h, 40 zonas ni 60 elementos con clic
$seconds = max(0, min(7200, (int)($in['seconds'] ?? 0)));
$scroll  = max(0, min(100, (int)($in['scroll'] ?? 0)));
$sections = [];
if (is_array($in['sections'] ?? null)) {
    foreach (array_slice($in['sections'], 0, 40, true) as $name => $secs) {
        $name = mb_substr(trim((string)$name), 0, 60);
        $secs = max(0, min(7200, (int)$secs));
        if ($name !== '' && $secs > 0) $sections[$name] = $secs;
    }
}

// Clics por elemento: {"etiqueta": veces}
$clicks = [];
if (is_array($in['clicks'] ?? null)) {
    foreach (array_slice($in['clicks'], 0, 60, true) as $name => $n) {
        $name = mb_substr(trim((string)$name), 0, 60);
        $n    = max(0, min(500, (int)$n));
        if ($name !== '' && $n > 0) $clicks[$name] = $n;
    }
}

// FOR UPDATE: dos envíos seguidos de la misma visita se atienden uno tras otro, no se pisan
$pdo->beginTransaction();
$row = $pdo->prepare('SELECT id, seconds, max_scroll, sections, clicks FROM page_views WHERE view_uuid = ? FOR UPDATE');
$row->execute([$view]);
$prev = $row->fetch();

if ($prev) {
    // Misma visita: se queda el máximo de cada dato
    $old = json_decode($prev['sections'] ?? '', true) ?: [];
    foreach ($old as $name => $secs) $sections[$name] = max($sections[$name] ?? 0, (int)$secs);
    $old = json_decode($prev['clicks'] ?? '', true) ?: [];
    foreach ($old as $name => $n) $clicks[$name] = max($clicks[$name] ?? 0, (int)$n);
    $pdo->prepare('UPDATE page_views SET seconds = ?, max_scroll = ?, sections = ?, clicks = ? WHERE id = ?')
        ->execute([
            max($seconds, (int)$prev['seconds']),
            max($scroll, (int)$prev['max_scroll']),
            json_encode($sections, JSON_UNESCAPED_UNICODE),
            $clicks ? json_encode($clicks, JSON_UNESCAPED_UNICODE) : null,
            $prev['id'],
        ]);
    $pdo->commit();
    done();
}

// Visita nueva
$pdo->commit();
$ip     = $_SERVER['REMOTE_ADDR'] ?? '';
$ipHash = hash('sha256', $ip . '|' . JWT_SECRET);

// Freno simple: máximo 60 visitas nuevas por IP por hora
$lim = $pdo->prepare('SELECT COUNT(*) FROM page_views WHERE ip_hash = ? AND started_at > NOW() - INTERVAL 1 HOUR');
$lim->execute([$ipHash]);
if ((int)$lim->fetchColumn() >= 60) done();

[$country, $region, $city] = geo_lookup($pdo, $ip, $ipHash);

$w      = (int)($in['w'] ?? 0);
$device = $w >= 1024 ? 'desktop' : ($w >= 640 ? 'tablet' : 'mobile');
$lang   = ($in['lang'] ?? 'es') === 'en' ? 'en' : 'es';
// Del referente solo se guarda el dominio, y nada si es el propio sitio
$refHost = (string)(parse_url((string)($in['ref'] ?? ''), PHP_URL_HOST) ?? '');
if ($refHost === ($_SERVER['HTTP_HOST'] ?? '')) $refHost = '';

$pdo->prepare('INSERT IGNORE INTO page_views
    (view_uuid, page_slug, tenant_uuid, visitor_uuid, ip_hash, country, region, city, lang, device, referrer, seconds, max_scroll, sections, clicks)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
    ->execute([
        strtolower($view), $page, $tenant, strtolower($visitor), $ipHash, $country, $region, $city,
        $lang, $device, mb_substr($refHost, 0, 255), $seconds, $scroll,
        json_encode($sections, JSON_UNESCAPED_UNICODE),
        $clicks ? json_encode($clicks, JSON_UNESCAPED_UNICODE) : null,
    ]);
done();

// Ciudad aproximada de una IP: primero la de una visita anterior de la misma IP (30 días),
// si no hay se consulta GEO_LOOKUP_URL. Si falla, la visita se guarda sin ubicación.
function geo_lookup(PDO $pdo, string $ip, string $ipHash): array {
    $st = $pdo->prepare('SELECT country, region, city FROM page_views
        WHERE ip_hash = ? AND country IS NOT NULL AND started_at > NOW() - INTERVAL 30 DAY
        ORDER BY id DESC LIMIT 1');
    $st->execute([$ipHash]);
    if ($hit = $st->fetch()) return [$hit['country'], $hit['region'], $hit['city']];

    $public = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    if (!$public || GEO_LOOKUP_URL === '') return [null, null, null];

    // Con cURL: en el hosting allow_url_fopen está apagado y file_get_contents() no abre URLs
    $url = sprintf(GEO_LOOKUP_URL, rawurlencode($ip));
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_USERAGENT => 'homi-track']);
        $raw = curl_exec($ch);
        curl_close($ch);
    } else {
        $raw = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]]));
    }
    $geo = $raw ? json_decode($raw, true) : null;
    if (!is_array($geo) || ($geo['success'] ?? true) === false || empty($geo['country'])) return [null, null, null];

    $clean = fn($v) => ($v = mb_substr(trim((string)($v ?? '')), 0, 80)) !== '' ? $v : null;
    return [$clean($geo['country']), $clean($geo['region'] ?? null), $clean($geo['city'] ?? null)];
}
