<?php
// api/taxes.php — Impuestos de la cuenta (vista "Impuestos" de backoffice.php).
//   GET    ?year=2026                 → resumen del año (meses, facturas, declaraciones, anuncios)
//   POST   ?action=import-airbnb      → { csv }   reporte de transacciones de Airbnb
//   POST   ?action=import-cfdi        → { xmls:[{name,xml}] } o { rows:[…] } (exportado de tn-sat)
//   PATCH  ?action=invoice&id=N       → { creditable, propertyId, period }
//   PUT    ?action=listing            → { name, propertyId, payee }
//   PUT    ?action=settings           → { isrRate }
//   POST   ?action=return             → alta de declaración presentada
//   PATCH  ?action=return&id=UUID     → cambios (p. ej. marcar pagada)
//   DELETE ?action=return&id=UUID
// Requiere las tablas de migrate_taxes.sql. La lógica vive en taxes_lib.php.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/taxes_lib.php';
set_cors_headers();

$method = $_SERVER['REQUEST_METHOD'];
$me     = require_auth();
$tid    = $me['tenantId'];
// Datos fiscales: solo los dueños de la cuenta (los miembros usan el resto del panel)
if (($me['userRole'] ?? 'owner') !== 'owner') json_err('Solo los dueños de la cuenta pueden ver los impuestos', 403);
$action = $_GET['action'] ?? '';
$pdo    = db();

// Una propiedad mandada por el cliente debe ser de la cuenta ('' o null = sin propiedad)
function tax_own_property(PDO $pdo, string $tid, mixed $propId): ?string {
    if ($propId === null || $propId === '') return null;
    $st = $pdo->prepare('SELECT 1 FROM properties WHERE property_uuid = ? AND tenant_uuid = ?');
    $st->execute([$propId, $tid]);
    if (!$st->fetch()) json_err('Propiedad no encontrada', 404);
    return (string)$propId;
}
function tax_date_or_null(mixed $v): ?string {
    return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
}

