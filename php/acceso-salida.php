<?php
// acceso-salida.php — Instrucciones de acceso por reservación
require_once __DIR__ . '/api/config.php';

$buildingCode = 'No disponible';
$apartmentCode = 'No disponible';
$reservationNumber = strtoupper(trim($_GET['reservation'] ?? $_GET['res'] ?? ''));

if ($reservationNumber) {
    $booking = db()->prepare('SELECT building_access_code, apartment_access_code
        FROM bookings WHERE reservation_code = ? LIMIT 1');
    $booking->execute([$reservationNumber]);
    $codes = $booking->fetch();
    if ($codes) {
        // rtrim evita "##" si el código ya se guardó con # al final
        $buildingCode  = $codes['building_access_code']
            ? rtrim($codes['building_access_code'], '#') . '#'
            : $buildingCode;

        $apartmentCode = $codes['apartment_access_code']
            ? rtrim($codes['apartment_access_code'], '#') . '#'
            : $apartmentCode;
    }
}

$template = file_get_contents(__DIR__ . '/acceso-salida.html');
$template = str_replace('__BUILDING_ACCESS_CODE__',  htmlspecialchars($buildingCode,  ENT_QUOTES, 'UTF-8'), $template);
$template = str_replace('__APARTMENT_ACCESS_CODE__', htmlspecialchars($apartmentCode, ENT_QUOTES, 'UTF-8'), $template);
echo $template;