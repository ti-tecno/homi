<?php
// api/ocr.php — Lectura automática de la identificación (INE / pasaporte)
//
// Modo gratuito (el que se usa por defecto):
// POST ?action=client&guestId=X&token=Y  body {"datos": {...}}
//      registro.php lee la INE en el navegador del huésped con Tesseract.js
//      (OCR gratuito; zona MRZ del reverso / pasaporte y CURP del frente, con
//      dígitos verificadores) y manda aquí lo leído. Aquí solo se valida y guarda.
//
// Modo con IA (opcional, de pago; solo si ANTHROPIC_API_KEY tiene valor):
// POST ?action=public&guestId=X&token=Y  → registro.php, tras subir las fotos
// POST ?guestId=X                         → el arrendador la relanza desde el backoffice (JWT)
//      Envía las fotos a la API de Anthropic (Claude con visión).
//
// Las rutas públicas usan el token de subida (2 h) y corren una sola vez por huésped.
// En ambos modos se valida en servidor (formato y dígito verificador de la CURP,
// clave de elector, fechas, CURP vs. fecha de nacimiento y sexo, nombre escrito vs.
// leído) antes de guardar en `guests`. El resultado con alertas queda en `guests.ine_ocr`.
require_once __DIR__ . '/config.php';
set_cors_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_err('Método no permitido', 405);

$guestId = $_GET['guestId'] ?? $_GET['id'] ?? '';
$action  = $_GET['action'] ?? '';
$client  = $action === 'client';
$public  = $client || $action === 'public';
if (!$guestId) json_err('guestId requerido');

if (!$client && (!defined('ANTHROPIC_API_KEY') || ANTHROPIC_API_KEY === '')) {
    json_err('La relectura con IA no está activada (requiere API key de pago). Revisa la foto manualmente.', 503);
}

if ($public) {
    if (!verify_upload_token($guestId, $_GET['token'] ?? '')) json_err('Enlace inválido o expirado', 403);
    // Reservar la lectura de forma atómica: el enlace público solo puede gastar una llamada
    $st = db()->prepare('UPDATE guests SET ine_ocr_at = NOW() WHERE guest_uuid = ? AND ine_ocr_at IS NULL');
    $st->execute([$guestId]);
    if ($st->rowCount() === 0) json_ok(['status' => 'ya_leida']);
    $st = db()->prepare('SELECT * FROM guests WHERE guest_uuid = ?');
    $st->execute([$guestId]);
} else {
    $me = require_auth();
    $st = db()->prepare('SELECT * FROM guests WHERE guest_uuid = ? AND tenant_uuid = ?');
    $st->execute([$guestId, $me['tenantId']]);
}
$g = $st->fetch();
if (!$g) json_err('Huésped no encontrado', 404);

if ($client) {
    $result = client_result(get('datos', null), $g);
} else {
    // Que el huésped pueda cerrar la página sin cortar la lectura
    ignore_user_abort(true);
    @set_time_limit(120);
    $result = ocr_guest($g);
}
db()->prepare('UPDATE guests SET ine_ocr = ?, ine_ocr_at = NOW() WHERE guest_uuid = ?')
    ->execute([json_encode($result, JSON_UNESCAPED_UNICODE), $guestId]);

if ($result['estado'] !== 'ok') json_err($result['error'] ?? 'No se pudo leer la identificación', 502);

// Guardar en las columnas solo los datos que pasaron la validación
$set = [];
foreach (['curp' => 'curp', 'num_id' => 'numId', 'vigencia_id' => 'vigenciaId',
          'fecha_nac' => 'fechaNac', 'sexo' => 'sexo'] as $col => $key) {
    if (($result['aplicar'][$key] ?? '') !== '') $set[$col] = $result['aplicar'][$key];
}
if ($set) {
    $sql = 'UPDATE guests SET ' . implode(', ', array_map(fn($c) => "$c = ?", array_keys($set))) . ' WHERE guest_uuid = ?';
    db()->prepare($sql)->execute([...array_values($set), $guestId]);
}

