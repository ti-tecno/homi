<?php
// debug_prop.php — TEMPORAL, borrar después
// Subir a la raíz: homi.sofiai.com.mx/debug_prop.php
// Abrir en navegador con los mismos parámetros del link fallido
// Ej: homi.sofiai.com.mx/debug_prop.php?tenant=XXX&prop=YYY
require_once __DIR__ . '/api/config.php';
header('Content-Type: application/json; charset=utf-8');

$tenant = $_GET['tenant'] ?? '';
$prop   = $_GET['prop']   ?? '';

$result = [
  'params_received' => ['tenant' => $tenant, 'prop' => $prop],
  'tenant_length'   => strlen($tenant),
  'prop_length'     => strlen($prop),
];

if (!$tenant || !$prop) {
  $result['error'] = 'Faltan parámetros en la URL';
  echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
  exit;
}

// Test 1: ¿Existe el tenant?
$st = db()->prepare('SELECT tenant_uuid, name, status FROM tenants WHERE tenant_uuid = ?');
$st->execute([$tenant]);
$t = $st->fetch();
$result['tenant_found']  = (bool)$t;
$result['tenant_status'] = $t['status'] ?? 'no encontrado';
$result['tenant_name']   = $t['name']   ?? '';

// Test 2: ¿Existe la propiedad (sin filtro active)?
$st = db()->prepare('SELECT property_uuid, name, active, tenant_uuid FROM properties WHERE property_uuid = ?');
$st->execute([$prop]);
$p = $st->fetch();
$result['property_found']       = (bool)$p;
$result['property_name']        = $p['name']       ?? 'no encontrada';
$result['property_active']      = $p['active']      ?? 'N/A';
$result['property_tenant_uuid'] = $p['tenant_uuid'] ?? 'N/A';
$result['tenant_uuid_matches']  = ($p['tenant_uuid'] ?? '') === $tenant;

// Test 3: ¿Cuántas propiedades tiene este tenant?
$st = db()->prepare('SELECT property_uuid, name, active FROM properties WHERE tenant_uuid = ?');
$st->execute([$tenant]);
$result['all_tenant_properties'] = $st->fetchAll();

// Test 4: URL que debería funcionar
$result['expected_api_call'] = "/api/properties.php?action=public&tenant={$tenant}&prop={$prop}";

// Test 5: Llamar directamente al endpoint público
$ch = curl_init();
curl_setopt_array($ch, [
  CURLOPT_URL            => 'http://localhost/api/properties.php?action=public&tenant='.$tenant.'&prop='.$prop,
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_TIMEOUT        => 5,
]);
$api_response = curl_exec($ch);
$api_http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$result['api_direct_test'] = [
  'http_code' => $api_http_code,
  'response'  => json_decode($api_response, true) ?? $api_response,
];

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
