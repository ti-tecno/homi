<?php
// api/users.php — Usuarios de un tenant (varias personas entran a la misma cuenta)
//   GET               → lista los usuarios del tenant
//   POST              → agrega un usuario (solo owner): email, password, passwordConfirm, name?, role?
//   DELETE ?id=UUID   → quita un usuario (solo owner; no a sí mismo ni al último owner)
require_once __DIR__ . '/config.php';
set_cors_headers();

$method = $_SERVER['REQUEST_METHOD'];
$me     = require_auth();
$tid    = $me['tenantId'];
$userId = $_GET['id'] ?? null;

function require_owner(array $me): void {
    if (empty($me['userId'])) json_err('Vuelve a iniciar sesión para administrar usuarios', 401);
    if (($me['userRole'] ?? '') !== 'owner') json_err('Solo el dueño de la cuenta puede administrar usuarios', 403);
}

// ── GET — lista ─────────────────────────────────────────────
if ($method === 'GET') {
    $st = db()->prepare('SELECT user_uuid, email, name, role, status, last_login_at, created_at
        FROM users WHERE tenant_uuid = ? ORDER BY role = "owner" DESC, created_at');
    $st->execute([$tid]);
    json_ok(array_map(fn($r) => [
        'userId'      => $r['user_uuid'],
        'email'       => $r['email'],
        'name'        => $r['name'],
        'role'        => $r['role'],
        'status'      => $r['status'],
        'lastLoginAt' => $r['last_login_at'],
        'createdAt'   => $r['created_at'],
        'isMe'        => $r['user_uuid'] === ($me['userId'] ?? null),
    ], $st->fetchAll()));
}

// ── POST — agregar usuario ──────────────────────────────────
if ($method === 'POST') {
    require_owner($me);
    $email    = strtolower(trim(get('email')));
    $name     = trim(get('name'));
    $password = (string)get('password');
    $confirm  = (string)get('passwordConfirm');
    $role     = get('role', 'member') === 'owner' ? 'owner' : 'member';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_err('Correo inválido');
    if (strlen($password) < 8) json_err('La contraseña necesita al menos 8 caracteres');
    if (!hash_equals($password, $confirm)) json_err('Las contraseñas no coinciden');
    if ($name === '') $name = substr($email, 0, strpos($email, '@'));

    $st = db()->prepare('SELECT (SELECT COUNT(*) FROM users WHERE email = ?) + (SELECT COUNT(*) FROM tenants WHERE email = ? AND tenant_uuid <> ?)');
    $st->execute([$email, $email, $tid]);
    if ((int)$st->fetchColumn() > 0) json_err('Ya existe una cuenta con ese correo', 409);

    $uuid = uuid4();
    db()->prepare('INSERT INTO users (user_uuid, tenant_uuid, email, name, password_hash, role, status)
        VALUES (?, ?, ?, ?, ?, ?, "active")')
        ->execute([$uuid, $tid, $email, $name, password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), $role]);
    json_ok(['userId' => $uuid, 'email' => $email, 'name' => $name, 'role' => $role], 201);
}

// ── DELETE — quitar usuario ─────────────────────────────────
if ($method === 'DELETE' && $userId) {
    require_owner($me);
    if ($userId === $me['userId']) json_err('No puedes quitarte a ti mismo', 403);

    $st = db()->prepare('SELECT role FROM users WHERE user_uuid = ? AND tenant_uuid = ?');
    $st->execute([$userId, $tid]);
    $u = $st->fetch();
    if (!$u) json_err('Usuario no encontrado', 404);

    if ($u['role'] === 'owner') {
        $st = db()->prepare('SELECT COUNT(*) FROM users WHERE tenant_uuid = ? AND role = "owner"');
        $st->execute([$tid]);
        if ((int)$st->fetchColumn() <= 1) json_err('La cuenta necesita al menos un dueño', 409);
    }
    db()->prepare('DELETE FROM users WHERE user_uuid = ? AND tenant_uuid = ?')->execute([$userId, $tid]);
    json_ok(['deleted' => true]);
}

json_err('Método no permitido', 405);