// Al huésped no se le devuelven sus datos (no hace falta); al arrendador sí
json_ok($public ? ['status' => 'ok'] : $result);


// ═══════════════════════════════════════════════════════════════
// Funciones
// ═══════════════════════════════════════════════════════════════

function ocr_guest(array $g): array {
    $base = ['estado' => 'error', 'modelo' => ID_OCR_MODEL, 'leidoEn' => date('c'),
             'datos' => null, 'aplicar' => [], 'alertas' => []];

    $blocks = [];
    foreach (['doc_id_front' => 'frente', 'doc_id_back' => 'reverso'] as $col => $lado) {
        $img = load_document((string)($g[$col] ?? ''));
        if (!$img) continue;
        if ($img['mime'] === 'application/pdf') {
            $blocks[] = ['type' => 'document', 'source' => ['type' => 'base64',
                         'media_type' => 'application/pdf', 'data' => base64_encode($img['bytes'])]];
        } else {
            $blocks[] = ['type' => 'image', 'source' => ['type' => 'base64',
                         'media_type' => $img['mime'], 'data' => base64_encode($img['bytes'])]];
        }
        $blocks[] = ['type' => 'text', 'text' => "(Arriba: $lado de la identificación)"];
    }
    if (!$blocks) return $base + ['error' => 'No hay fotos legibles de la identificación (HEIC no es compatible)'];

    $blocks[] = ['type' => 'text', 'text' =>
        'Tipo de identificación que eligió el huésped: ' . ($g['tipo_id'] ?: 'INE') . ".\n" .
        'Extrae los datos tal como aparecen impresos.'];

    $resp = claude_extract($blocks);
    if (isset($resp['error'])) return $base + ['error' => $resp['error']];

    $d = $resp['datos'];
    $out = $base;
    $out['estado'] = 'ok';
    $out['datos']  = $d;
    [$out['aplicar'], $out['alertas']] = validate_extraction($d, $g);
    return $out;
}

// Datos leídos en el navegador del huésped: no son de fiar por sí solos, así que
// se limpian, se validan igual que los de la IA y el arrendador compara con la foto
function client_result($d, array $g): array {
    $out = ['estado' => 'error', 'modelo' => 'Tesseract.js (navegador del huésped)', 'leidoEn' => date('c'),
            'datos' => null, 'aplicar' => [], 'alertas' => []];
    if (!is_array($d)) return $out + ['error' => 'No se recibieron datos leídos'];

    $clean = [];
    foreach (['nombre', 'apellido_paterno', 'apellido_materno', 'curp', 'clave_elector', 'numero_documento',
              'fecha_nacimiento', 'nacionalidad', 'vigencia', 'observaciones'] as $k) {
        $clean[$k] = mb_substr(trim(preg_replace('/[^\p{L}\p{N} <\-]/u', '', (string)($d[$k] ?? ''))), 0, 80);
    }
    $clean['tipo_documento'] = in_array($d['tipo_documento'] ?? '', ['INE', 'Pasaporte'], true) ? $d['tipo_documento'] : 'Otro';
    $clean['sexo']    = in_array($d['sexo'] ?? '', ['H', 'M', 'X'], true) ? $d['sexo'] : '';
    $clean['legible'] = !empty($d['legible']);

    $out['estado'] = 'ok';
    $out['datos']  = $clean;
    // Aquí "legible" significa "se encontró algún dato con dígito verificador correcto";
    // si es false no es necesariamente culpa de la foto, así que no se usa la alerta genérica
    [$out['aplicar'], $out['alertas']] = validate_extraction(['legible' => true] + $clean, $g);
    if (!$clean['legible']) {
        $out['alertas'][] = 'La lectura automática no encontró datos verificables; revisa la foto manualmente.';
    }
    return $out;
}

