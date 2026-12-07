<?php
// api/analytics.php — Visitas a las guías públicas, para el panel (vista "Visitas de guías").
// GET ?page=slug&days=30 → totales, visitas por día, lugares, tiempo por zona y clics de la página.
// Los datos los escribe api/track.php. Cada cuenta ve sus páginas; superadmin ve todas.
require_once __DIR__ . '/config.php';
set_cors_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_err('Método no válido', 405);
$me    = require_auth();
$tid   = $me['tenantId'];
$super = ($me['role'] ?? '') === 'superadmin';
$pdo   = db();

// Páginas rastreadas de la cuenta
try {
    $st = $pdo->prepare('SELECT page_slug, title, url FROM tracked_pages' . ($super ? '' : ' WHERE tenant_uuid = ?') . ' ORDER BY created_at ASC');
    $st->execute($super ? [] : [$tid]);
} catch (PDOException $e) {
    // Falta correr migrate_page_views.sql
    json_ok(['pages' => [], 'page' => null]);
}
$pages = array_map(fn($p) => ['slug' => $p['page_slug'], 'title' => $p['title'], 'url' => $p['url']], $st->fetchAll());
if (!$pages) json_ok(['pages' => [], 'page' => null]);

$slug = (string)($_GET['page'] ?? '');
if (!in_array($slug, array_column($pages, 'slug'), true)) $slug = $pages[0]['slug'];
$days = (int)($_GET['days'] ?? 30);
if (!in_array($days, [7, 30, 90, 365], true)) $days = 30;

// El periodo son los últimos N días contando hoy
$from = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
$st = $pdo->prepare('SELECT visitor_uuid, ip_hash, country, region, city, seconds, max_scroll, sections, clicks, lang, device, DATE(started_at) AS day
    FROM page_views WHERE page_slug = ? AND started_at >= ? ORDER BY started_at ASC');
$st->execute([$slug, $from]);
$rows = $st->fetchAll();

// Un visitante es el id que guarda su navegador; si no lo mandó, su IP (hash)
$who = fn($r) => $r['visitor_uuid'] !== '' ? $r['visitor_uuid'] : $r['ip_hash'];

$byDay = [];
for ($i = $days - 1; $i >= 0; $i--) $byDay[date('Y-m-d', strtotime("-$i days"))] = ['views' => 0, 'visitors' => []];

$visitors = $places = $sections = $sectionViews = $clicks = $clickViews = [];
$totalSeconds = $timed = $scrollSum = 0;
$langs   = ['es' => 0, 'en' => 0];
$devices = ['mobile' => 0, 'tablet' => 0, 'desktop' => 0];

foreach ($rows as $r) {
    $v = $who($r);
    $visitors[$v] = true;
    if (isset($byDay[$r['day']])) { $byDay[$r['day']]['views']++; $byDay[$r['day']]['visitors'][$v] = true; }

    // Lugar: "Ciudad, Estado" + país; sin ubicación va aparte
    $key = $r['country'] === null ? '' : implode('|', [$r['country'], $r['region'] ?? '', $r['city'] ?? '']);
    $places[$key] ??= ['country' => $r['country'], 'region' => $r['region'], 'city' => $r['city'], 'views' => 0, 'visitors' => []];
    $places[$key]['views']++;
    $places[$key]['visitors'][$v] = true;

    $secs = (int)$r['seconds'];
    if ($secs > 0) { $totalSeconds += $secs; $timed++; }
    $scrollSum += (int)$r['max_scroll'];
    $langs[$r['lang']]     = ($langs[$r['lang']] ?? 0) + 1;
    $devices[$r['device']] = ($devices[$r['device']] ?? 0) + 1;

    foreach (json_decode($r['sections'] ?? '', true) ?: [] as $name => $s) {
        $sections[$name]     = ($sections[$name] ?? 0) + (int)$s;
        $sectionViews[$name] = ($sectionViews[$name] ?? 0) + 1;
    }
    foreach (json_decode($r['clicks'] ?? '', true) ?: [] as $name => $n) {
        $clicks[$name]     = ($clicks[$name] ?? 0) + (int)$n;
        $clickViews[$name] = ($clickViews[$name] ?? 0) + 1;
    }
}

usort($places, fn($a, $b) => $b['views'] <=> $a['views']);
arsort($sections);
arsort($clicks);
$clicks = array_slice($clicks, 0, 25, true);
$sectionTotal = array_sum($sections);
$views = count($rows);

json_ok([
    'pages' => $pages,
    'page'  => $slug,
    'days'  => $days,
    'totals' => [
        'views'      => $views,
        'visitors'   => count($visitors),
        'avgSeconds' => $timed ? (int)round($totalSeconds / $timed) : 0,   // entre las visitas con tiempo medido
        'avgScroll'  => $views ? (int)round($scrollSum / $views) : 0,
    ],
    'byDay' => array_map(
        fn($day, $d) => ['date' => $day, 'views' => $d['views'], 'visitors' => count($d['visitors'])],
        array_keys($byDay), $byDay
    ),
    'places' => array_map(fn($p) => [
        'country'  => $p['country'],
        'region'   => $p['region'],
        'city'     => $p['city'],
        'views'    => $p['views'],
        'visitors' => count($p['visitors']),
    ], array_slice($places, 0, 15)),
    'sections' => array_map(fn($name, $s) => [
        'name'       => (string)$name,
        'seconds'    => $s,
        'share'      => $sectionTotal ? round($s * 100 / $sectionTotal, 1) : 0,   // % del tiempo total mirado
        'avgSeconds' => (int)round($s / $sectionViews[$name]),                    // promedio entre quienes la vieron
        'views'      => $sectionViews[$name],
    ], array_keys($sections), $sections),
    'clicks' => array_map(fn($name, $n) => [
        'name'   => (string)$name,
        'clicks' => $n,
        'views'  => $clickViews[$name],   // visitas en las que se le hizo clic al menos una vez
    ], array_keys($clicks), $clicks),
    'langs'   => $langs,
    'devices' => $devices,
]);
