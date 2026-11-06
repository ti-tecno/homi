<?php
// api/documents.php — Subida de documentos a S3
// POST ?guestId=X&docType=id-front|id-back|selfie
require_once __DIR__ . '/config.php';
set_cors_headers();

$method  = $_SERVER['REQUEST_METHOD'];

// ═══════════════════════════════════════════════════════════════
// RUTA PÚBLICA — POST ?action=public-upload&guestId=X&token=Y
// La usa registro.php justo después de registrar al huésped.
// El token lo emite guests.php?action=register y expira en 2 h.
// Solo permite subir una vez cada documento (no sobrescribe).
// ═══════════════════════════════════════════════════════════════
if ($method === 'POST' && ($_GET['action'] ?? '') === 'public-upload') {
    $guestId = $_GET['guestId'] ?? '';
    $token   = $_GET['token']   ?? '';
    if (!$guestId || !verify_upload_token($guestId, $token)) json_err('Enlace de subida inválido o expirado', 403);

    $colMap  = ['id-front' => 'doc_id_front', 'id-back' => 'doc_id_back'];
    $docType = $_POST['docType'] ?? '';
    $col     = $colMap[$docType] ?? null;
    if (!$col) json_err('docType inválido');

    $st = db()->prepare('SELECT tenant_uuid, property_uuid, doc_id_front, doc_id_back FROM guests WHERE guest_uuid = ?');
    $st->execute([$guestId]);
    $guest = $st->fetch();
    if (!$guest) json_err('Huésped no encontrado', 404);
    if (!empty($guest[$col])) json_err('Este documento ya fue recibido', 409);

    if (empty($_FILES['file'])) json_err('No se recibió archivo');
    $file    = $_FILES['file'];
    $allowed = ['image/jpeg','image/jpg','image/png','image/heic','image/heif','image/webp','application/pdf'];
    $extMap  = ['image/jpeg'=>'jpg','image/jpg'=>'jpg','image/png'=>'png','image/heic'=>'heic','image/heif'=>'heic','image/webp'=>'webp','application/pdf'=>'pdf'];
    if ($file['error'] !== UPLOAD_ERR_OK) json_err('Error en la subida del archivo');
    if ($file['size'] > MAX_FILE_MB * 1024 * 1024) json_err('Archivo muy grande. Máximo ' . MAX_FILE_MB . ' MB');
    // Detectar el tipo real del archivo, no confiar en el que manda el navegador
    $mime = class_exists('finfo')
        ? ((new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '')
        : (string)$file['type'];
    if (!in_array($mime, $allowed, true)) json_err('Tipo de archivo no permitido. Usa JPG, PNG, HEIC o PDF');
    $ext = $extMap[$mime];

    $tid   = $guest['tenant_uuid'];
    $s3Key = "{$tid}/{$guest['property_uuid']}/{$guestId}/{$docType}.{$ext}";
    if (!s3_upload($s3Key, $file['tmp_name'], $mime)) {
        $localDir = UPLOAD_DIR . "{$tid}/{$guest['property_uuid']}/{$guestId}/";
        if (!is_dir($localDir)) mkdir($localDir, 0750, true);
        move_uploaded_file($file['tmp_name'], $localDir . "{$docType}.{$ext}");
        $s3Key = "local/{$tid}/{$guest['property_uuid']}/{$guestId}/{$docType}.{$ext}";
    }

    db()->prepare("UPDATE guests SET $col = ? WHERE guest_uuid = ?")->execute([$s3Key, $guestId]);
    json_ok(['docType' => $docType, 'received' => true]);
}

$me      = require_auth();
$tid     = $me['tenantId'];
$guestId = $_GET['guestId'] ?? $_GET['id'] ?? null;
$action  = $_GET['action'] ?? null;

if (!$guestId) json_err('guestId requerido');

// Verificar que el guest pertenece a este tenant
$st = db()->prepare('SELECT * FROM guests WHERE guest_uuid = ? AND tenant_uuid = ?');
$st->execute([$guestId, $tid]);
$guest = $st->fetch();
if (!$guest) json_err('Huésped no encontrado', 404);

// ── GET — listar documentos del huésped ──────────────────────
if ($method === 'GET') {
    $docs = [];
    $map = ['id-front' => 'doc_id_front', 'id-back' => 'doc_id_back', 'selfie' => 'doc_selfie'];
    foreach ($map as $label => $col) {
        if ($guest[$col]) {
            $docs[] = [
                'docType'  => $label,
                'key'      => $guest[$col],
                'filename' => basename($guest[$col]),
                'url'      => s3_presigned_url($guest[$col]),
            ];
        }
    }
    json_ok($docs);
}

// ── POST — subir documento ────────────────────────────────────
if ($method === 'POST') {
    if (empty($_FILES['file'])) json_err('No se recibió archivo');

    $file    = $_FILES['file'];
    $docType = $_POST['docType'] ?? 'doc'; // id-front | id-back | selfie
    $allowed = ['image/jpeg','image/jpg','image/png','image/heic','image/webp','application/pdf'];

    if ($file['error'] !== UPLOAD_ERR_OK)        json_err('Error en la subida del archivo');
    if (!in_array($file['type'], $allowed, true)) json_err('Tipo de archivo no permitido. Usa JPG, PNG, HEIC o PDF');
    if ($file['size'] > MAX_FILE_MB * 1024 * 1024) json_err('Archivo muy grande. Máximo ' . MAX_FILE_MB . ' MB');

    // Extensión
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $ext = $ext ?: 'jpg';

    // Key en S3: tenantId/propertyId/guestId/docType.ext
    $s3Key = "{$tid}/{$guest['property_uuid']}/{$guestId}/{$docType}.{$ext}";

    // Intentar subir a S3
    $uploaded = s3_upload($s3Key, $file['tmp_name'], $file['type']);

    if (!$uploaded) {
        // Fallback: guardar localmente si S3 falla (solo para desarrollo)
        $localDir = UPLOAD_DIR . "{$tid}/{$guest['property_uuid']}/{$guestId}/";
        if (!is_dir($localDir)) mkdir($localDir, 0750, true);
        move_uploaded_file($file['tmp_name'], $localDir . "{$docType}.{$ext}");
        $s3Key = "local/{$tid}/{$guest['property_uuid']}/{$guestId}/{$docType}.{$ext}";
    }

    // Guardar key en la columna correcta
    $colMap = ['id-front' => 'doc_id_front', 'id-back' => 'doc_id_back', 'selfie' => 'doc_selfie'];
    $col    = $colMap[$docType] ?? null;

    if ($col) {
        db()->prepare("UPDATE guests SET $col = ? WHERE guest_uuid = ?")
            ->execute([$s3Key, $guestId]);
    }

    json_ok([
        'key'      => $s3Key,
        'docType'  => $docType,
        'filename' => "{$docType}.{$ext}",
        'url'      => $uploaded ? s3_presigned_url($s3Key) : '',
    ]);
}

// ── DELETE ?action=delete&docType=X ──────────────────────────
if ($method === 'DELETE' && $action === 'delete') {
    $docType = $_GET['docType'] ?? '';
    $colMap  = ['id-front' => 'doc_id_front', 'id-back' => 'doc_id_back', 'selfie' => 'doc_selfie'];
    $col     = $colMap[$docType] ?? null;
    if (!$col) json_err('docType inválido');

    db()->prepare("UPDATE guests SET $col = '' WHERE guest_uuid = ?")
        ->execute([$guestId]);
    json_ok(['deleted' => true]);
}

json_err('Método no válido', 405);