// Dígito verificador de la CURP (posición 18), según el algoritmo de RENAPO
function curp_check_ok(string $curp): bool {
    $dict = '0123456789ABCDEFGHIJKLMN&OPQRSTUVWXYZ'; // '&' ocupa el lugar de la Ñ
    $curp = str_replace('Ñ', '&', $curp);
    if (strlen($curp) !== 18) return false;
    $sum = 0;
    for ($i = 0; $i < 17; $i++) {
        $v = strpos($dict, $curp[$i]);
        if ($v === false) return false;
        $sum += $v * (18 - $i);
    }
    return (string)((10 - $sum % 10) % 10) === $curp[17];
}

// Descarga la foto (S3 o fallback local) y la deja en un formato que acepte la API
function load_document(string $key): ?array {
    if ($key === '') return null;
    if (str_starts_with($key, 'local/')) {
        $path  = UPLOAD_DIR . substr($key, 6);
        $bytes = is_file($path) ? file_get_contents($path) : false;
    } else {
        $ch = curl_init(s3_presigned_url($key));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30]);
        $bytes = curl_exec($ch);
        if (curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) $bytes = false;
        curl_close($ch);
    }
    if (!$bytes) return null;

    $mime = class_exists('finfo') ? ((new finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: '') : '';
    if ($mime === 'image/jpg') $mime = 'image/jpeg';
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'], true)) return null;

    // La API acepta hasta ~5 MB por imagen; registro.php ya reduce, pero por si acaso
    if ($mime !== 'application/pdf' && strlen($bytes) > 3500000 && function_exists('imagecreatefromstring')) {
        $im = @imagecreatefromstring($bytes);
        if ($im) {
            $w = imagesx($im); $h = imagesy($im);
            $s = min(1, 2000 / max($w, $h));
            $dst = imagescale($im, max(1, (int)($w * $s)), max(1, (int)($h * $s)));
            ob_start(); imagejpeg($dst ?: $im, null, 85); $bytes = ob_get_clean();
            $mime = 'image/jpeg';
        }
    }
    return strlen($bytes) <= 3700000 ? ['mime' => $mime, 'bytes' => $bytes] : null;
}

