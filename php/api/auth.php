<?php
// api/auth.php — Registro, Login, Perfil
//
// Cada tenant es la cuenta del negocio (nombre, plan, rol superadmin).
// Cada usuario (tabla users) tiene su propio correo y contraseña y pertenece a un tenant;
// un tenant puede tener varios usuarios (api/users.php). El token lleva:
//   tenantId, plan y role  → del tenant (el resto de la API y require_superadmin los usan)
//   userId, userRole, email, name → del usuario que inició sesión
require_once __DIR__ . '/config.php';
set_cors_headers();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Arma el payload del token y la respuesta a partir de un usuario + su tenant
function session_payload(array $u): array {
    return [
        'tenantId'   => $u['tenant_uuid'],
        'tenantName' => $u['tenant_name'],
        'userId'     => $u['user_uuid'],
        'name'       => $u['name'] !== '' ? $u['name'] : $u['tenant_name'],
        'email'      => $u['email'],
        'plan'       => $u['plan'],
        'role'       => $u['tenant_role'],   // 'owner' | 'superadmin' (nivel tenant)
        'userRole'   => $u['role'],          // 'owner' | 'member'   (nivel usuario)
    ];
}

const USER_JOIN_SQL = 'SELECT u.*, t.name AS tenant_name, t.plan, t.role AS tenant_role, t.status AS tenant_status
    FROM users u JOIN tenants t ON t.tenant_uuid = u.tenant_uuid';

