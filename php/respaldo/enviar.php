<?php
/**
 * enviar.php — Registro de Huéspedes · SofIA Technology
 * Requiere PHPMailer: sube la carpeta /PHPMailer/ junto a este archivo
 * Descarga: https://github.com/PHPMailer/PHPMailer/releases
 */

// ── DEBUG — Cambia a false cuando todo funcione ───────────
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}

// ── CONFIGURACIÓN ─────────────────────────────────────────────────────────────
define('CORREO_DESTINO', 'homy@sofiai.com.mx');   // ← Tu correo donde recibes
define('CORREO_REMITENTE', 'homy@sofiai.com.mx');  // ← Mismo correo (o noreply@tudominio)
define('NOMBRE_REMITENTE', 'Registro Huéspedes · Boca del Río');

// SMTP Neubox — estos datos los encuentras en tu panel de Neubox > Correo > Configurar cliente
define('SMTP_HOST',     'mail.sofiai.com.mx');  // ← Generalmente así en Neubox
define('SMTP_USUARIO',  'homy@sofiai.com.mx');
define('SMTP_PASSWORD', 'TU_CONTRASEÑA_AQUI');  // ← Cambia esto
define('SMTP_PUERTO',   465);                    // 465 SSL  o  587 TLS
define('SMTP_SEGURO',   'ssl');                  // 'ssl' o 'tls'
// ─────────────────────────────────────────────────────────────────────────────

// Solo aceptar POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido');
}

// ── CARGAR PHPMAILER ──────────────────────────────────────────────────────────
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ── SANITIZAR DATOS ───────────────────────────────────────────────────────────
function limpiar($valor) {
    return htmlspecialchars(strip_tags(trim($valor ?? '')), ENT_QUOTES, 'UTF-8');
}

// Sección 1 — Reserva
$reserva_id    = limpiar($_POST['reserva_id']    ?? '');
$num_noches    = limpiar($_POST['num_noches']    ?? '');
$checkin       = limpiar($_POST['checkin']       ?? '');
$checkout      = limpiar($_POST['checkout']      ?? '');
$hora_llegada  = limpiar($_POST['hora_llegada']  ?? '');
$motivo        = limpiar($_POST['motivo']        ?? '');

// Sección 2 — Titular
$nombre        = limpiar($_POST['nombre']        ?? '');
$apellido_pat  = limpiar($_POST['apellido_pat']  ?? '');
$apellido_mat  = limpiar($_POST['apellido_mat']  ?? '');
$fecha_nac     = limpiar($_POST['fecha_nac']     ?? '');
$genero        = limpiar($_POST['genero']        ?? '');
$nacionalidad  = limpiar($_POST['nacionalidad']  ?? '');
$tipo_id       = limpiar($_POST['tipo_id']       ?? '');
$num_id        = limpiar($_POST['num_id']        ?? '');
$curp          = limpiar($_POST['curp']          ?? '');
$telefono      = limpiar($_POST['telefono']      ?? '');
$email_huesped = limpiar($_POST['email']         ?? '');
$domicilio     = limpiar($_POST['domicilio']     ?? '');
$ciudad_proc   = limpiar($_POST['ciudad_proc']   ?? '');
$estado_proc   = limpiar($_POST['estado_proc']   ?? '');

// Sección 3 — Acompañantes
$total_huespedes = limpiar($_POST['total_huespedes'] ?? '');
$num_menores     = limpiar($_POST['num_menores']     ?? '0');
$acompanantes    = limpiar($_POST['acompanantes']    ?? 'Ninguno registrado');

// Sección 4 — Vehículo
$tiene_vehiculo  = isset($_POST['tiene_vehiculo']) ? 'Sí' : 'No';
$marca           = limpiar($_POST['marca']           ?? '');
$modelo          = limpiar($_POST['modelo']          ?? '');
$anio_vehiculo   = limpiar($_POST['anio_vehiculo']   ?? '');
$color_vehiculo  = limpiar($_POST['color_vehiculo']  ?? '');
$placas          = limpiar($_POST['placas']          ?? '');
$estado_placa    = limpiar($_POST['estado_placa']    ?? '');
$tipo_vehiculo   = limpiar($_POST['tipo_vehiculo']   ?? '');