// Llamada directa a la Messages API (sin SDK: no hay Composer en el hosting)
function claude_extract(array $content): array {
    $str = ['type' => 'string'];
    $schema = [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['tipo_documento', 'legible', 'nombre', 'apellido_paterno', 'apellido_materno',
                       'curp', 'clave_elector', 'numero_documento', 'fecha_nacimiento', 'sexo',
                       'nacionalidad', 'vigencia', 'observaciones'],
        'properties' => [
            'tipo_documento'   => ['type' => 'string', 'enum' => ['INE', 'Pasaporte', 'Otro', 'No es identificación']],
            'legible'          => ['type' => 'boolean'],
            'nombre'           => $str,
            'apellido_paterno' => $str,
            'apellido_materno' => $str,
            'curp'             => $str,
            'clave_elector'    => $str,
            'numero_documento' => $str,
            'fecha_nacimiento' => $str,
            'sexo'             => ['type' => 'string', 'enum' => ['H', 'M', 'X', '']],
            'nacionalidad'     => $str,
            'vigencia'         => $str,
            'observaciones'    => $str,
        ],
    ];

    $system = "Lees fotos de identificaciones oficiales (credencial INE de México o pasaportes) "
        . "para el registro de huéspedes de un alojamiento, y devuelves sus datos en JSON.\n"
        . "- Copia los datos exactamente como están impresos, en mayúsculas y sin acentos añadidos. "
        . "Si un dato no aparece o no se lee con claridad, deja cadena vacía: nunca lo deduzcas ni lo inventes.\n"
        . "- fecha_nacimiento en formato AAAA-MM-DD.\n"
        . "- vigencia: en la INE es el año final que aparece junto a VIGENCIA (p. ej. \"2033\"); "
        . "en pasaporte es la fecha de expiración en AAAA-MM-DD.\n"
        . "- clave_elector: solo INE, 18 caracteres. numero_documento: en pasaporte, el número de pasaporte; "
        . "en INE, el número que sigue a IDMEX en la zona de lectura del reverso (si existe).\n"
        . "- sexo: H, M o X según el documento (en pasaportes F equivale a M y M equivale a H).\n"
        . "- legible = false si la foto está borrosa, cortada o con reflejos que impiden leer los datos principales.\n"
        . "- En observaciones anota brevemente señales que el arrendador deba revisar "
        . "(credencial vencida, foto de una pantalla o fotocopia, frente y reverso de personas distintas, alteraciones visibles). "
        . "Déjalo vacío si todo está en orden.";

    $model = ID_OCR_MODEL;
    $body = [
        'model'         => $model,
        'max_tokens'    => 8000,
        'system'        => $system,
        'output_config' => ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => $schema]],
        'messages'      => [['role' => 'user', 'content' => $content]],
    ];
    $headers = [
        'Content-Type: application/json',
        'x-api-key: ' . ANTHROPIC_API_KEY,
        'anthropic-version: 2026-10-21',
    ];
    // Si el modelo rechaza la solicitud por sus filtros de seguridad, la API reintenta
    // con otro modelo en la misma llamada (no disponible para Haiku)
    if (preg_match('/^claude-(opus-5|fable-5|sonnet-5-5)/', $model)) {
        $body['fallbacks'] = 'default';
        $headers[] = 'anthropic-beta: server-side-fallback-2026-07-01';
    }

    $ch = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_POSTFIELDS     => json_encode($body),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 90,
    ]);
    $raw  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $cerr = curl_error($ch);
    curl_close($ch);

    if ($raw === false) return ['error' => 'Sin conexión con el servicio de lectura: ' . $cerr];
    $res = json_decode($raw, true);
    if ($code !== 200) {
        error_log("ocr.php: Anthropic HTTP $code " . substr($raw, 0, 500));
        return ['error' => 'El servicio de lectura respondió con error ' . $code
                           . (isset($res['error']['message']) ? ': ' . $res['error']['message'] : '')];
    }
    if (($res['stop_reason'] ?? '') === 'refusal') return ['error' => 'El servicio de lectura rechazó la imagen'];
    if (($res['stop_reason'] ?? '') === 'max_tokens') return ['error' => 'La lectura quedó incompleta'];

    foreach ($res['content'] ?? [] as $block) {
        if (($block['type'] ?? '') === 'text') {
            $datos = json_decode($block['text'], true);
            if (is_array($datos)) return ['datos' => $datos];
        }
    }
    return ['error' => 'Respuesta del servicio de lectura no válida'];
}

