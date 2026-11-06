<?php
// debug_dashboard.php — TEMPORAL, borrar después
// Subir a: homi.sofiai.com.mx/api/debug_dashboard.php
// Abrir directo en el navegador (sin token)
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

$results = [];

// 1. Conexión BD
try {
    $pdo = db();
    $results['db'] = 'OK';
} catch (Exception $e) {
    echo json_encode(['db_error' => $e->getMessage()]);
    exit;
}

// 2. Verificar que las tablas existen
$tables = ['tenants','properties','guests','bookings','short_links'];
foreach ($tables as $t) {
    try {
        $pdo->query("SELECT 1 FROM `$t` LIMIT 1");
        $results['table_'.$t] = 'OK';
    } catch (Exception $e) {
        $results['table_'.$t] = 'ERROR: ' . $e->getMessage();
    }
}

// 3. Probar la query principal de dashboard con un tenant de prueba
// Primero obtener un tenant real
$st = $pdo->query('SELECT tenant_uuid FROM tenants LIMIT 1');
$row = $st->fetch();
$testTenant = $row['tenant_uuid'] ?? 'NONE';
$results['test_tenant'] = $testTenant;

if ($testTenant !== 'NONE') {
    $thisMonth = date('Y-m');

    // Probar cada subquery por separado
    $queries = [
        'total_props'    => "SELECT COUNT(*) FROM properties WHERE tenant_uuid = '$testTenant'",
        'active_props'   => "SELECT COUNT(*) FROM properties WHERE tenant_uuid = '$testTenant' AND active = 1",
        'total_guests'   => "SELECT COUNT(*) FROM guests WHERE tenant_uuid = '$testTenant'",
        'verified_guests'=> "SELECT COUNT(*) FROM guests WHERE tenant_uuid = '$testTenant' AND verified = 1",
        'guests_month'   => "SELECT COUNT(*) FROM guests WHERE tenant_uuid = '$testTenant' AND checkin LIKE '{$thisMonth}%'",
        'total_bookings' => "SELECT COUNT(*) FROM bookings WHERE tenant_uuid = '$testTenant'",
        'active_bookings'=> "SELECT COUNT(*) FROM bookings WHERE tenant_uuid = '$testTenant' AND status = 'confirmed'",
    ];

    foreach ($queries as $key => $sql) {
        try {
            $val = $pdo->query($sql)->fetchColumn();
            $results['query_'.$key] = (int)$val;
        } catch (Exception $e) {
            $results['query_'.$key] = 'ERROR: ' . $e->getMessage();
        }
    }

    // 4. Probar recent guests
    try {
        $st = $pdo->prepare(
            'SELECT guest_uuid, folio, nombre, apellido_p, email, property_name, checkin, verified
             FROM guests WHERE tenant_uuid = ? ORDER BY created_at DESC LIMIT 5'
        );
        $st->execute([$testTenant]);
        $results['recent_guests'] = $st->fetchAll();
    } catch (Exception $e) {
        $results['recent_guests_error'] = $e->getMessage();
    }

    // 5. Probar by-property
    try {
        $st = $pdo->prepare(
            'SELECT p.property_uuid, p.name, p.city,
             (SELECT COUNT(*) FROM guests WHERE property_uuid = p.property_uuid) AS gc,
             (SELECT COUNT(*) FROM bookings WHERE property_uuid = p.property_uuid) AS bc
             FROM properties p WHERE p.tenant_uuid = ?'
        );
        $st->execute([$testTenant]);
        $results['by_property'] = $st->fetchAll();
    } catch (Exception $e) {
        $results['by_property_error'] = $e->getMessage();
    }
}

echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