// Sección 5 — Extras
$observaciones   = limpiar($_POST['observaciones']   ?? '');

// Folio
$folio = 'VER-' . date('Y') . '-' . strtoupper(substr(md5(uniqid()), 0, 5));

// Validación básica server-side
$errores = [];
// if (empty(\$reserva_id))    \$errores[] = 'ID de Reserva Airbnb'; // DESACTIVADO
if (empty($nombre))        $errores[] = 'Nombre';
if (empty($apellido_pat))  $errores[] = 'Apellido paterno';
if (empty($tipo_id))       $errores[] = 'Tipo de identificación';
if (empty($num_id))        $errores[] = 'Número de identificación';
if (empty($telefono))      $errores[] = 'Teléfono';
if (empty($email_huesped) || !filter_var($email_huesped, FILTER_VALIDATE_EMAIL))
                           $errores[] = 'Correo electrónico válido';
if (empty($checkin))       $errores[] = 'Fecha de check-in';
if (empty($checkout))      $errores[] = 'Fecha de check-out';

if (!empty($errores)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'Faltan campos: ' . implode(', ', $errores)]);
    exit;
}

// ── CONSTRUIR CORREO ──────────────────────────────────────────────────────────
$fecha_envio = date('d/m/Y \a \l\a\s H:i');
$vehiculo_html = '';
if ($tiene_vehiculo === 'Sí') {
    $vehiculo_html = "
        <tr>
          <td style='padding:6px 0;width:45%;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Marca / Modelo</td>
          <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:14px;color:#1A1714;font-weight:600;vertical-align:top'>{$marca} {$modelo} {$anio_vehiculo}</td>
        </tr>
        <tr>
          <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Color</td>
          <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:14px;color:#1A1714;font-weight:600;vertical-align:top'>{$color_vehiculo}</td>
        </tr>
        <tr>
          <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Placas</td>
          <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:15px;color:#1D6B6B;font-weight:700;vertical-align:top;letter-spacing:0.05em'>{$placas} &nbsp;<span style='font-size:12px;color:#6B6158;font-weight:400'>({$estado_placa})</span></td>
        </tr>
        <tr>
          <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Tipo</td>
          <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:14px;color:#1A1714;font-weight:600;vertical-align:top'>{$tipo_vehiculo}</td>
        </tr>";
} else {
    $vehiculo_html = "<tr><td colspan='2' style='padding:8px 0;font-family:Arial,sans-serif;font-size:13px;color:#9B9088;font-style:italic'>Sin vehículo registrado</td></tr>";
}

$obs_html = '';
if (!empty($observaciones)) {
    $obs_html = "
      <!-- OBSERVACIONES -->
      <tr>
        <td style='padding:0'>
          <table width='100%' cellpadding='0' cellspacing='0' border='0'>
            <tr>
              <td style='padding:16px 28px 6px;font-family:Arial,sans-serif;font-size:11px;font-weight:700;color:#1D6B6B;text-transform:uppercase;letter-spacing:0.12em;border-top:1px solid #E8E0D0'>
                Observaciones
              </td>
            </tr>
            <tr>
              <td style='padding:0 28px 20px'>
                <div style='background:#F5F0E8;border-radius:6px;padding:12px 14px;font-family:Arial,sans-serif;font-size:13px;color:#1A1714;line-height:1.6'>{$observaciones}</div>
              </td>
            </tr>
          </table>
        </td>
      </tr>";
}

$cuerpo = "<!DOCTYPE html>
<html lang='es'>
<head>
<meta charset='UTF-8'>
<meta name='viewport' content='width=device-width,initial-scale=1'>
<title>Registro de Huésped</title>
</head>
<body style='margin:0;padding:0;background-color:#F0EBE1;font-family:Arial,sans-serif'>

