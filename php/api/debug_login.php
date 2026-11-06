<?php
// ARCHIVO TEMPORAL — borrar después de resolver
require_once __DIR__ . '/config.php';
set_cors_headers();

// Capturar todo lo que llega
$raw         = file_get_contents('php://input');
$headers     = getallheaders();
$contentType = $headers['Content-Type'] ?? $headers['content-type'] ?? 'no encontrado';

$results = [
    'php_version'    => PHP_VERSION,
    'method'         => $_SERVER['REQUEST_METHOD'],
    'content_type'   => $contentType,
    'raw_body'       => $raw,
    'raw_length'     => strlen($raw),
    'json_decoded'   => json_decode($raw, true),
    'POST_vars'      => $_POST,
    'body_function'  => body(),
    'get_email'      => get('email'),
    'get_password'   => get('password') !== '' ? '✓ recibido ('.strlen(get('password')).' chars)' : '✗ vacío',
];

json_ok($results);
