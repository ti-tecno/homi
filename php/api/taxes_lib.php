<?php
// api/taxes_lib.php — Lógica del módulo de Impuestos (la usa api/taxes.php).
// Importa el reporte de transacciones de Airbnb y los CFDI de gastos, y arma el resumen
// mensual con el que se llena la declaración de plataformas tecnológicas del SAT.
// Solo define funciones: no imprime nada ni lee la petición.

// "Tipo" del reporte de Airbnb (en español) → clase interna. Lo que no esté aquí
// (comisión de cancelación, cobro de resolución…) entra como 'adjustment'.
const TAX_AIRBNB_KINDS = [
    'Reservación'                                        => 'reservation',
    'Impuestos liquidados como anfitrión'                => 'iva_collected',
    'Retención del IVA en México'                        => 'iva_withheld',
    'Retención del impuesto sobre la renta para México'  => 'isr_withheld',
    'Payout'                                             => 'payout',
];

function tax_num(?string $s): float {
    return $s === null || trim($s) === '' ? 0.0 : (float)str_replace([',', '$', ' '], '', $s);
}

// Fecha del reporte (MM/DD/AAAA) → AAAA-MM-DD, o null
function tax_us_date(?string $s): ?string {
    $d = DateTime::createFromFormat('!m/d/Y', trim((string)$s));
    return $d ? $d->format('Y-m-d') : null;
}

// Lee el CSV de transacciones de Airbnb. Devuelve los renglones normalizados o lanza
// InvalidArgumentException con un mensaje para el usuario.
function tax_parse_airbnb_csv(string $csv): array {
    $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
    $fh  = fopen('php://temp', 'r+');
    fwrite($fh, $csv);
    rewind($fh);
    $head = fgetcsv($fh, 0, ',', '"', '');
    $ix   = $head ? array_flip(array_map('trim', $head)) : [];
    foreach (['Fecha', 'Tipo', 'Monto', 'Ingresos brutos', 'Código de confirmación', 'Espacio'] as $col) {
        if (!isset($ix[$col])) {
            fclose($fh);
            throw new InvalidArgumentException('El archivo no es el reporte de transacciones de Airbnb en español (falta la columna "' . $col . '")');
        }
    }
    $cell = fn(array $r, string $col) => isset($ix[$col]) ? trim((string)($r[$ix[$col]] ?? '')) : '';

    $rows = $seen = [];
    while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
        if (count($r) < 5) continue;
        $date = tax_us_date($cell($r, 'Fecha'));
        $type = $cell($r, 'Tipo');
        if (!$date || $type === '') continue;
        $kind   = TAX_AIRBNB_KINDS[$type] ?? 'adjustment';
        $amount = $kind === 'payout' ? tax_num($cell($r, 'Ingresos recibidos')) : tax_num($cell($r, 'Monto'));
        $row = [
            'date'    => $date,
            'kind'    => $kind,
            'type'    => $type,
            'code'    => strtoupper($cell($r, 'Código de confirmación')),
            'listing' => $cell($r, 'Espacio'),
            'start'   => tax_us_date($cell($r, 'Fecha de inicio')),
            'end'     => tax_us_date($cell($r, 'Fecha de finalización')),
            'nights'  => (int)$cell($r, 'Noches'),
            'amount'  => $amount,
            'gross'   => tax_num($cell($r, 'Ingresos brutos')),
            'fee'     => tax_num($cell($r, 'Tarifa de servicio')),
        ];
        // Huella del renglón. No incluye el estado de la reservación (cambia con el tiempo).
        // Si dos renglones son idénticos, se distinguen por su número de aparición.
        $base = implode('|', [$date, $type, $row['code'], $cell($r, 'Código de referencia'),
            number_format($amount, 2, '.', ''), number_format($row['gross'], 2, '.', ''), number_format($row['fee'], 2, '.', '')]);
        $seen[$base] = ($seen[$base] ?? 0) + 1;
        $row['hash'] = sha1($base . '#' . $seen[$base]);
        $rows[] = $row;
    }
    fclose($fh);
    if (!$rows) throw new InvalidArgumentException('El archivo no trae transacciones');
    return $rows;
}

