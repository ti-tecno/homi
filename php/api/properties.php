<?php
// api/properties.php — CRUD Propiedades + generación de links
require_once __DIR__ . '/config.php';
set_cors_headers();

$method = $_SERVER['REQUEST_METHOD'];
$propId = $_GET['id']     ?? null;
$action = $_GET['action'] ?? null;

// ══════════════════════════════════════════════════════════════
// RUTA PÚBLICA — sin auth, para el formulario de registro
// GET ?action=public&tenant=UUID&prop=UUID
// ══════════════════════════════════════════════════════════════
if ($method === 'GET' && $action === 'public') {
    $queryTenant = $_GET['tenant'] ?? '';
    $queryProp   = $_GET['prop']   ?? '';
    if (!$queryTenant || !$queryProp) json_err('Parámetros requeridos');

    // Verificar tenant activo
    $st = db()->prepare('SELECT status FROM tenants WHERE tenant_uuid = ?');
    $st->execute([$queryTenant]);
    $t = $st->fetch();
    if (!$t || $t['status'] !== 'active') json_err('No encontrado', 404);

    // Obtener propiedad activa
    $st = db()->prepare('SELECT * FROM properties WHERE property_uuid = ? AND tenant_uuid = ? AND active = 1');
    $st->execute([$queryProp, $queryTenant]);
    $prop = $st->fetch();
    if (!$prop) json_err('Propiedad no disponible', 404);

    json_ok(format_property($prop));
}

// ── A partir de aquí todas las rutas requieren auth ──────────
$me  = require_auth();
$tid = $me['tenantId'];

// ── Límites por plan ──────────────────────────────────────────
$planLimits = ['basic' => 2, 'pro' => 10, 'enterprise' => 999];

// ── GET /api/properties.php — listar ─────────────────────────
if ($method === 'GET' && !$propId) {
    $st = db()->prepare(
        'SELECT * FROM properties WHERE tenant_uuid = ? ORDER BY created_at ASC'
    );
    $st->execute([$tid]);
    $rows = $st->fetchAll();
    json_ok(array_map(fn($r) => format_property($r, true), $rows));
}

// ── GET /api/properties.php?id=X — obtener una ───────────────
if ($method === 'GET' && $propId && !$action) {
    $st = db()->prepare('SELECT * FROM properties WHERE property_uuid = ? AND tenant_uuid = ?');
    $st->execute([$propId, $tid]);
    $row = $st->fetch();
    if (!$row) json_err('Propiedad no encontrada', 404);
    json_ok(format_property($row, true));
}

// ── GET /api/properties.php?id=X&action=link — generar link ──
if ($method === 'GET' && $propId && $action === 'link') {
    $st = db()->prepare('SELECT * FROM properties WHERE property_uuid = ? AND tenant_uuid = ?');
    $st->execute([$propId, $tid]);
    $row = $st->fetch();
    if (!$row) json_err('Propiedad no encontrada', 404);

    $link = APP_URL . '/registro.html?tenant=' . urlencode($tid) . '&prop=' . urlencode($propId);
    json_ok(['link' => $link, 'property' => $row['name'], 'city' => $row['city']]);
}

// ── GET /api/properties.php?action=public — para el formulario ─
if ($method === 'GET' && $action === 'public') {
    $queryTenant = $_GET['tenant'] ?? '';
    $queryProp   = $_GET['prop']   ?? '';
    if (!$queryTenant || !$queryProp) json_err('Parámetros requeridos');

    // Verificar tenant activo
    $st = db()->prepare('SELECT status FROM tenants WHERE tenant_uuid = ?');
    $st->execute([$queryTenant]);
    $t = $st->fetch();
    if (!$t || $t['status'] !== 'active') json_err('No encontrado', 404);

    // Obtener propiedad
    $st = db()->prepare('SELECT * FROM properties WHERE property_uuid = ? AND tenant_uuid = ? AND active = 1');
    $st->execute([$queryProp, $queryTenant]);
    $prop = $st->fetch();
    if (!$prop) json_err('Propiedad no disponible', 404);

    json_ok(format_property($prop));
}

