<?php
// api/bookings.php — Reservaciones
require_once __DIR__ . '/config.php';
set_cors_headers();

$method    = $_SERVER['REQUEST_METHOD'];
$me        = require_auth();
$tid       = $me['tenantId'];
$bookingId = $_GET['id'] ?? null;

// ── GET — listar ──────────────────────────────────────────────
if ($method === 'GET' && !$bookingId) {
    $propId = $_GET['propertyId'] ?? '';
    if ($propId) {
        $st = db()->prepare('SELECT * FROM bookings WHERE tenant_uuid = ? AND property_uuid = ? ORDER BY checkin DESC');
        $st->execute([$tid, $propId]);
    } else {
        $st = db()->prepare('SELECT * FROM bookings WHERE tenant_uuid = ? ORDER BY checkin DESC LIMIT 200');
        $st->execute([$tid]);
    }
    json_ok(array_map('format_booking', $st->fetchAll()));
}

// ── GET ?id=X ─────────────────────────────────────────────────
if ($method === 'GET' && $bookingId) {
    $st = db()->prepare('SELECT * FROM bookings WHERE booking_uuid = ? AND tenant_uuid = ?');
    $st->execute([$bookingId, $tid]);
    $row = $st->fetch();
    if (!$row) json_err('Reservación no encontrada', 404);
    json_ok(format_booking($row));
}

// ── POST — crear ──────────────────────────────────────────────
if ($method === 'POST') {
    $propId = get('propertyId');
    if (!$propId || !get('checkin') || !get('checkout')) {
        json_err('propertyId, checkin y checkout son obligatorios');
    }
    // Verificar propiedad del tenant
    $st = db()->prepare('SELECT name FROM properties WHERE property_uuid = ? AND tenant_uuid = ?');
    $st->execute([$propId, $tid]);
    $prop = $st->fetch();
    if (!$prop) json_err('Propiedad no encontrada', 404);

    $uuid = uuid4();
    $st   = db()->prepare('INSERT INTO bookings
        (booking_uuid, tenant_uuid, property_uuid, property_name, guest_name, guest_email,
         checkin, checkout, adults, minors, platform, status, notes, reservation_code,
         building_access_code, apartment_access_code, registro_link)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $st->execute([
        $uuid, $tid, $propId, get('propertyName') ?: $prop['name'],
        get('guestName'), get('guestEmail'),
        get('checkin'), get('checkout'),
        (int)get('adults', 1), (int)get('minors', 0),
        get('platform', 'Directo'),
        get('status', 'confirmed'),
        get('notes'),
        strtoupper(trim(get('reservationCode'))),
        trim(get('buildingAccessCode')),
        trim(get('apartmentAccessCode')),
        get('registroLink'),
    ]);

    $st = db()->prepare('SELECT * FROM bookings WHERE booking_uuid = ?');
    $st->execute([$uuid]);
    json_ok(format_booking($st->fetch()), 201);
}

// ── PATCH — actualizar ────────────────────────────────────────
if (($method === 'PATCH' || $method === 'PUT') && $bookingId) {
    $st = db()->prepare('SELECT id FROM bookings WHERE booking_uuid = ? AND tenant_uuid = ?');
    $st->execute([$bookingId, $tid]);
    if (!$st->fetch()) json_err('Reservación no encontrada', 404);

    $map = [
        'status'      => 'status',
        'guestName'   => 'guest_name',
        'guestEmail'  => 'guest_email',
        'checkin'     => 'checkin',
        'checkout'    => 'checkout',
        'adults'      => 'adults',
        'minors'      => 'minors',
        'platform'    => 'platform',
        'notes'           => 'notes',
        'reservationCode' => 'reservation_code',
        'buildingAccessCode' => 'building_access_code',
        'apartmentAccessCode' => 'apartment_access_code',
        'registroLink'    => 'registro_link',
    ];
    $sets = []; $params = [];
    $body = body();
    foreach ($map as $jsKey => $col) {
        if (isset($body[$jsKey])) { $sets[] = "$col = ?"; $params[] = $body[$jsKey]; }
    }
    if (empty($sets)) json_err('Sin cambios');
    $params[] = $bookingId;
    db()->prepare('UPDATE bookings SET ' . implode(', ', $sets) . ' WHERE booking_uuid = ?')
        ->execute($params);
    json_ok(['updated' => true]);
}

// ── DELETE ────────────────────────────────────────────────────
if ($method === 'DELETE' && $bookingId) {
    $st = db()->prepare('SELECT id FROM bookings WHERE booking_uuid = ? AND tenant_uuid = ?');
    $st->execute([$bookingId, $tid]);
    if (!$st->fetch()) json_err('No encontrada', 404);
    db()->prepare('DELETE FROM bookings WHERE booking_uuid = ?')->execute([$bookingId]);
    json_ok(['deleted' => true]);
}

json_err('Ruta no válida', 404);

function format_booking(array $r): array {
    return [
        'bookingId'       => $r['booking_uuid'],
        'reservationCode' => $r['reservation_code'] ?? '',
        'buildingAccessCode' => $r['building_access_code'] ?? '',
        'apartmentAccessCode' => $r['apartment_access_code'] ?? '',
        'registroLink'    => $r['registro_link'] ?? '',
        'tenantId'     => $r['tenant_uuid'],
        'propertyId'   => $r['property_uuid'],
        'propertyName' => $r['property_name'],
        'guestName'    => $r['guest_name'],
        'guestEmail'   => $r['guest_email'],
        'checkin'      => $r['checkin'],
        'checkout'     => $r['checkout'],
        'adults'       => (int)$r['adults'],
        'minors'       => (int)$r['minors'],
        'platform'     => $r['platform'],
        'status'       => $r['status'],
        'notes'        => $r['notes'],
        'phoneLast4'   => $r['phone_last4'] ?? '',
        'fromCalendar' => !empty($r['external_uid']),
        'createdAt'    => $r['created_at'],
    ];
}
