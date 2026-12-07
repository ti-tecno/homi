<?php
// acceso-salida.php — Instrucciones de acceso por reservación
require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/i18n.php';
$lang = page_lang(__DIR__ . '/acceso-salida.en.php');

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
// Switch ES / EN fijo arriba a la derecha (mismo estilo que acceso.html / access.html)
$template = preg_replace('/<body>/', '<body>' . lang_switch($lang, 'lang-switch', 'position:fixed;top:12px;right:12px;z-index:1000;background:#fff;color:#0E284A;padding:6px 12px;border-radius:99px;font:500 14px/1.2 system-ui,sans-serif;text-decoration:none;box-shadow:0 2px 10px rgba(0,0,0,.25)'), $template, 1);
echo $template;