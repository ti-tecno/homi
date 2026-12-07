<?php
// index.php — Página de inicio de Homi (homi.sofiai.com.mx)
// Diseño hecho con la skill design-taste-frontend (tasteskill 2.5); sus piezas viven en assets/.
// Respaldo del home anterior: c:\workspace\Homi\respaldos\2026-11-05-home-original\index.php
require_once __DIR__ . '/api/config.php';

// ── Sesión: si el arrendador ya entró, el botón principal lo lleva a su panel ──
$isLoggedIn = false;
$h = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if (!$h && !empty($_COOKIE['mh_token'])) {
    $h = 'Bearer ' . $_COOKIE['mh_token'];
}
if (str_starts_with($h, 'Bearer ')) {
    $isLoggedIn = (bool)jwt_decode(substr($h, 7));
}

// ── Idioma: switch ES / EN de la barra (i18n.php) ──
require_once __DIR__ . '/i18n.php';
$lang       = page_lang(__DIR__ . '/index.en.php');
$langSwitch = lang_switch($lang, 'nav__link nav__lang');

$appUrl    = APP_URL;
$year      = date('Y');
// La acción principal se escribe igual en la barra, el hero y el cierre
$mainLabel = $isLoggedIn ? 'Ir a mi panel' : 'Crear mi cuenta';
$mainHref  = $isLoggedIn ? 'backoffice.php' : 'backoffice.php#registro';
$arrow     = '<svg class="m-arrow" viewBox="0 0 12 12" aria-hidden="true"><path class="m-arrow__stem" d="M1 6h8"/><path class="m-arrow__head" d="M4.5 2.5 8 6l-3.5 3.5"/></svg>';
?>
<!doctype html>
<html lang="es" data-type="software" data-radius="soft" data-ground="sky" data-buttons="tonal" data-motion>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Homi: registro de huéspedes para rentas vacacionales en México</title>
<meta name="description" content="Manda un link por WhatsApp: tu huésped sube su INE, firma el reglamento y aparece en tu panel con la CURP y las fechas leídas de la foto.">
<meta name="robots" content="index, follow">
<link rel="canonical" href="<?= $appUrl ?>">
<meta name="site-kind" content="software">
<meta name="page-type" content="software">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400..700&family=JetBrains+Mono:wght@400..500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/system.css">
<link rel="stylesheet" href="assets/ui/cards.css">
<link rel="stylesheet" href="assets/motion/motion.css">
<link rel="stylesheet" href="assets/backgrounds/backgrounds.css">
<link rel="stylesheet" href="assets/layout/layout.css">
<link rel="stylesheet" href="assets/icons/icon.css">
<style>
:root {
  --p-bg: #ffffff; --p-surface: #f4f4f2; --p-ink: #1f2b4d; --p-muted: #646b81;
  --p-accent: #f7941d; --p-accent-ink: #1f2b4d; --p-action: #f7941d; --p-action-ink: #1f2b4d;
  --p-inv-bg: #05070a; --p-inv-surface: #111417; --p-inv-ink: #ffffff; --p-inv-muted: #939597;
  --p-inv-accent: #f7941d; --p-inv-accent-ink: #1f2b4d; --p-inv-action: #f7941d; --p-inv-action-ink: #1f2b4d;
  --font-display: "Onest", system-ui, sans-serif;
  --font-text: "Onest", system-ui, sans-serif;
  --font-mono: "JetBrains Mono", ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace;
  --display-weight: 400;
  --display-tracking: -0.035em;
  --display-tracking-xl: -0.04em;
}
</style>
<link rel="stylesheet" href="assets/ui/base.css">
<link rel="stylesheet" href="assets/ui/window/fragment.css">
<link rel="stylesheet" href="assets/ui/doc/fragment.css">
<link rel="stylesheet" href="assets/ui/chat/fragment.css">
<link rel="stylesheet" href="assets/ui/checklist/fragment.css">
<link rel="stylesheet" href="assets/ui/notify/fragment.css">
<script src="assets/backgrounds/backgrounds.js"></script>
<style>
/* ── Página: solo lo que va dentro de los visuales ─────────────────────────── */

/* Hero collage: el panel de Homi sobre el fondo iluminado (sky), cortado por el marco */
.hero__art { background:
    radial-gradient(70% 60% at 18% 12%, color-mix(in oklab, var(--ground-surface) 80%, white), transparent 70%),
    radial-gradient(60% 50% at 90% 100%, color-mix(in oklab, var(--ground-bg) 80%, var(--ground-accent)), transparent 70%),
    var(--ground-bg); }
.hero__art > .ly-piece--note { left: var(--s-6); bottom: var(--s-6); width: 300px; z-index: 2; }
.hero__proof { font-size: var(--t-small); color: var(--muted); }
@media (max-width: 1023px) { .hero__art > .ly-piece--note { left: var(--s-4); bottom: var(--s-4); width: 270px; } }