// ── POST /api/properties.php — crear ─────────────────────────
if ($method === 'POST') {
    // Verificar límite del plan
    $tenant = db()->prepare('SELECT plan FROM tenants WHERE tenant_uuid = ?');
    $tenant->execute([$tid]);
    $plan = $tenant->fetchColumn() ?: 'basic';
    $limit = $planLimits[$plan] ?? 2;

    $count = db()->prepare('SELECT COUNT(*) FROM properties WHERE tenant_uuid = ?');
    $count->execute([$tid]);
    if ((int)$count->fetchColumn() >= $limit) {
        json_err("Tu plan '$plan' permite máximo $limit propiedades. Actualiza tu plan.", 403);
    }

    $name    = trim(get('name'));
    $city    = trim(get('city'));
    if (!$name || !$city) json_err('name y city son obligatorios');

    $uuid = uuid4();
    $legalConfig = get('legalConfig', null);
    $uiConfig    = get('uiConfig', null);

    $st = db()->prepare('INSERT INTO properties
        (property_uuid, tenant_uuid, name, address, city, state, max_persons,
         checkin_time, checkout_time, deposit_amount, emoji, css_class,
         legal_config, ui_config, ical_url, active)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)');
    $st->execute([
        $uuid, $tid,
        $name,
        trim(get('address')),
        $city,
        get('state', 'Veracruz'),
        (int)(get('maxPersons', 6)),
        get('checkinTime', '3:00 pm'),
        get('checkoutTime', '12:00 pm'),
        get('depositAmount', '$5,000 MXN'),
        get('emoji', '🏠'),
        get('cssClass', 'prop-bocadelrio'),
        $legalConfig ? json_encode($legalConfig) : null,
        $uiConfig    ? json_encode($uiConfig)    : null,
        trim(get('icalUrl')),
    ]);

    $st = db()->prepare('SELECT * FROM properties WHERE property_uuid = ?');
    $st->execute([$uuid]);
    json_ok(format_property($st->fetch(), true), 201);
}

// ── PATCH /api/properties.php?id=X — editar ──────────────────
if (($method === 'PATCH' || $method === 'PUT') && $propId) {
    $st = db()->prepare('SELECT id FROM properties WHERE property_uuid = ? AND tenant_uuid = ?');
    $st->execute([$propId, $tid]);
    if (!$st->fetch()) json_err('Propiedad no encontrada', 404);

    $fields = [
        'name'          => get('name'),
        'address'       => get('address'),
        'city'          => get('city'),
        'state'         => get('state'),
        'max_persons'   => get('maxPersons') !== '' ? (int)get('maxPersons') : null,
        'checkin_time'  => get('checkinTime'),
        'checkout_time' => get('checkoutTime'),
        'deposit_amount'=> get('depositAmount'),
        'emoji'         => get('emoji'),
        'css_class'     => get('cssClass'),
        'active'        => get('active') !== '' ? (int)(bool)get('active') : null,
    ];

    $sets = []; $params = [];
    foreach ($fields as $col => $val) {
        if ($val !== '' && $val !== null) { $sets[] = "$col = ?"; $params[] = $val; }
    }
    // El link del calendario puede borrarse (cadena vacía), así que se revisa si vino en el body
    if (array_key_exists('icalUrl', body())) { $sets[] = 'ical_url = ?'; $params[] = trim((string)get('icalUrl')); }
    if (empty($sets)) json_err('Sin cambios');

    $params[] = $propId;
    db()->prepare('UPDATE properties SET ' . implode(', ', $sets) . ' WHERE property_uuid = ?')
        ->execute($params);

    $st = db()->prepare('SELECT * FROM properties WHERE property_uuid = ?');
    $st->execute([$propId]);
    json_ok(format_property($st->fetch(), true));
}

// ── DELETE /api/properties.php?id=X ──────────────────────────
if ($method === 'DELETE' && $propId) {
    $st = db()->prepare('SELECT id FROM properties WHERE property_uuid = ? AND tenant_uuid = ?');
    $st->execute([$propId, $tid]);
    if (!$st->fetch()) json_err('Propiedad no encontrada', 404);

    db()->prepare('DELETE FROM properties WHERE property_uuid = ?')->execute([$propId]);
    json_ok(['deleted' => true]);
}

json_err('Método o ruta no válida', 404);

// ── Helper formato ────────────────────────────────────────────
// $private = true solo en rutas con sesión: el link iCal lleva un token secreto de la plataforma
function format_property(array $row, bool $private = false): array {
    $out = [
        'propertyId'    => $row['property_uuid'],
        'tenantId'      => $row['tenant_uuid'],
        'name'          => $row['name'],
        'address'       => $row['address'],
        'city'          => $row['city'],
        'state'         => $row['state'],
        'maxPersons'    => (int)$row['max_persons'],
        'checkinTime'   => $row['checkin_time'],
        'checkoutTime'  => $row['checkout_time'],
        'depositAmount' => $row['deposit_amount'],
        'emoji'         => $row['emoji'],
        'cssClass'      => $row['css_class'],
        'legalConfig'   => $row['legal_config'] ? json_decode($row['legal_config'], true) : null,
        'uiConfig'      => $row['ui_config']    ? json_decode($row['ui_config'],    true) : null,
        'active'        => (bool)$row['active'],
        'createdAt'     => $row['created_at'],
    ];
    if ($private) {
        $out['icalUrl']      = $row['ical_url'] ?? '';
        $out['icalSyncedAt'] = $row['ical_synced_at'] ?? null;
        $out['icalError']    = $row['ical_error'] ?? '';
    }
    return $out;
}
