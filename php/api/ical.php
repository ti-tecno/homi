<?php
// api/ical.php — Sincroniza el calendario iCal de cada propiedad (Airbnb, Vrbo, Booking…)
// con la tabla bookings.
//
//   Cron (cPanel → Cron Jobs, cada 30 min):  php /home/USUARIO/public_html/homi/api/ical.php
//       → sincroniza todas las propiedades activas con ical_url.
//   POST api/ical.php?propertyId=UUID (JWT)  → "Sincronizar ahora" de una propiedad.
//   POST api/ical.php (JWT)                  → todas las propiedades del tenant.
//
// Reglas:
//   - Cada evento se empata con una reservación existente por su UID o por el código de
//     reservación (HM… en el DESCRIPTION de Airbnb), así no duplica las capturadas a mano
//     y conserva su nombre de huésped, notas y códigos de acceso.
//   - Los bloqueos ("Airbnb (Not available)", "Blocked", "CLOSED") se ignoran.
//   - Una reservación importada con check-in de hoy en adelante que ya no aparece en el
//     calendario se marca como cancelada.
//   - El iCal de Airbnb no trae el nombre del huésped: llega con el registro.
require_once __DIR__ . '/config.php';

$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
    set_cors_headers();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_err('Método no permitido', 405);
    $me  = require_auth();
    $pid = $_GET['propertyId'] ?? '';
    if ($pid) {
        $st = db()->prepare('SELECT * FROM properties WHERE property_uuid = ? AND tenant_uuid = ?');
        $st->execute([$pid, $me['tenantId']]);
    } else {
        $st = db()->prepare('SELECT * FROM properties WHERE tenant_uuid = ? AND ical_url <> "" AND active = 1');
        $st->execute([$me['tenantId']]);
    }
    $props = $st->fetchAll();
    if ($pid && !$props) json_err('Propiedad no encontrada', 404);
    $results = [];
    foreach ($props as $p) $results[] = ['propertyId' => $p['property_uuid'], 'name' => $p['name']] + ical_sync_property($p);
    json_ok($results);
}

// ── Cron ──
@set_time_limit(300);
$props = db()->query('SELECT * FROM properties WHERE ical_url <> "" AND active = 1')->fetchAll();
foreach ($props as $p) {
    $r = ical_sync_property($p);
    echo date('Y-m-d H:i:s'), ' ', $p['name'], ': ',
        $r['error'] ?? "nuevas {$r['created']}, actualizadas {$r['updated']}, canceladas {$r['cancelled']}", "\n";
}
exit(0);


// ═══════════════════════════════════════════════════════════════
// Funciones
// ═══════════════════════════════════════════════════════════════

