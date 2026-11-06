<?php
// api/access.php — Códigos de acceso por huésped (público)
// Lo consultan acceso.html (español) y access.html (inglés):
//   GET /api/access.php?guest=GUEST_UUID
// Solo devuelve los códigos de las puertas y el nombre de pila; el UUID del
// huésped funciona como llave, así que sin él no se revela ningún código.
require_once __DIR__ . '/config.php';
set_cors_headers();
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') json_err('Método no permitido', 405);

$guestId = strtolower(trim($_GET['guest'] ?? ''));
if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $guestId)) {
    json_err('Enlace no válido', 404);
}

$st = db()->prepare('SELECT nombre, building_access_code, apartment_access_code
    FROM guests WHERE guest_uuid = ? LIMIT 1');
$st->execute([$guestId]);
$row = $st->fetch();
if (!$row) json_err('Enlace no válido', 404);

json_ok([
    'guestName'           => $row['nombre'],
    'buildingAccessCode'  => $row['building_access_code'],
    'apartmentAccessCode' => $row['apartment_access_code'],
]);