// POST /api/auth.php?action=register — crea el tenant y su primer usuario (owner)
if ($method === 'POST' && $action === 'register') {
    $name     = trim(get('name'));
    $email    = strtolower(trim(get('email')));
    $password = (string)get('password');
    $confirm  = (string)get('passwordConfirm');
    $phone    = trim(get('phone'));
    $plan     = get('plan', 'basic');

    if (!$email || $password === '') json_err('Correo y contraseña son obligatorios');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_err('Correo inválido');
    if (strlen($password) < 8) json_err('La contraseña necesita al menos 8 caracteres');
    // La contraseña se escribe dos veces en el formulario para evitar errores de dedo
    if (!hash_equals($password, $confirm)) json_err('Las contraseñas no coinciden');
    // El nombre es opcional al registrarse: si no viene, se usa lo que va antes de la @
    if ($name === '') $name = substr($email, 0, strpos($email, '@'));
    if (!in_array($plan, ['basic','pro','enterprise'], true)) $plan = 'basic';

    $pdo = db();

    // El correo no puede existir ni como usuario ni como contacto de otro tenant
    $st = $pdo->prepare('SELECT (SELECT COUNT(*) FROM users WHERE email = ?) + (SELECT COUNT(*) FROM tenants WHERE email = ?)');
    $st->execute([$email, $email]);
    if ((int)$st->fetchColumn() > 0) json_err('Ya existe una cuenta con ese correo', 409);

    $tenantUuid = uuid4();
    $userUuid   = uuid4();
    $hash       = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    $pdo->beginTransaction();
    try {
        // tenants.email / password_hash quedan como contacto del negocio (columnas NOT NULL)
        $pdo->prepare('INSERT INTO tenants
            (tenant_uuid, name, email, phone, password_hash, plan, role, status)
            VALUES (?, ?, ?, ?, ?, ?, "owner", "active")')
            ->execute([$tenantUuid, $name, $email, $phone, $hash, $plan]);
        $pdo->prepare('INSERT INTO users
            (user_uuid, tenant_uuid, email, name, password_hash, role, status, last_login_at)
            VALUES (?, ?, ?, ?, ?, "owner", "active", NOW())')
            ->execute([$userUuid, $tenantUuid, $email, $name, $hash]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('auth register: ' . $e->getMessage());
        json_err('No se pudo crear la cuenta', 500);
    }

    $payload = session_payload([
        'tenant_uuid' => $tenantUuid, 'tenant_name' => $name, 'user_uuid' => $userUuid,
        'name' => $name, 'email' => $email, 'plan' => $plan, 'tenant_role' => 'owner', 'role' => 'owner',
    ]);
    json_ok(['token' => jwt_encode($payload), 'tenant' => $payload], 201);
}

// POST /api/auth.php?action=login
if ($method === 'POST' && $action === 'login') {
    $email    = strtolower(trim(get('email')));
    $password = (string)get('password');

    if (!$email || $password === '') json_err('Correo y contraseña requeridos');

    $st = db()->prepare(USER_JOIN_SQL . ' WHERE u.email = ? LIMIT 1');
    $st->execute([$email]);
    $u = $st->fetch();

    if (!$u || !password_verify($password, $u['password_hash'])) {
        json_err('Credenciales inválidas', 401);
    }
    if ($u['tenant_status'] !== 'active' || $u['status'] !== 'active') {
        json_err('Cuenta suspendida. Contacta a soporte.', 403);
    }
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE user_uuid = ?')->execute([$u['user_uuid']]);

    $payload = session_payload($u);
    json_ok(['token' => jwt_encode($payload), 'tenant' => $payload]);
}

// GET /api/auth.php?action=me
if ($method === 'GET' && $action === 'me') {
    $me = require_auth();
    $st = db()->prepare('SELECT tenant_uuid, name, email, phone, plan, role, status, created_at FROM tenants WHERE tenant_uuid = ?');
    $st->execute([$me['tenantId']]);
    $row = $st->fetch();
    if (!$row) json_err('No encontrado', 404);

    $user = null;
    if (!empty($me['userId'])) {
        $st = db()->prepare('SELECT user_uuid, email, name, role FROM users WHERE user_uuid = ? AND tenant_uuid = ?');
        $st->execute([$me['userId'], $me['tenantId']]);
        $user = $st->fetch() ?: null;
    }
    json_ok([
        'tenantId'   => $row['tenant_uuid'],
        'tenantName' => $row['name'],
        'name'       => $user && $user['name'] !== '' ? $user['name'] : $row['name'],
        'email'      => $user['email'] ?? $row['email'],
        'phone'      => $row['phone'],
        'plan'       => $row['plan'],
        'role'       => $row['role'],
        'status'     => $row['status'],
        'createdAt'  => $row['created_at'],
        'userId'     => $user['user_uuid'] ?? null,
        'userRole'   => $user['role'] ?? null,
    ]);
}

// PATCH /api/auth.php?action=me — nombre/teléfono del negocio (solo owner) y contraseña propia
if ($method === 'PATCH' && $action === 'me') {
    $me   = require_auth();
    $name = trim(get('name'));
    $phone= trim(get('phone'));
    $pwd  = (string)get('password');
    $did  = false;

    if ($name || $phone) {
        if (($me['userRole'] ?? 'owner') !== 'owner') json_err('Solo el dueño de la cuenta puede cambiar sus datos', 403);
        $sets = []; $params = [];
        if ($name)  { $sets[] = 'name = ?';  $params[] = $name; }
        if ($phone) { $sets[] = 'phone = ?'; $params[] = $phone; }
        $params[] = $me['tenantId'];
        db()->prepare('UPDATE tenants SET ' . implode(', ', $sets) . ' WHERE tenant_uuid = ?')->execute($params);
        $did = true;
    }
    if ($pwd !== '') {
        if (empty($me['userId'])) json_err('Vuelve a iniciar sesión para cambiar tu contraseña', 401);
        if (strlen($pwd) < 8) json_err('La contraseña necesita al menos 8 caracteres');
        if (!hash_equals($pwd, (string)get('passwordConfirm'))) json_err('Las contraseñas no coinciden');
        db()->prepare('UPDATE users SET password_hash = ? WHERE user_uuid = ? AND tenant_uuid = ?')
            ->execute([password_hash($pwd, PASSWORD_BCRYPT, ['cost' => 12]), $me['userId'], $me['tenantId']]);
        $did = true;
    }
    if (!$did) json_err('Sin cambios que guardar');
    json_ok(['updated' => true]);
}

json_err('Acción no válida', 404);
