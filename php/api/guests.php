<?php
// api/guests.php — Gestión de huéspedes (registro público + backoffice)
require_once __DIR__ . '/config.php';
set_cors_headers();

$method   = $_SERVER['REQUEST_METHOD'];
$action   = $_GET['action'] ?? null;
$guestId  = $_GET['id']     ?? null;

// ═══════════════════════════════════════════════════════════════
// RUTA PÚBLICA — POST ?action=register (sin auth, lo llama el formulario)
// ═══════════════════════════════════════════════════════════════
if ($method === 'POST' && $action === 'register') {
    $tenantId  = trim(get('tenantId'));
    $propertyId= trim(get('propertyId'));
    if (!$tenantId || !$propertyId) json_err('tenantId y propertyId requeridos');

    // Verificar tenant activo
    $st = db()->prepare('SELECT status FROM tenants WHERE tenant_uuid = ?');
    $st->execute([$tenantId]);
    $t = $st->fetch();
    if (!$t || $t['status'] !== 'active') json_err('Arrendador no disponible', 404);

    // Verificar propiedad activa
    $st = db()->prepare('SELECT name, max_persons, city FROM properties WHERE property_uuid = ? AND tenant_uuid = ? AND active = 1');
    $st->execute([$propertyId, $tenantId]);
    $prop = $st->fetch();
    if (!$prop) json_err('Propiedad no disponible', 404);

    // Validar capacidad
    $adultos = (int)get('adultos', 1);
    $menores = (int)get('menores', 0);
    if ($adultos + $menores > (int)$prop['max_persons']) {
        json_err("Capacidad máxima de esta propiedad: {$prop['max_persons']} personas", 422);
    }

    // Generar UUID y folio
    $guestUuid = uuid4();
    $cityPrefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $prop['city']), 0, 3));
    $folio      = $cityPrefix . '-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

    $st = db()->prepare('INSERT INTO guests (
        guest_uuid, tenant_uuid, property_uuid, folio, reservation_code, property_name,
        nombre, apellido_p, apellido_m, fecha_nac, sexo, nacionalidad,
        email, telefono, telefono_alt, direccion, ciudad, estado_origen, cp, ocupacion,
        tipo_id, num_id, vigencia_id, curp,
        checkin, checkout, hora_llegada, motivo_visita,
        adultos, menores, mascotas,
        acomp_nombre, acomp_relacion, acomp_tel, acomp_id,
        vehiculo_marca, vehiculo_modelo, vehiculo_color, vehiculo_anio, vehiculo_placas, vehiculo_estado,
        emerg_nombre, emerg_parentesco, emerg_tel, emerg_ciudad,
        acepto_privacidad, acepto_veracidad, acepto_marketing, firma_electronica,
        verified
    ) VALUES (
        ?,?,?,?,?,?,
        ?,?,?,?,?,?,
        ?,?,?,?,?,?,?,?,
        ?,?,?,?,
        ?,?,?,?,
        ?,?,?,
        ?,?,?,?,
        ?,?,?,?,?,?,
        ?,?,?,?,
        ?,?,?,?,
        0
    )');

    $st->execute([
        $guestUuid, $tenantId, $propertyId, $folio,
        strtoupper(sanitize(get('reservationCode'))),
        $prop['name'],
        // Personales
        sanitize(get('nombre')), sanitize(get('apellidoP')), sanitize(get('apellidoM')),
        get('fechaNac') ?: null, sanitize(get('sexo')), sanitize(get('nacionalidad')),
        strtolower(trim(get('email'))), sanitize(get('telefono')), sanitize(get('telefonoAlt')),
        sanitize(get('direccion')), sanitize(get('ciudad')), sanitize(get('estado')),
        sanitize(get('cp')), sanitize(get('ocupacion')),
        // ID
        sanitize(get('tipoId')), sanitize(get('numId')),
        get('vigenciaId') ?: null, strtoupper(sanitize(get('curp'))),
        // Estancia
        get('checkin') ?: null, get('checkout') ?: null,
        sanitize(get('horaLlegada')), sanitize(get('motivoVisita')),
        $adultos, $menores, (int)get('mascotas', 0),
        // Acompañante
        sanitize(get('acompNombre')), sanitize(get('acompRelacion')),
        sanitize(get('acompTel')), sanitize(get('acompId')),
        // Vehículo
        sanitize(get('vehiculoMarca')), sanitize(get('vehiculoModelo')),
        sanitize(get('vehiculoColor')),
        get('vehiculoAnio') ? (int)get('vehiculoAnio') : null,
        strtoupper(sanitize(get('vehiculoPlacas'))), sanitize(get('vehiculoEstado')),
        // Emergencia
        sanitize(get('emergNombre')), sanitize(get('emergParentesco')),
        sanitize(get('emergTel')), sanitize(get('emergCiudad')),
        // Acuerdos
        (int)(bool)get('privacidad'), (int)(bool)get('veracidad'),
        (int)(bool)get('marketing'), sanitize(get('firma')),
    ]);

    json_ok(['guestId' => $guestUuid, 'folio' => $folio,
             'uploadToken' => upload_token($guestUuid),
             'message' => 'Registro completado exitosamente'], 201);
}