/* La ventana del panel y la tarjeta de registro dibujadas a mano dentro del hero */
.d-win { background: #fff; color: #16181a; border-radius: 12px; overflow: hidden; font: 400 14px/1.4 var(--font-text);
         box-shadow: 0 0 0 1px rgb(0 0 0 / .07), 0 24px 60px -28px rgb(0 0 0 / .45); text-align: left; }
.d-win__bar { display: flex; align-items: center; gap: 10px; height: 40px; padding: 0 14px; background: #f5f6f8; font-size: 13px; color: #5d6268; }
.d-win__dots { display: flex; gap: 6px; } .d-win__dots i { width: 10px; height: 10px; border-radius: 50%; background: #dcdfe2; }
.d-win__body { display: grid; grid-template-columns: 160px 1fr; min-height: 420px; }
.d-side { padding: 14px 10px; border-right: 1px solid rgb(0 0 0 / .07); display: grid; align-content: start; gap: 2px; font-size: 13px; color: #4d5257; }
.d-side > span { display: flex; align-items: center; gap: 8px; height: 30px; padding: 0 8px; border-radius: 7px; white-space: nowrap; }
.d-side > span.is-on { background: rgb(0 0 0 / .05); color: #16181a; font-weight: 500; }
.d-side > span i { width: 14px; height: 14px; border-radius: 4px; background: currentColor; opacity: .3; flex: none; }
.d-side .d-side__label { font-size: 13px; color: #8a8f94; height: 26px; margin-top: 8px; }
.d-main { padding: 16px 18px; display: grid; align-content: start; gap: 12px; min-width: 0; padding-right: var(--ly-cut-room); }
.d-main__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.d-main__head h4 { font: 500 16px/1.2 var(--font-text); letter-spacing: -0.01em; margin: 0; color: inherit; }
.d-btn { display: inline-flex; align-items: center; height: 28px; padding: 0 10px; border-radius: 7px; background: #1f2b4d; color: #fff; font-size: 13px; font-weight: 500; }
.d-tabs { display: flex; gap: 4px; font-size: 13px; } .d-tabs span { padding: 4px 10px; border-radius: 99px; color: #6b7076; white-space: nowrap; }
.d-tabs span.is-on { background: rgb(0 0 0 / .06); color: #16181a; font-weight: 500; }
.d-rows { display: grid; }
.d-row { display: grid; grid-template-columns: 36px minmax(0, 1fr) 56px 96px; align-items: center; gap: 12px; padding: 9px 2px; border-bottom: 1px solid rgb(0 0 0 / .07); font-size: 13px; }
.d-row .d-thumb { width: 36px; height: 36px; border-radius: 10px; box-shadow: inset 0 0 0 1px rgb(31 43 77 / .16); display: grid; place-items: center; font-size: 13px; font-weight: 500; color: #1f2b4d; }
.d-row b { font-weight: 500; display: block; } .d-row small { color: #6b7076; font-size: 13px; }
.d-row .num { text-align: right; font-variant-numeric: tabular-nums; color: #3d4247; }
.d-chip { display: inline-flex; align-items: center; gap: 6px; height: 24px; padding: 0 9px; border-radius: 99px; background: #e7f4ec; color: #17673f; font-size: 13px; font-weight: 500; white-space: nowrap; justify-self: start; }
.d-chip::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.d-chip--low { background: #fdf0dc; color: #8a5300; }
.d-chip--out { background: #eef0f3; color: #4d5463; }
.d-card { background: #fff; color: #16181a; border-radius: 12px; padding: 14px 16px; font: 400 13px/1.4 var(--font-text);
          box-shadow: 0 0 0 1px rgb(0 0 0 / .07), 0 18px 40px -20px rgb(0 0 0 / .4); }
.d-card h5 { font: 500 14px/1.3 var(--font-text); margin: 0; }
.d-card__row { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 6px; }
.d-note__line { display: flex; align-items: center; gap: 10px; padding: 7px 0; font-size: 13px; color: #3d4247; border-top: 1px solid rgb(0 0 0 / .06); }
.d-note__line:first-of-type { border-top: 0; }
.d-note__line i { width: 18px; height: 18px; border-radius: 50%; flex: none; display: grid; place-items: center; background: #e7f4ec; color: #17673f; font-style: normal; font-size: 13px; font-weight: 700; }
.d-note__line b { font-weight: 500; color: #16181a; }
@media (max-width: 1279px) { .d-win__body { grid-template-columns: minmax(0, 1fr); } .d-side { display: none; } .d-row { grid-template-columns: 36px minmax(0, 1fr) 104px; } .d-row .num, .d-tabs span:nth-child(3) { display: none; } .d-row:nth-child(n+5) { display: none; } }
@media (max-width: 639px) { .d-row:nth-child(n+2) { display: none; } }

/* App-frame: la lista de huéspedes junto al registro abierto, una sola ventana */
.app.ui { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); margin-top: var(--s-7); background: var(--u-bg); border: 1px solid var(--u-border); border-radius: var(--u-r); box-shadow: var(--u-shadow); }
.app > .app__pane { position: relative; min-width: 0; min-height: 0; overflow: hidden; }
.app > .app__pane + .app__pane { border-left: 1px solid var(--u-line); }
.app > .app__pane > .ui-panel { width: 100%; border: 0; border-radius: 0; box-shadow: none; }
.app > .app__pane::after { content: ""; position: absolute; inset: auto 0 0 0; height: 64px; background: linear-gradient(transparent, var(--u-bg)); pointer-events: none; }
.app .ui-doc { width: 100%; padding: 32px 248px 0 40px; }
@media (min-width: 1024px) and (max-width: 1279px) { .app.ui { grid-template-columns: minmax(0, 4fr) minmax(0, 8fr); } }
@media (max-width: 1023px) {
  .app.ui { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto minmax(0, 1fr); }
  .app > .app__pane--list { max-height: 252px; }
  .app > .app__pane--list::after { display: none; }
  .app .ui-win__side { display: none; }
  .app .ui-win__body { grid-template-columns: minmax(0, 1fr); }
  .app > .app__pane + .app__pane { border-left: 0; border-top: 1px solid var(--u-line); }
}
@media (max-width: 639px) {
  .app.ui { grid-template-rows: minmax(0, 1fr); }
  .app > .app__pane--list { display: none; }
  .app > .app__pane + .app__pane { border-top: 0; }
  .app .ui-doc { padding: 20px 32px 0 16px; }
}

/* Pasos: un --p-h para el grupo */
#registro .panel { --p-h: 336px; }
#registro .step-text { display: grid; align-content: start; }
#registro .step-text > .card__title { margin-top: var(--s-3); }
#registro .step-text > p { min-height: 48px; }
#registro .step-text > .step-num { justify-self: start; }
/* 1024 a 1279: las tres tarjetas siguen en fila (sus fragmentos caben en un panel de 260) */
@media (min-width: 1024px) and (max-width: 1279px) { #registro .grid > .card { grid-column: auto / span 4; } #registro .panel { --p-h: 260px; } }
/* Tablet: el texto de cada paso junto a su panel, los tres en una pantalla */
@media (min-width: 640px) and (max-width: 1023px) {
  #registro .grid > .card { grid-column: 1 / -1; display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); grid-auto-rows: min-content; column-gap: var(--s-6); align-content: start; }
  #registro .card > .step-text { grid-column: 1; }
  #registro .card > .panel { grid-column: 2; grid-row: 1; --p-h: 208px; margin-top: 0; }
}
@media (max-width: 639px) { #registro .panel { --p-h: 290px; } }
/* Preguntas: dos columnas de respuestas donde la división 5/6 queda angosta; en el celular, cuatro preguntas */
@media (min-width: 640px) and (max-width: 1279px) {
  #preguntas .grid > * { grid-column: 1 / -1; }
  #preguntas .faq { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 24px; }
}
@media (max-width: 639px) { #preguntas .faq__item.no-phone { display: none; } }
/* El switch de idioma sigue en la barra del celular aunque el menú esté cerrado; en menos de 380px no cabe y queda dentro del menú */
@media (min-width: 380px) and (max-width: 1023px) { .nav:not(.is-open) .nav__actions > .nav__lang { display: inline-flex; } }@media (min-width: 640px) and (max-width: 1023px) { .closing__links .grid > .span-8 { grid-column: 1 / -1; } .closing__links .grid > .footer__col { grid-column: auto / span 6; } }
</style>
</head>
<body>
<!-- type: software (SaaS para anfitriones de renta vacacional)
     deal: hero collage, nav nav-split (dealt nav-cards; no hay fotografías: re-dealt to nav-split, sin panel),
     close close-type, footer footer-dark, rhythm surface-pairs (#acceso en .ground-surface), buttons tonal,
     mark wordmark, ground sky, palette white-navy-tab, type onest, radius soft
     effect: none (paneles con el fondo iluminado en CSS, sin WebGL) · moments: none · scene: none
     plan: hero (1) · #panel app-frame (1) · #registro steps (1) · #acceso split-text-left (1) · #preguntas faq (1) · footer.closing (1) -->

<header class="nav nav--split">
  <div class="wrap nav__bar">
    <a class="nav__logo" href="#top">Homi</a>
    <nav class="nav__links" aria-label="Principal">
      <div class="nav__item"><a class="nav__link" href="#panel">Panel</a></div>
      <div class="nav__item"><a class="nav__link" href="#registro">Registro</a></div>
      <div class="nav__item"><a class="nav__link" href="#acceso">Acceso</a></div>
      <div class="nav__item"><a class="nav__link" href="#preguntas">Preguntas</a></div>
    </nav>
    <div class="nav__actions">
      <?= $langSwitch ?>
      <?php if (!$isLoggedIn): ?><a class="nav__link" href="backoffice.php">Iniciar sesión</a><?php endif; ?>
      <a class="btn btn--primary" href="<?= $mainHref ?>"><?= $mainLabel ?></a>
    </div>
    <button class="nav__toggle" type="button" aria-expanded="false" aria-label="Menú">
      <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="M2 5h14M2 13h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
    </button>
  </div>
</header>

<main id="top">
  <!-- HERO collage -->
  <section class="hero hero--collage" aria-labelledby="hero-h">
    <div class="wrap"><div class="hero-text grid hero__grid">
      <div class="hero__text span-5">
        <h1 id="hero-h">Registro de huéspedes para anfitriones</h1>
        <p class="hero__lead">Mandas un link por WhatsApp, tu huésped sube su INE y firma el reglamento desde su celular, y tú lo revisas en tu panel. Registro en 3 pasos.</p>
        <div class="btn-row"><a class="btn btn--primary" href="<?= $mainHref ?>"><?= $mainLabel ?><?= $arrow ?></a><?php if ($isLoggedIn): ?><a class="btn btn--secondary" href="#panel">Ver el panel</a><?php else: ?><a class="btn btn--secondary" href="backoffice.php">Iniciar sesión</a><?php endif; ?></div>
        <p class="hero__proof">Sin apps que instalar: tu huésped solo abre el link.</p>
      </div>
      <div class="hero__art span-6 start-7" role="img" aria-label="El panel de Homi con los huéspedes de la semana y el registro de Ana Torres completo">
        <div class="ly-piece ly-piece--main d-win" aria-hidden="true">
          <div class="d-win__bar"><span class="d-win__dots"><i></i><i></i><i></i></span><span>Homi · Depto. Malecón, Boca del Río</span></div>
          <div class="d-win__body">
            <div class="d-side">
              <span class="is-on"><i></i>Huéspedes</span><span><i></i>Reservas</span><span><i></i>Propiedades</span><span><i></i>Links</span>
              <span class="d-side__label">Propiedades</span><span><i></i>Depto. Malecón</span><span><i></i>Depto. Brumosa</span>
            </div>
            <div class="d-main">
              <div class="d-main__head"><h4>Huéspedes</h4><span class="d-btn">Copiar link</span></div>
              <div class="d-tabs"><span class="is-on">Esta semana 6</span><span>Por revisar 2</span><span>Verificados 4</span></div>
              <div class="d-rows">
                <div class="d-row"><span class="d-thumb">AT</span><div><b>Ana Torres</b><small>vie 14 nov · 3 noches</small></div><span class="num">2 pers.</span><span class="d-chip">Verificado</span></div>
                <div class="d-row"><span class="d-thumb">CR</span><div><b>Carlos Ruiz</b><small>vie 14 nov · 2 noches</small></div><span class="num">2 pers.</span><span class="d-chip d-chip--low">Revisar INE</span></div>
                <div class="d-row"><span class="d-thumb">LM</span><div><b>Laura Méndez</b><small>sáb 15 nov · 4 noches</small></div><span class="num">4 pers.</span><span class="d-chip">Verificado</span></div>
                <div class="d-row"><span class="d-thumb">JH</span><div><b>Jorge Hernández</b><small>dom 16 nov · 1 noche</small></div><span class="num">1 pers.</span><span class="d-chip d-chip--out">Sin registro</span></div>
                <div class="d-row"><span class="d-thumb">SG</span><div><b>Sofía García</b><small>lun 17 nov · 5 noches</small></div><span class="num">3 pers.</span><span class="d-chip">Verificado</span></div>
                <div class="d-row"><span class="d-thumb">DR</span><div><b>Diego Ramírez</b><small>mié 19 nov · 2 noches</small></div><span class="num">2 pers.</span><span class="d-chip d-chip--low">Revisar INE</span></div>
              </div>
            </div>
          </div>
        </div>
        <div class="ly-piece ly-piece--note d-card" aria-hidden="true" data-ly-steps="700">
          <div class="d-card__row"><h5>Registro de Ana Torres</h5><span class="d-chip" data-step data-step-at="4">Listo</span></div>
          <div class="d-note__line" data-step><i>✓</i><span><b>INE</b> de frente y reverso</span></div>
          <div class="d-note__line" data-step><i>✓</i><span><b>CURP</b> leída de la foto</span></div>
          <div class="d-note__line" data-step><i>✓</i><span>Firmó el reglamento a las <b>18:42</b></span></div>
        </div>
      </div>
    </div></div>
  </section>

  <!-- APP-FRAME: la lista de huéspedes junto al registro abierto -->
  <section class="section" id="panel" aria-labelledby="panel-h">
    <div class="wrap">
      <div class="grid">
        <h2 id="panel-h" class="span-6">Todos tus huéspedes en un panel</h2>
        <div class="span-6 start-7 stack-4">
          <p>Cada registro llega con las fotos de la INE y con la CURP y las fechas leídas de la imagen. Si algo no cuadra, Homi lo marca antes de que lo verifiques.</p>
          <p><a class="link" href="#registro">Ver cómo se registra tu huésped</a></p>
        </div>
      </div>
      <div class="ui app fill" role="img" aria-label="La lista de huéspedes por revisar junto al registro de Carlos Ruiz, con su INE vencida marcada" data-ui-pause-host>
        <div class="app__pane app__pane--list">
          <div class="ui ui-panel ui-win" data-ui="window" data-open="Por revisar" data-work="Revisando" data-done="Verificado">
            <div class="ui-win__bar">
              <span class="ui-dots" aria-hidden="true"><i></i><i></i><i></i></span>
              <span class="ui-win__crumb">Huéspedes <i>/</i> <b>Por revisar</b></span>
              <span class="ui-spacer"></span>
              <span class="ui-win__search" aria-hidden="true"><svg class="ui-icon" viewBox="0 0 16 16"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3"/></svg><span class="ui-win__ph">Buscar</span><span class="ui-kbd">/</span></span>
            </div>
            <div class="ui-win__body">
              <nav class="ui-win__side" aria-hidden="true">
                <span class="ui-win__nav is-on"><svg class="ui-icon" viewBox="0 0 16 16"><path d="M2.5 9h3l1 1.5h3l1-1.5h3"/><path d="M2.5 9 4 3.5h8L13.5 9v3.5h-11z"/></svg>Revisar<em>3</em></span>
                <span class="ui-win__nav"><svg class="ui-icon" viewBox="0 0 16 16"><circle cx="8" cy="8" r="5.5"/><path d="M8 5v3l2 1.5"/></svg>Semana<em>9</em></span>
                <span class="ui-win__nav"><svg class="ui-icon" viewBox="0 0 16 16"><path d="m3.5 8.4 2.8 2.8 6.2-6.4"/></svg>Verificados</span>
                <span class="ui-win__label">Propiedades</span>
                <span class="ui-win__nav"><span class="ui-win__hash">#</span>Malecón</span>
                <span class="ui-win__nav"><span class="ui-win__hash">#</span>Brumosa</span>
              </nav>
              <div class="ui-win__main">
                <div class="ui-win__cols" aria-hidden="true"><span>Huésped</span><span>Estancia</span><span>Estado</span><span>Llegó</span></div>
                <ul class="ui-win__rows">
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="2">CR</span><span class="ui-win__who">Carlos Ruiz</span><span class="ui-win__sub">Malecón · 14 al 16 nov</span><span class="ui-win__st is-you" data-st>INE vencida</span><span class="ui-win__age">2 h</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="3">DR</span><span class="ui-win__who">Diego Ramírez</span><span class="ui-win__sub">Brumosa · 19 al 21 nov</span><span class="ui-win__st" data-st>Por revisar</span><span class="ui-win__age">5 h</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="4">PV</span><span class="ui-win__who">Paola Vázquez</span><span class="ui-win__sub">Malecón · 21 al 24 nov</span><span class="ui-win__st" data-st>Por revisar</span><span class="ui-win__age">8 h</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="1">AT</span><span class="ui-win__who">Ana Torres</span><span class="ui-win__sub">Malecón · 14 al 17 nov</span><span class="ui-win__st is-done" data-st>Verificado</span><span class="ui-win__age">1 d</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="5">LM</span><span class="ui-win__who">Laura Méndez</span><span class="ui-win__sub">Brumosa · 15 al 19 nov</span><span class="ui-win__st is-done" data-st>Verificado</span><span class="ui-win__age">1 d</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="1">SG</span><span class="ui-win__who">Sofía García</span><span class="ui-win__sub">Malecón · 17 al 22 nov</span><span class="ui-win__st is-done" data-st>Verificado</span><span class="ui-win__age">2 d</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="3">RL</span><span class="ui-win__who">Rubén López</span><span class="ui-win__sub">Brumosa · 22 al 23 nov</span><span class="ui-win__st is-done" data-st>Verificado</span><span class="ui-win__age">2 d</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="4">MC</span><span class="ui-win__who">Mariana Cruz</span><span class="ui-win__sub">Malecón · 24 al 27 nov</span><span class="ui-win__st is-done" data-st>Verificado</span><span class="ui-win__age">3 d</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="2">EF</span><span class="ui-win__who">Emilio Flores</span><span class="ui-win__sub">Brumosa · 28 al 30 nov</span><span class="ui-win__st is-done" data-st>Verificado</span><span class="ui-win__age">4 d</span></li>
                </ul>
              </div>
            </div>
          </div>
        </div>
        <div class="app__pane app__pane--open" data-ui-loop>
          <div class="ui ui-doc" data-ui="doc">
            <article class="ui-doc__page">
              <div class="ui-doc__label">Registro MAL-2026-0418 · Depto. Malecón</div>
              <div class="ui-doc__title">Carlos Ruiz Domínguez</div>
              <div class="ui-doc__text">Credencial INE, frente y reverso recibidos el 12 de noviembre a las 21:05. Vigencia de la credencial: <mark class="ui-doc__mark is-on">2024</mark>.</div>
              <div class="ui-doc__text">CURP <mark class="ui-doc__mark" data-kind="Correcto" data-msg="Coincide con la fecha de nacimiento y el sexo de la INE." data-where="Dígito verificador de RENAPO">RUDC880214HVZZMR03</mark>, leída de la foto del frente.</div>
              <div class="ui-doc__text">Estancia del 14 al 16 de noviembre, 2 adultos. Llega en auto con placas YKP-482-A.</div>
              <div class="ui-doc__text">Aceptó el aviso de privacidad y el reglamento de la casa, y firmó como Carlos Ruiz D.</div>
              <div class="ui-doc__text">Contacto de emergencia: María Domínguez, su madre.</div>
              <div class="ui-doc__text">Hora de llegada estimada: 16:30. Viene de Puebla con un acompañante adulto.</div>
              <div class="ui-doc__text">Correo y teléfono confirmados en el paso 2 del registro.</div>
              <div class="ui-doc__text">Folio enviado al huésped al terminar, junto con el aviso de privacidad aceptado.</div>
            </article>
            <aside class="ui-doc__note ui-panel is-on" aria-live="polite">
              <div class="ui-doc__kind"><span class="ui-doc__dot"></span><span data-doc-kind>Revisar</span></div>
              <div class="ui-doc__msg" data-doc-msg>La credencial venció en 2024. Pide otra identificación.</div>
              <div class="ui-doc__where" data-doc-where>Lectura automática de la INE</div>
            </aside>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- STEPS: cómo se registra el huésped -->
  <section class="section" id="registro" style="--hm: 2" aria-labelledby="registro-h">
    <div class="wrap">
      <div class="section-head">
        <h2 id="registro-h">Tu huésped se registra en 3 pasos. <span class="muted">Desde su celular, sin crear cuenta.</span></h2>
      </div>
      <div class="grid">
        <article class="card card--row card--open span-4">
          <div class="step-text"><span class="step-num">1</span>
          <h3 class="card__title">Abre el link que le mandas</h3>
          <p class="card__text">Copias el link de tu propiedad en el panel y lo mandas por WhatsApp o por Airbnb.</p></div>
          <div class="panel frame--lit">
            <div class="stage stage--fade-b"><div class="at-rise to-edge fit" style="--fit-max:400px;--ax:max(24px, 50% - 200px);--ay:40px;--ay-sm:24px" data-ui-loop>
              <div class="ui ui-panel ui-chat" data-ui="chat">
                <div class="ui-head"><span class="ui-agent" aria-hidden="true"></span><div class="ui-title">Ana Torres</div><span class="ui-chat__online">En línea</span><span class="ui-spacer"></span></div>
                <div class="ui-chat__body">
                  <div class="ui-chat__day">Hoy, 18:31</div>
                  <div class="ui-msg ui-msg--me" data-chat-q><span class="ui-msg__text">Hola Ana, para tu llegada del viernes llena tu registro aquí</span></div>
                  <div class="ui-msg ui-msg--bot" data-chat-a>
                    <span class="ui-agent ui-msg__av" aria-hidden="true"></span>
                    <span class="ui-msg__col">
                      <span class="ui-chat__typing" aria-hidden="true"><i></i><i></i><i></i></span>
                      <span class="ui-chat__answer">Registro de huésped, Depto. Malecón: <b>3 pasos</b> desde el navegador.</span>
                      <span class="ui-chat__srcs"><span class="ui-chat__src"><svg class="ui-icon" viewBox="0 0 16 16"><path d="M6.5 9.5 9.5 6.5M7 4.5l1-1a2.5 2.5 0 0 1 3.5 3.5l-1 1M9 11.5l-1 1A2.5 2.5 0 0 1 4.5 9l1-1"/></svg>Link de Homi</span></span>
                    </span>
                  </div>
                </div>
                <div class="ui-chat__input"><span class="ui-chat__ph">Escribe un mensaje</span><span class="ui-chat__send" aria-hidden="true"><svg viewBox="0 0 16 16" width="14" height="14"><path d="M8 13V3.5M3.8 7.5 8 3.3l4.2 4.2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div>
              </div>
            </div></div>
          </div>
        </article>
        <article class="card card--row card--open span-4">
          <div class="step-text"><span class="step-num">2</span>
          <h3 class="card__title">Sube su INE y sus datos</h3>
          <p class="card__text">Foto del frente y del reverso, contacto y fechas. La CURP y la vigencia se leen de la foto.</p></div>
          <div class="panel frame--lit">
            <div class="stage stage--fade-b"><div class="at-rise fit" style="--fit-max:340px;--ax:max(24px, 50% - 170px);--ay:40px;--ay-sm:24px">
              <div class="ui ui-panel ui-checks" data-ui="checklist">
                <div class="ui-checks__head">
                  <div class="ui-title">Registro · Depto. Malecón</div>
                  <span class="ui-spacer"></span>
                  <div class="ui-meta" data-checks-count>3 de 5</div>
                </div>
                <div class="ui-checks__bar"><i data-checks-bar style="--k:0.6"></i></div>
                <ul class="ui-checks__list">
                  <li class="ui-check is-done"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Foto del frente de la INE</span></li>
                  <li class="ui-check is-done"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Foto del reverso</span></li>
                  <li class="ui-check is-done"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Contacto y fechas de estancia</span></li>
                  <li class="ui-check"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Reglamento de la casa</span></li>
                  <li class="ui-check"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Aviso de privacidad y firma</span></li>
                </ul>
              </div>
            </div></div>
          </div>
        </article>
        <article class="card card--row card--open span-4">
          <div class="step-text"><span class="step-num">3</span>
          <h3 class="card__title">Lo revisas y lo verificas</h3>
          <p class="card__text">El registro llega a tu panel con un aviso si la INE está vencida o el nombre no coincide.</p></div>
          <div class="panel frame--lit">
            <div class="stage stage--fade-b"><div class="at-rise fit" style="--fit-max:380px;--ax:max(24px, 50% - 190px);--ay:calc(100% - 180px);--ay-sm:calc(100% - 180px)">
              <div class="ui ui-notify" data-ui="notify">
                <ul class="ui-notify__list" data-notify-list>
                  <li class="ui-note"><span class="ui-avatar ui-note__av" data-tone="1">AT</span><span class="ui-note__text"><span class="ui-note__title">Nuevo registro<time>ahora</time></span><span class="ui-note__body">Ana Torres, Depto. Malecón, 14 al 17 nov</span></span><span class="ui-btn ui-btn--sm ui-note__btn">Abrir</span></li>
                  <li class="ui-note"><span class="ui-avatar ui-note__av" data-tone="2">CR</span><span class="ui-note__text"><span class="ui-note__title">INE vencida<time>2 h</time></span><span class="ui-note__body">Carlos Ruiz, vigencia 2024</span></span></li>
                  <li class="ui-note"><span class="ui-note__ico"><svg class="ui-icon" viewBox="0 0 16 16"><path d="m3.5 8.4 2.8 2.8 6.2-6.4"/></svg></span><span class="ui-note__text"><span class="ui-note__title">4 registros verificados<time>hoy</time></span><span class="ui-note__body">Depto. Brumosa, esta semana</span></span></li>
                </ul>
              </div>
            </div></div>
          </div>
        </article>
      </div>
    </div>
  </section>

  <!-- SPLIT-TEXT-LEFT: códigos de acceso (banda de superficie) -->
  <section class="section ground-surface" id="acceso" aria-labelledby="acceso-h">
    <div class="wrap">
      <div class="grid fill">
        <div class="span-6 stack-6">
          <h2 id="acceso-h">Códigos de acceso para cada huésped</h2>
          <p class="t-lead">Escribes los códigos del edificio y del departamento en el panel. Tu huésped los ve en su página de llegada personal.</p>
          <p>En español y en inglés. Si cambias un código, la página ya lo muestra.</p>
          <p><a class="link" href="#panel">Ver el panel</a></p>
        </div>
        <div class="frame frame--split frame--lit span-6 start-7">
          <div class="stage stage--fade-br"><div class="at-rise to-edge" style="--w:440px;--ax:max(24px, 50% - 220px);--ay:56px">
            <div class="ui ui-doc" data-ui="doc">
              <article class="ui-doc__page">
                <div class="ui-doc__label">Instrucciones de llegada · Depto. Malecón</div>
                <div class="ui-doc__title">Hola, Ana</div>
                <div class="ui-doc__text">Tu check-in es a partir de las 15:00 del viernes 14 de noviembre.</div>
                <div class="ui-doc__text">Código de la puerta del edificio: <mark class="ui-doc__mark is-on">4821</mark></div>
                <div class="ui-doc__text">Código de la cerradura del departamento: <mark class="ui-doc__mark" data-kind="Al día" data-msg="Lo cambiaste ayer; Ana ya ve el nuevo." data-where="Botón de códigos en Huéspedes">0917</mark></div>
                <div class="ui-doc__text">Estacionamiento en el cajón 12 del sótano. El check-out es a las 11:00.</div>
                <div class="ui-doc__text">Al salir, deja las llaves del buzón sobre la mesa del comedor y cierra con el código.</div>
                <div class="ui-doc__text">La basura se deja en el cuarto junto al elevador, planta baja.</div>
                <div class="ui-doc__text">Si algo falla, escríbele a tu anfitrión por el mismo chat donde recibiste este enlace.</div>
              </article>
              <aside class="ui-doc__note ui-panel is-on" aria-live="polite">
                <div class="ui-doc__kind"><span class="ui-doc__dot"></span><span data-doc-kind>Solo para Ana</span></div>
                <div class="ui-doc__msg" data-doc-msg>Se muestra cuando abre su enlace personal.</div>
                <div class="ui-doc__where" data-doc-where>Botón de códigos en Huéspedes</div>
              </aside>
            </div>
          </div></div>
        </div>
      </div>
    </div>
  </section>

  <!-- FAQ -->
  <section class="section" id="preguntas" aria-labelledby="preguntas-h">
    <div class="wrap">
      <div class="grid grid--top fill">
        <div class="span-6 stack-4">
          <h2 id="preguntas-h">Preguntas frecuentes</h2>
          <p class="muted">Lo que conviene saber antes de crear tu cuenta.</p>
        </div>
        <div class="faq span-6 start-7">
          <div class="faq__item"><h3>¿Mi huésped tiene que instalar algo?</h3><p>No. Abre el link en el navegador de su celular y llena tres pasos.</p></div>
          <div class="faq__item"><h3>¿Qué identificaciones acepta?</h3><p>La INE, de frente y reverso, y el pasaporte mexicano o extranjero.</p></div>
          <div class="faq__item"><h3>¿Cómo se leen los datos de la INE?</h3><p>El celular del huésped lee de la foto la CURP, las fechas y el número del documento. Homi revisa los dígitos verificadores y te avisa si algo no cuadra.</p></div>
          <div class="faq__item no-phone"><h3>¿Puedo tener varias propiedades?</h3><p>Sí. Cada propiedad tiene su propio link de registro y sus huéspedes aparecen por separado.</p></div>
          <div class="faq__item"><h3>¿Qué pasa con sus datos personales?</h3><p>El huésped acepta un aviso de privacidad antes de enviar, y tú puedes borrar un registro desde el panel cuando ya no lo necesites.</p></div>
        </div>
      </div>
    </div>
  </section>
</main>

<footer class="footer closing footer--dark ground-inverse" id="contact" aria-labelledby="close-h">
  <div class="wrap">
    <div class="closing__cta close--type">
      <div class="section-head">
        <h2 id="close-h">Crea tu cuenta y manda tu primer link</h2>
        <p class="t-small muted">Das de alta tu propiedad y copias su link de registro.</p>
      </div>
      <a class="btn btn--primary btn--xl btn--wide" href="<?= $mainHref ?>"><?= $mainLabel ?><?= $arrow ?></a>
    </div>
    <div class="closing__links">
      <div class="grid">
        <div class="span-8 stack-4">
          <a class="nav__logo" href="#top">Homi</a>
          <p class="footer__lede">Registro de huéspedes para rentas vacacionales en México.</p>
        </div>
        <div class="span-2 footer__col"><h4>Producto</h4><ul><li><a href="#panel">Panel</a></li><li><a href="#registro">Registro</a></li><li><a href="#acceso">Acceso</a></li></ul></div>
        <div class="span-2 footer__col"><h4>Ayuda</h4><ul><li><a href="#preguntas">Preguntas</a></li><li><a href="backoffice.php">Iniciar sesión</a></li></ul></div>
      </div>
      <div class="footer__legal">
        <span>&copy; <?= $year ?> Homi</span>
        <div class="socials"></div>
      </div>
    </div>
  </div>
</footer>

<script type="module" src="assets/system.js"></script>
<script type="module" src="assets/motion/motion.js"></script>
<script type="module" src="assets/layout/layout.js"></script>
</body>
</html>
