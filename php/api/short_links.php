<?php
// api/short_links.php — Links cortos para formularios de registro
require_once __DIR__ . '/config.php';
set_cors_headers();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$me = require_auth();
$tid = $me['tenantId'];

if ($method === 'POST' && $action === 'create') {
    $propertyId = trim(get('propertyId'));
    if (!$propertyId) json_err('propertyId es obligatorio');

    $st = db()->prepare('SELECT property_uuid FROM properties WHERE property_uuid = ? AND tenant_uuid = ? AND active = 1');
    $st->execute([$propertyId, $tid]);
    if (!$st->fetch()) json_err('Propiedad no encontrada', 404);

    $bookingId = trim(get('bookingId'));
    if ($bookingId) {
        $st = db()->prepare('SELECT booking_uuid FROM bookings WHERE booking_uuid = ? AND tenant_uuid = ? AND property_uuid = ?');
        $st->execute([$bookingId, $tid, $propertyId]);
        if (!$st->fetch()) json_err('Reservación no encontrada', 404);
    }

    $code = strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
    $params = [];
    foreach (['bookingId','reservationCode','guestName','guestEmail','checkin','checkout','adults','minors'] as $key) {
        $value = get($key);
        if ($value !== '' && $value !== null) $params[$key] = $value;
    }

    $st = db()->prepare('INSERT INTO short_links
        (code, tenant_uuid, property_uuid, params, expires_at)
        VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))');
    $st->execute([$code, $tid, $propertyId, json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);

    $basePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
    $host = $_SERVER['HTTP_HOST'] ?? parse_url(APP_URL, PHP_URL_HOST);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $shortUrl = $scheme . '://' . $host . $basePath . '/r.php?c=' . $code;
    $reservationNumber = trim($params['reservationCode'] ?? '');
    $accessUrl = $reservationNumber
        ? $scheme . '://' . $host . $basePath . '/acceso-salida.php?reservation=' . urlencode($reservationNumber)
        : '';
    json_ok([
        'code' => $code,
        'shortUrl' => $shortUrl,
        'accessUrl' => $accessUrl,
    ], 201);
}

json_err('Ruta no válida', 404);