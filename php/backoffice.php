<?php
// backoffice.php — Panel de administración MarHost
require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/i18n.php';
$lang = page_lang(__DIR__ . '/backoffice.en.php');

// Si no hay token en cookie, simplemente muestra el login (el JS lo maneja)
// Opcionalmente redirigir si no hay sesión:
// $h = $_COOKIE['mh_token'] ?? '';
// if (!$h) { header('Location: /'); exit; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Homi · Panel</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400..700&family=JetBrains+Mono:wght@400..500&display=swap" rel="stylesheet">
<style>
/* Mismo sistema que index.php: Onest, tinta marino, acción naranja con texto marino, fondo claro, radios suaves.
   Los nombres de variables (--sand, --accent…) se conservan porque el JS y los estilos en línea los usan. */
:root{
  --ink:#1f2b4d; --muted:#5d6479; --bg:#f4f4f2; --surface:#ffffff; --surface-2:#f7f7f5;
  --border:rgba(31,43,77,.12); --line:rgba(31,43,77,.08);
  --action:#f7941d; --action-hover:#e8850c; --action-ink:#1f2b4d;
  --accent:#a8540a;            /* texto de acento (links, valores): naranja oscuro legible sobre blanco */
  --sand:var(--ink);           /* antes: texto claro sobre fondo oscuro */
  --coral:#b4321f; --gold:#8a5300; --green:#17673f; --danger:#b42318;
  --font:"Onest",system-ui,sans-serif; --font-mono:"JetBrains Mono",ui-monospace,Menlo,Consolas,monospace;
  --r-sm:8px; --r-md:12px; --r-lg:20px; --sidebar-w:248px;
  --shadow:0 1px 2px rgba(31,43,77,.05),0 12px 32px -16px rgba(31,43,77,.25);
}
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}html,body{height:100%;}
body{background:var(--bg);color:var(--ink);font-family:var(--font);font-size:15px;line-height:1.5;display:flex;height:100vh;overflow:hidden;-webkit-font-smoothing:antialiased;}
:focus-visible{outline:2px solid var(--action);outline-offset:2px;}
/* ── Barra lateral ── */
.sidebar{width:var(--sidebar-w);background:var(--surface);border-right:1px solid var(--border);display:flex;flex-direction:column;flex-shrink:0;transition:transform .3s;z-index:200;}
.sidebar-logo{height:64px;padding:0 20px;display:flex;align-items:center;gap:10px;border-bottom:1px solid var(--line);}
.logo-icon{display:none;}
.logo-name{font-family:var(--font);font-size:22px;font-weight:500;letter-spacing:-.02em;color:var(--ink);}.logo-name span{color:inherit;}
.sidebar-plan{padding:12px 20px 4px;}
.plan-badge{font-size:13px;font-weight:500;padding:3px 10px;border-radius:99px;background:#fdf0dc;color:var(--gold);}
nav{flex:1;padding:8px 12px;overflow-y:auto;}
.nav-item{display:flex;align-items:center;gap:12px;padding:9px 12px;margin:2px 0;border-radius:var(--r-sm);cursor:pointer;transition:background .15s,color .15s;color:var(--muted);font-size:15px;font-weight:500;}
.nav-item:hover{background:rgba(31,43,77,.05);color:var(--ink);}
.nav-item.active{background:rgba(247,148,29,.14);color:var(--ink);}
.nav-icon{font-size:16px;width:20px;text-align:center;}
.nav-section{font-size:13px;font-weight:500;color:var(--muted);padding:16px 12px 6px;}
.sidebar-footer{padding:16px 20px;border-top:1px solid var(--line);}
.tenant-info{display:flex;align-items:center;gap:10px;}
.tenant-avatar{width:36px;height:36px;border-radius:50%;background:var(--ink);display:flex;align-items:center;justify-content:center;font-weight:500;font-size:14px;color:#fff;flex-shrink:0;}
.tenant-info>div{min-width:0;}.tenant-name{font-size:14px;font-weight:500;color:var(--ink);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}.tenant-email{font-size:13px;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.btn-logout{background:none;border:none;color:var(--muted);cursor:pointer;font-size:16px;padding:6px;margin-left:auto;border-radius:var(--r-sm);transition:color .15s,background .15s;}.btn-logout:hover{color:var(--danger);background:#fde8e4;}
/* ── Zona principal ── */
.main{flex:1;display:flex;flex-direction:column;overflow:hidden;}
.topbar{height:64px;padding:0 24px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;background:var(--surface);flex-shrink:0;}
.topbar-left{display:flex;align-items:center;gap:12px;}
.topbar-right{display:flex;align-items:center;gap:16px;}
.lang-switch{font-size:14px;font-weight:500;color:var(--ink);text-decoration:none;white-space:nowrap;padding:6px 4px;border-radius:var(--r-sm);}.lang-switch .muted{color:var(--muted);}.lang-switch:hover{background:rgba(31,43,77,.05);}
.login-lang{display:flex;justify-content:flex-end;margin:-24px -12px 8px 0;}
.hamburger{display:none;background:none;border:1px solid var(--border);border-radius:var(--r-sm);color:var(--ink);font-size:18px;width:40px;height:40px;cursor:pointer;}
.page-title{font-family:var(--font);font-size:20px;font-weight:500;letter-spacing:-.01em;}
.notif-btn{background:none;border:1px solid var(--border);color:var(--ink);height:40px;padding:0 12px;border-radius:var(--r-sm);cursor:pointer;font-size:15px;transition:background .15s;}.notif-btn:hover{background:rgba(31,43,77,.05);}
.content{flex:1;overflow-y:auto;padding:20px 16px;}
@media(min-width:768px){.content{padding:32px;}}
.view{display:none;animation:fadeIn .2s ease;}.view.active{display:block;}
@keyframes fadeIn{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:none}}
/* ── Métricas ── */
.stats-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin-bottom:32px;}
@media(min-width:640px){.stats-grid{grid-template-columns:repeat(4,1fr);gap:16px;}}
/* ── Visitas de guías: gráficas hechas con divs (sin librerías) ── */
.viz-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;margin-top:16px;}
@media(min-width:900px){.viz-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}
.viz-body{padding:20px;}
.viz-note{font-size:13px;color:var(--muted);margin:0 0 16px;}
.viz-empty{padding:32px 20px;text-align:center;color:var(--muted);font-size:14px;}
.stat-val.sm{font-size:20px;line-height:1.3;letter-spacing:-.01em;}
.vbars{display:flex;align-items:flex-end;gap:2px;height:180px;border-bottom:1px solid var(--border);position:relative;}
.vbars .vcol{flex:1;height:100%;display:flex;align-items:flex-end;min-width:0;cursor:default;}
.vbars .vbar{width:100%;background:var(--accent);border-radius:4px 4px 0 0;min-height:0;transition:opacity .15s;}
.vbars .vcol:hover .vbar,.vbars .vcol:focus .vbar{opacity:.7;}
.vbars .vmax{position:absolute;top:0;left:0;right:0;border-top:1px dashed var(--line);font-size:12px;color:var(--muted);padding-top:2px;pointer-events:none;font-variant-numeric:tabular-nums;}
.vaxis{display:flex;justify-content:space-between;font-size:12px;color:var(--muted);margin-top:6px;}
.hbar{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:4px 12px;align-items:baseline;padding:8px 0;}
.hbar + .hbar{border-top:1px solid var(--line);}
.hbar-name{font-size:14px;font-weight:500;color:var(--ink);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.hbar-name small{font-weight:400;color:var(--muted);font-size:13px;}
.hbar-val{font-size:14px;color:var(--ink);font-variant-numeric:tabular-nums;white-space:nowrap;}
.hbar-val small{color:var(--muted);font-size:13px;}
.hbar-track{grid-column:1/-1;height:8px;background:var(--surface-2);border-radius:4px;overflow:hidden;}
.hbar-fill{height:100%;background:var(--accent);border-radius:0 4px 4px 0;min-width:2px;}
.viz-tip{position:fixed;z-index:2000;pointer-events:none;background:var(--ink);color:#fff;font-size:13px;line-height:1.4;padding:6px 10px;border-radius:var(--r-sm);white-space:nowrap;display:none;}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r-md);padding:20px;}
.stat-card[data-list]{cursor:pointer;transition:border-color .15s;}.stat-card[data-list]:hover,.stat-card.selected{border-color:var(--accent);}
.stat-icon{font-size:20px;margin-bottom:12px;display:block;}
.stat-val{font-family:var(--font);font-size:32px;font-weight:500;letter-spacing:-.03em;line-height:1;margin-bottom:6px;display:block;color:var(--ink);font-variant-numeric:tabular-nums;}
.stat-val.blue{color:var(--ink);}.stat-val.coral{color:var(--coral);}.stat-val.gold{color:var(--gold);}.stat-val.green{color:var(--green);}
.stat-label{font-size:13px;font-weight:500;color:var(--muted);}
/* ── Encabezados y botones ── */
.sec-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:12px;}
.sec-title{font-family:var(--font);font-size:24px;font-weight:500;letter-spacing:-.02em;}.sec-title em{font-style:normal;color:var(--muted);}
.btn{font-family:var(--font);font-size:14px;font-weight:500;height:40px;padding:0 16px;border-radius:var(--r-sm);cursor:pointer;transition:background .15s,transform .1s;border:none;display:inline-flex;align-items:center;justify-content:center;gap:8px;white-space:nowrap;text-decoration:none;}
.btn:active{transform:translateY(1px);}
.btn-primary{background:var(--action);color:var(--action-ink);}.btn-primary:hover{background:var(--action-hover);}
.btn-secondary{background:#ebecf0;color:var(--ink);}.btn-secondary:hover{background:#e0e2e8;}
.btn-danger{background:#fde8e4;color:var(--danger);}.btn-danger:hover{background:#fbd5ce;}
.btn-ghost{background:transparent;border:1px solid var(--border);color:var(--ink);}.btn-ghost:hover{background:rgba(31,43,77,.05);}
.btn-sm{height:32px;padding:0 12px;font-size:13px;}.btn-icon{width:32px;padding:0;}
.btn:disabled{opacity:.55;cursor:default;}
/* ── Tarjetas y tablas ── */
.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r-md);overflow:hidden;}
.card-header{padding:16px 20px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;}
.card-header h3{font-family:var(--font);font-size:17px;font-weight:500;}
.tbl-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;}
table{width:100%;border-collapse:collapse;min-width:520px;}
th{font-size:13px;font-weight:500;color:var(--muted);padding:10px 16px;text-align:left;border-bottom:1px solid var(--line);background:var(--surface-2);white-space:nowrap;}
td{padding:12px 16px;border-bottom:1px solid var(--line);font-size:14px;vertical-align:middle;}
tr:last-child td{border-bottom:none;}tr:hover td{background:var(--surface-2);}
.td-name{font-weight:500;color:var(--ink);}.td-sub{font-size:13px;color:var(--muted);}.td-mono{font-family:var(--font-mono);font-size:13px;}
.td-actions{display:flex;gap:6px;flex-wrap:wrap;}
.badge{display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:500;padding:2px 10px;border-radius:99px;white-space:nowrap;}
.badge::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor;}
.badge-green{background:#e7f4ec;color:var(--green);}
.badge-gold{background:#fdf0dc;color:var(--gold);}
.badge-coral{background:#fde8e4;color:var(--coral);}
.badge-blue{background:#e6ecf5;color:var(--ink);}.badge-blue::before{display:none;}
/* ── Propiedades ── */
.props-grid{display:grid;grid-template-columns:1fr;gap:16px;}
@media(min-width:600px){.props-grid{grid-template-columns:repeat(2,1fr);}}
@media(min-width:1100px){.props-grid{grid-template-columns:repeat(3,1fr);}}
.props-grid>.empty-state{grid-column:1/-1;}
.prop-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r-md);overflow:hidden;transition:box-shadow .2s,transform .2s;}.prop-card:hover{box-shadow:var(--shadow);transform:translateY(-2px);}
.prop-card-top{padding:20px;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:12px;}
.prop-emoji{width:44px;height:44px;border-radius:var(--r-sm);background:var(--surface-2);border:1px solid var(--line);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.prop-card-name{font-family:var(--font);font-size:17px;font-weight:500;color:var(--ink);}
.prop-card-addr{font-size:13px;color:var(--muted);}
.prop-card-body{padding:16px 20px;}
.prop-stat-row{display:flex;gap:24px;margin-bottom:12px;flex-wrap:wrap;}
.prop-stat-val{font-size:16px;font-weight:500;color:var(--ink);display:block;font-variant-numeric:tabular-nums;}
.prop-stat-lbl{font-size:13px;color:var(--muted);}
.prop-card-footer{padding:12px 20px;border-top:1px solid var(--line);display:flex;gap:8px;flex-wrap:wrap;}
.link-box{background:var(--surface-2);border:1px solid var(--line);border-radius:var(--r-sm);padding:12px 14px;display:flex;align-items:center;gap:10px;margin-top:16px;flex-wrap:wrap;}
.link-text{font-family:var(--font-mono);font-size:13px;color:var(--accent);flex:1;word-break:break-all;}
.link-copy-btn{background:var(--action);border:none;color:var(--action-ink);height:32px;padding:0 12px;border-radius:var(--r-sm);cursor:pointer;font-family:var(--font);font-size:13px;font-weight:500;white-space:nowrap;transition:background .15s;}.link-copy-btn:hover{background:var(--action-hover);}.link-copy-btn.copied{background:#e7f4ec;color:var(--green);}
/* ── Modales y formularios ── */
.modal-overlay{position:fixed;inset:0;background:rgba(31,43,77,.35);z-index:900;display:none;align-items:center;justify-content:center;padding:16px;}
.modal-overlay.open{display:flex;}
.modal{background:var(--surface);border:1px solid var(--border);border-radius:16px;width:100%;max-width:560px;max-height:90vh;overflow-y:auto;box-shadow:0 30px 80px -20px rgba(31,43,77,.45);animation:modalIn .2s ease;}
@keyframes modalIn{from{opacity:0;transform:translateY(6px) scale(.98)}to{opacity:1;transform:none}}
.modal-header{padding:20px 24px 16px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--line);}
.modal-header h2{font-family:var(--font);font-size:20px;font-weight:500;letter-spacing:-.01em;}
.modal-close{background:none;border:none;color:var(--muted);cursor:pointer;font-size:20px;width:36px;height:36px;border-radius:var(--r-sm);}.modal-close:hover{color:var(--ink);background:rgba(31,43,77,.05);}
.modal-body{padding:24px;}.modal-footer{padding:16px 24px;border-top:1px solid var(--line);display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;}
@media(max-width:499px){.modal-footer{flex-direction:column-reverse;}.modal-footer .btn{width:100%;}}
.field{display:flex;flex-direction:column;gap:6px;margin-bottom:16px;}
.field label{font-size:13px;font-weight:500;color:var(--ink);}
.field input,.field select,.field textarea{background:var(--surface);border:1px solid rgba(31,43,77,.2);border-radius:var(--r-sm);padding:11px 12px;color:var(--ink);font-family:var(--font);font-size:16px;width:100%;outline:none;transition:border-color .15s,box-shadow .15s;-webkit-appearance:none;}
.field input::placeholder,.field textarea::placeholder{color:#9aa0ae;}
.field input:focus,.field select:focus,.field textarea:focus{border-color:var(--action);box-shadow:0 0 0 3px rgba(247,148,29,.22);}
.field select{background-image:url("data:image/svg+xml,%3Csvg width='12' height='8' viewBox='0 0 12 8' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%231f2b4d' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;padding-right:36px;cursor:pointer;}
.field select option{background:#fff;color:var(--ink);}.field-row{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
@media(max-width:499px){.field-row{grid-template-columns:1fr;}}
/* ── Detalle del huésped ── */
.guest-detail-grid{display:grid;grid-template-columns:1fr;gap:16px;}
@media(min-width:600px){.guest-detail-grid{grid-template-columns:1fr 1fr;}}
.detail-group{background:var(--surface-2);border:1px solid var(--line);border-radius:var(--r-md);padding:16px;}
.detail-group-title{font-size:13px;font-weight:500;color:var(--muted);margin-bottom:12px;}
.detail-row{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:8px;}.detail-row:last-child{margin-bottom:0;}
.detail-key{font-size:13px;color:var(--muted);flex-shrink:0;max-width:45%;}
.detail-val{font-size:14px;color:var(--ink);text-align:right;word-break:break-word;}
.docs-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:12px;margin-top:12px;}
.doc-thumb{background:var(--surface);border:1px solid var(--border);border-radius:var(--r-md);padding:16px;text-align:center;cursor:pointer;transition:box-shadow .2s,transform .2s;text-decoration:none;display:block;color:var(--ink);}
.doc-thumb:hover{box-shadow:var(--shadow);transform:translateY(-2px);}
.doc-icon{font-size:28px;display:block;margin-bottom:8px;}
.doc-name{font-size:13px;font-weight:500;color:var(--muted);}
/* ── Búsqueda, avisos, estados ── */
.search-bar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;}
.search-input{background:var(--surface);border:1px solid rgba(31,43,77,.2);border-radius:var(--r-sm);height:40px;padding:0 12px;color:var(--ink);font-family:var(--font);font-size:15px;flex:1;min-width:160px;outline:none;transition:border-color .15s,box-shadow .15s;}.search-input:focus{border-color:var(--action);box-shadow:0 0 0 3px rgba(247,148,29,.22);}
.search-select{background:var(--surface);border:1px solid rgba(31,43,77,.2);border-radius:var(--r-sm);height:40px;padding:0 12px;color:var(--ink);font-family:var(--font);font-size:14px;outline:none;cursor:pointer;}
.toast{position:fixed;bottom:24px;right:24px;background:var(--ink);color:#fff;border-radius:var(--r-md);padding:12px 16px;font-size:14px;box-shadow:0 12px 32px -12px rgba(31,43,77,.5);z-index:9999;transform:translateY(16px);opacity:0;transition:transform .25s,opacity .25s;max-width:340px;}
.toast.show{transform:none;opacity:1;}.toast.success{background:#17673f;}.toast.error{background:var(--danger);}
.empty-state{text-align:center;padding:48px 24px;color:var(--muted);}
.empty-icon{font-size:32px;margin-bottom:12px;display:block;opacity:.6;}
.empty-state p{font-size:15px;margin-bottom:20px;}
/* ── Acceso ── */
.login-screen{position:fixed;inset:0;background:var(--bg);display:flex;align-items:center;justify-content:center;z-index:1000;padding:16px;}
.login-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r-lg);padding:40px 32px;width:100%;max-width:420px;box-shadow:var(--shadow);}
.login-logo{text-align:center;margin-bottom:32px;}
.login-logo .logo-name{font-size:32px;font-weight:500;letter-spacing:-.03em;}
.login-logo .logo-name span{color:inherit;}
.login-subtitle{font-size:14px;color:var(--muted);margin-top:4px;}
.login-error{background:#fde8e4;border-radius:var(--r-sm);padding:10px 14px;font-size:14px;color:var(--danger);margin-bottom:16px;display:none;}
.login-error.show{display:block;}
.login-footer{text-align:center;margin-top:24px;font-size:14px;color:var(--muted);}
.login-footer a{color:var(--ink);font-weight:500;cursor:pointer;text-decoration:underline;text-underline-offset:3px;}
.login-card .btn{width:100%;height:48px;font-size:16px;}
.field-hint{font-size:13px;min-height:18px;color:var(--muted);}.field-hint.bad{color:var(--danger);}.field-hint.ok{color:var(--green);}
.field input.bad{border-color:var(--danger);}
.plan-select-admin{background:var(--surface);border:1px solid rgba(31,43,77,.2);border-radius:6px;padding:4px 8px;color:var(--ink);font-family:var(--font);font-size:13px;cursor:pointer;}
.spinner{display:inline-block;width:18px;height:18px;border:2px solid rgba(31,43,77,.15);border-top-color:var(--action);border-radius:50%;animation:spin .7s linear infinite;vertical-align:middle;}
@keyframes spin{to{transform:rotate(360deg)}}
.loading-row td{text-align:center;padding:32px;color:var(--muted);}
.sidebar-overlay{position:fixed;inset:0;background:rgba(31,43,77,.35);z-index:199;display:none;}
.sidebar-overlay.show{display:block;}
@media(max-width:767px){.sidebar{position:fixed;left:0;top:0;bottom:0;transform:translateX(-100%);box-shadow:var(--shadow);}.sidebar.open{transform:translateX(0);}.hamburger{display:block;}.topbar{padding:0 16px;}}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important;}}
</style>
</head>
<body>

<div class="login-screen" id="loginScreen">
  <div class="login-card">
    <div class="login-lang"><?= lang_switch($lang, 'lang-switch') ?></div>
    <div class="login-logo"><div class="logo-name">Homi</div><div class="login-subtitle" id="authSubtitle">Panel del anfitrión</div></div>
    <!-- Iniciar sesión -->
    <form id="loginForm" onsubmit="event.preventDefault();doLogin()" novalidate>
      <div class="login-error" id="loginError" role="alert"></div>
      <div class="field"><label for="loginEmail">Correo electrónico</label><input type="email" id="loginEmail" autocomplete="email" placeholder="tu@correo.com" /></div>
      <div class="field"><label for="loginPassword">Contraseña</label><input type="password" id="loginPassword" autocomplete="current-password" placeholder="••••••••" /></div>
      <button type="submit" class="btn btn-primary" style="margin-top:.5rem" id="loginBtn">Iniciar sesión</button>
      <div class="login-footer">¿Sin cuenta? <a href="#registro" onclick="event.preventDefault();showAuth('register')">Crea tu cuenta</a></div>
    </form>
    <!-- Crear cuenta: correo y contraseña escrita dos veces -->
    <form id="registerForm" onsubmit="event.preventDefault();doRegister()" novalidate hidden>
      <div class="login-error" id="registerError" role="alert"></div>
      <div class="field"><label for="regEmail">Correo electrónico</label><input type="email" id="regEmail" autocomplete="email" placeholder="tu@correo.com" /></div>
      <div class="field"><label for="regPassword">Contraseña</label><input type="password" id="regPassword" autocomplete="new-password" placeholder="Mínimo 8 caracteres" oninput="checkRegPasswords()" /></div>
      <div class="field"><label for="regPassword2">Confirma la contraseña</label><input type="password" id="regPassword2" autocomplete="new-password" placeholder="Escríbela otra vez" oninput="checkRegPasswords()" aria-describedby="regHint" />
        <span class="field-hint" id="regHint" aria-live="polite"></span></div>
      <button type="submit" class="btn btn-primary" style="margin-top:.5rem" id="registerBtn" disabled>Crear mi cuenta</button>
      <div class="login-footer">¿Ya tienes cuenta? <a href="#" onclick="event.preventDefault();showAuth('login')">Inicia sesión</a></div>
    </form>
  </div>
</div>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo"><a href="index.php" class="logo-name" style="text-decoration:none">Homi</a></div>
  <div class="sidebar-plan"><span class="plan-badge" id="planBadge">Plan Basic</span></div>
  <nav>
    <div class="nav-section">General</div>
    <div class="nav-item active" onclick="showView('dashboard')" id="nav-dashboard"><span class="nav-icon">📊</span>Dashboard</div>
    <div class="nav-section">Gestión</div>
    <div class="nav-item" onclick="showView('properties')" id="nav-properties"><span class="nav-icon">🏠</span>Propiedades</div>
    <div class="nav-item" onclick="showView('guests')" id="nav-guests"><span class="nav-icon">👥</span>Huéspedes</div>
    <div class="nav-item" onclick="showView('bookings')" id="nav-bookings"><span class="nav-icon">📅</span>Reservaciones</div>
    <div class="nav-section">Reportes</div>
    <div class="nav-item" onclick="showView('reports')" id="nav-reports"><span class="nav-icon">📄</span>Exportar datos</div>
    <div class="nav-item" onclick="showView('visits')" id="nav-visits"><span class="nav-icon">📈</span>Visitas de guías</div>
    <div class="nav-section">Cuenta</div>
    <div class="nav-item" onclick="showView('users')" id="nav-users"><span class="nav-icon">🔐</span>Usuarios</div>
    <div class="nav-section" id="adminSection" style="display:none">SaaS Admin</div>
    <div class="nav-item" onclick="showView('admin')" id="nav-admin" style="display:none"><span class="nav-icon">⚙️</span>Clientes</div>
  </nav>
  <div class="sidebar-footer">
    <div class="tenant-info">
      <div class="tenant-avatar" id="tenantAvatar">--</div>
      <div style="flex:1;min-width:0"><div class="tenant-name" id="tenantName">—</div><div class="tenant-email" id="tenantEmail">—</div></div>
      <button class="btn-logout" onclick="doLogout()" title="Salir">⬡</button>
    </div>
  </div>
</aside>

<div class="main">
  <div class="topbar">
    <div class="topbar-left">
      <button class="hamburger" onclick="toggleSidebar()">☰</button>
      <div class="page-title" id="pageTitle">Dashboard</div>
    </div>
    <div class="topbar-right"><?= lang_switch($lang, 'lang-switch') ?><button class="notif-btn" onclick="refreshCurrentView()">↻</button></div>
  </div>
  <div class="content">

    <!-- DASHBOARD -->
    <div class="view active" id="view-dashboard">
      <div class="stats-grid">
        <div class="stat-card blue" data-list="props" role="button" tabindex="0"><span class="stat-icon">🏠</span><span class="stat-val blue" id="stat-props">—</span><div class="stat-label">Propiedades</div></div>
        <div class="stat-card coral" data-list="guests" role="button" tabindex="0"><span class="stat-icon">👥</span><span class="stat-val coral" id="stat-guests">—</span><div class="stat-label">Huéspedes</div></div>
        <div class="stat-card green" data-list="verified" role="button" tabindex="0"><span class="stat-icon">✅</span><span class="stat-val green" id="stat-verified">—</span><div class="stat-label">Verificados</div></div>
        <div class="stat-card gold" data-list="bookings" role="button" tabindex="0"><span class="stat-icon">📅</span><span class="stat-val gold" id="stat-bookings">—</span><div class="stat-label">Reservaciones</div></div>
      </div>
      <div class="card" style="margin-bottom:1.2rem">
        <div class="card-header"><h3 id="dashListTitle">Reservaciones</h3><button class="btn btn-secondary btn-sm" id="dashListMore">Ver todos →</button></div>
        <div class="tbl-wrap"><table><thead id="dashListHead"></thead><tbody id="dashListBody"><tr class="loading-row"><td><span class="spinner"></span></td></tr></tbody></table></div>
      </div>
      <div class="card" style="margin-bottom:1.2rem">
        <div class="card-header"><h3>Huéspedes recientes</h3><button class="btn btn-secondary btn-sm" onclick="showView('guests')">Ver todos →</button></div>
        <div class="tbl-wrap"><table><thead><tr><th>Folio</th><th>Huésped</th><th>Propiedad</th><th>Check-in</th><th>Estado</th></tr></thead><tbody id="recentGuestsBody"><tr class="loading-row"><td colspan="5"><span class="spinner"></span></td></tr></tbody></table></div>
      </div>
      <div class="card">
        <div class="card-header"><h3>Ocupación por propiedad</h3></div>
        <div class="tbl-wrap"><table><thead><tr><th>Propiedad</th><th>Ciudad</th><th>Huéspedes</th><th>Reservaciones</th><th></th></tr></thead><tbody id="propStatsBody"><tr class="loading-row"><td colspan="5"><span class="spinner"></span></td></tr></tbody></table></div>
      </div>
    </div>

    <!-- PROPERTIES -->
    <div class="view" id="view-properties">
      <div class="sec-header"><div class="sec-title">Mis <em>Propiedades</em></div><button class="btn btn-primary" onclick="openPropModal()">＋ Nueva</button></div>
      <div class="props-grid" id="propsGrid"><div style="text-align:center;padding:2rem"><span class="spinner"></span></div></div>
    </div>

    <!-- GUESTS -->
    <div class="view" id="view-guests">
      <div class="sec-header"><div class="sec-title">Registro de <em>Huéspedes</em></div><button class="btn btn-secondary" onclick="exportGuests()">⬇ CSV</button></div>
      <div class="search-bar">
        <input class="search-input" id="guestSearch" placeholder="🔍 Nombre, folio, email..." oninput="filterGuests()" />
        <select class="search-select" id="guestPropFilter" onchange="filterGuests()"><option value="">Todas las propiedades</option></select>
        <select class="search-select" id="guestStatusFilter" onchange="filterGuests()"><option value="">Todos</option><option value="verified">Verificados</option><option value="pending">Pendientes</option></select>
      </div>
      <div class="card"><div class="tbl-wrap"><table><thead><tr><th>Folio</th><th>Reservación</th><th>Huésped</th><th>Propiedad</th><th>Pers.</th><th>Check-in</th><th>ID</th><th>Estado</th><th></th></tr></thead><tbody id="guestsBody"><tr class="loading-row"><td colspan="8"><span class="spinner"></span></td></tr></tbody></table></div></div>
    </div>

    <!-- BOOKINGS -->
    <div class="view" id="view-bookings">
      <div class="sec-header"><div class="sec-title">Reservaciones</div><div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn btn-secondary" onclick="syncCalendar(null,this)">📅 Sincronizar calendarios</button><button class="btn btn-primary" onclick="openBookingModal()">＋ Nueva</button></div></div>
      <div class="card"><div class="tbl-wrap"><table><thead><tr><th>Nº Reservación</th><th>Propiedad</th><th>Huésped</th><th>Check-in</th><th>Check-out</th><th>Estado</th><th>Accesos</th><th></th></tr></thead><tbody id="bookingsBody"><tr class="loading-row"><td colspan="8"><span class="spinner"></span></td></tr></tbody></table></div></div>
    </div>

    <!-- REPORTS -->
    <div class="view" id="view-reports">
      <div class="sec-title" style="margin-bottom:1.5rem">Exportar <em>Datos</em></div>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1.2rem">
        <div class="card"><div class="card-header"><h3>📋 Huéspedes</h3></div>
          <div style="padding:1.2rem">
            <div class="field"><label>Propiedad</label><select id="reportPropFilter"><option value="">Todas</option></select></div>
            <div class="field-row"><div class="field"><label>Desde</label><input type="date" id="reportFrom" /></div><div class="field"><label>Hasta</label><input type="date" id="reportTo" /></div></div>
            <div style="display:flex;gap:.6rem"><button class="btn btn-primary" onclick="exportReport('csv')">⬇ CSV</button><button class="btn btn-secondary" onclick="exportReport('json')">⬇ JSON</button></div>
          </div>
        </div>
        <div class="card"><div class="card-header"><h3>📊 Reporte SECTUR</h3></div>
          <div style="padding:1.2rem">
            <p style="font-size:.82rem;color:var(--muted);margin-bottom:1rem">NOM-010-TUR-2001 — reporte mensual de ocupación para SECTUR Veracruz.</p>
            <div class="field"><label>Mes</label><input type="month" id="reportMonth" /></div>
            <div class="field"><label>Propiedad</label><select id="reportSecturProp"><option value="">Todas</option></select></div>
            <button class="btn btn-primary" onclick="exportSectur()">⬇ Reporte SECTUR</button>
          </div>
        </div>
        <div class="card"><div class="card-header"><h3>🔗 Links de Registro</h3></div>
          <div style="padding:1.2rem">
            <p style="font-size:.82rem;color:var(--muted);margin-bottom:1rem">Genera y copia el link para enviar por WhatsApp al huésped.</p>
            <div class="field"><label>Propiedad</label><select id="linkPropSelect" onchange="generateLink()"><option value="">— Elige —</option></select></div>
            <div id="linkResult" style="display:none">
              <div class="link-box"><div class="link-text" id="linkUrl">—</div><button class="link-copy-btn" id="linkCopyBtn" onclick="copyLink()">Copiar</button></div>
              <br><a id="whatsappLink" href="#" target="_blank"><button class="btn btn-secondary btn-sm">📱 WhatsApp</button></a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- VISITAS DE GUÍAS: visitas, lugares y tiempo por zona de las guías públicas (api/analytics.php) -->
    <div class="view" id="view-visits">
      <div class="sec-header">
        <div class="sec-title">Visitas <em>de guías</em></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <select class="search-select" id="visitsPage" onchange="loadVisits()" aria-label="Guía"></select>
          <select class="search-select" id="visitsDays" onchange="loadVisits()" aria-label="Periodo"><option value="7">Últimos 7 días</option><option value="30" selected>Últimos 30 días</option><option value="90">Últimos 90 días</option></select>
        </div>
      </div>
      <div id="visitsEmpty" class="card viz-empty" style="display:none"></div>
      <div id="visitsData">
        <div class="stats-grid" style="margin-bottom:0">
          <div class="stat-card"><span class="stat-val" id="vz-views">—</span><div class="stat-label">Visitas</div></div>
          <div class="stat-card"><span class="stat-val" id="vz-visitors">—</span><div class="stat-label">Visitantes únicos</div></div>
          <div class="stat-card"><span class="stat-val" id="vz-avg">—</span><div class="stat-label">Tiempo promedio por visita</div></div>
          <div class="stat-card"><span class="stat-val sm" id="vz-top">—</span><div class="stat-label">Zona más vista</div></div>
        </div>
        <div class="card" style="margin-top:16px"><div class="card-header"><h3>Visitas por día</h3></div>
          <div class="viz-body"><div class="vbars" id="vz-days"></div><div class="vaxis" id="vz-days-axis"></div></div>
        </div>
        <div class="viz-grid">
          <div class="card"><div class="card-header"><h3>Desde dónde la consultan</h3></div>
            <div class="viz-body"><p class="viz-note">Ciudad aproximada según la conexión de internet del visitante.</p><div id="vz-places"></div></div>
          </div>
          <div class="card"><div class="card-header"><h3>Dónde pasan más tiempo</h3></div>
            <div class="viz-body"><p class="viz-note">Parte del tiempo total que cada zona de la página estuvo en pantalla.</p><div id="vz-sections"></div></div>
          </div>
        </div>
        <div class="card" style="margin-top:16px"><div class="card-header"><h3>A qué le hacen clic</h3></div>
          <div class="viz-body"><p class="viz-note">Botones y enlaces de la guía, del más al menos usado.</p><div id="vz-clicks"></div></div>
        </div>
      </div>
      <div class="viz-tip" id="vizTip"></div>
    </div>

    <!-- ADMIN SaaS -->
    <!-- USUARIOS: varias personas entran a la misma cuenta (api/users.php) -->
    <div class="view" id="view-users">
      <div class="sec-header"><div class="sec-title">Usuarios <em>de la cuenta</em></div><button class="btn btn-primary" id="btnAddUser" onclick="openUserModal()" style="display:none">＋ Agregar usuario</button></div>
      <p style="color:var(--muted);font-size:14px;margin:-4px 0 16px">Cada usuario entra con su propio correo y contraseña y ve las mismas propiedades, huéspedes y reservaciones.</p>
      <div class="card"><div class="tbl-wrap"><table><thead><tr><th>Usuario</th><th>Rol</th><th>Último acceso</th><th></th></tr></thead><tbody id="usersBody"><tr class="loading-row"><td colspan="4"><span class="spinner"></span></td></tr></tbody></table></div></div>
    </div>

    <div class="view" id="view-admin">
      <div class="sec-header"><div class="sec-title">Clientes <em>SaaS</em></div><span id="totalTenantsCount" style="font-size:14px;color:var(--muted)"></span></div>
      <div class="card"><div class="tbl-wrap"><table><thead><tr><th>Nombre</th><th>Email</th><th>Plan</th><th>Estado</th><th>Registro</th><th></th></tr></thead><tbody id="adminTenantsBody"><tr class="loading-row"><td colspan="6"><span class="spinner"></span></td></tr></tbody></table></div></div>
    </div>
  </div>
</div>

<!-- MODAL USUARIO -->
<div class="modal-overlay" id="userModal">
  <div class="modal">
    <div class="modal-header"><h2>Agregar usuario</h2><button class="modal-close" onclick="closeUserModal()" aria-label="Cerrar">✕</button></div>
    <form class="modal-body" id="userForm" onsubmit="event.preventDefault();saveUser()" novalidate>
      <div class="login-error" id="userError" role="alert"></div>
      <div class="field"><label for="uEmail">Correo electrónico</label><input type="email" id="uEmail" autocomplete="off" placeholder="persona@correo.com" /></div>
      <div class="field"><label for="uName">Nombre <span style="color:var(--muted);font-weight:400">(opcional)</span></label><input type="text" id="uName" autocomplete="off" /></div>
      <div class="field-row">
        <div class="field"><label for="uPass">Contraseña</label><input type="password" id="uPass" autocomplete="new-password" placeholder="Mínimo 8 caracteres" oninput="checkUserPasswords()" /></div>
        <div class="field"><label for="uPass2">Confirma la contraseña</label><input type="password" id="uPass2" autocomplete="new-password" placeholder="Escríbela otra vez" oninput="checkUserPasswords()" /></div>
      </div>
      <span class="field-hint" id="uHint" aria-live="polite" style="display:block;margin:-8px 0 12px"></span>
      <div class="field"><label for="uRole">Rol</label><select id="uRole"><option value="member">Miembro: usa el panel</option><option value="owner">Dueño: además administra usuarios</option></select></div>
    </form>
    <div class="modal-footer"><button class="btn btn-ghost" onclick="closeUserModal()">Cancelar</button><button class="btn btn-primary" id="btnSaveUser" onclick="saveUser()" disabled>Agregar usuario</button></div>
  </div>
</div>

<!-- MODAL PROPIEDAD -->
<div class="modal-overlay" id="propModal">
  <div class="modal">
    <div class="modal-header"><h2 id="propModalTitle">Nueva Propiedad</h2><button class="modal-close" onclick="closePropModal()">✕</button></div>
    <div class="modal-body">
      <input type="hidden" id="editPropId" />
      <div class="field-row"><div class="field"><label>Nombre *</label><input type="text" id="propName" placeholder="Ej. Depto. Malecón 4B" /></div><div class="field"><label>Emoji</label><input type="text" id="propEmoji" placeholder="🏠" maxlength="4" /></div></div>
      <div class="field"><label>Dirección</label><input type="text" id="propAddress" placeholder="Calle, número, colonia" /></div>
      <div class="field-row"><div class="field"><label>Ciudad *</label><input type="text" id="propCity" placeholder="Ej. Boca del Río" /></div><div class="field"><label>Estado</label><select id="propState"><option>Veracruz</option><option>CDMX</option><option>Jalisco</option><option>Nuevo León</option><option>Quintana Roo</option><option>Otro</option></select></div></div>
      <div class="field-row"><div class="field"><label>Cap. máx. personas</label><input type="number" id="propMaxPersons" value="6" min="1" max="20" /></div><div class="field"><label>Depósito garantía</label><input type="text" id="propDeposit" placeholder="$5,000 MXN" /></div></div>
      <div class="field-row"><div class="field"><label>Check-in</label><input type="text" id="propCheckin" placeholder="3:00 pm" /></div><div class="field"><label>Check-out</label><input type="text" id="propCheckout" placeholder="12:00 pm" /></div></div>
      <div class="field"><label>Tema visual del formulario</label><select id="propCssClass"><option value="prop-bocadelrio">🌊 Costera — Boca del Río</option><option value="prop-xalapa">🌿 Montaña — Xalapa</option><option value="prop-default">⬜ Neutro</option></select></div>
      <div class="field"><label for="propIcal">Calendario de Airbnb (link iCal)</label><input type="url" id="propIcal" placeholder="https://www.airbnb.mx/calendar/ical/….ics?t=…" autocomplete="off" /><span class="field-hint">En Airbnb: Calendario → Disponibilidad → Conectar calendarios → Exportar calendario. Las reservaciones se importan solas cada 30 minutos.</span></div>
    </div>
    <div class="modal-footer"><button class="btn btn-ghost" onclick="closePropModal()">Cancelar</button><button class="btn btn-primary" onclick="saveProp()">Guardar</button></div>
  </div>
</div>

<!-- MODAL HUÉSPED -->
<div class="modal-overlay" id="guestModal">
  <div class="modal" style="max-width:680px">
    <div class="modal-header"><h2 id="guestModalTitle">Detalle de Huésped</h2><button class="modal-close" onclick="closeGuestModal()">✕</button></div>
    <div class="modal-body" id="guestModalBody">—</div>
    <div class="modal-footer">
      <button class="btn btn-danger btn-sm" id="btnDeleteGuest" onclick="confirmDeleteGuest()">🗑 Eliminar</button>
      <button class="btn btn-secondary btn-sm" id="btnVerifyGuest" onclick="toggleVerifyGuest()">✓ Verificar</button>
      <button class="btn btn-ghost" onclick="closeGuestModal()">Cerrar</button>
    </div>
  </div>
</div>

<!-- MODAL RESERVACIÓN -->
<div class="modal-overlay" id="bookingModal">
  <div class="modal" style="max-width:560px">
    <div class="modal-header"><h2>Nueva Reservación</h2><button class="modal-close" onclick="closeBookingModal()">✕</button></div>
    <div class="modal-body">

      <div class="field"><label>Propiedad *</label>
        <select id="bookingProp"><option value="">— Selecciona —</option></select>
      </div>
      <div class="field">
        <label>Nº Reservación Airbnb <span style="color:var(--muted);font-size:.7rem">ej. HM1234567890</span></label>
        <input type="text" id="bookingReservationCode" placeholder="HM1234567890" style="text-transform:uppercase" oninput="this.value=this.value.toUpperCase()" />
      </div>
      <div class="field"><label>Nombre del huésped *</label>
        <input type="text" id="bookingGuestName" placeholder="Nombre completo" />
      </div>
      <div class="field"><label>Email del huésped</label>
        <input type="email" id="bookingGuestEmail" placeholder="correo@ejemplo.com" />
      </div>
      <div class="field-row">
        <div class="field"><label>Check-in *</label><input type="date" id="bookingCheckin" oninput="previewLink()" /></div>
        <div class="field"><label>Check-out *</label><input type="date" id="bookingCheckout" oninput="previewLink()" /></div>
      </div>
      <div class="field-row">
        <div class="field"><label>Adultos</label><input type="number" id="bookingAdults" value="1" min="1" /></div>
        <div class="field"><label>Menores</label><input type="number" id="bookingMinors" value="0" min="0" /></div>
      </div>
      <div class="field"><label>Plataforma</label>
        <select id="bookingPlatform">
          <option>Airbnb</option><option>Vrbo</option><option>Booking.com</option>
          <option>Directo</option><option>WhatsApp</option><option>Otro</option>
        </select>
      </div>
      <div class="field-row">
        <div class="field"><label>Código puerta edificio</label><input type="text" id="bookingBuildingAccessCode" placeholder="Ej. 2810" maxlength="32" /></div>
        <div class="field"><label>Código puerta departamento</label><input type="text" id="bookingApartmentAccessCode" placeholder="Ej. 8686#" maxlength="32" /></div>
      </div>
      <div class="field"><label>Notas internas</label>
        <textarea id="bookingNotes" rows="2" placeholder="Notas para el arrendador (no visibles al huésped)"></textarea>
      </div>

      <!-- PREVIEW DEL LINK -->
      <div id="bookingLinkPreview" style="display:none;margin-top:.5rem">
        <div style="font-size:13px;font-weight:500;color:var(--muted);margin-bottom:.6rem">
          ✦ Link de registro para el huésped
        </div>
        <div style="background:var(--surface-2);border:1px solid var(--line);border-radius:8px;padding:.8rem 1rem;display:flex;align-items:center;gap:.7rem;flex-wrap:wrap">
          <div id="bookingLinkText" style="font-family:var(--font-mono);font-size:13px;color:var(--accent);flex:1;word-break:break-all">—</div>
          <button onclick="copyBookingLink()" style="background:var(--action);border:none;color:var(--action-ink);padding:.45rem .8rem;border-radius:8px;cursor:pointer;font-family:var(--font);font-size:13px;font-weight:500;white-space:nowrap;transition:all .2s" id="copyBookingLinkBtn">Copiar</button>
        </div>
        <div style="display:flex;gap:.6rem;margin-top:.7rem;flex-wrap:wrap">
          <a id="bookingWhatsappLink" href="#" target="_blank">
            <button class="btn btn-secondary btn-sm">📱 WhatsApp</button>
          </a>
          <a id="bookingEmailLink" href="#" target="_blank">
            <button class="btn btn-ghost btn-sm">✉️ Email</button>
          </a>
          <a id="bookingAccessLink" href="#" target="_blank">
            <button class="btn btn-ghost btn-sm">🔑 Instrucciones de acceso</button>
          </a>
        </div>
      </div>

    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeBookingModal()">Cancelar</button>
      <button class="btn btn-secondary" onclick="previewLink()">🔗 Ver link</button>
      <button class="btn btn-primary" onclick="saveBooking()">Guardar reservación</button>
    </div>
  </div>
</div>

<!-- MODAL CÓDIGOS DE ACCESO -->
<div class="modal-overlay" id="accessCodesModal">
  <div class="modal" style="max-width:480px">
    <div class="modal-header"><h2>Códigos de acceso</h2><button class="modal-close" onclick="closeAccessCodesModal()">✕</button></div>
    <div class="modal-body">
      <input type="hidden" id="accessCodesBookingId" />
      <p style="font-size:.82rem;color:var(--muted);margin-bottom:1rem">Actualiza los códigos que corresponden a esta reservación.</p>
      <div class="field"><label>Puerta de acceso al edificio</label><input type="text" id="accessBuildingCode" maxlength="32" placeholder="Ej. 2810" /></div>
      <div class="field"><label>Puerta del departamento</label><input type="text" id="accessApartmentCode" maxlength="32" placeholder="Ej. 8686#" /></div>
    </div>
    <div class="modal-footer"><button class="btn btn-ghost" onclick="closeAccessCodesModal()">Cancelar</button><button class="btn btn-primary" onclick="saveAccessCodes()">Guardar códigos</button></div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
// ═══════════════════════════════════════════════
// PHP API ROUTER — mapea llamadas al backend PHP
// homi.sofiai.com.mx/api/*.php
// ═══════════════════════════════════════════════
const BASE_PATH = '<?php echo rtrim(dirname($_SERVER["SCRIPT_NAME"]), "/"); ?>';

function phpUrl(method, path) {
  const base = window.location.origin + BASE_PATH;
  if (path.includes('/auth/login'))    return base + '/api/auth.php?action=login';
  if (path.includes('/auth/register')) return base + '/api/auth.php?action=register';
  if (path.includes('/auth/me'))       return base + '/api/auth.php?action=me';
  if (path === '/dashboard')           return base + '/api/dashboard.php';
  if (path === '/properties')          return base + '/api/properties.php';
  if (path === '/bookings')            return base + '/api/bookings.php';
  if (path === '/admin/tenants')       return base + '/api/admin.php';
  if (path === '/users')               return base + '/api/users.php';
  if (path === '/ical')                return base + '/api/ical.php';
  if (path.startsWith('/analytics'))   return base + '/api/analytics.php' + (path.includes('?') ? path.substring(path.indexOf('?')) : '');
  if (path.startsWith('/ical/'))       return base + '/api/ical.php?propertyId=' + encodeURIComponent(path.split('/')[2]);
  if (path.startsWith('/users/'))      return base + '/api/users.php?id=' + encodeURIComponent(path.split('/')[2]);

  let m;
  // /guests?limit=X or /guests
  if (path.startsWith('/guests') && !path.match(/\/guests\/[\w-]+/)) {
    const qs = path.includes('?') ? path.substring(path.indexOf('?')) : '';
    return base + '/api/guests.php' + qs;
  }
  // /guests/UUID/docs
  m = path.match(/\/guests\/([\w-]+)\/docs/);
  if (m) return base + '/api/documents.php?guestId=' + m[1];
  // /guests/UUID/ocr — releer la identificación con IA
  m = path.match(/\/guests\/([\w-]+)\/ocr/);
  if (m) return base + '/api/ocr.php?guestId=' + m[1];
  // /guests/UUID
  m = path.match(/\/guests\/([\w-]+)$/);
  if (m) return base + '/api/guests.php?id=' + m[1];
  // /properties/UUID/link
  m = path.match(/\/properties\/([\w-]+)\/link/);
  if (m) return base + '/api/properties.php?id=' + m[1] + '&action=link';
  // /properties/UUID
  m = path.match(/\/properties\/([\w-]+)$/);
  if (m) return base + '/api/properties.php?id=' + m[1];
  // /bookings/UUID
  m = path.match(/\/bookings\/([\w-]+)$/);
  if (m) return base + '/api/bookings.php?id=' + m[1];
  // /admin/tenants/UUID
  m = path.match(/\/admin\/tenants\/([\w-]+)$/);
  if (m) return base + '/api/admin.php?id=' + m[1];
  // Short links
  if (path === '/short_links')              return base + '/api/short_links.php?action=create';
  if (path.startsWith('/short_links/list')) return base + '/api/short_links.php?action=list';

  // /properties?action=public&tenant=X&prop=Y
  if (path.includes('/properties') && path.includes('action=public')) {
    return base + '/api/properties.php' + path.substring(path.indexOf('?'));
  }
  return base + '/api' + path;
}

const IDLE_TIMEOUT_MS = 30 * 60 * 1000;
const LAST_ACTIVITY_KEY = 'mh_last_activity';
let TOKEN = localStorage.getItem('mh_token') || null;
let ME;
try { ME = JSON.parse(localStorage.getItem('mh_me') || 'null'); }
catch { ME = null; }
const lastActivity = Number(localStorage.getItem(LAST_ACTIVITY_KEY) || 0);
if (TOKEN && (!lastActivity || Date.now() - lastActivity >= IDLE_TIMEOUT_MS)) {
  TOKEN = null;
  ME = null;
  localStorage.removeItem('mh_token');
  localStorage.removeItem('mh_me');
  localStorage.removeItem(LAST_ACTIVITY_KEY);
}
let PROPERTIES = [], ALL_GUESTS = [], BOOKINGS = [], currentGuestId = null;

function clearSession(message = '') {
  TOKEN = null;
  ME = null;
  localStorage.removeItem('mh_token');
  localStorage.removeItem('mh_me');
  localStorage.removeItem(LAST_ACTIVITY_KEY);
  document.cookie='mh_token=;path=/;max-age=0';
  document.getElementById('loginScreen').style.display = 'flex';
  if (message) showLErr(message);
}

function recordActivity() {
  if (!TOKEN) return;
  localStorage.setItem(LAST_ACTIVITY_KEY, String(Date.now()));
}

['click', 'keydown', 'mousemove', 'touchstart'].forEach(eventName => {
  document.addEventListener(eventName, recordActivity, { passive: true });
});
setInterval(() => {
  if (TOKEN && Date.now() - Number(localStorage.getItem(LAST_ACTIVITY_KEY) || 0) >= IDLE_TIMEOUT_MS) {
    clearSession('Sesión cerrada por inactividad.');
  }
}, 60 * 1000);

async function api(method, path, body) {
  const url  = phpUrl(method, path);
  const opts = { method, headers: { 'Content-Type': 'application/json', ...(TOKEN ? { Authorization: `Bearer ${TOKEN}` } : {}) } };
  if (body) opts.body = JSON.stringify(body);
  const r    = await fetch(url, opts);
  const data = await r.json().catch(() => ({}));
  if (r.status === 401 && TOKEN) {
    clearSession('Tu sesión expiró. Inicia sesión nuevamente.');
  }
  if (!r.ok) throw new Error(data.error || `Error ${r.status}`);
  return data;
}

async function doLogin() {
  const email = document.getElementById('loginEmail').value.trim();
  const pwd   = document.getElementById('loginPassword').value;
  if (!email || !pwd) { showLErr('Completa todos los campos'); return; }
  const btn = document.getElementById('loginBtn');
  btn.innerHTML = '<span class="spinner"></span>'; btn.disabled = true;
  try {
    const d = await api('POST', '/auth/login', { email, password: pwd });
    setSession(d.token, d.tenant);
    document.getElementById('loginScreen').style.display = 'none';
    initApp();
  } catch(e) { showLErr(e.message); }
  finally { btn.innerHTML = 'Iniciar sesión'; btn.disabled = false; }
}
function showLErr(m) { const e=document.getElementById('loginError'); e.textContent=m; e.classList.add('show'); setTimeout(()=>e.classList.remove('show'),5000); }
function setSession(t,u) { TOKEN=t; ME=u; localStorage.setItem('mh_token',t); localStorage.setItem('mh_me',JSON.stringify(u)); recordActivity(); }
function doLogout() { clearSession(); location.reload(); }

// ── Acceso: alterna entre iniciar sesión y crear cuenta ──
function showAuth(mode) {
  const reg = mode === 'register';
  document.getElementById('loginForm').hidden = reg;
  document.getElementById('registerForm').hidden = !reg;
  document.getElementById('authSubtitle').textContent = reg ? 'Crea tu cuenta de anfitrión' : 'Panel del anfitrión';
  document.getElementById(reg ? 'regEmail' : 'loginEmail').focus();
  history.replaceState(null, '', reg ? '#registro' : location.pathname + location.search);
}
function checkRegPasswords() {
  const p1 = document.getElementById('regPassword').value, p2el = document.getElementById('regPassword2'), p2 = p2el.value;
  const hint = document.getElementById('regHint');
  let msg = '', cls = '';
  if (p1 && p1.length < 8) { msg = 'La contraseña necesita al menos 8 caracteres'; cls = 'bad'; }
  else if (p2 && p1 !== p2) { msg = 'Las contraseñas no coinciden'; cls = 'bad'; }
  else if (p1 && p2 && p1 === p2) { msg = 'Las contraseñas coinciden'; cls = 'ok'; }
  hint.textContent = msg; hint.className = 'field-hint ' + cls;
  p2el.classList.toggle('bad', !!p2 && p1 !== p2);
  document.getElementById('registerBtn').disabled = !(p1.length >= 8 && p1 === p2);
}
function showRErr(m) { const e=document.getElementById('registerError'); e.textContent=m; e.classList.add('show'); }
async function doRegister() {
  const email = document.getElementById('regEmail').value.trim().toLowerCase();
  const p1 = document.getElementById('regPassword').value, p2 = document.getElementById('regPassword2').value;
  document.getElementById('registerError').classList.remove('show');
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showRErr('Escribe un correo válido'); return; }
  if (p1.length < 8) { showRErr('La contraseña necesita al menos 8 caracteres'); return; }
  if (p1 !== p2) { showRErr('Las contraseñas no coinciden'); return; }
  const btn = document.getElementById('registerBtn');
  btn.innerHTML = '<span class="spinner"></span>'; btn.disabled = true;
  try {
    const d = await api('POST', '/auth/register', { email, password: p1, passwordConfirm: p2 });
    setSession(d.token, d.tenant);
    history.replaceState(null, '', location.pathname);
    document.getElementById('loginScreen').style.display = 'none';
    initApp(); toast('Cuenta creada. Bienvenido a Homi', 'success');
  } catch(e) { showRErr(e.message); }
  finally { btn.innerHTML = 'Crear mi cuenta'; checkRegPasswords(); }
}
// El home enlaza a backoffice.php#registro para abrir directo la vista de crear cuenta
window.addEventListener('DOMContentLoaded', () => { if (!(TOKEN && ME) && location.hash === '#registro') showAuth('register'); });

function initApp() {
  if(!TOKEN||!ME){document.getElementById('loginScreen').style.display='flex';return;}
  document.getElementById('tenantName').textContent=(ME.name||'—');
  document.getElementById('tenantEmail').textContent=(ME.email||'—');
  document.getElementById('tenantAvatar').textContent=(ME.name||'?')[0].toUpperCase();
  document.getElementById('planBadge').textContent='Plan '+(ME.plan||'Basic');
  if(ME.role==='superadmin'){document.getElementById('adminSection').style.display='';document.getElementById('nav-admin').style.display='';}
  // index.php lee esta cookie para saber si hay sesión (el token vive en localStorage)
  document.cookie='mh_token='+TOKEN+';path=/;SameSite=Lax';
  loadDashboard(); loadProperties(); showDashList('bookings');
  // Al recargar se vuelve a la sección que estaba abierta (showView la deja en el #hash)
  const v=location.hash.slice(1);
  if(v&&v!=='dashboard'&&VIEW_TITLES[v]&&(v!=='admin'||ME.role==='superadmin')) showView(v);
}
window.addEventListener('load',()=>{if(TOKEN&&ME){document.getElementById('loginScreen').style.display='none';initApp();}});

const VIEW_TITLES={dashboard:'Dashboard',properties:'Propiedades',guests:'Huéspedes',bookings:'Reservaciones',reports:'Reportes',users:'Usuarios',visits:'Visitas de guías',admin:'Clientes SaaS'};
function showView(name){
  document.querySelectorAll('.view').forEach(v=>v.classList.remove('active'));
  document.getElementById('view-'+name)?.classList.add('active');
  document.querySelectorAll('.nav-item').forEach(n=>n.classList.remove('active'));
  document.getElementById('nav-'+name)?.classList.add('active');
  document.getElementById('pageTitle').textContent=VIEW_TITLES[name]||name;
  closeSidebar();
  if(location.hash!=='#'+name) history.replaceState(null,'',name==='dashboard'?location.pathname+location.search:'#'+name);
  if(name==='guests')   loadGuests();
  if(name==='bookings') loadBookings();
  if(name==='reports')  populateReportFilters();
  if(name==='admin')    loadAdminTenants();
  if(name==='users')    loadUsers();
  if(name==='visits')   loadVisits();
}
function refreshCurrentView(){const a=document.querySelector('.nav-item.active');if(!a)return;const id=a.id.replace('nav-','');if(id==='dashboard')loadDashboard();else showView(id);}
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show');}
function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('show');}

// ── Visitas de guías (api/analytics.php; los datos los manda track.js desde la guía) ──
function fmtSecs(s){s=Math.round(s||0);if(s<60)return s+' s';const m=Math.floor(s/60),r=s%60;return m+' min'+(r?' '+r+' s':'');}
function vizDay(iso,long){const d=new Date(iso+'T12:00:00');return d.toLocaleDateString('es-MX',long?{weekday:'short',day:'numeric',month:'short'}:{day:'numeric',month:'short'});}
function vizTip(ev,html){const t=document.getElementById('vizTip');if(!html){t.style.display='none';return;}t.innerHTML=html;t.style.display='block';const r=ev.currentTarget.getBoundingClientRect();const w=t.offsetWidth;t.style.left=Math.max(8,Math.min(window.innerWidth-w-8,r.left+r.width/2-w/2))+'px';t.style.top=Math.max(8,r.top-t.offsetHeight-6)+'px';}
// Barras horizontales: nombre, valor y barra proporcional al mayor
function vizHBars(el,rows,emptyMsg){
  if(!rows.length){el.innerHTML='<div class="viz-empty">'+emptyMsg+'</div>';return;}
  const max=Math.max(...rows.map(r=>r.n))||1;
  el.innerHTML=rows.map(r=>`<div class="hbar"><div class="hbar-name" title="${escapeHtml(r.title||'')}">${r.name}</div><div class="hbar-val">${r.val}</div><div class="hbar-track"><div class="hbar-fill" style="width:${(r.n*100/max).toFixed(1)}%"></div></div></div>`).join('');
}
async function loadVisits(){
  const pageSel=document.getElementById('visitsPage'),days=document.getElementById('visitsDays').value;
  const empty=document.getElementById('visitsEmpty'),data=document.getElementById('visitsData');
  try{
    const d=await api('GET','/analytics?days='+days+(pageSel.value?'&page='+encodeURIComponent(pageSel.value):''));
    if(!d.pages.length){pageSel.style.display='none';data.style.display='none';empty.style.display='';empty.textContent='Todavía no hay guías con registro de visitas en esta cuenta.';return;}
    pageSel.innerHTML=d.pages.map(p=>`<option value="${escapeHtml(p.slug)}"${p.slug===d.page?' selected':''}>${escapeHtml(p.title)}</option>`).join('');
    pageSel.style.display=d.pages.length>1?'':'none';
    empty.style.display='none';data.style.display='';
    const t=d.totals;
    document.getElementById('vz-views').textContent=t.views;
    document.getElementById('vz-visitors').textContent=t.visitors;
    document.getElementById('vz-avg').textContent=t.views?fmtSecs(t.avgSeconds):'—';
    document.getElementById('vz-top').textContent=d.sections.length?d.sections[0].name:'—';
    // Visitas por día
    const max=Math.max(...d.byDay.map(x=>x.views),1),box=document.getElementById('vz-days');
    box.innerHTML='<div class="vmax">'+max+'</div>'+d.byDay.map((x,i)=>`<div class="vcol" tabindex="0" data-i="${i}"><div class="vbar" style="height:${(x.views*100/max).toFixed(1)}%"></div></div>`).join('');
    box.querySelectorAll('.vcol').forEach(c=>{const x=d.byDay[c.dataset.i];const show=ev=>vizTip(ev,`<b>${vizDay(x.date,true)}</b><br>${x.views} visitas · ${x.visitors} visitantes`);c.addEventListener('mouseenter',show);c.addEventListener('focus',show);c.addEventListener('mouseleave',ev=>vizTip(ev));c.addEventListener('blur',ev=>vizTip(ev));});
    const n=d.byDay.length;
    document.getElementById('vz-days-axis').innerHTML=[0,Math.floor((n-1)/2),n-1].map(i=>'<span>'+vizDay(d.byDay[i].date)+'</span>').join('');
    // Lugares
    vizHBars(document.getElementById('vz-places'),d.places.map(p=>{
      const place=p.country?[p.city,p.region].filter(Boolean).filter((v,i,a)=>a.indexOf(v)===i).join(', '):'';
      return {n:p.views,title:[place,p.country].filter(Boolean).join(' · '),
        name:p.country?(place?escapeHtml(place)+' <small>· '+escapeHtml(p.country)+'</small>':escapeHtml(p.country)):'<small>Ubicación desconocida</small>',
        val:p.views+' <small>visitas</small>'};
    }),'Sin visitas en este periodo.');
    // Zonas de la página
    vizHBars(document.getElementById('vz-sections'),d.sections.map(s=>({n:s.seconds,title:s.name,name:escapeHtml(s.name),
      val:Math.round(s.share)+'% <small>· '+fmtSecs(s.avgSeconds)+' en promedio</small>'})),'Aún no hay tiempo medido en este periodo.');
    // Clics en botones y enlaces
    vizHBars(document.getElementById('vz-clicks'),(d.clicks||[]).map(c=>({n:c.clicks,title:c.name,name:escapeHtml(c.name),
      val:c.clicks+' <small>clics · en '+c.views+' visitas</small>'})),'Aún no hay clics registrados en este periodo.');
  }catch(e){toast(e.message,'error');}
}

async function loadDashboard(){
  try{
    const d=await api('GET','/dashboard');
    document.getElementById('stat-props').textContent=d.totalProperties;
    document.getElementById('stat-guests').textContent=d.totalGuests;
    document.getElementById('stat-verified').textContent=d.verifiedGuests;
    document.getElementById('stat-bookings').textContent=d.activeBookings;
    const tbody=document.getElementById('recentGuestsBody');
    if(!d.recentGuests?.length){tbody.innerHTML='<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:2rem">Sin huéspedes aún</td></tr>';}
    else{tbody.innerHTML=d.recentGuests.map(g=>`<tr><td><span class="td-mono">${g.folio||'—'}</span></td><td><div class="td-name">${g.nombre||'—'}</div><div class="td-sub">${g.email||''}</div></td><td>${g.property||'—'}</td><td><span class="td-mono">${g.checkin||'—'}</span></td><td>${g.verified?'<span class="badge badge-green">✓ Verificado</span>':'<span class="badge badge-gold">Pendiente</span>'}</td></tr>`).join('');}
    const ptbody=document.getElementById('propStatsBody');
    if(!d.byProperty?.length){ptbody.innerHTML='<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:2rem">Sin propiedades</td></tr>';}
    else{ptbody.innerHTML=d.byProperty.map(p=>`<tr><td class="td-name">${p.name}</td><td>${p.city}</td><td><span class="td-mono" style="color:var(--accent)">${p.guestCount}</span></td><td><span class="td-mono" style="color:var(--gold)">${p.bookingCount}</span></td><td><button class="btn btn-secondary btn-sm" onclick="showView('guests')">Ver →</button></td></tr>`).join('');}
  }catch(e){toast('Error dashboard: '+e.message,'error');}
}

// Tarjetas del dashboard: al dar clic muestran su listado en la tabla de abajo
const DASH_LISTS={
  props:{title:'Propiedades',view:'properties',cols:['<th>Propiedad</th>','<th>Ciudad</th>','<th>Máx pers.</th>','<th>Estado</th>'],load:async()=>(await api('GET','/properties')).map(p=>[`<span class="td-name">${escapeHtml(p.name||'—')}</span>`,escapeHtml(p.city||'—'),p.maxPersons||'—',p.active?'<span class="badge badge-green">Activa</span>':'<span class="badge badge-coral">Inactiva</span>'])},
  guests:{title:'Huéspedes',view:'guests',cols:['<th>Folio</th>','<th>Huésped</th>','<th>Propiedad</th>','<th>Check-in</th>','<th>Estado</th>'],load:()=>dashGuests(false)},
  verified:{title:'Verificados',view:'guests',cols:['<th>Folio</th>','<th>Huésped</th>','<th>Propiedad</th>','<th>Check-in</th>','<th>Estado</th>'],load:()=>dashGuests(true)},
  bookings:{title:'Reservaciones',view:'bookings',cols:['<th>Nº Reservación</th>','<th>Propiedad</th>','<th>Huésped</th>','<th>Check-in</th>','<th>Check-out</th>'],load:async()=>(await api('GET','/bookings')).filter(b=>b.status==='confirmed').map(b=>[`<span class="badge badge-blue">${escapeHtml(b.reservationCode||'—')}</span>`,escapeHtml(b.propertyName||'—'),escapeHtml(b.guestName||(b.fromCalendar?'Huésped de '+(b.platform||'Airbnb'):'—')),`<span class="td-mono">${escapeHtml(b.checkin||'—')}</span>`,`<span class="td-mono">${escapeHtml(b.checkout||'—')}</span>`])}
};
async function dashGuests(onlyVerified){
  return (await api('GET','/guests?limit=200')).filter(g=>!onlyVerified||g.verified).map(g=>[`<span class="td-mono">${escapeHtml(g.folio||'—')}</span>`,`<div class="td-name">${escapeHtml((g.nombre||'')+' '+(g.apellidoP||''))}</div><div class="td-sub">${escapeHtml(g.email||'')}</div>`,escapeHtml(g.propertyName||'—'),`<span class="td-mono">${escapeHtml(g.checkin||'—')}</span>`,g.verified?'<span class="badge badge-green">Verificado</span>':'<span class="badge badge-gold">Pendiente</span>']);
}
async function showDashList(kind){
  const l=DASH_LISTS[kind], body=document.getElementById('dashListBody'), n=l.cols.length;
  document.querySelectorAll('.stat-card[data-list]').forEach(c=>c.classList.toggle('selected',c.dataset.list===kind));
  document.getElementById('dashListTitle').textContent=l.title;
  document.getElementById('dashListMore').onclick=()=>showView(l.view);
  document.getElementById('dashListHead').innerHTML='<tr>'+l.cols.join('')+'</tr>';
  body.innerHTML=`<tr class="loading-row"><td colspan="${n}"><span class="spinner"></span></td></tr>`;
  try{
    const rows=await l.load();
    body.innerHTML=rows.length?rows.map(r=>'<tr>'+r.map(c=>`<td>${c}</td>`).join('')+'</tr>').join(''):`<tr><td colspan="${n}" style="text-align:center;color:var(--muted);padding:2rem">Sin registros</td></tr>`;
  }catch(e){body.innerHTML='';toast('Error: '+e.message,'error');}
}
document.addEventListener('click',e=>{const c=e.target.closest('.stat-card[data-list]');if(c)showDashList(c.dataset.list);});
document.addEventListener('keydown',e=>{const c=e.target.closest?.('.stat-card[data-list]');if(c&&(e.key==='Enter'||e.key===' ')){e.preventDefault();showDashList(c.dataset.list);}});

async function loadProperties(){
  try{PROPERTIES=await api('GET','/properties');renderProperties();populatePropertySelects();}
  catch(e){toast('Error propiedades: '+e.message,'error');}
}
function renderProperties(){
  const grid=document.getElementById('propsGrid');
  if(!PROPERTIES.length){grid.innerHTML='<div class="empty-state"><span class="empty-icon">🏠</span><p>Sin propiedades aún.</p><button class="btn btn-primary" onclick="openPropModal()">＋ Agregar</button></div>';return;}
  grid.innerHTML=PROPERTIES.map(p=>`<div class="prop-card">
    <div class="prop-card-top"><div class="prop-emoji">${p.emoji||'🏠'}</div><div><div class="prop-card-name">${p.name}</div><div class="prop-card-addr">${p.address||p.city+', '+p.state}</div></div></div>
    <div class="prop-card-body"><div class="prop-stat-row"><div><span class="prop-stat-val">${p.maxPersons}</span><span class="prop-stat-lbl">Máx pers.</span></div><div><span class="prop-stat-val">${p.checkinTime||'—'}</span><span class="prop-stat-lbl">Check-in</span></div><div><span class="prop-stat-val">${p.checkoutTime||'—'}</span><span class="prop-stat-lbl">Check-out</span></div></div><span class="badge ${p.active?'badge-green':'badge-coral'}">${p.active?'● Activa':'○ Inactiva'}</span></div>
    <div class="prop-card-footer">
      ${p.icalUrl?`<div class="td-sub" style="flex-basis:100%">📅 Airbnb: ${p.icalError?`<span style="color:var(--danger)">${escapeHtml(p.icalError)}</span>`:(p.icalSyncedAt?'sincronizado '+fmtDateTime(p.icalSyncedAt):'aún sin sincronizar')}</div>`:''}
      ${p.icalUrl?`<button class="btn btn-secondary btn-sm" onclick="syncCalendar('${p.propertyId}',this)">📅 Sincronizar</button>`:''}
      <button class="btn btn-secondary btn-sm" onclick="getPropLink('${p.propertyId}','${p.name.replace(/'/g,"")}')">🔗 Link</button>
      <button class="btn btn-ghost btn-sm" onclick="openEditProp('${p.propertyId}')">✏️</button>
      <button class="btn btn-danger btn-sm" onclick="deleteProp('${p.propertyId}','${p.name.replace(/'/g,"")}')">🗑</button>
    </div></div>`).join('');
}
function populatePropertySelects(){
  const opts=PROPERTIES.map(p=>`<option value="${p.propertyId}">${p.name} — ${p.city}</option>`).join('');
  ['guestPropFilter','reportPropFilter','reportSecturProp','linkPropSelect','bookingProp'].forEach(id=>{const el=document.getElementById(id);if(!el)return;const first=el.options[0];el.innerHTML='';el.appendChild(first);el.insertAdjacentHTML('beforeend',opts);});
}

async function getPropLink(propId,propName){
  try{
    // Generar link corto sin datos de huésped (solo propiedad)
    const d = await api('POST','/short_links',{ propertyId: propId });
    const url = d.shortUrl;
    document.getElementById('guestModalTitle').textContent='Link de Registro';
    document.getElementById('guestModalBody').innerHTML=`<p style="margin-bottom:.8rem;font-size:.9rem;color:var(--muted)">Propiedad: <strong style="color:var(--sand)">${propName}</strong></p>
    <div class="link-box"><div class="link-text">${url}</div><button class="link-copy-btn" onclick="navigator.clipboard.writeText('${url}');this.textContent='¡Copiado!';this.classList.add('copied');setTimeout(()=>{this.textContent='Copiar';this.classList.remove('copied')},2500)">Copiar</button></div>
    <br><a href="https://wa.me/?text=${encodeURIComponent('Hola! Completa tu registro aquí: '+url)}" target="_blank"><button class="btn btn-secondary btn-sm">📱 WhatsApp</button></a>`;
    document.getElementById('btnDeleteGuest').style.display='none';
    document.getElementById('btnVerifyGuest').style.display='none';
    document.getElementById('guestModal').classList.add('open');
  }catch(e){toast('Error: '+e.message,'error');}
}

function openPropModal(){
  document.getElementById('propModalTitle').textContent='Nueva Propiedad';
  document.getElementById('editPropId').value='';
  ['propName','propAddress','propCity','propEmoji','propCheckin','propCheckout','propDeposit','propIcal'].forEach(id=>document.getElementById(id).value='');
  document.getElementById('propMaxPersons').value='6';
  document.getElementById('propCssClass').value='prop-bocadelrio';
  document.getElementById('propState').value='Veracruz';
  document.getElementById('propModal').classList.add('open');
}
function openEditProp(propId){
  const p=PROPERTIES.find(x=>x.propertyId===propId);if(!p)return;
  document.getElementById('propModalTitle').textContent='Editar Propiedad';
  document.getElementById('editPropId').value=p.propertyId;
  document.getElementById('propName').value=p.name||'';
  document.getElementById('propAddress').value=p.address||'';
  document.getElementById('propCity').value=p.city||'';
  document.getElementById('propEmoji').value=p.emoji||'';
  document.getElementById('propCheckin').value=p.checkinTime||'';
  document.getElementById('propCheckout').value=p.checkoutTime||'';
  document.getElementById('propDeposit').value=p.depositAmount||'';
  document.getElementById('propIcal').value=p.icalUrl||'';
  document.getElementById('propMaxPersons').value=p.maxPersons||6;
  document.getElementById('propCssClass').value=p.cssClass||'prop-default';
  document.getElementById('propState').value=p.state||'Veracruz';
  document.getElementById('propModal').classList.add('open');
}
function closePropModal(){document.getElementById('propModal').classList.remove('open');}
async function saveProp(){
  const editId=document.getElementById('editPropId').value;
  const data={name:document.getElementById('propName').value.trim(),address:document.getElementById('propAddress').value.trim(),city:document.getElementById('propCity').value.trim(),state:document.getElementById('propState').value,emoji:document.getElementById('propEmoji').value||'🏠',maxPersons:parseInt(document.getElementById('propMaxPersons').value)||6,depositAmount:document.getElementById('propDeposit').value.trim(),checkinTime:document.getElementById('propCheckin').value.trim(),checkoutTime:document.getElementById('propCheckout').value.trim(),cssClass:document.getElementById('propCssClass').value};
  data.icalUrl=document.getElementById('propIcal').value.trim();
  if(data.icalUrl&&!/^https:\/\//.test(data.icalUrl)){toast('El link del calendario debe empezar con https://','error');return;}
  if(!data.name||!data.city){toast('Nombre y ciudad son obligatorios','error');return;}
  try{
    if(editId)await api('PATCH',`/properties/${editId}`,data);
    else await api('POST','/properties',data);
    toast(editId?'Propiedad actualizada ✓':'Propiedad creada ✓','success');
    closePropModal();await loadProperties();loadDashboard();
    // Al guardar un link nuevo se sincroniza de inmediato
    const saved=PROPERTIES.find(x=>editId?x.propertyId===editId:x.name===data.name);
    if(data.icalUrl&&saved)syncCalendar(saved.propertyId);
  }catch(e){toast('Error: '+e.message,'error');}
}
async function deleteProp(propId,name){
  if(!confirm(`¿Eliminar "${name}"?`))return;
  try{await api('DELETE',`/properties/${propId}`);toast('Eliminada','success');await loadProperties();loadDashboard();}
  catch(e){toast('Error: '+e.message,'error');}
}

async function loadGuests(){
  document.getElementById('guestsBody').innerHTML='<tr class="loading-row"><td colspan="8"><span class="spinner"></span></td></tr>';
  try{ALL_GUESTS=await api('GET','/guests?limit=200');renderGuests(ALL_GUESTS);}
  catch(e){toast('Error: '+e.message,'error');}
}
function renderGuests(guests){
  const tbody=document.getElementById('guestsBody');
  if(!guests.length){tbody.innerHTML='<tr><td colspan="8" style="text-align:center;color:var(--muted);padding:2rem">Sin huéspedes registrados</td></tr>';return;}
  tbody.innerHTML=guests.map(g=>{
    const occ=(parseInt(g.adultos)||0)+(parseInt(g.menores)||0);
    const hasDocs=g.documents&&Object.keys(g.documents).length>0;
    return `<tr><td><span class="td-mono">${g.folio||'—'}</span></td><td>${g.reservationCode?`<span class="badge badge-blue">${g.reservationCode}</span>`:'<span style="color:var(--muted);font-size:.75rem">—</span>'}</td><td><div class="td-name">${g.nombre||''} ${g.apellidoP||''}</div><div class="td-sub">${g.email||''}</div></td><td>${g.propertyName||'—'}</td><td><span class="td-mono">${occ||'—'}</span></td><td><span class="td-mono">${g.checkin||'—'}</span></td><td>${hasDocs?'<span class="badge badge-green">✓</span>':'<span class="badge badge-coral">Falta</span>'}</td><td>${g.verified?'<span class="badge badge-green">Verificado</span>':'<span class="badge badge-gold">Pendiente</span>'}</td><td><div class="td-actions"><button class="btn btn-secondary btn-sm btn-icon" onclick="openGuestDetail('${g.guestId}')" title="Ver detalle">👁</button><button class="btn btn-ghost btn-sm btn-icon" onclick="quickVerify('${g.guestId}',${!!g.verified})" title="Verificar">✓</button><button class="btn btn-danger btn-sm btn-icon" onclick="deleteGuestDirect('${g.guestId}','${(g.nombre||'')+' '+(g.apellidoP||'')}')" title="Eliminar huésped">🗑</button></div></td></tr>`;
  }).join('');
}
function filterGuests(){
  const q=document.getElementById('guestSearch').value.toLowerCase();
  const propId=document.getElementById('guestPropFilter').value;
  const status=document.getElementById('guestStatusFilter').value;
  renderGuests(ALL_GUESTS.filter(g=>{
    const txt=`${g.nombre} ${g.apellidoP} ${g.email} ${g.folio} ${g.reservationCode||''}`.toLowerCase();
    return(!q||txt.includes(q))&&(!propId||g.propertyId===propId)&&(!status||(status==='verified'?g.verified:!g.verified));
  }));
}
async function openGuestDetail(guestId){
  currentGuestId=guestId;
  document.getElementById('guestModalTitle').textContent='Detalle de Huésped';
  document.getElementById('guestModalBody').innerHTML='<div style="text-align:center;padding:2rem"><span class="spinner"></span></div>';
  document.getElementById('btnDeleteGuest').style.display='';
  document.getElementById('btnVerifyGuest').style.display='';
  document.getElementById('guestModal').classList.add('open');
  try{
    const[g,docs]=await Promise.all([api('GET',`/guests/${guestId}`),api('GET',`/guests/${guestId}/docs`).catch(()=>[])]);
    document.getElementById('btnVerifyGuest').textContent=g.verified?'✓ Verificado':'✓ Verificar';
    const docsHtml=docs.length?`<div class="docs-grid">${docs.map(d=>`<a href="${d.url}" target="_blank" class="doc-thumb"><span class="doc-icon">${d.filename?.match(/\.(jpg|jpeg|png|heic|webp)$/i)?'🖼':'📄'}</span><div class="doc-name">${d.docType||d.filename}</div></a>`).join('')}</div>`:'<p style="color:var(--muted);font-size:.85rem">Sin documentos subidos.</p>';
    document.getElementById('guestModalBody').innerHTML=`
      <div class="guest-detail-grid">
        <div class="detail-group"><div class="detail-group-title">Datos personales</div>${row('Nombre',`${g.nombre||''} ${g.apellidoP||''} ${g.apellidoM||''}`.trim())}${row('Email',g.email)}${row('Teléfono',g.telefono)}${row('Fecha nac.',g.fechaNac)}${row('Nacionalidad',g.nacionalidad)}${row('Ocupación',g.ocupacion)}</div>
        <div class="detail-group"><div class="detail-group-title">Identificación</div>${row('Tipo ID',g.tipoId)}${row('Número',g.numId)}${row('Vigencia',g.vigenciaId)}${row('CURP',g.curp)}</div>
        <div class="detail-group"><div class="detail-group-title">Estancia</div>${row('Propiedad',g.propertyName)}${row('Check-in',g.checkin)}${row('Check-out',g.checkout)}${row('Adultos',g.adultos)}${row('Menores',g.menores)}${row('Motivo',g.motivoVisita)}</div>
        <div class="detail-group"><div class="detail-group-title">Emergencia / Vehículo</div>${row('Contacto',g.emergNombre)}${row('Teléfono',g.emergTel)}${row('Parentesco',g.emergParentesco)}${g.vehiculoPlacas?row('Vehículo',`${g.vehiculoMarca||''} ${g.vehiculoModelo||''} — ${g.vehiculoPlacas}`):''}
        </div>
      </div>
      <div class="detail-group" style="margin-top:1rem"><div class="detail-group-title">Documentos de identidad</div>${docsHtml}</div>
      ${docs.length?ocrHtml(g):''}`;
  }catch(e){document.getElementById('guestModalBody').innerHTML=`<p style="color:var(--danger)">Error: ${e.message}</p>`;}
}
// Resultado de la lectura automática de la identificación (api/ocr.php)
function ocrHtml(g){
  const o=g.ineOcr;
  let estado;
  if(!o) estado='<p style="color:var(--muted);font-size:.85rem">Aún no se ha leído la identificación.</p>';
  else if(o.estado!=='ok') estado=`<p style="color:var(--coral);font-size:.85rem">No se pudo leer: ${escapeHtml(o.error||'error desconocido')}</p>`;
  else{
    const al=o.alertas||[];
    estado=al.length
      ?al.map(a=>`<div style="margin:.3rem 0"><span class="badge badge-gold">⚠ Revisar</span> <span style="font-size:.85rem">${escapeHtml(a)}</span></div>`).join('')
      :'<div><span class="badge badge-green">✓ Sin alertas</span> <span style="font-size:.85rem;color:var(--muted)">Los datos leídos son coherentes. Compara la foto antes de verificar.</span></div>';
    const d=o.datos||{};
    estado+=`<div style="font-size:.75rem;color:var(--muted);margin-top:.5rem">Leído ${escapeHtml((o.leidoEn||'').substring(0,16).replace('T',' '))} · ${escapeHtml(d.tipo_documento||'')} · ${escapeHtml([d.nombre,d.apellido_paterno,d.apellido_materno].filter(Boolean).join(' '))}</div>`;
  }
  const btn=g.ocrIaDisponible?`<button class="btn btn-secondary btn-sm" style="margin-top:.6rem" onclick="rereadId('${g.guestId}',this)">🔎 ${o?'Volver a leer con IA':'Leer con IA'}</button>`:'';
  return `<div class="detail-group" style="margin-top:1rem"><div class="detail-group-title">Lectura automática de la identificación</div>${estado}${btn}</div>`;
}
async function rereadId(guestId,btn){
  btn.disabled=true;btn.innerHTML='<span class="spinner"></span> Leyendo…';
  try{await api('POST',`/guests/${guestId}/ocr`);toast('Identificación leída','success');}
  catch(e){toast('Error: '+e.message,'error');}
  await loadGuests();openGuestDetail(guestId);
}
function row(k,v){return v?`<div class="detail-row"><span class="detail-key">${k}</span><span class="detail-val">${v}</span></div>`:''; }
function closeGuestModal(){document.getElementById('guestModal').classList.remove('open');currentGuestId=null;}
async function quickVerify(guestId,current){try{await api('PATCH',`/guests/${guestId}`,{verified:!current});toast(!current?'Verificado ✓':'Verificación removida','success');loadGuests();}catch(e){toast('Error: '+e.message,'error');}}
async function toggleVerifyGuest(){if(!currentGuestId)return;const g=ALL_GUESTS.find(x=>x.guestId===currentGuestId);await quickVerify(currentGuestId,!!g?.verified);openGuestDetail(currentGuestId);}
async function confirmDeleteGuest(){
  if(!currentGuestId||!confirm('¿Eliminar este huésped y sus documentos?'))return;
  try{await api('DELETE',`/guests/${currentGuestId}`);toast('Eliminado','success');closeGuestModal();loadGuests();loadDashboard();}
  catch(e){toast('Error: '+e.message,'error');}
}
function exportGuests(){exportReport('csv');}

async function loadBookings(){
  document.getElementById('bookingsBody').innerHTML='<tr class="loading-row"><td colspan="8"><span class="spinner"></span></td></tr>';
  try{
    const bookings=await api('GET','/bookings');
    BOOKINGS=bookings;
    const tbody=document.getElementById('bookingsBody');
    if(!bookings.length){tbody.innerHTML='<tr><td colspan="8" style="text-align:center;color:var(--muted);padding:2rem">Sin reservaciones</td></tr>';return;}
    tbody.innerHTML=bookings.map(b=>`<tr><td>${b.reservationCode?`<span class="badge badge-blue">${b.reservationCode}</span>`:`<span class="td-mono" style="color:var(--muted)">${b.bookingId?.substring(0,8)}…</span>`}</td><td>${b.propertyName||'—'}</td><td>${b.guestName?escapeHtml(b.guestName):(b.fromCalendar?`<span class="td-sub">Huésped de ${escapeHtml(b.platform||'Airbnb')}${b.phoneLast4?' · tel. …'+b.phoneLast4:''}</span>`:'—')}</td><td><span class="td-mono">${b.checkin||'—'}</span></td><td><span class="td-mono">${b.checkout||'—'}</span></td><td><span class="badge ${{confirmed:'badge-green',cancelled:'badge-coral',pending:'badge-gold'}[b.status]||'badge-gold'}">${b.status}</span></td><td><span class="td-sub">Edificio: ${escapeHtml(b.buildingAccessCode||'—')}<br>Depto.: ${escapeHtml(b.apartmentAccessCode||'—')}</span></td><td><div class="td-actions"><button class="btn btn-secondary btn-sm btn-icon" onclick="openAccessCodesModal('${b.bookingId}')" title="Editar códigos de acceso">🔑</button><button class="btn btn-secondary btn-sm btn-icon" onclick="getOrCreateLink('${b.bookingId}','${b.propertyId}','${b.reservationCode||''}','${b.guestName||''}','${b.guestEmail||''}','${b.checkin||''}','${b.checkout||''}',${b.adults||1},${b.minors||0})" title="Copiar link de registro">🔗</button><button class="btn btn-danger btn-sm btn-icon" onclick="cancelBooking('${b.bookingId}')" title="Cancelar reservación">✕</button><button class="btn btn-danger btn-sm btn-icon" onclick="deleteBooking('${b.bookingId}')" title="Eliminar reservación permanentemente" style="opacity:.7">🗑</button></div></td></tr>`).join('');
  }catch(e){toast('Error: '+e.message,'error');}
}
function openBookingModal(){
  populatePropertySelects();
  ['bookingReservationCode','bookingGuestName','bookingGuestEmail','bookingCheckin','bookingCheckout','bookingBuildingAccessCode','bookingApartmentAccessCode','bookingNotes'].forEach(id=>{const el=document.getElementById(id);if(el)el.value='';});
  if(document.getElementById('bookingAdults'))document.getElementById('bookingAdults').value='1';
  if(document.getElementById('bookingMinors'))document.getElementById('bookingMinors').value='0';
  const lp=document.getElementById('bookingLinkPreview');if(lp)lp.style.display='none';
  document.getElementById('bookingModal').classList.add('open');
}
function closeBookingModal(){
  document.getElementById('bookingModal').classList.remove('open');
  const btn=document.querySelector('#bookingModal .btn-primary');
  if(btn){btn.textContent='Guardar reservación';btn.style.background='';}
}

async function previewLink(bookingId){
  const propId  =document.getElementById('bookingProp').value;
  const resCode =(document.getElementById('bookingReservationCode')?.value||'').trim().toUpperCase();
  const name    =(document.getElementById('bookingGuestName')?.value||'').trim();
  const email   =(document.getElementById('bookingGuestEmail')?.value||'').trim();
  const checkin =document.getElementById('bookingCheckin')?.value||'';
  const checkout=document.getElementById('bookingCheckout')?.value||'';
  const adults  =parseInt(document.getElementById('bookingAdults')?.value||'1');
  const minors  =parseInt(document.getElementById('bookingMinors')?.value||'0');
  if(!propId){toast('Selecciona una propiedad primero','error');return null;}

  // Mostrar spinner mientras genera
  const lp=document.getElementById('bookingLinkPreview');
  if(lp){ lp.style.display='block'; document.getElementById('bookingLinkText').textContent='Generando link...'; }

  try {
    // Pedir link corto a la API
    const data = await api('POST', '/short_links', {
      propertyId:      propId,
      bookingId:       bookingId || null,
      reservationCode: resCode,
      guestName:       name,
      guestEmail:      email,
      checkin, checkout,
      adults, minors,
    });

    const url = data.shortUrl;

    if(lp){
      document.getElementById('bookingLinkText').textContent = url;
      const prop=PROPERTIES.find(p=>p.propertyId===propId);
      const propName=prop?.name||'el departamento';
      const dateRange=checkin&&checkout?` del ${checkin} al ${checkout}`:'';
      const greeting=name?`Hola ${name.split(' ')[0]}! `:'Hola! ';
      const waMsg=`${greeting}Te comparto el link para completar tu registro de hospedaje en ${propName}${dateRange} 🏠

${url}`;
      document.getElementById('bookingWhatsappLink').href='https://wa.me/?text='+encodeURIComponent(waMsg);
      const subj=`Registro de hospedaje — ${propName}`;
      const body=`${greeting}

Completa tu registro para tu estancia en ${propName}${dateRange}:

${url}

Toma menos de 5 minutos.

Gracias!`;
      document.getElementById('bookingEmailLink').href=`mailto:${email}?subject=${encodeURIComponent(subj)}&body=${encodeURIComponent(body)}`;
      document.getElementById('bookingAccessLink').href=data.accessUrl||'#';
    }
    return url;
  } catch(e) {
    toast('Error generando link: '+e.message,'error');
    if(lp) lp.style.display='none';
    return null;
  }
}

function copyBookingLink(){
  const url=document.getElementById('bookingLinkText')?.textContent;
  if(!url||url==='—')return;
  navigator.clipboard.writeText(url).then(()=>{
    const btn=document.getElementById('copyBookingLinkBtn');
    btn.textContent='¡Copiado!';btn.style.background='var(--green)';
    setTimeout(()=>{btn.textContent='Copiar';btn.style.background='var(--accent)';},2500);
    toast('Link copiado ✓','success');
  });
}

async function saveBooking(){
  const propId  =document.getElementById('bookingProp').value;
  const checkin =document.getElementById('bookingCheckin').value;
  const checkout=document.getElementById('bookingCheckout').value;
  if(!propId||!checkin||!checkout){toast('Propiedad, check-in y check-out son obligatorios','error');return;}
  const resCode  =(document.getElementById('bookingReservationCode')?.value||'').toUpperCase();
  const guestName=document.getElementById('bookingGuestName').value;
  const propName =PROPERTIES.find(p=>p.propertyId===propId)?.name||'';
  try{
    const booking = await api('POST','/bookings',{
      propertyId:propId,propertyName:propName,
      guestName,guestEmail:document.getElementById('bookingGuestEmail').value,
      checkin,checkout,
      adults:parseInt(document.getElementById('bookingAdults').value)||1,
      minors:parseInt(document.getElementById('bookingMinors').value)||0,
      platform:document.getElementById('bookingPlatform').value,
      reservationCode:resCode,
      buildingAccessCode:document.getElementById('bookingBuildingAccessCode').value.trim(),
      apartmentAccessCode:document.getElementById('bookingApartmentAccessCode').value.trim(),
      notes:document.getElementById('bookingNotes').value,
      registroLink:'',
    });
    // Regenerar link corto con el bookingId real
    const shortLink = await previewLink(booking.bookingId);
    if(shortLink && booking.bookingId){
      await api('PATCH',`/bookings/${booking.bookingId}`,{ registroLink: shortLink }).catch(()=>{});
    }
    toast('Reservación creada ✓ — comparte el link corto con tu huésped','success');
    const btn=document.querySelector('#bookingModal .btn-primary');
    if(btn){btn.textContent='✓ Guardada';btn.style.background='var(--green)';}
    setTimeout(closeBookingModal, 2000);
    loadBookings();
  }catch(e){toast('Error: '+e.message,'error');}
}
function escapeHtml(value){return String(value).replace(/[&<>'"]/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[char]));}
function openAccessCodesModal(bookingId){
  const booking=BOOKINGS.find(item=>item.bookingId===bookingId);
  if(!booking)return;
  document.getElementById('accessCodesBookingId').value=bookingId;
  document.getElementById('accessBuildingCode').value=booking.buildingAccessCode||'';
  document.getElementById('accessApartmentCode').value=booking.apartmentAccessCode||'';
  document.getElementById('accessCodesModal').classList.add('open');
}
function closeAccessCodesModal(){document.getElementById('accessCodesModal').classList.remove('open');}
async function saveAccessCodes(){
  const bookingId=document.getElementById('accessCodesBookingId').value;
  try{
    await api('PATCH',`/bookings/${bookingId}`,{
      buildingAccessCode:document.getElementById('accessBuildingCode').value.trim(),
      apartmentAccessCode:document.getElementById('accessApartmentCode').value.trim(),
    });
    closeAccessCodesModal();
    toast('Códigos de acceso actualizados ✓','success');
    loadBookings();
  }catch(e){toast('Error actualizando códigos: '+e.message,'error');}
}
// ── Genera o recupera link corto y lo muestra ────────────────
async function getOrCreateLink(bookingId, propertyId, resCode, guestName, guestEmail, checkin, checkout, adults, minors){
  const btn = event.currentTarget;
  const origHtml = btn.innerHTML;
  btn.innerHTML = '⏳'; btn.disabled = true;

  try {
    // Intentar crear link corto (si ya existe uno previo, se crea uno nuevo)
    const data = await api('POST', '/short_links', {
      propertyId,
      bookingId,
      reservationCode: resCode,
      guestName,
      guestEmail,
      checkin,
      checkout,
      adults:  parseInt(adults)  || 1,
      minors:  parseInt(minors)  || 0,
    });

    const url = data.shortUrl;

    // Guardar en la reservación para futuras ocasiones
    await api('PATCH', `/bookings/${bookingId}`, { registroLink: url }).catch(()=>{});

    // Copiar al portapapeles automáticamente
    await navigator.clipboard.writeText(url);
    btn.innerHTML = '✓'; btn.style.background = 'var(--green)';
    setTimeout(() => { btn.innerHTML = origHtml; btn.style.background = ''; btn.disabled = false; }, 2500);
    toast('Link copiado: ' + url, 'success');

    // También mostrar en modal para WhatsApp / email
    shareBookingLink(url, guestName, data.accessUrl);

  } catch(e) {
    btn.innerHTML = origHtml; btn.disabled = false;
    toast('Error generando link: ' + e.message, 'error');
  }
}

function shareBookingLink(url, guestName, accessUrl=''){
  // url puede ser ya un link corto (homi.../r/XXXXX)
  const name=(guestName||'').split(' ')[0];
  const greeting=name?'Hola '+name+'! ':'Hola! ';
  const msg=greeting+'Te comparto el link para completar tu registro de hospedaje: '+url;
  // Show a mini modal with the link
  document.getElementById('guestModalTitle').textContent='Link de Registro';
  document.getElementById('guestModalBody').innerHTML=`
    <p style="margin-bottom:.8rem;font-size:.9rem;color:var(--muted)">Comparte este link con <strong style="color:var(--sand)">${guestName||'el huésped'}</strong>:</p>
    <div style="background:var(--surface-2);border:1px solid var(--line);border-radius:8px;padding:.8rem 1rem;display:flex;align-items:center;gap:.7rem;flex-wrap:wrap;margin-bottom:1rem">
      <div style="font-family:var(--font-mono);font-size:13px;color:var(--accent);flex:1;word-break:break-all">${url}</div>
      <button onclick="navigator.clipboard.writeText('${url}');this.textContent='¡Copiado!';this.style.background='var(--green)';setTimeout(()=>{this.textContent='Copiar';this.style.background='var(--accent)'},2500)"
        style="background:var(--action);border:none;color:var(--action-ink);padding:.45rem .8rem;border-radius:8px;cursor:pointer;font-family:var(--font);font-size:13px;font-weight:500;white-space:nowrap">Copiar</button>
    </div>
    <div style="display:flex;gap:.7rem;flex-wrap:wrap">
      <a href="https://wa.me/?text=${encodeURIComponent(msg)}" target="_blank">
        <button class="btn btn-secondary btn-sm">📱 Compartir WhatsApp</button>
      </a>
      <a href="mailto:?subject=${encodeURIComponent('Registro de hospedaje')}&body=${encodeURIComponent(msg+' '+url)}" target="_blank">
        <button class="btn btn-ghost btn-sm">✉️ Enviar por email</button>
      </a>
      <a href="${accessUrl}" target="_blank">
        <button class="btn btn-ghost btn-sm">🔑 Instrucciones de acceso</button>
      </a>
    </div>`;
  document.getElementById('btnDeleteGuest').style.display='none';
  document.getElementById('btnVerifyGuest').style.display='none';
  document.getElementById('guestModal').classList.add('open');
}

async function cancelBooking(id){
  if(!confirm('¿Cancelar esta reservación?')) return;
  try{
    await api('PATCH',`/bookings/${id}`,{status:'cancelled'});
    toast('Reservación cancelada','success');
    loadBookings();
  }catch(e){toast('Error: '+e.message,'error');}
}

async function deleteBooking(id){
  if(!confirm('¿ELIMINAR esta reservación permanentemente?\nEsta acción no se puede deshacer.')) return;
  try{
    await api('DELETE',`/bookings/${id}`);
    toast('Reservación eliminada','success');
    loadBookings();
    loadDashboard();
  }catch(e){toast('Error: '+e.message,'error');}
}

async function deleteGuestDirect(guestId, nombre){
  if(!confirm(`¿ELIMINAR al huésped "${nombre.trim()}"?\nSe eliminarán también sus documentos.\nEsta acción no se puede deshacer.`)) return;
  try{
    await api('DELETE',`/guests/${guestId}`);
    toast('Huésped eliminado','success');
    // Refresh list
    ALL_GUESTS = ALL_GUESTS.filter(g => g.guestId !== guestId);
    filterGuests();
    loadDashboard();
  }catch(e){toast('Error: '+e.message,'error');}
}

function populateReportFilters(){populatePropertySelects();document.getElementById('reportMonth').value=new Date().toISOString().substring(0,7);}
async function exportReport(fmt){
  const propId=document.getElementById('reportPropFilter').value;
  const from=document.getElementById('reportFrom').value;
  const to=document.getElementById('reportTo').value;
  let guests=ALL_GUESTS.length?ALL_GUESTS:await api('GET','/guests?limit=1000').catch(()=>[]);
  if(propId)guests=guests.filter(g=>g.propertyId===propId);
  if(from)guests=guests.filter(g=>g.checkin>=from);
  if(to)guests=guests.filter(g=>g.checkin<=to);
  if(!guests.length){toast('Sin datos con esos filtros','error');return;}
  if(fmt==='csv'){
    const h=['Folio','Nombre','Apellido','Email','Teléfono','Propiedad','Check-in','Check-out','Adultos','Menores','Tipo ID','Num ID','CURP','Verificado','Fecha registro'];
    const rows=guests.map(g=>[g.folio,g.nombre,g.apellidoP,g.email,g.telefono,g.propertyName,g.checkin,g.checkout,g.adultos,g.menores,g.tipoId,g.numId,g.curp,g.verified?'Sí':'No',g.createdAt?.substring(0,10)].map(v=>`"${(v||'').toString().replace(/"/g,'""')}"`));
    download('huespedes.csv',[h,...rows].map(r=>r.join(',')).join('\n'),'text/csv');
  }else{download('huespedes.json',JSON.stringify(guests,null,2),'application/json');}
  toast(`${fmt.toUpperCase()} descargado ✓`,'success');
}
async function exportSectur(){
  const month=document.getElementById('reportMonth').value;
  const propId=document.getElementById('reportSecturProp').value;
  let guests=ALL_GUESTS.length?ALL_GUESTS:await api('GET','/guests?limit=1000').catch(()=>[]);
  if(month)guests=guests.filter(g=>g.checkin?.startsWith(month));
  if(propId)guests=guests.filter(g=>g.propertyId===propId);
  const prop=propId?PROPERTIES.find(p=>p.propertyId===propId):null;
  const h=['#','Folio','Nombre Completo','Nacionalidad','Tipo ID','Número ID','CURP','Check-in','Check-out','Adultos','Menores','Motivo','Ciudad Origen'];
  const rows=guests.map((g,i)=>[i+1,g.folio,`${g.nombre||''} ${g.apellidoP||''} ${g.apellidoM||''}`.trim(),g.nacionalidad,g.tipoId,g.numId,g.curp||'',g.checkin,g.checkout,g.adultos||1,g.menores||0,g.motivoVisita,g.ciudad].map(v=>`"${(v||'').toString().replace(/"/g,'""')}"`));
  const title=`"REPORTE NOM-010-TUR-2001 — ${prop?.name||'General'} — ${month}"`;
  download(`sectur-${month}.csv`,[title,'',h,...rows].map(r=>Array.isArray(r)?r.join(','):r).join('\n'),'text/csv');
  toast('Reporte SECTUR descargado ✓','success');
}
function download(filename,content,type){const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([content],{type}));a.download=filename;a.click();}

function generateLink(){
  const propId=document.getElementById('linkPropSelect').value;
  if(!propId){document.getElementById('linkResult').style.display='none';return;}
  const prop=PROPERTIES.find(p=>p.propertyId===propId);if(!prop)return;
  const url=`${window.location.origin}/registro.html?tenant=${ME.tenantId}&prop=${propId}`;
  document.getElementById('linkUrl').textContent=url;
  document.getElementById('linkResult').style.display='block';
  document.getElementById('whatsappLink').href=`https://wa.me/?text=${encodeURIComponent('Hola! Completa tu registro de hospedaje en '+prop.name+': '+url)}`;
}
function copyLink(){
  const url=document.getElementById('linkUrl').textContent;
  navigator.clipboard.writeText(url).then(()=>{
    const btn=document.getElementById('linkCopyBtn');
    btn.textContent='¡Copiado!';btn.classList.add('copied');
    setTimeout(()=>{btn.textContent='Copiar';btn.classList.remove('copied');},2500);
    toast('Link copiado ✓','success');
  });
}

async function loadAdminTenants(){
  try{
    const tenants=await api('GET','/admin/tenants');
    document.getElementById('totalTenantsCount').textContent=`${tenants.length} clientes`;
    document.getElementById('adminTenantsBody').innerHTML=tenants.map(t=>`<tr><td class="td-name">${t.name}</td><td><span class="td-mono">${t.email}</span></td><td><select class="plan-select-admin" onchange="updateTenantPlan('${t.tenantId}',this.value)">${['basic','pro','enterprise'].map(p=>`<option value="${p}"${t.plan===p?' selected':''}>${p}</option>`).join('')}</select></td><td><span class="badge ${t.status==='active'?'badge-green':'badge-coral'}">${t.status}</span></td><td><span class="td-mono">${t.createdAt?.substring(0,10)||'—'}</span></td><td><button class="btn btn-danger btn-sm" onclick="suspendTenant('${t.tenantId}','${t.status}')">${t.status==='active'?'Suspender':'Activar'}</button></td></tr>`).join('');
  }catch(e){toast('Error admin: '+e.message,'error');}
}
async function updateTenantPlan(tid,plan){try{await api('PATCH',`/admin/tenants/${tid}`,{plan});toast('Plan actualizado ✓','success');}catch(e){toast('Error: '+e.message,'error');}}
async function suspendTenant(tid,status){
  const ns=status==='active'?'suspended':'active';
  if(!confirm(`¿${ns==='suspended'?'Suspender':'Activar'} este cliente?`))return;
  try{await api('PATCH',`/admin/tenants/${tid}`,{status:ns});toast('Actualizado','success');loadAdminTenants();}
  catch(e){toast('Error: '+e.message,'error');}
}

// ── Calendarios iCal (api/ical.php) ──
function fmtDateTime(v){ if(!v) return ''; const d=new Date(v.replace(' ','T')); return isNaN(d)?v:d.toLocaleString('es-MX',{day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'}); }
async function syncCalendar(propId,btn){
  const label=btn?btn.innerHTML:''; if(btn){btn.disabled=true;btn.innerHTML='<span class="spinner"></span>';}
  try{
    const res=await api('POST',propId?'/ical/'+propId:'/ical');
    if(!res.length){toast('Ninguna propiedad tiene link de calendario','error');}
    else{
      const errs=res.filter(r=>r.error);
      const t=res.reduce((a,r)=>({c:a.c+(r.created||0),u:a.u+(r.updated||0),x:a.x+(r.cancelled||0)}),{c:0,u:0,x:0});
      if(errs.length) toast(errs.map(r=>r.name+': '+r.error).join(' · '),'error');
      else toast(`Calendario al día: ${t.c} nuevas, ${t.u} actualizadas, ${t.x} canceladas`,'success');
    }
    await loadProperties();
    if(document.getElementById('view-bookings').classList.contains('active'))loadBookings();
  }catch(e){toast('Error: '+e.message,'error');}
  finally{if(btn){btn.disabled=false;btn.innerHTML=label;}}
}

// ── Usuarios de la cuenta ──
function fmtDate(v){ if(!v) return 'Nunca'; const d=new Date(v.replace(' ','T')); return isNaN(d)?v:d.toLocaleDateString('es-MX',{day:'numeric',month:'short',year:'numeric'}); }
let USERS=[];
async function loadUsers(){
  const body=document.getElementById('usersBody');
  const isOwner=(ME&&ME.userRole)==='owner';
  document.getElementById('btnAddUser').style.display=isOwner?'':'none';
  body.innerHTML='<tr class="loading-row"><td colspan="4"><span class="spinner"></span></td></tr>';
  try{
    const users=await api('GET','/users'); USERS=users;
    if(!users.length){body.innerHTML='<tr class="loading-row"><td colspan="4">Sin usuarios</td></tr>';return;}
    body.innerHTML=users.map(u=>`<tr>
      <td><div class="td-name">${escapeHtml(u.name||u.email)}${u.isMe?' <span class="badge badge-blue">Tú</span>':''}</div><div class="td-sub">${escapeHtml(u.email)}</div></td>
      <td>${u.role==='owner'?'<span class="badge badge-gold">Dueño</span>':'<span class="badge badge-green">Miembro</span>'}</td>
      <td class="td-sub">${fmtDate(u.lastLoginAt)}</td>
      <td>${isOwner&&!u.isMe?`<button class="btn btn-danger btn-sm" onclick="deleteUser('${u.userId}')">Quitar</button>`:''}</td>
    </tr>`).join('');
  }catch(e){ body.innerHTML=`<tr class="loading-row"><td colspan="4">${escapeHtml(e.message)}</td></tr>`; }
}
function openUserModal(){
  document.getElementById('userForm').reset();
  document.getElementById('userError').classList.remove('show');
  checkUserPasswords();
  document.getElementById('userModal').classList.add('open');
  document.getElementById('uEmail').focus();
}
function closeUserModal(){ document.getElementById('userModal').classList.remove('open'); }
function checkUserPasswords(){
  const p1=document.getElementById('uPass').value, p2el=document.getElementById('uPass2'), p2=p2el.value, hint=document.getElementById('uHint');
  let msg='',cls='';
  if(p1&&p1.length<8){msg='La contraseña necesita al menos 8 caracteres';cls='bad';}
  else if(p2&&p1!==p2){msg='Las contraseñas no coinciden';cls='bad';}
  else if(p1&&p2&&p1===p2){msg='Las contraseñas coinciden';cls='ok';}
  hint.textContent=msg; hint.className='field-hint '+cls;
  p2el.classList.toggle('bad',!!p2&&p1!==p2);
  document.getElementById('btnSaveUser').disabled=!(p1.length>=8&&p1===p2);
}
async function saveUser(){
  const email=document.getElementById('uEmail').value.trim().toLowerCase();
  const p1=document.getElementById('uPass').value, p2=document.getElementById('uPass2').value;
  const err=document.getElementById('userError');
  const fail=m=>{err.textContent=m;err.classList.add('show');};
  err.classList.remove('show');
  if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail('Escribe un correo válido');
  if(p1.length<8) return fail('La contraseña necesita al menos 8 caracteres');
  if(p1!==p2) return fail('Las contraseñas no coinciden');
  const btn=document.getElementById('btnSaveUser'); btn.disabled=true;
  try{
    await api('POST','/users',{email,name:document.getElementById('uName').value.trim(),password:p1,passwordConfirm:p2,role:document.getElementById('uRole').value});
    closeUserModal(); toast('Usuario agregado','success'); loadUsers();
  }catch(e){ fail(e.message); btn.disabled=false; }
}
async function deleteUser(id){
  const email=(USERS.find(u=>u.userId===id)||{}).email||'este usuario';
  if(!confirm('¿Quitar a '+email+' de la cuenta? Ya no podrá iniciar sesión.')) return;
  try{ await api('DELETE','/users/'+id); toast('Usuario quitado','success'); loadUsers(); }
  catch(e){ toast('Error: '+e.message,'error'); }
}

function toast(msg,type='success'){
  const el=document.getElementById('toast');el.textContent=msg;
  el.className=`toast ${type} show`;clearTimeout(el._t);
  el._t=setTimeout(()=>el.classList.remove('show'),3500);
}
document.querySelectorAll('.modal-overlay').forEach(o=>o.addEventListener('click',e=>{if(e.target===o)o.classList.remove('open');}));
</script>
</body>
</html>
