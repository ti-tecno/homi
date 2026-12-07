<?php
// r.php — Resolutor de links cortos
// URL: homi.sofiai.com.mx/r/ABC1234
// Redirige a: registro.php?tenant=X&prop=Y&res=Z&nombre=...
require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/i18n.php';
$lang = page_lang(__DIR__ . '/r.en.php');
$sw   = lang_switch($lang, 'lang-switch', 'position:absolute;top:1rem;right:1.5rem;color:#f2e8d5');

$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

// Obtener el código del path o del query string
// Soporta: /r/ABC1234  o  /r.php?c=ABC1234
$code = '';

// Desde PATH_INFO: /r/ABC1234
if (!empty($_SERVER['PATH_INFO'])) {
    $code = strtoupper(trim($_SERVER['PATH_INFO'], '/'));
}
// Desde query string: /r.php?c=ABC1234 o /r.php?code=ABC1234
if (!$code) {
    $code = strtoupper(trim($_GET['c'] ?? $_GET['code'] ?? ''));
}

if (!$code) {
    http_response_code(400);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Link inválido</title></head>
    <body style="font-family:sans-serif;text-align:center;padding:4rem;background:#06202e;color:#f2e8d5">' . $sw . '
    <h2>🔗 Link inválido</h2>
    <p>Este link no contiene un código de registro válido.</p>
    <p><a href="' . htmlspecialchars($basePath ?: '/') . '" style="color:#1aa6b7">← Volver al inicio</a></p>
    </body></html>';
    exit;
}

// Buscar en la BD
$st = db()->prepare('SELECT * FROM short_links WHERE code = ? LIMIT 1');
$st->execute([$code]);
$row = $st->fetch();

// No encontrado
if (!$row) {
    http_response_code(404);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Link no encontrado</title></head>
    <body style="font-family:sans-serif;text-align:center;padding:4rem;background:#06202e;color:#f2e8d5">' . $sw . '
    <h2>🔍 Link no encontrado</h2>
    <p>El código <strong>' . htmlspecialchars($code) . '</strong> no existe o fue eliminado.</p>
    <p>Por favor contacta al arrendador para obtener un link válido.</p>
    </body></html>';
    exit;
}

// Expirado
if ($row['expires_at'] && strtotime($row['expires_at']) < time()) {
    http_response_code(410);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Link expirado</title></head>
    <body style="font-family:sans-serif;text-align:center;padding:4rem;background:#06202e;color:#f2e8d5">' . $sw . '
    <h2>⏰ Link expirado</h2>
    <p>Este link de registro venció el ' . date('d/m/Y', strtotime($row['expires_at'])) . '.</p>
    <p>Solicita un nuevo link al arrendador.</p>
    </body></html>';
    exit;
}

// Incrementar visitas
db()->prepare('UPDATE short_links SET visits = visits + 1 WHERE code = ?')
    ->execute([$code]);

// Construir URL destino con todos los parámetros
$params = json_decode($row['params'], true) ?? [];
$query  = http_build_query(array_merge(
    [
        'tenant' => $row['tenant_uuid'],
        'prop'   => $row['property_uuid'],
    ],
    $params
));

$destination = $basePath . '/registro.php?' . $query;

// Redirigir con 302 (temporal, para no cachear)
header('Location: ' . $destination, true, 302);
exit;