// ═══════════════════════════════════════════════════════════════
// RUTAS PRIVADAS (requieren auth)
// ═══════════════════════════════════════════════════════════════
$me  = require_auth();
$tid = $me['tenantId'];

// ── GET — listar huéspedes ────────────────────────────────────
if ($method === 'GET' && !$guestId) {
    $propFilter = $_GET['propertyId'] ?? '';
    $limit      = min((int)($_GET['limit'] ?? 200), 1000);
    $offset     = (int)($_GET['offset'] ?? 0);

    if ($propFilter) {
        $st = db()->prepare('SELECT * FROM guests WHERE tenant_uuid = ? AND property_uuid = ?
            ORDER BY created_at DESC LIMIT ? OFFSET ?');
        $st->execute([$tid, $propFilter, $limit, $offset]);
    } else {
        $st = db()->prepare('SELECT * FROM guests WHERE tenant_uuid = ?
            ORDER BY created_at DESC LIMIT ? OFFSET ?');
        $st->execute([$tid, $limit, $offset]);
    }
    json_ok(array_map('format_guest', $st->fetchAll()));
}

// ── GET ?id=X — detalle de un huésped ────────────────────────
if ($method === 'GET' && $guestId) {
    $st = db()->prepare('SELECT * FROM guests WHERE guest_uuid = ? AND tenant_uuid = ?');
    $st->execute([$guestId, $tid]);
    $row = $st->fetch();
    if (!$row) json_err('Huésped no encontrado', 404);
    json_ok(format_guest($row));
}

// ── PATCH ?id=X — actualizar (verificar, notas, etc.) ────────
if (($method === 'PATCH' || $method === 'PUT') && $guestId) {
    $st = db()->prepare('SELECT id FROM guests WHERE guest_uuid = ? AND tenant_uuid = ?');
    $st->execute([$guestId, $tid]);
    if (!$st->fetch()) json_err('Huésped no encontrado', 404);

    $allowed = ['verified','notes','doc_id_front','doc_id_back','doc_selfie','reservation_code'];
    $sets = []; $params = [];
    $body = body();
    foreach ($allowed as $col) {
        $key = lcfirst(str_replace('_', '', ucwords($col, '_')));
        if (array_key_exists($col, $body)) {
            $sets[] = "$col = ?"; $params[] = $body[$col];
        } elseif (array_key_exists($key, $body)) {
            $sets[] = "$col = ?"; $params[] = $body[$key];
        }
    }
    // También permitir 'verified' directo
    if (isset($body['verified'])) {
        if (!in_array('verified = ?', $sets)) {
            $sets[] = 'verified = ?'; $params[] = (int)(bool)$body['verified'];
        }
    }
    if (empty($sets)) json_err('Sin cambios');

    $params[] = $guestId;
    db()->prepare('UPDATE guests SET ' . implode(', ', $sets) . ' WHERE guest_uuid = ?')
        ->execute($params);

    $st = db()->prepare('SELECT * FROM guests WHERE guest_uuid = ?');
    $st->execute([$guestId]);
    json_ok(format_guest($st->fetch()));
}

// ── DELETE ?id=X ──────────────────────────────────────────────
if ($method === 'DELETE' && $guestId) {
    $st = db()->prepare('SELECT id FROM guests WHERE guest_uuid = ? AND tenant_uuid = ?');
    $st->execute([$guestId, $tid]);
    if (!$st->fetch()) json_err('Huésped no encontrado', 404);

    db()->prepare('DELETE FROM guests WHERE guest_uuid = ?')->execute([$guestId]);
    json_ok(['deleted' => true]);
}

json_err('Método o ruta no válida', 404);

// ── Helpers ───────────────────────────────────────────────────
function sanitize(mixed $v): string {
    return htmlspecialchars(trim((string)$v), ENT_QUOTES, 'UTF-8');
}

function format_guest(array $r): array {
    $docs = [];
    if ($r['doc_id_front']) $docs['id-front'] = ['key' => $r['doc_id_front'], 'url' => s3_presigned_url($r['doc_id_front'])];
    if ($r['doc_id_back'])  $docs['id-back']  = ['key' => $r['doc_id_back'],  'url' => s3_presigned_url($r['doc_id_back'])];
    if ($r['doc_selfie'])   $docs['selfie']   = ['key' => $r['doc_selfie'],   'url' => s3_presigned_url($r['doc_selfie'])];

    return [
        'guestId'        => $r['guest_uuid'],
        'tenantId'       => $r['tenant_uuid'],
        'propertyId'     => $r['property_uuid'],
        'folio'          => $r['folio'],
        'reservationCode'=> $r['reservation_code'] ?? '',
        'propertyName'   => $r['property_name'],
        'nombre'         => $r['nombre'],
        'apellidoP'      => $r['apellido_p'],
        'apellidoM'      => $r['apellido_m'],
        'fechaNac'       => $r['fecha_nac'],
        'sexo'           => $r['sexo'],
        'nacionalidad'   => $r['nacionalidad'],
        'email'          => $r['email'],
        'telefono'       => $r['telefono'],
        'telefonoAlt'    => $r['telefono_alt'],
        'direccion'      => $r['direccion'],
        'ciudad'         => $r['ciudad'],
        'estado'         => $r['estado_origen'],
        'cp'             => $r['cp'],
        'ocupacion'      => $r['ocupacion'],
        'tipoId'         => $r['tipo_id'],
        'numId'          => $r['num_id'],
        'vigenciaId'     => $r['vigencia_id'],
        'curp'           => $r['curp'],
        'checkin'        => $r['checkin'],
        'checkout'       => $r['checkout'],
        'horaLlegada'    => $r['hora_llegada'],
        'motivoVisita'   => $r['motivo_visita'],
        'adultos'        => (int)$r['adultos'],
        'menores'        => (int)$r['menores'],
        'mascotas'       => (int)$r['mascotas'],
        'acompNombre'    => $r['acomp_nombre'],
        'acompRelacion'  => $r['acomp_relacion'],
        'acompTel'       => $r['acomp_tel'],
        'vehiculoMarca'  => $r['vehiculo_marca'],
        'vehiculoModelo' => $r['vehiculo_modelo'],
        'vehiculoColor'  => $r['vehiculo_color'],
        'vehiculoAnio'   => $r['vehiculo_anio'],
        'vehiculoPlacas' => $r['vehiculo_placas'],
        'vehiculoEstado' => $r['vehiculo_estado'],
        'emergNombre'    => $r['emerg_nombre'],
        'emergParentesco'=> $r['emerg_parentesco'],
        'emergTel'       => $r['emerg_tel'],
        'emergCiudad'    => $r['emerg_ciudad'],
        'documents'      => $docs,
        'verified'       => (bool)$r['verified'],
        'notes'          => $r['notes'],
        // Lectura automática de la identificación (api/ocr.php); null si no se ha hecho
        'ineOcr'         => !empty($r['ine_ocr']) ? json_decode($r['ine_ocr'], true) : null,
        'ocrIaDisponible'=> defined('ANTHROPIC_API_KEY') && ANTHROPIC_API_KEY !== '',
        'createdAt'      => $r['created_at'],
        'updatedAt'      => $r['updated_at'],
    ];
}