<table width='100%' cellpadding='0' cellspacing='0' border='0' style='background-color:#F0EBE1'>
  <tr>
    <td align='center' style='padding:28px 16px'>

      <!-- TARJETA PRINCIPAL -->
      <table width='100%' cellpadding='0' cellspacing='0' border='0' style='max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #D4CCBC;box-shadow:0 4px 20px rgba(0,0,0,0.08)'>

        <!-- HEADER -->
        <tr>
          <td style='background-color:#1A1714;padding:28px 28px 24px'>
            <p style='margin:0 0 4px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;letter-spacing:0.18em;text-transform:uppercase'>SofIA Technology · Boca del Río, Ver.</p>
            <h1 style='margin:0 0 12px 0;font-family:Georgia,serif;font-size:24px;font-weight:400;color:#ffffff;line-height:1.2'>Nuevo Registro<br>de Huésped</h1>
            <table cellpadding='0' cellspacing='0' border='0'>
              <tr>
                <td style='background-color:#1D6B6B;border-radius:5px;padding:5px 14px'>
                  <span style='font-family:Arial,sans-serif;font-size:12px;color:#ffffff;letter-spacing:0.1em'>📋 {$folio}</span>
                </td>
              </tr>
            </table>
          </td>
        </tr>

        <!-- BANNER FECHAS -->
        <tr>
          <td style='background-color:#1D6B6B;padding:0'>
            <table width='100%' cellpadding='0' cellspacing='0' border='0'>
              <tr>
                <td width='33%' align='center' style='padding:14px 8px;border-right:1px solid rgba(255,255,255,0.2)'>
                  <p style='margin:0;font-family:Arial,sans-serif;font-size:10px;color:rgba(255,255,255,0.65);text-transform:uppercase;letter-spacing:0.08em'>Check-in</p>
                  <p style='margin:4px 0 0;font-family:Georgia,serif;font-size:16px;color:#ffffff;font-weight:400'>{$checkin}</p>
                </td>
                <td width='33%' align='center' style='padding:14px 8px;border-right:1px solid rgba(255,255,255,0.2)'>
                  <p style='margin:0;font-family:Arial,sans-serif;font-size:10px;color:rgba(255,255,255,0.65);text-transform:uppercase;letter-spacing:0.08em'>Check-out</p>
                  <p style='margin:4px 0 0;font-family:Georgia,serif;font-size:16px;color:#ffffff;font-weight:400'>{$checkout}</p>
                </td>
                <td width='33%' align='center' style='padding:14px 8px'>
                  <p style='margin:0;font-family:Arial,sans-serif;font-size:10px;color:rgba(255,255,255,0.65);text-transform:uppercase;letter-spacing:0.08em'>Noches</p>
                  <p style='margin:4px 0 0;font-family:Georgia,serif;font-size:22px;color:#ffffff;font-weight:400'>{$num_noches}</p>
                </td>
              </tr>
            </table>
          </td>
        </tr>

        <!-- SECCIÓN: TITULAR -->
        <tr>
          <td style='padding:22px 28px 6px'>
            <p style='margin:0 0 14px;font-family:Arial,sans-serif;font-size:11px;font-weight:700;color:#1D6B6B;text-transform:uppercase;letter-spacing:0.12em'>👤 Titular de la Reserva</p>
            <p style='margin:0 0 16px;font-family:Georgia,serif;font-size:22px;color:#1A1714;font-weight:400'>{$nombre} {$apellido_pat} {$apellido_mat}</p>
            <table width='100%' cellpadding='0' cellspacing='0' border='0'>
              <tr>
                <td style='padding:6px 0;width:45%;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Fecha de nacimiento</td>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:14px;color:#1A1714;font-weight:600;vertical-align:top'>{$fecha_nac}</td>
              </tr>
              <tr>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Género</td>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:14px;color:#1A1714;font-weight:600;vertical-align:top'>{$genero}</td>
              </tr>
              <tr>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Nacionalidad</td>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:14px;color:#1A1714;font-weight:600;vertical-align:top'>{$nacionalidad}</td>
              </tr>
            </table>
          </td>
        </tr>

        <!-- DIVIDER -->
        <tr><td style='padding:0 28px'><div style='height:1px;background:#E8E0D0'></div></td></tr>

        <!-- SECCIÓN: IDENTIFICACIÓN -->
        <tr>
          <td style='padding:18px 28px 6px'>
            <p style='margin:0 0 14px;font-family:Arial,sans-serif;font-size:11px;font-weight:700;color:#1D6B6B;text-transform:uppercase;letter-spacing:0.12em'>🪪 Identificación</p>
            <table width='100%' cellpadding='0' cellspacing='0' border='0'>
              <tr>
                <td style='padding:6px 0;width:45%;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Tipo de ID</td>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:14px;color:#1A1714;font-weight:600;vertical-align:top'>{$tipo_id}</td>
              </tr>
              <tr>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Número de ID</td>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:14px;color:#1D6B6B;font-weight:700;vertical-align:top'>{$num_id}</td>
              </tr>
              <tr>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>CURP</td>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:13px;color:#1A1714;font-weight:600;vertical-align:top'>" . ($curp ?: '—') . "</td>
              </tr>
            </table>
          </td>
        </tr>

        <!-- DIVIDER -->
        <tr><td style='padding:0 28px'><div style='height:1px;background:#E8E0D0'></div></td></tr>

        <!-- SECCIÓN: CONTACTO -->
        <tr>
          <td style='padding:18px 28px 6px'>
            <p style='margin:0 0 14px;font-family:Arial,sans-serif;font-size:11px;font-weight:700;color:#1D6B6B;text-transform:uppercase;letter-spacing:0.12em'>📞 Contacto y Procedencia</p>
            <table width='100%' cellpadding='0' cellspacing='0' border='0'>
              <tr>
                <td style='padding:6px 0;width:45%;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Teléfono</td>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:14px;color:#1A1714;font-weight:600;vertical-align:top'>{$telefono}</td>
              </tr>
              <tr>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Correo</td>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:14px;color:#1D6B6B;font-weight:600;vertical-align:top'>{$email_huesped}</td>
              </tr>
              <tr>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Domicilio</td>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:13px;color:#1A1714;font-weight:600;vertical-align:top'>{$domicilio}</td>
              </tr>
              <tr>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Ciudad / Estado</td>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:13px;color:#1A1714;font-weight:600;vertical-align:top'>{$ciudad_proc}, {$estado_proc}</td>
              </tr>
            </table>
          </td>
        </tr>

        <!-- DIVIDER -->
        <tr><td style='padding:0 28px'><div style='height:1px;background:#E8E0D0'></div></td></tr>

        <!-- SECCIÓN: ACOMPAÑANTES -->
        <tr>
          <td style='padding:18px 28px 6px'>
            <p style='margin:0 0 14px;font-family:Arial,sans-serif;font-size:11px;font-weight:700;color:#1D6B6B;text-transform:uppercase;letter-spacing:0.12em'>👥 Acompañantes</p>
            <table width='100%' cellpadding='0' cellspacing='0' border='0'>
              <tr>
                <td style='padding:6px 0;width:45%;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Total huéspedes</td>
                <td style='padding:6px 0;font-family:Georgia,serif;font-size:20px;color:#1D6B6B;font-weight:400;vertical-align:top'>{$total_huespedes}</td>
              </tr>
              <tr>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Menores de edad</td>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:14px;color:#1A1714;font-weight:600;vertical-align:top'>{$num_menores}</td>
              </tr>
              <tr>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.06em;vertical-align:top'>Detalle</td>
                <td style='padding:6px 0;font-family:Arial,sans-serif;font-size:13px;color:#1A1714;font-weight:500;vertical-align:top;line-height:1.6'>{$acompanantes}</td>
              </tr>
            </table>
          </td>
        </tr>

        <!-- DIVIDER -->
        <tr><td style='padding:0 28px'><div style='height:1px;background:#E8E0D0'></div></td></tr>

        <!-- SECCIÓN: VEHÍCULO -->
        <tr>
          <td style='padding:18px 28px 6px'>
            <p style='margin:0 0 14px;font-family:Arial,sans-serif;font-size:11px;font-weight:700;color:#1D6B6B;text-transform:uppercase;letter-spacing:0.12em'>🚗 Vehículo</p>
            <table width='100%' cellpadding='0' cellspacing='0' border='0'>
              {$vehiculo_html}
            </table>
          </td>
        </tr>

        <!-- SECCIÓN: LLEGADA -->
        <tr>
          <td style='padding:0 28px 6px'>
            <div style='background:#E8F2F2;border-radius:8px;padding:14px 16px;margin-top:8px'>
              <table width='100%' cellpadding='0' cellspacing='0' border='0'>
                <tr>
                  <td style='font-family:Arial,sans-serif;font-size:11px;color:#1D6B6B;text-transform:uppercase;letter-spacing:0.08em;font-weight:700'>Hora estimada de llegada</td>
                  <td align='right' style='font-family:Georgia,serif;font-size:16px;color:#1D6B6B'>{$hora_llegada}</td>
                </tr>
                <tr>
                  <td style='font-family:Arial,sans-serif;font-size:11px;color:#6B6158;text-transform:uppercase;letter-spacing:0.08em;font-weight:700;padding-top:8px'>Motivo del viaje</td>
                  <td align='right' style='font-family:Arial,sans-serif;font-size:13px;color:#1A1714;font-weight:600;padding-top:8px'>{$motivo}</td>
                </tr>
              </table>
            </div>
          </td>
        </tr>

        {$obs_html}

        <!-- FOOTER -->
        <tr>
          <td style='background-color:#1A1714;padding:18px 28px;margin-top:8px'>
            <table width='100%' cellpadding='0' cellspacing='0' border='0'>
              <tr>
                <td style='font-family:Arial,sans-serif;font-size:11px;color:#6B6158;line-height:1.6'>
                  Enviado el {$fecha_envio} hrs<br>
                  <span style='color:#9B9088'>SofIA Technology · Registro de Huéspedes · Boca del Río, Veracruz</span>
                </td>
                <td align='right'>
                  <span style='font-family:Georgia,serif;font-size:11px;color:#1D6B6B;letter-spacing:0.06em'>{$folio}</span>
                </td>
              </tr>
            </table>
          </td>
        </tr>

      </table>
      <!-- /TARJETA -->

    </td>
  </tr>