// Guarda el reporte de Airbnb. Se puede cargar varias veces: lo ya guardado se omite.
function tax_import_airbnb(PDO $pdo, string $tid, string $csv): array {
    $rows = tax_parse_airbnb_csv($csv);

    // Anuncio por código de reservación: algunos renglones (cancelaciones) no lo traen
    $byCode = [];
    $st = $pdo->prepare("SELECT confirmation_code, MAX(listing_name) AS l FROM tax_transactions
        WHERE tenant_uuid = ? AND confirmation_code <> '' AND listing_name <> '' GROUP BY confirmation_code");
    $st->execute([$tid]);
    foreach ($st->fetchAll() as $r) $byCode[$r['confirmation_code']] = $r['l'];
    foreach ($rows as $r) if ($r['code'] !== '' && $r['listing'] !== '') $byCode[$r['code']] = $r['listing'];

    $ins = $pdo->prepare('INSERT IGNORE INTO tax_transactions
        (tenant_uuid, row_hash, source, tx_date, period, kind, raw_type, confirmation_code, listing_name,
         start_date, end_date, nights, amount, gross, service_fee)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $insListing = $pdo->prepare('INSERT IGNORE INTO tax_listings (tenant_uuid, listing_name) VALUES (?, ?)');

    $inserted = 0; $listings = []; $dates = [];
    $pdo->beginTransaction();
    try {
        foreach ($rows as $r) {
            $listing = $r['listing'] !== '' ? $r['listing'] : ($byCode[$r['code']] ?? '');
            $ins->execute([$tid, $r['hash'], 'airbnb', $r['date'], substr($r['date'], 0, 7), $r['kind'], mb_substr($r['type'], 0, 80),
                $r['code'], mb_substr($listing, 0, 190), $r['start'], $r['end'], $r['nights'], $r['amount'], $r['gross'], $r['fee']]);
            $inserted += $ins->rowCount();
            $dates[] = $r['date'];
            if ($listing !== '') $listings[$listing] = true;
        }
        foreach (array_keys($listings) as $l) $insListing->execute([$tid, mb_substr($l, 0, 190)]);
        // Renglones viejos sin anuncio cuyo código ya se conoce
        $fix = $pdo->prepare("UPDATE tax_transactions SET listing_name = ? WHERE tenant_uuid = ? AND confirmation_code = ? AND listing_name = ''");
        foreach ($byCode as $code => $l) $fix->execute([mb_substr($l, 0, 190), $tid, $code]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['rows' => count($rows), 'inserted' => $inserted, 'skipped' => count($rows) - $inserted,
            'from' => min($dates), 'to' => max($dates), 'listings' => array_keys($listings)];
}

// Lee un CFDI (XML 3.3 o 4.0). Devuelve el renglón de factura o lanza InvalidArgumentException.
function tax_parse_cfdi_xml(string $xml): array {
    $dom = new DOMDocument();
    if (!@$dom->loadXML($xml, LIBXML_NONET)) throw new InvalidArgumentException('no es un XML válido');
    $root = $dom->documentElement;
    if (!$root || $root->localName !== 'Comprobante') throw new InvalidArgumentException('no es un CFDI');
    $child = function (DOMElement $el, string $name): ?DOMElement {
        foreach ($el->childNodes as $n) if ($n instanceof DOMElement && $n->localName === $name) return $n;
        return null;
    };
    $emisor   = $child($root, 'Emisor');
    $receptor = $child($root, 'Receptor');
    $uuid = '';
    foreach ($dom->getElementsByTagNameNS('*', 'TimbreFiscalDigital') as $t) $uuid = strtoupper($t->getAttribute('UUID'));
    if (!preg_match('/^[0-9A-F]{8}(-[0-9A-F]{4}){3}-[0-9A-F]{12}$/', $uuid)) throw new InvalidArgumentException('el CFDI no está timbrado (sin UUID)');

    // IVA trasladado: solo el nodo Impuestos del comprobante (no los de cada concepto)
    $iva = 0.0;
    if ($imp = $child($root, 'Impuestos')) {
        if ($tras = $child($imp, 'Traslados')) {
            foreach ($tras->childNodes as $t) {
                if ($t instanceof DOMElement && $t->getAttribute('Impuesto') === '002') $iva += (float)$t->getAttribute('Importe');
            }
        }
    }
    $concepts = [];
    if ($cs = $child($root, 'Conceptos')) {
        foreach ($cs->childNodes as $c) if ($c instanceof DOMElement) $concepts[] = trim($c->getAttribute('Descripcion'));
    }
    return [
        'uuid'           => $uuid,
        'type'           => $root->getAttribute('TipoDeComprobante'),
        'date'           => substr($root->getAttribute('Fecha'), 0, 10),
        'issuerRfc'      => $emisor ? $emisor->getAttribute('Rfc') : '',
        'issuerName'     => $emisor ? $emisor->getAttribute('Nombre') : '',
        'receiverRegime' => $receptor ? $receptor->getAttribute('RegimenFiscalReceptor') : '',
        'cfdiUse'        => $receptor ? $receptor->getAttribute('UsoCFDI') : '',
        'payForm'        => $root->getAttribute('FormaPago'),
        'payMethod'      => $root->getAttribute('MetodoPago'),
        'subtotal'       => (float)$root->getAttribute('SubTotal'),
        'iva'            => $iva,
        'total'          => (float)$root->getAttribute('Total'),
        'concept'        => implode(' / ', array_filter($concepts)),
    ];
}

// Guarda facturas de gastos. $rows son renglones como los de tax_parse_cfdi_xml.
// Solo entran comprobantes de ingreso (tipo I). Una factura nueva se marca acreditable
// cuando viene al régimen de plataformas (625) y trae IVA; el usuario puede cambiarlo.
function tax_import_invoices(PDO $pdo, string $tid, array $rows, string $source): array {
    $ins = $pdo->prepare('INSERT IGNORE INTO tax_invoices
        (tenant_uuid, cfdi_uuid, issue_date, period, issuer_rfc, issuer_name, receiver_regime, cfdi_use,
         pay_form, pay_method, subtotal, iva, total, concept, creditable, source)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $inserted = $skipped = 0; $errors = [];
    foreach ($rows as $i => $r) {
        $uuid = strtoupper(trim((string)($r['uuid'] ?? '')));
        $date = substr((string)($r['date'] ?? ''), 0, 10);
        if (!preg_match('/^[0-9A-F-]{36}$/', $uuid) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $errors[] = 'Renglón ' . ($i + 1) . ': falta el UUID o la fecha'; continue;
        }
        if (($r['type'] ?? 'I') !== 'I') { $errors[] = $uuid . ': no es una factura de ingreso (tipo ' . $r['type'] . '), se omitió'; continue; }
        $regime = substr((string)($r['receiverRegime'] ?? ''), 0, 5);
        $iva    = round((float)($r['iva'] ?? 0), 2);
        $ins->execute([$tid, $uuid, $date, substr($date, 0, 7),
            mb_substr((string)($r['issuerRfc'] ?? ''), 0, 13), mb_substr((string)($r['issuerName'] ?? ''), 0, 190),
            $regime, substr((string)($r['cfdiUse'] ?? ''), 0, 5), substr((string)($r['payForm'] ?? ''), 0, 4), substr((string)($r['payMethod'] ?? ''), 0, 4),
            round((float)($r['subtotal'] ?? 0), 2), $iva, round((float)($r['total'] ?? 0), 2),
            mb_substr((string)($r['concept'] ?? ''), 0, 255),
            isset($r['creditable']) ? (int)(bool)$r['creditable'] : (int)($regime === '625' && $iva > 0),
            $source]);
        $ins->rowCount() ? $inserted++ : $skipped++;
    }
    return ['inserted' => $inserted, 'skipped' => $skipped, 'errors' => $errors];
}

// Todo lo del año para la vista: meses (totales y por anuncio), facturas, declaraciones,
// anuncios, propiedades y ajustes.
function tax_year(PDO $pdo, string $tid, int $year): array {
    $like = $year . '-%';

    $st = $pdo->prepare('SELECT period, listing_name, kind, SUM(amount) AS a, SUM(gross) AS g, SUM(service_fee) AS f
        FROM tax_transactions WHERE tenant_uuid = ? AND period LIKE ? GROUP BY period, listing_name, kind');
    $st->execute([$tid, $like]);
    $zero = ['income' => 0.0, 'ivaCollected' => 0.0, 'ivaWithheld' => 0.0, 'isrWithheld' => 0.0, 'fee' => 0.0, 'other' => 0.0, 'payouts' => 0.0];
    $cells = [];   // [periodo][anuncio] => montos
    foreach ($st->fetchAll() as $r) {
        $c = &$cells[$r['period']][$r['listing_name']];
        $c ??= $zero;
        switch ($r['kind']) {
            case 'reservation':   $c['income'] += (float)$r['g']; $c['fee'] += (float)$r['f']; break;
            case 'iva_collected': $c['ivaCollected'] += (float)$r['a']; break;
            case 'iva_withheld':  $c['ivaWithheld']  -= (float)$r['a']; break;
            case 'isr_withheld':  $c['isrWithheld']  -= (float)$r['a']; break;
            case 'adjustment':    $c['other']   += (float)$r['a']; break;
            case 'payout':        $c['payouts'] += (float)$r['a']; break;
        }
        unset($c);
    }

    $st = $pdo->prepare('SELECT * FROM tax_invoices WHERE tenant_uuid = ? AND period LIKE ? ORDER BY issue_date ASC, id ASC');
    $st->execute([$tid, $like]);
    $invoices = array_map(fn($r) => [
        'id' => (int)$r['id'], 'uuid' => $r['cfdi_uuid'], 'date' => $r['issue_date'], 'period' => $r['period'],
        'issuerRfc' => $r['issuer_rfc'], 'issuerName' => $r['issuer_name'], 'receiverRegime' => $r['receiver_regime'],
        'cfdiUse' => $r['cfdi_use'], 'payForm' => $r['pay_form'], 'payMethod' => $r['pay_method'],
        'subtotal' => (float)$r['subtotal'], 'iva' => (float)$r['iva'], 'total' => (float)$r['total'],
        'concept' => $r['concept'], 'propertyId' => $r['property_uuid'], 'creditable' => (bool)$r['creditable'],
    ], $st->fetchAll());

    $lastMonth = $year < (int)date('Y') ? 12 : (int)date('n');
    $months = [];
    for ($m = 1; $m <= $lastMonth; $m++) {
        $p = sprintf('%04d-%02d', $year, $m);
        $tot = $zero; $byListing = [];
        foreach ($cells[$p] ?? [] as $listing => $c) {
            foreach ($c as $k => $v) $tot[$k] += $v;
            if ($listing === '') continue;   // los payouts no traen anuncio
            $c = array_map(fn($v) => round($v, 2), $c);
            unset($c['payouts']);
            $c['listing']   = $listing;
            $c['deposited'] = round($c['income'] + $c['ivaCollected'] - $c['fee'] - $c['ivaWithheld'] - $c['isrWithheld'] + $c['other'], 2);
            $byListing[] = $c;
        }
        $tot = array_map(fn($v) => round($v, 2), $tot);
        $tot['period']     = $p;
        $tot['deposited']  = round($tot['income'] + $tot['ivaCollected'] - $tot['fee'] - $tot['ivaWithheld'] - $tot['isrWithheld'] + $tot['other'], 2);
        $tot['creditable'] = round(array_sum(array_map(fn($i) => $i['period'] === $p && $i['creditable'] ? $i['iva'] : 0, $invoices)), 2);
        $tot['byListing']  = $byListing;
        $months[] = $tot;
    }

    $st = $pdo->prepare('SELECT * FROM tax_returns WHERE tenant_uuid = ? AND period LIKE ? ORDER BY period ASC, regime DESC, filed_on ASC, id ASC');
    $st->execute([$tid, $like]);
    $returns = array_map('tax_format_return', $st->fetchAll());

    $st = $pdo->prepare('SELECT listing_name, property_uuid, payee FROM tax_listings WHERE tenant_uuid = ? ORDER BY listing_name');
    $st->execute([$tid]);
    $listings = array_map(fn($r) => ['name' => $r['listing_name'], 'propertyId' => $r['property_uuid'], 'payee' => $r['payee']], $st->fetchAll());

    $st = $pdo->prepare('SELECT property_uuid, name FROM properties WHERE tenant_uuid = ? ORDER BY name');
    $st->execute([$tid]);
    $properties = array_map(fn($r) => ['propertyId' => $r['property_uuid'], 'name' => $r['name']], $st->fetchAll());

    $st = $pdo->prepare('SELECT isr_rate FROM tax_settings WHERE tenant_uuid = ?');
    $st->execute([$tid]);
    $rate = $st->fetchColumn();

    $st = $pdo->prepare("SELECT MIN(tx_date) AS f, MAX(tx_date) AS t, MAX(created_at) AS c FROM tax_transactions WHERE tenant_uuid = ?");
    $st->execute([$tid]);
    $cov = $st->fetch();

    return [
        'year' => $year, 'months' => $months, 'invoices' => $invoices, 'returns' => $returns,
        'listings' => $listings, 'properties' => $properties,
        'settings' => ['isrRate' => $rate === false ? 30.0 : (float)$rate],
        'coverage' => ['from' => $cov['f'] ?? null, 'to' => $cov['t'] ?? null, 'loadedAt' => $cov['c'] ?? null],
    ];
}

function tax_format_return(array $r): array {
    return [
        'returnId' => $r['return_uuid'], 'period' => $r['period'], 'regime' => $r['regime'], 'kind' => $r['kind'],
        'filedOn' => $r['filed_on'], 'operationNumber' => $r['operation_number'],
        'income' => (float)$r['income'], 'isr' => (float)$r['isr'], 'iva' => (float)$r['iva'],
        'surcharges' => (float)$r['surcharges'], 'total' => (float)$r['total'],
        'validUntil' => $r['valid_until'], 'paid' => (bool)$r['paid'], 'paidOn' => $r['paid_on'], 'notes' => $r['notes'] ?? '',
    ];
}