function ical_sync_property(array $p): array {
    $out = ['created' => 0, 'updated' => 0, 'cancelled' => 0, 'skipped' => 0];
    $url = trim((string)$p['ical_url']);
    if ($url === '') return $out + ['error' => 'La propiedad no tiene link de calendario'];

    $ics = ical_fetch($url, $err);
    if ($ics === null) {
        db()->prepare('UPDATE properties SET ical_error = ? WHERE property_uuid = ?')->execute([mb_substr($err, 0, 250), $p['property_uuid']]);
        return $out + ['error' => $err];
    }
    $platform = ical_platform($ics, $url);
    $events   = ical_parse($ics);
    $today    = date('Y-m-d');
    $seenUids = [];

    $pdo = db();
    $find = $pdo->prepare('SELECT * FROM bookings WHERE property_uuid = ? AND (external_uid = ? OR (? <> "" AND reservation_code = ?)) LIMIT 1');
    foreach ($events as $ev) {
        if (!$ev['uid'] || !$ev['start'] || !$ev['end'] || ical_is_block($ev['summary'])) { $out['skipped']++; continue; }
        $seenUids[] = $ev['uid'];
        $code  = ical_reservation_code($ev['description']);
        $last4 = preg_match('/Last 4 Digits\)?:\s*(\d{4})/i', $ev['description'], $m) ? $m[1] : '';

        $find->execute([$p['property_uuid'], $ev['uid'], $code, $code]);
        $row = $find->fetch();
        if ($row) {
            // Solo lo que dicta el calendario; nombre, notas y códigos de acceso se respetan
            $pdo->prepare('UPDATE bookings SET checkin = ?, checkout = ?, external_uid = ?, phone_last4 = IF(? <> "", ?, phone_last4),
                    reservation_code = IF(reservation_code = "" OR reservation_code IS NULL, ?, reservation_code),
                    status = IF(status = "cancelled" AND external_uid = ?, "confirmed", status)
                WHERE id = ?')
                ->execute([$ev['start'], $ev['end'], $ev['uid'], $last4, $last4, $code, $ev['uid'], $row['id']]);
            $changed = $row['checkin'] !== $ev['start'] || $row['checkout'] !== $ev['end'] || $row['external_uid'] !== $ev['uid'];
            $out[$changed ? 'updated' : 'skipped']++;
        } else {
            $pdo->prepare('INSERT INTO bookings
                    (booking_uuid, tenant_uuid, property_uuid, property_name, guest_name, guest_email,
                     checkin, checkout, adults, minors, platform, status, notes, reservation_code,
                     external_uid, phone_last4)
                VALUES (?,?,?,?,"","",?,?,1,0,?,"confirmed","",?,?,?)')
                ->execute([uuid4(), $p['tenant_uuid'], $p['property_uuid'], $p['name'],
                           $ev['start'], $ev['end'], $platform, $code, $ev['uid'], $last4]);
            $out['created']++;
        }
    }

    // Reservaciones futuras importadas que ya no están en el calendario → canceladas
    $sql = 'UPDATE bookings SET status = "cancelled"
        WHERE property_uuid = ? AND external_uid IS NOT NULL AND status <> "cancelled" AND checkin >= ?';
    $params = [$p['property_uuid'], $today];
    if ($seenUids) {
        $sql .= ' AND external_uid NOT IN (' . implode(',', array_fill(0, count($seenUids), '?')) . ')';
        $params = array_merge($params, $seenUids);
    }
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $out['cancelled'] = $st->rowCount();

    $pdo->prepare('UPDATE properties SET ical_synced_at = NOW(), ical_error = "" WHERE property_uuid = ?')->execute([$p['property_uuid']]);
    return $out;
}

// Descarga el .ics. Solo https hacia dominios públicos (evita usarlo para leer la red interna).
function ical_fetch(string $url, ?string &$err): ?string {
    $err = '';
    $parts = parse_url($url);
    $host  = strtolower($parts['host'] ?? '');
    if (($parts['scheme'] ?? '') !== 'https' || $host === '' || !str_contains($host, '.')
        || filter_var($host, FILTER_VALIDATE_IP) || preg_match('/(^|\.)(localhost|local|internal)$/', $host)) {
        $err = 'El link del calendario debe empezar con https:// y ser de la plataforma (Airbnb, Vrbo, Booking…)';
        return null;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS=> CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_USERAGENT      => 'Homi-iCal/1.0 (+https://homi.sofiai.com.mx)',
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $cerr = curl_error($ch);
    curl_close($ch);
    if ($body === false)        { $err = 'No se pudo descargar el calendario: ' . $cerr; return null; }
    if ($code !== 200)          { $err = "La plataforma respondió $code al descargar el calendario"; return null; }
    if (!str_contains($body, 'BEGIN:VCALENDAR')) { $err = 'El link no devolvió un calendario iCal'; return null; }
    if (strlen($body) > 2000000) { $err = 'El calendario es demasiado grande'; return null; }
    return $body;
}

// Lee los VEVENT: une las líneas plegadas (RFC 5545) y desescapa el texto
function ical_parse(string $ics): array {
    $ics   = preg_replace("/\r?\n[ \t]/", '', $ics);
    $lines = preg_split("/\r?\n/", $ics);
    $events = []; $cur = null;
    foreach ($lines as $line) {
        if ($line === 'BEGIN:VEVENT') { $cur = ['uid' => '', 'start' => '', 'end' => '', 'summary' => '', 'description' => '']; continue; }
        if ($line === 'END:VEVENT')   { if ($cur) $events[] = $cur; $cur = null; continue; }
        if ($cur === null || !str_contains($line, ':')) continue;
        [$key, $val] = explode(':', $line, 2);
        $name = strtoupper(explode(';', $key)[0]);
        $text = str_replace(['\\n', '\\N', '\\,', '\\;', '\\\\'], ["\n", "\n", ',', ';', '\\'], $val);
        switch ($name) {
            case 'UID':         $cur['uid'] = mb_substr(trim($val), 0, 250); break;
            case 'DTSTART':     $cur['start'] = ical_date($val); break;
            case 'DTEND':       $cur['end'] = ical_date($val); break;
            case 'SUMMARY':     $cur['summary'] = trim($text); break;
            case 'DESCRIPTION': $cur['description'] = $text; break;
        }
    }
    return $events;
}

function ical_date(string $v): string {
    return preg_match('/^(\d{4})(\d{2})(\d{2})/', trim($v), $m) ? "$m[1]-$m[2]-$m[3]" : '';
}

// Bloqueos de disponibilidad, no reservaciones
function ical_is_block(string $summary): bool {
    return (bool)preg_match('/not available|no disponible|blocked|bloquead|closed|unavailable/i', $summary);
}

// Código de reservación de Airbnb (…/reservations/details/HMXXXXXXXX)
function ical_reservation_code(string $desc): string {
    return preg_match('#/details/([A-Z0-9]{8,14})#', $desc, $m) ? $m[1] : '';
}

function ical_platform(string $ics, string $url): string {
    $src = strtolower($url . ' ' . substr($ics, 0, 300));
    if (str_contains($src, 'airbnb'))  return 'Airbnb';
    if (str_contains($src, 'vrbo') || str_contains($src, 'homeaway')) return 'Vrbo';
    if (str_contains($src, 'booking')) return 'Booking.com';
    return 'Otro';
}