</table>

</body>
</html>";
";

// ── ENVIAR CON PHPMAILER ──────────────────────────────────────────────────────
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USUARIO;
    $mail->Password   = SMTP_PASSWORD;
    $mail->SMTPSecure = SMTP_SEGURO;
    $mail->Port       = SMTP_PUERTO;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom(CORREO_REMITENTE, NOMBRE_REMITENTE);
    $mail->addAddress(CORREO_DESTINO);

    // Respuesta automática al huésped
    if (!empty($email_huesped)) {
        $mail->addReplyTo($email_huesped, $nombre . ' ' . $apellido_pat);
        $mail->addBCC($email_huesped); // Copia al huésped
    }

    $mail->isHTML(true);
    $mail->Subject = "✅ Registro de huésped · {$nombre} {$apellido_pat} · Check-in {$checkin} · {$folio}";
    $mail->Body    = $cuerpo;
    $mail->AltBody = "Nuevo registro de huésped: {$nombre} {$apellido_pat} | Check-in: {$checkin} | Folio: {$folio}";

    $mail->send();

    echo json_encode([
        'ok'     => true,
        'folio'  => $folio,
        'mensaje'=> '¡Registro enviado exitosamente!'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    $detalle = [
        'ok'         => false,
        'mensaje'    => 'Error al enviar correo',
        'error'      => $mail->ErrorInfo,
        'excepcion'  => $e->getMessage(),
    ];
    if (DEBUG_MODE) {
        $detalle['smtp_host']    = SMTP_HOST;
        $detalle['smtp_usuario'] = SMTP_USUARIO;
        $detalle['smtp_puerto']  = SMTP_PUERTO;
        $detalle['smtp_seguro']  = SMTP_SEGURO;
    }
    echo json_encode($detalle);
}
