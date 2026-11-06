<?php
// api/dashboard.php — Estadísticas del tenant
require_once __DIR__ . '/config.php';
set_cors_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_err('Método no válido', 405);
$me  = require_auth();
$tid = $me['tenantId'];
$pdo = db();

$thisMonth = date('Y-m');

// Totales rápidos
$totals = $pdo->prepare('SELECT
    (SELECT COUNT(*) FROM properties WHERE tenant_uuid = :t_props)                         AS total_props,
    (SELECT COUNT(*) FROM properties WHERE tenant_uuid = :t_active_props AND active = 1)  AS active_props,
    (SELECT COUNT(*) FROM guests    WHERE tenant_uuid = :t_guests)                        AS total_guests,
    (SELECT COUNT(*) FROM guests    WHERE tenant_uuid = :t_verified AND verified = 1)      AS verified_guests,
    (SELECT COUNT(*) FROM guests    WHERE tenant_uuid = :t_month AND checkin LIKE :month)  AS guests_this_month,
    (SELECT COUNT(*) FROM bookings  WHERE tenant_uuid = :t_bookings)                       AS total_bookings,
    (SELECT COUNT(*) FROM bookings  WHERE tenant_uuid = :t_active_bookings AND status = "confirmed") AS active_bookings
');
$totals->execute([
    ':t_props' => $tid,
    ':t_active_props' => $tid,
    ':t_guests' => $tid,
    ':t_verified' => $tid,
    ':t_month' => $tid,
    ':month' => $thisMonth . '%',
    ':t_bookings' => $tid,
    ':t_active_bookings' => $tid,
]);
$stats = $totals->fetch();

// Últimos 8 huéspedes
$recent = $pdo->prepare('SELECT guest_uuid, folio, nombre, apellido_p, email, property_name, checkin, verified
    FROM guests WHERE tenant_uuid = ? ORDER BY created_at DESC LIMIT 8');
$recent->execute([$tid]);
$recentGuests = array_map(fn($g) => [
    'guestId'  => $g['guest_uuid'],
    'folio'    => $g['folio'],
    'nombre'   => trim($g['nombre'] . ' ' . $g['apellido_p']),
    'email'    => $g['email'],
    'property' => $g['property_name'],
    'checkin'  => $g['checkin'],
    'verified' => (bool)$g['verified'],
], $recent->fetchAll());

// Estadísticas por propiedad
$byProp = $pdo->prepare('SELECT
    p.property_uuid, p.name, p.city,
    (SELECT COUNT(*) FROM guests   WHERE property_uuid = p.property_uuid) AS guest_count,
    (SELECT COUNT(*) FROM bookings WHERE property_uuid = p.property_uuid) AS booking_count
    FROM properties p WHERE p.tenant_uuid = ? ORDER BY p.created_at ASC');
$byProp->execute([$tid]);
$byProperty = array_map(fn($p) => [
    'propertyId'   => $p['property_uuid'],
    'name'         => $p['name'],
    'city'         => $p['city'],
    'guestCount'   => (int)$p['guest_count'],
    'bookingCount' => (int)$p['booking_count'],
], $byProp->fetchAll());

json_ok([
    'totalProperties'  => (int)$stats['total_props'],
    'activeProperties' => (int)$stats['active_props'],
    'totalGuests'      => (int)$stats['total_guests'],
    'verifiedGuests'   => (int)$stats['verified_guests'],
    'guestsThisMonth'  => (int)$stats['guests_this_month'],
    'totalBookings'    => (int)$stats['total_bookings'],
    'activeBookings'   => (int)$stats['active_bookings'],
    'recentGuests'     => $recentGuests,
    'byProperty'       => $byProperty,
]);