// Valida lo leído; devuelve [datos a guardar en columnas, alertas para el arrendador]
function validate_extraction(array $d, array $g): array {
    $aplicar = [];
    $alertas = [];
    $up = fn($s) => strtoupper(trim((string)$s));

    if (($d['tipo_documento'] ?? '') === 'No es identificación') {
        return [[], ['La imagen subida no parece una identificación oficial.']];
    }
    if (empty($d['legible'])) $alertas[] = 'La foto no se lee bien; pide al huésped una foto más clara.';

    // Fecha de nacimiento
    $fnac = valid_date($d['fecha_nacimiento'] ?? '');
    if ($fnac) {
        $aplicar['fechaNac'] = $fnac;
        $edad = (new DateTime($fnac))->diff(new DateTime('today'))->y;
        if ($edad < 18) $alertas[] = "Según la identificación tiene $edad años (menor de edad).";
    }

    // Sexo (mismos valores que usaba el formulario)
    $sexoMap = ['H' => 'Masculino', 'M' => 'Femenino', 'X' => 'No binario'];
    $sx = $up($d['sexo'] ?? '');
    if (isset($sexoMap[$sx])) $aplicar['sexo'] = $sexoMap[$sx];

    // CURP: formato y coherencia con fecha de nacimiento y sexo
    $curp = preg_replace('/\s+/', '', $up($d['curp'] ?? ''));
    if ($curp !== '') {
        if (preg_match('/^[A-Z]{4}(\d{2})(\d{2})(\d{2})([HMX])[A-Z]{5}[A-Z0-9]\d$/', $curp, $m)) {
            $aplicar['curp'] = $curp;
            if (!curp_check_ok($curp)) $alertas[] = "El dígito verificador de la CURP no cuadra ($curp); puede estar mal leída.";
            if ($fnac && substr($fnac, 2, 2) . substr($fnac, 5, 2) . substr($fnac, 8, 2) !== $m[1] . $m[2] . $m[3]) {
                $alertas[] = 'La CURP no coincide con la fecha de nacimiento leída.';
            }
            if ($sx !== '' && $sx !== $m[4]) $alertas[] = 'La CURP no coincide con el sexo leído.';
        } else {
            $alertas[] = "CURP leída con formato inválido ($curp); revísala en la foto.";
        }
    }

    // Número de identificación: clave de elector en INE, número de pasaporte en pasaporte
    $tipo = $d['tipo_documento'] ?? '';
    if ($tipo === 'INE') {
        $clave = preg_replace('/\s+/', '', $up($d['clave_elector'] ?? ''));
        if (preg_match('/^[A-Z]{6}\d{8}[HMX]\d{3}$/', $clave)) $aplicar['numId'] = $clave;
        elseif ($clave !== '') $alertas[] = "Clave de elector con formato inválido ($clave).";
    } elseif ($tipo === 'Pasaporte') {
        $num = preg_replace('/[^A-Z0-9]/', '', $up($d['numero_documento'] ?? ''));
        if (strlen($num) >= 6 && strlen($num) <= 20) $aplicar['numId'] = $num;
    }
    if (str_starts_with((string)$g['tipo_id'], 'Pasaporte') && $tipo === 'INE') {
        $alertas[] = 'El huésped eligió pasaporte pero subió una INE.';
    } elseif (($g['tipo_id'] === 'INE' || $g['tipo_id'] === '') && $tipo === 'Pasaporte') {
        $alertas[] = 'El huésped eligió INE pero subió un pasaporte.';
    }

    // Vigencia: año (INE) → 31-dic de ese año; fecha completa (pasaporte)
    $vig = trim((string)($d['vigencia'] ?? ''));
    $vigDate = preg_match('/^(\d{4})$/', $vig, $m) ? "{$m[1]}-12-31" : valid_date($vig);
    if ($vigDate) {
        $aplicar['vigenciaId'] = $vigDate;
        if ($vigDate < date('Y-m-d')) $alertas[] = 'La identificación está vencida (vigencia ' . $vig . ').';
    }

    // Nombre escrito en el formulario vs. el de la identificación
    $escrito = norm_name("{$g['nombre']} {$g['apellido_p']} {$g['apellido_m']}");
    $leido   = norm_name(($d['nombre'] ?? '') . ' ' . ($d['apellido_paterno'] ?? '') . ' ' . ($d['apellido_materno'] ?? ''));
    if ($leido !== '' && $escrito !== '') {
        $a = explode(' ', $escrito); $b = explode(' ', $leido);
        $comunes = count(array_intersect($a, $b));
        if ($comunes < min(2, count($a))) {
            $alertas[] = 'El nombre escrito ("' . trim("{$g['nombre']} {$g['apellido_p']} {$g['apellido_m']}")
                       . '") no coincide con el de la identificación ("' . trim($leido) . '").';
        }
    }

    if (trim((string)($d['observaciones'] ?? '')) !== '') $alertas[] = 'Observación: ' . trim($d['observaciones']);
    return [$aplicar, $alertas];
}

function valid_date(string $s): ?string {
    $s = trim($s);
    $dt = DateTime::createFromFormat('!Y-m-d', $s);
    return ($dt && $dt->format('Y-m-d') === $s) ? $s : null;
}

function norm_name(string $s): string {
    $s = strtoupper(strtr($s, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n',
                               'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ü'=>'U','Ñ'=>'N']));
    return trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Z ]/', ' ', $s)));
}