try {
    // ── Resumen del año ───────────────────────────────────────
    if ($method === 'GET') {
        $year = (int)($_GET['year'] ?? date('Y'));
        if ($year < 2020 || $year > (int)date('Y') + 1) $year = (int)date('Y');
        json_ok(tax_year($pdo, $tid, $year));
    }

    // ── Cargar el reporte de Airbnb ───────────────────────────
    if ($method === 'POST' && $action === 'import-airbnb') {
        $csv = (string)get('csv');
        if (trim($csv) === '') json_err('Falta el archivo CSV');
        try { json_ok(tax_import_airbnb($pdo, $tid, $csv)); }
        catch (InvalidArgumentException $e) { json_err($e->getMessage()); }
    }

    // ── Cargar facturas de gastos ─────────────────────────────
    if ($method === 'POST' && $action === 'import-cfdi') {
        $rows = []; $errors = []; $source = 'xml';
        if (is_array(get('rows', null))) {
            $rows = get('rows'); $source = 'tn-sat';
        } else {
            foreach ((array)get('xmls', []) as $f) {
                try { $rows[] = tax_parse_cfdi_xml((string)($f['xml'] ?? '')); }
                catch (InvalidArgumentException $e) { $errors[] = ($f['name'] ?? 'archivo') . ': ' . $e->getMessage(); }
            }
        }
        if (!$rows && !$errors) json_err('No se recibió ninguna factura');
        $res = tax_import_invoices($pdo, $tid, $rows, $source);
        $res['errors'] = array_merge($errors, $res['errors']);
        json_ok($res);
    }

    // ── Factura: acreditable, propiedad o mes en que se acredita ──
    if ($method === 'PATCH' && $action === 'invoice') {
        $body = body(); $sets = []; $params = [];
        if (array_key_exists('creditable', $body)) { $sets[] = 'creditable = ?';    $params[] = (int)(bool)$body['creditable']; }
        if (array_key_exists('propertyId', $body)) { $sets[] = 'property_uuid = ?'; $params[] = tax_own_property($pdo, $tid, $body['propertyId']); }
        if (isset($body['period'])) {
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)$body['period'])) json_err('Mes no válido');
            $sets[] = 'period = ?'; $params[] = $body['period'];
        }
        if (!$sets) json_err('Sin cambios');
        array_push($params, (int)($_GET['id'] ?? 0), $tid);
        $st = $pdo->prepare('UPDATE tax_invoices SET ' . implode(', ', $sets) . ' WHERE id = ? AND tenant_uuid = ?');
        $st->execute($params);
        json_ok(['updated' => true]);
    }

    // ── Anuncio: propiedad de Homi y a quién se le entrega ────
    if ($method === 'PUT' && $action === 'listing') {
        $name = trim((string)get('name'));
        if ($name === '') json_err('Falta el anuncio');
        $st = $pdo->prepare('UPDATE tax_listings SET property_uuid = ?, payee = ? WHERE tenant_uuid = ? AND listing_name = ?');
        $st->execute([tax_own_property($pdo, $tid, get('propertyId', null)), mb_substr(trim((string)get('payee')), 0, 120), $tid, $name]);
        json_ok(['updated' => true]);
    }

    // ── Ajustes ───────────────────────────────────────────────
    if ($method === 'PUT' && $action === 'settings') {
        $rate = (float)get('isrRate', 30);
        if ($rate < 0 || $rate > 35) json_err('La tasa de ISR debe estar entre 0 y 35');
        $pdo->prepare('INSERT INTO tax_settings (tenant_uuid, isr_rate) VALUES (?, ?) ON DUPLICATE KEY UPDATE isr_rate = VALUES(isr_rate)')
            ->execute([$tid, $rate]);
        json_ok(['updated' => true]);
    }

    // ── Declaraciones presentadas ─────────────────────────────
    if ($action === 'return') {
        $id  = (string)($_GET['id'] ?? '');
        $map = [   // llave JSON => [columna, tipo]
            'period' => ['period', 'period'], 'regime' => ['regime', 'text'], 'kind' => ['kind', 'text'],
            'filedOn' => ['filed_on', 'date'], 'operationNumber' => ['operation_number', 'text'],
            'income' => ['income', 'num'], 'isr' => ['isr', 'num'], 'iva' => ['iva', 'num'],
            'surcharges' => ['surcharges', 'num'], 'total' => ['total', 'num'],
            'validUntil' => ['valid_until', 'date'], 'paid' => ['paid', 'bool'], 'paidOn' => ['paid_on', 'date'], 'notes' => ['notes', 'text'],
        ];
        $cols = [];
        foreach (body() as $k => $v) {
            if (!isset($map[$k])) continue;
            [$col, $type] = $map[$k];
            if ($type === 'period' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)$v)) json_err('Mes no válido');
            $cols[$col] = match ($type) {
                'num'  => round((float)$v, 2),
                'bool' => (int)(bool)$v,
                'date' => tax_date_or_null($v),
                default => mb_substr(trim((string)$v), 0, $col === 'notes' ? 2000 : 60),
            };
        }
        if ($method === 'POST') {
            if (empty($cols['period'])) json_err('Falta el mes de la declaración');
            $cols = ['return_uuid' => uuid4(), 'tenant_uuid' => $tid] + $cols;
            $pdo->prepare('INSERT INTO tax_returns (' . implode(', ', array_keys($cols)) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')
                ->execute(array_values($cols));
            json_ok(['returnId' => $cols['return_uuid']], 201);
        }
        if ($method === 'PATCH' && $id) {
            if (!$cols) json_err('Sin cambios');
            $st = $pdo->prepare('UPDATE tax_returns SET ' . implode(', ', array_map(fn($c) => "$c = ?", array_keys($cols))) . ' WHERE return_uuid = ? AND tenant_uuid = ?');
            $st->execute([...array_values($cols), $id, $tid]);
            json_ok(['updated' => true]);
        }
        if ($method === 'DELETE' && $id) {
            $pdo->prepare('DELETE FROM tax_returns WHERE return_uuid = ? AND tenant_uuid = ?')->execute([$id, $tid]);
            json_ok(['deleted' => true]);
        }
    }
} catch (PDOException $e) {
    // 42S02: falta correr migrate_taxes.sql
    if ($e->getCode() === '42S02') json_err('Falta instalar el módulo de impuestos (migrate_taxes.sql)', 503);
    error_log('taxes.php: ' . $e->getMessage());
    json_err('Error de base de datos', 500);
}

json_err('Ruta no válida', 404);
