<?php
// api/admin.php — Super-admin: gestión de clientes SaaS
require_once __DIR__ . '/config.php';
set_cors_headers();

$method   = $_SERVER['REQUEST_METHOD'];
$me       = require_auth();
require_superadmin($me);   // Solo superadmin puede acceder

$tenantId = $_GET['id'] ?? null;

// ── GET — listar todos los tenants ────────────────────────────
if ($method === 'GET' && !$tenantId) {
    $st = db()->query('SELECT tenant_uuid, name, email, phone, plan, role, status, created_at
        FROM tenants ORDER BY created_at DESC');
    $tenants = array_map(fn($r) => [
        'tenantId'  => $r['tenant_uuid'],
        'name'      => $r['name'],
        'email'     => $r['email'],
        'phone'     => $r['phone'],
        'plan'      => $r['plan'],
        'role'      => $r['role'],
        'status'    => $r['status'],
        'createdAt' => $r['created_at'],
    ], $st->fetchAll());
    json_ok($tenants);
}

// ── GET ?id=X — detalle ───────────────────────────────────────
if ($method === 'GET' && $tenantId) {
    $st = db()->prepare('SELECT tenant_uuid, name, email, phone, plan, role, status, created_at
        FROM tenants WHERE tenant_uuid = ?');
    $st->execute([$tenantId]);
    $row = $st->fetch();
    if (!$row) json_err('Tenant no encontrado', 404);
    json_ok($row);
}

// ── PATCH ?id=X — actualizar plan / estado ────────────────────
if (($method === 'PATCH' || $method === 'PUT') && $tenantId) {
    $st = db()->prepare('SELECT id FROM tenants WHERE tenant_uuid = ?');
    $st->execute([$tenantId]);
    if (!$st->fetch()) json_err('Tenant no encontrado', 404);

    $allowed = ['plan', 'status', 'name', 'phone'];
    $sets = []; $params = [];
    $body = body();

    foreach ($allowed as $field) {
        if (isset($body[$field])) {
            if ($field === 'plan'   && !in_array($body[$field], ['basic','pro','enterprise'])) continue;
            if ($field === 'status' && !in_array($body[$field], ['active','suspended']))        continue;
            $sets[] = "$field = ?"; $params[] = $body[$field];
        }
    }
    if (empty($sets)) json_err('Sin cambios válidos');

    $params[] = $tenantId;
    db()->prepare('UPDATE tenants SET ' . implode(', ', $sets) . ' WHERE tenant_uuid = ?')
        ->execute($params);
    json_ok(['updated' => true]);
}

// ── DELETE ?id=X — eliminar tenant ────────────────────────────
if ($method === 'DELETE' && $tenantId) {
    // No permitir que el superadmin se elimine a sí mismo
    if ($tenantId === $me['tenantId']) json_err('No puedes eliminar tu propia cuenta', 403);

    $st = db()->prepare('SELECT id FROM tenants WHERE tenant_uuid = ?');
    $st->execute([$tenantId]);
    if (!$st->fetch()) json_err('Tenant no encontrado', 404);

    // El CASCADE en MySQL eliminará properties, guests y bookings asociados
    db()->prepare('DELETE FROM tenants WHERE tenant_uuid = ?')->execute([$tenantId]);
    json_ok(['deleted' => true]);
}

json_err('Ruta no válida', 404);
