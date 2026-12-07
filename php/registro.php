<?php
// Switch ES / EN (i18n.php): en inglés la página se traduce al salir con registro.en.php
require_once __DIR__ . '/i18n.php';
$lang = page_lang(__DIR__ . '/registro.en.php');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MarHost · Registro de Huésped</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Mono:wght@300;400;500&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
<style>
/* ═══════════════════════════════════════
   DESIGN TOKENS — overridden per property
═══════════════════════════════════════ */
:root {
  --accent1:    #1aa6b7;
  --accent2:    #e8694a;
  --accent3:    #c9a84c;
  --seafoam:    #7ecba1;
  --deep:       #061e2e;
  --card-bg:    rgba(10,61,92,0.35);
  --input-bg:   rgba(6,30,46,0.7);
  --sand:       #f2e8d5;
  --muted:      rgba(242,232,213,0.5);
  --border:     rgba(26,166,183,0.18);
  --error:      #e85a4a;
  --grad-from:  #061e2e;
  --grad-to:    #050f1a;
  --glow1:      rgba(26,166,183,0.07);
  --glow2:      rgba(232,105,74,0.05);
}

/* Boca del Río — ocean palette (default) */
body.prop-bocadelrio {
  --accent1: #1aa6b7; --accent2: #e8694a; --accent3: #c9a84c;
  --deep: #061e2e; --card-bg: rgba(10,61,92,0.35); --input-bg: rgba(6,30,46,0.7);
  --border: rgba(26,166,183,0.18); --glow1: rgba(26,166,183,0.08); --glow2: rgba(232,105,74,0.05);
  --grad-from: #061e2e; --grad-to: #050f1a;
}

/* Xalapa — mountain/forest palette */
body.prop-xalapa {
  --accent1: #4a9e6b; --accent2: #c9614a; --accent3: #a07c3a;
  --deep: #0e1f14; --card-bg: rgba(18,44,24,0.45); --input-bg: rgba(8,20,10,0.75);
  --border: rgba(74,158,107,0.2); --glow1: rgba(74,158,107,0.08); --glow2: rgba(201,97,74,0.05);
  --grad-from: #0e1f14; --grad-to: #080f08;
}

/* Default / sin propiedad — neutral */
body.prop-default {
  --accent1: #7b8fa0; --accent2: #c08060; --accent3: #b09050;
  --deep: #141820; --card-bg: rgba(30,40,55,0.4); --input-bg: rgba(10,14,22,0.75);
  --border: rgba(123,143,160,0.2); --glow1: rgba(123,143,160,0.06); --glow2: rgba(192,128,96,0.05);
  --grad-from: #141820; --grad-to: #0a0d12;
}

*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
html { scroll-behavior: smooth; }

body {
  background: var(--deep);
  color: var(--sand);
  font-family: 'Lato', sans-serif;
  min-height: 100vh;
  overflow-x: hidden;
  -webkit-font-smoothing: antialiased;
  transition: background .4s;
}

body::before {
  content:'';
  position: fixed; inset:0;
  background:
    radial-gradient(ellipse 80% 50% at 10% 20%, var(--glow1) 0%, transparent 60%),
    radial-gradient(ellipse 60% 40% at 90% 80%, var(--glow2) 0%, transparent 60%),
    linear-gradient(180deg, var(--grad-from) 0%, var(--grad-to) 100%);
  pointer-events: none; z-index: 0;
}

/* ── ANIMATED BG PATTERN ── */
body::after {
  content:'';
  position: fixed; bottom:0; left:0; right:0; height:35vh;
  pointer-events: none; z-index: 0;
  opacity: .6;
}

/* Boca del Río waves */
body.prop-bocadelrio::after {
  background: url("data:image/svg+xml,%3Csvg viewBox='0 0 1440 120' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 60 Q180 20 360 60 Q540 100 720 60 Q900 20 1080 60 Q1260 100 1440 60 L1440 120 L0 120Z' fill='rgba(26,166,183,0.06)'/%3E%3Cpath d='M0 80 Q180 45 360 80 Q540 115 720 80 Q900 45 1080 80 Q1260 115 1440 80 L1440 120 L0 120Z' fill='rgba(26,166,183,0.035)'/%3E%3C/svg%3E") bottom/100% auto no-repeat;
}

/* Xalapa mountains */
body.prop-xalapa::after {
  background: url("data:image/svg+xml,%3Csvg viewBox='0 0 1440 120' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 120 L180 50 L360 90 L540 30 L720 70 L900 20 L1080 65 L1260 40 L1440 80 L1440 120Z' fill='rgba(74,158,107,0.07)'/%3E%3Cpath d='M0 120 L200 70 L400 100 L600 55 L800 85 L1000 45 L1200 75 L1440 60 L1440 120Z' fill='rgba(74,158,107,0.04)'/%3E%3C/svg%3E") bottom/100% auto no-repeat;
}

.page {
  position: relative; z-index: 1;
  min-height: 100vh;
  padding: 2rem 1rem 4rem;
  display: flex; flex-direction: column; align-items: center;
}
@media(min-width:640px){ .page{ padding: 3rem 1.5rem 5rem; } }

/* ═══════════════════════════
   PROPERTY BANNER
═══════════════════════════ */
.prop-banner {
  width: 100%; max-width: 760px;
  margin-bottom: 1.5rem;
  background: rgba(255,255,255,0.03);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: .8rem 1.2rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: .6rem;
}
.prop-banner-left {
  display: flex; align-items: center; gap: .7rem;
}
.prop-pill {
  font-family: 'DM Mono', monospace;
  font-size: .58rem; letter-spacing: .18em; text-transform: uppercase;
  padding: .28em .85em; border-radius: 20px;
  border: 1px solid var(--border);
  color: var(--accent1);
  background: rgba(255,255,255,.02);
}
.prop-name-banner {
  font-size: .88rem; font-weight: 600; color: var(--sand);
}
.prop-address-banner {
  font-size: .72rem; color: var(--muted);
}
.prop-badge-right {
  font-family: 'DM Mono', monospace;
  font-size: .56rem; letter-spacing: .14em; text-transform: uppercase;
  color: var(--accent3);
  border: 1px solid rgba(255,200,80,.18);
  padding: .28em .8em; border-radius: 20px;
  background: rgba(255,200,80,.04);
}

/* Not found banner */
.prop-not-found {
  width: 100%; max-width: 760px;
  margin-bottom: 2rem;
  background: rgba(232,90,74,.07);
  border: 1px solid rgba(232,90,74,.25);
  border-radius: 12px;
  padding: 1.2rem 1.5rem;
  display: none;
  align-items: flex-start; gap: 1rem;
}
.prop-not-found.show { display: flex; }
.prop-not-found p { font-size: .88rem; color: rgba(242,232,213,.7); line-height: 1.6; }
.prop-not-found strong { color: #f09080; }

/* ── HEADER ── */
.form-header {
  width:100%; max-width:760px;
  margin-bottom: 2rem;
  text-align: center;
}
.header-logo {
  display: inline-flex; align-items: center; gap: .6rem;
  margin-bottom: 1.8rem; text-decoration: none;
}
.logo-mark {
  width: 38px; height: 38px;
  background: linear-gradient(135deg, var(--accent1), var(--deep));
  border-radius: 10px;
  display: flex; align-items:center; justify-content:center;
  font-size: 1.1rem;
  box-shadow: 0 0 20px rgba(255,255,255,.06);
}
.logo-text { font-family:'Cormorant Garamond',serif; font-size:1.4rem; font-weight:600; color:var(--sand); }
.logo-text span { color: var(--accent1); }

.form-header h1 {
  font-family:'Cormorant Garamond',serif;
  font-size: clamp(1.9rem,6vw,3rem);
  font-weight: 300; line-height: 1.15; margin-bottom: .7rem;
}
.form-header h1 em { font-style:italic; color:var(--accent1); }
.form-header p { font-size:.92rem; color:var(--muted); line-height:1.7; max-width:520px; margin:0 auto; }

.legal-badge {
  display: inline-flex; align-items:center; gap:.5rem;
  margin-top: 1rem;
  font-family:'DM Mono',monospace; font-size:.58rem; letter-spacing:.15em; text-transform:uppercase;
  color: var(--accent3);
  border: 1px solid rgba(255,200,80,.2);
  padding: .38em 1em; border-radius:20px;
  background: rgba(255,200,80,.04);
}

/* ── PROGRESS ── */
.progress-wrap { width:100%; max-width:760px; margin-bottom:2.5rem; }
.progress-steps { display:flex; align-items:center; justify-content:space-between; position:relative; }
.progress-steps::before {
  content:''; position:absolute;
  top:18px; left:18px; right:18px; height:1px;
  background: var(--border); z-index:0;
}
.progress-fill {
  position:absolute; top:18px; left:18px; height:1px;
  background: linear-gradient(90deg, var(--accent1), var(--accent2));
  z-index:1; transition:width .5s ease; width:0%;
}
.step-dot { display:flex; flex-direction:column; align-items:center; gap:.5rem; position:relative; z-index:2; cursor:pointer; }
.dot-circle {
  width:36px; height:36px; border-radius:50%;
  border:2px solid var(--border); background:var(--deep);
  display:flex; align-items:center; justify-content:center;
  font-family:'DM Mono',monospace; font-size:.62rem; color:var(--muted);
  transition:all .3s;
}
.dot-circle.active { border-color:var(--accent1); background:rgba(255,255,255,.06); color:var(--accent1); box-shadow:0 0 14px rgba(255,255,255,.07); }
.dot-circle.done   { border-color:var(--seafoam); background:rgba(126,203,161,.12); color:var(--seafoam); }
.dot-label { font-family:'DM Mono',monospace; font-size:.5rem; letter-spacing:.1em; text-transform:uppercase; color:var(--muted); text-align:center; max-width:66px; line-height:1.3; }
.dot-label.active { color:var(--accent1); }
.dot-label.done   { color:var(--seafoam); }

/* ── FORM CARD ── */
.form-card {
  width:100%; max-width:760px;
  background: var(--card-bg);
  border:1px solid var(--border);
  border-radius:20px; overflow:hidden;
  backdrop-filter:blur(12px);
  box-shadow: 0 40px 80px rgba(0,0,0,.4), 0 0 0 1px rgba(255,255,255,.02), inset 0 1px 0 rgba(255,255,255,.03);
}
.card-section { display:none; padding:2.2rem 1.5rem; animation:sectionIn .4s ease forwards; }
.card-section.active { display:block; }
@keyframes sectionIn { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:translateY(0)} }
@media(min-width:640px){ .card-section{ padding:2.8rem; } }

.section-title-bar { display:flex; align-items:center; gap:.9rem; margin-bottom:2rem; padding-bottom:1.2rem; border-bottom:1px solid var(--border); }
.section-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.25rem; flex-shrink:0; }
.icon-1 { background:rgba(255,255,255,.04); border:1px solid var(--border); }
.icon-2 { background:rgba(255,255,255,.04); border:1px solid rgba(255,200,80,.15); }
.section-heading h2 { font-family:'Cormorant Garamond',serif; font-size:clamp(1.3rem,3.5vw,1.7rem); font-weight:400; }
.section-heading p  { font-size:.8rem; color:var(--muted); margin-top:.15rem; }

/* ── FORM FIELDS ── */
.form-grid { display:grid; grid-template-columns:1fr; gap:1.2rem; }
@media(min-width:500px){ .form-grid{ grid-template-columns:1fr 1fr; } .span-2{ grid-column:span 2; } }

.field { display:flex; flex-direction:column; gap:.42rem; }

label {
  font-family:'DM Mono',monospace; font-size:.58rem; letter-spacing:.15em;
  text-transform:uppercase; color:rgba(242,232,213,.52);
  display:flex; align-items:center; gap:.4rem; flex-wrap:wrap;
}
label .req { color:var(--accent2); }
label .tip { font-size:.54rem; color:rgba(255,255,255,.25); font-style:normal; letter-spacing:0; text-transform:none; font-family:'Lato',sans-serif; }

input[type=text],input[type=email],input[type=tel],input[type=date],input[type=number],select,textarea {
  background:var(--input-bg); border:1px solid var(--border); border-radius:8px;
  padding:.82rem .95rem; color:var(--sand); font-family:'Lato',sans-serif; font-size:.88rem;
  width:100%; transition:border-color .25s, box-shadow .25s; -webkit-appearance:none; appearance:none; outline:none;
}
input::placeholder,textarea::placeholder { color:rgba(242,232,213,.2); }
input:focus,select:focus,textarea:focus { border-color:var(--accent1); box-shadow:0 0 0 3px rgba(255,255,255,.05); }
input.error,select.error,textarea.error { border-color:var(--error); box-shadow:0 0 0 3px rgba(232,90,74,.1); }
input.valid { border-color:rgba(126,203,161,.4); }
select {
  background-image:url("data:image/svg+xml,%3Csvg width='12' height='8' viewBox='0 0 12 8' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1 1l5 5 5-5' stroke='rgba(180,180,180,0.5)' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
  background-repeat:no-repeat; background-position:right 1rem center; padding-right:2.5rem; cursor:pointer;
}
select option { background:#0a2535; color:var(--sand); }
textarea { resize:vertical; min-height:80px; line-height:1.6; }

.field-hint  { font-size:.7rem; color:rgba(242,232,213,.28); line-height:1.5; }
.field-error { font-size:.7rem; color:var(--error); display:none; }
.field-error.show { display:block; }

/* ── FILE UPLOAD ── */
.file-upload {
  border:2px dashed var(--border); border-radius:12px; padding:1.8rem;
  text-align:center; cursor:pointer; transition:all .3s; position:relative;
  background:rgba(255,255,255,.01);
}
.file-upload:hover { border-color:var(--accent1); background:rgba(255,255,255,.03); }
.file-upload.has-file { border-color:rgba(126,203,161,.4); background:rgba(126,203,161,.04); }
.file-upload input[type=file] { position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%; }
.upload-icon { font-size:1.8rem; margin-bottom:.5rem; display:block; }
.upload-title { font-size:.88rem; font-weight:600; color:var(--sand); margin-bottom:.25rem; }
.upload-sub   { font-size:.75rem; color:var(--muted); margin-bottom:.4rem; }
.upload-formats { font-family:'DM Mono',monospace; font-size:.52rem; letter-spacing:.1em; color:rgba(255,255,255,.2); text-transform:uppercase; }
.file-preview { display:none; align-items:center; gap:.7rem; margin-top:.9rem; padding:.65rem .9rem;
  background:rgba(126,203,161,.07); border:1px solid rgba(126,203,161,.2); border-radius:8px; }
.file-preview.show { display:flex; }
.file-preview span { font-size:.8rem; color:var(--seafoam); flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.file-remove { background:none; border:none; color:var(--error); cursor:pointer; font-size:1rem; padding:.2rem; flex-shrink:0; }

/* ── COUNTERS ── */
.counter-field { display:flex; align-items:center; gap:.9rem; background:var(--input-bg); border:1px solid var(--border); border-radius:8px; padding:.6rem 1rem; }
.counter-btn { width:32px; height:32px; border-radius:8px; border:1px solid var(--border); background:rgba(255,255,255,.04); color:var(--accent1); font-size:1.2rem; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:all .2s; flex-shrink:0; }
.counter-btn:hover { background:rgba(255,255,255,.08); border-color:var(--accent1); }
.counter-val { font-family:'DM Mono',monospace; font-size:1.25rem; color:var(--sand); min-width:1.8rem; text-align:center; font-weight:500; }
.counter-label { font-size:.8rem; color:var(--muted); flex:1; }

/* ── CHECK / RADIO ── */
.check-group,.radio-group { display:flex; flex-direction:column; gap:.7rem; }
.check-item,.radio-item { display:flex; align-items:flex-start; gap:.8rem; cursor:pointer; }
.check-item input[type=checkbox],.radio-item input[type=radio] { width:18px; height:18px; border-radius:4px; border:1px solid var(--border); background:var(--input-bg); flex-shrink:0; margin-top:2px; cursor:pointer; accent-color:var(--accent1); padding:0; }
.radio-item input[type=radio] { border-radius:50%; }
.check-label,.radio-label { font-size:.86rem; color:rgba(242,232,213,.72); line-height:1.55; cursor:pointer; }
.check-label strong,.radio-label strong { color:var(--sand); font-weight:600; }

/* ── INFO BOX ── */
.info-box { background:rgba(255,200,80,.05); border:1px solid rgba(255,200,80,.18); border-radius:10px; padding:.95rem 1.1rem; display:flex; gap:.85rem; align-items:flex-start; margin-bottom:1.5rem; }
.info-box.blue { background:rgba(255,255,255,.03); border-color:var(--border); }
.info-box-icon { font-size:1rem; flex-shrink:0; margin-top:2px; }
.info-box-text { font-size:.8rem; color:rgba(242,232,213,.68); line-height:1.65; }
.info-box-text strong { color:var(--accent3); }
.info-box.blue .info-box-text strong { color:var(--accent1); }

.divider { border:none; border-top:1px solid var(--border); margin:1.6rem 0; }

/* ── CARD FOOTER ── */
.card-footer {
  padding:1.4rem 1.5rem 1.8rem;
  border-top:1px solid var(--border);
  display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap;
  background:rgba(0,0,0,.15);
}
@media(min-width:640px){ .card-footer{ padding:1.4rem 2.8rem 1.8rem; } }

.btn-back { font-family:'DM Mono',monospace; font-size:.66rem; letter-spacing:.12em; text-transform:uppercase; padding:.82rem 1.7rem; background:transparent; border:1px solid rgba(242,232,213,.15); color:var(--muted); border-radius:6px; cursor:pointer; transition:all .2s; }
.btn-back:hover { border-color:var(--sand); color:var(--sand); }
.btn-next { font-family:'DM Mono',monospace; font-size:.68rem; letter-spacing:.12em; text-transform:uppercase; padding:.85rem 2rem; background:var(--accent2); border:none; color:#fff; border-radius:6px; cursor:pointer; transition:all .2s; clip-path:polygon(6px 0%,100% 0%,calc(100% - 6px) 100%,0% 100%); box-shadow:0 4px 18px rgba(0,0,0,.3); }
.btn-next:hover { transform:translateY(-1px); filter:brightness(1.1); }
.btn-submit { font-family:'DM Mono',monospace; font-size:.68rem; letter-spacing:.12em; text-transform:uppercase; padding:.85rem 2.2rem; background:linear-gradient(135deg, var(--accent1), color-mix(in srgb,var(--accent1) 70%,#000)); border:none; color:#fff; border-radius:6px; cursor:pointer; transition:all .2s; box-shadow:0 4px 18px rgba(0,0,0,.3); }
.btn-submit:hover { transform:translateY(-1px); filter:brightness(1.1); }
.step-indicator { font-family:'DM Mono',monospace; font-size:.56rem; letter-spacing:.15em; text-transform:uppercase; color:var(--muted); }

@media(max-width:499px){
  .card-footer { flex-direction:column-reverse; }
  .btn-back,.btn-next,.btn-submit { width:100%; text-align:center; }
  .step-indicator { order:-1; }
}

/* ── SUCCESS ── */
.success-screen { display:none; padding:3.5rem 2rem; text-align:center; }
.success-screen.show { display:block; animation:sectionIn .6s ease forwards; }
.success-icon { width:76px; height:76px; border-radius:50%; background:rgba(126,203,161,.12); border:2px solid rgba(126,203,161,.35); display:flex; align-items:center; justify-content:center; font-size:2rem; margin:0 auto 1.8rem; box-shadow:0 0 40px rgba(126,203,161,.15); animation:successPop .5s .2s ease both; }
@keyframes successPop { from{transform:scale(.6);opacity:0} to{transform:scale(1);opacity:1} }
.success-screen h2 { font-family:'Cormorant Garamond',serif; font-size:clamp(1.8rem,5vw,2.5rem); font-weight:300; margin-bottom:.9rem; }
.success-screen h2 em { font-style:italic; color:var(--seafoam); }
.success-screen p { font-size:.93rem; color:var(--muted); line-height:1.7; max-width:460px; margin:0 auto 1.8rem; }
.folio-badge { display:inline-block; font-family:'DM Mono',monospace; font-size:.88rem; letter-spacing:.2em; color:var(--accent1); background:rgba(255,255,255,.04); border:1px solid var(--border); padding:.75rem 1.8rem; border-radius:8px; margin-bottom:1.8rem; }

/* ── LEGAL ── */
.legal-notice { width:100%; max-width:760px; margin-top:2rem; font-size:.7rem; color:rgba(242,232,213,.25); line-height:1.75; text-align:center; }
.legal-notice strong { color:rgba(242,232,213,.38); }

/* ── SCROLL HINT ── */
.scroll-hint { font-family:'DM Mono',monospace; font-size:.52rem; letter-spacing:.14em; color:rgba(255,255,255,.22); text-transform:uppercase; margin-top:.6rem; display:block; }
@media(min-width:700px){ .scroll-hint{ display:none; } }

/* ── SUB SECTION HEADER ── */
.sub-header { display:flex; align-items:center; gap:.7rem; margin-bottom:1.3rem; }
.sub-header h3 { font-family:'Cormorant Garamond',serif; font-size:1.15rem; font-weight:400; }
.sub-header p { font-size:.75rem; color:var(--muted); }
/* ── RULES / PRIVACY ── */
.rules-list { list-style:none; display:flex; flex-direction:column; gap:.55rem; margin-bottom:1.6rem; }
.rules-list li { font-size:.84rem; color:rgba(242,232,213,.72); line-height:1.55; padding-left:.2rem; }
.rules-list li strong { color:var(--sand); font-weight:600; }
.privacy-details { margin-top:.4rem; }
.privacy-details summary { cursor:pointer; font-size:.78rem; color:var(--accent1); }
.privacy-details p { font-size:.76rem; color:rgba(242,232,213,.6); line-height:1.6; margin-top:.5rem; }
.privacy-details strong { color:rgba(242,232,213,.85); }
</style>
</head>
<body class="prop-default">
<?= lang_switch($lang, 'lang-switch', 'position:fixed;top:12px;right:12px;z-index:1000;background:#fff;color:#0E284A;padding:6px 12px;border-radius:99px;font:500 14px/1.2 system-ui,sans-serif;text-decoration:none;box-shadow:0 2px 10px rgba(0,0,0,.25)') ?>

<div class="page">

  <!-- PROPERTY BANNER — populated by JS -->
  <div class="prop-banner" id="propBanner" style="display:none">
    <div class="prop-banner-left">
      <div class="prop-pill" id="bannerTag">—</div>
      <div>
        <div class="prop-name-banner" id="bannerName">—</div>
        <div class="prop-address-banner" id="bannerAddress">—</div>
      </div>
    </div>
    <div class="prop-badge-right" id="bannerLegal">—</div>
  </div>

  <!-- NOT FOUND WARNING -->
  <div class="prop-not-found" id="propNotFound">
    <span style="font-size:1.4rem">⚠️</span>
    <p><strong>Propiedad no encontrada.</strong> El enlace que recibiste no incluye una propiedad válida. Por favor contacta al arrendador para obtener el link correcto.</p>
  </div>

  <!-- HEADER -->
  <div class="form-header">
    <a class="header-logo">
      <div class="logo-mark" id="logoMark">🌊</div>
      <div class="logo-text">Mar<span>Host</span></div>
    </a>
    <h1>Registro de <em>Huésped</em></h1>
    <p id="headerDesc">Completa tu registro para confirmar la reservación. Tus datos están protegidos conforme a la legislación vigente.</p>
    <div class="legal-badge" id="legalBadge">⚖️ &nbsp;Cargando legislación...</div>
  </div>

  <!-- PROGRESS -->
  <div class="progress-wrap">
    <div class="progress-steps" id="progressSteps">
      <div class="progress-fill" id="progressFill"></div>
      <div class="step-dot" onclick="goStep(0)">
        <div class="dot-circle active" id="dot0">01</div>
        <div class="dot-label active" id="lbl0">Tu<br>Identificación</div>
      </div>
      <div class="step-dot" onclick="goStep(1)">
        <div class="dot-circle" id="dot1">02</div>
        <div class="dot-label" id="lbl1">Contacto &<br>Estancia</div>
      </div>
      <div class="step-dot" onclick="goStep(2)">
        <div class="dot-circle" id="dot2">03</div>
        <div class="dot-label" id="lbl2">Acuerdos &<br>Firma</div>
      </div>
    </div>
  </div>

  <!-- FORM CARD -->
  <div class="form-card" id="formCard">

    <!-- ══ PASO 1: IDENTIFICACIÓN (INE) ══ -->
    <div class="card-section active" id="sec0">
      <div class="section-title-bar">
        <div class="section-icon icon-2">🪪</div>
        <div class="section-heading">
          <h2>Tu Identificación</h2>
          <p id="idDesc">Solo el huésped titular · toma 1 minuto</p>
        </div>
      </div>
      <div class="info-box" id="legalInfoBox">
        <span class="info-box-icon">⚖️</span>
        <div class="info-box-text" id="legalInfoText">Cargando información legal...</div>
      </div>
      <div class="form-grid">
        <div class="field span-2">
          <label>Documento <span class="req">*</span></label>
          <select id="tipoId" onchange="onTipoId()">
            <option value="INE">INE (credencial para votar)</option>
            <option value="Pasaporte Mexicano">Pasaporte mexicano</option>
            <option value="Pasaporte Extranjero">Pasaporte extranjero</option>
          </select>
        </div>
        <div class="field">
          <label>Foto del frente <span class="req">*</span></label>
          <div class="file-upload" id="uploadFront">
            <input type="file" id="fileFront" accept="image/*,.pdf" onchange="handleFile('fileFront','previewFront','uploadFront','nameFront')" />
            <span class="upload-icon">📷</span>
            <div class="upload-title" id="frontTitle">Frente de tu INE</div>
            <div class="upload-formats">Foto o PDF · Máx. 10MB</div>
          </div>
          <div class="file-preview" id="previewFront"><span id="nameFront">—</span><button type="button" class="file-remove" onclick="removeFile('fileFront','previewFront','uploadFront')">✕</button></div>
          <div class="field-error" id="err-fileFront">Sube la foto del frente</div>
        </div>
        <div class="field" id="backField">
          <label>Foto del reverso <span class="req">*</span></label>
          <div class="file-upload" id="uploadBack">
            <input type="file" id="fileBack" accept="image/*,.pdf" onchange="handleFile('fileBack','previewBack','uploadBack','nameBack')" />
            <span class="upload-icon">🔄</span>
            <div class="upload-title">Reverso de tu INE</div>
            <div class="upload-formats">Foto o PDF · Máx. 10MB</div>
          </div>
          <div class="file-preview" id="previewBack"><span id="nameBack">—</span><button type="button" class="file-remove" onclick="removeFile('fileBack','previewBack','uploadBack')">✕</button></div>
          <div class="field-error" id="err-fileBack">Sube la foto del reverso</div>
        </div>
        <div class="field-hint span-2">Asegúrate de que la foto sea nítida y se lean todos los datos: nombre, CURP, clave de elector y vigencia se toman directamente de la imagen.</div>
      </div>
      <hr class="divider">
      <div class="form-grid">
        <div class="field span-2">
          <label>Nombre(s) <span class="req">*</span> <span class="tip">tal como aparece en tu documento</span></label>
          <input type="text" id="nombre" placeholder="Ej. María Fernanda" autocomplete="given-name" />
          <div class="field-error" id="err-nombre">Este campo es obligatorio</div>
        </div>
        <div class="field">
          <label>Primer apellido <span class="req">*</span></label>
          <input type="text" id="apellidoP" placeholder="Ej. Rodríguez" autocomplete="family-name" />
          <div class="field-error" id="err-apellidoP">Requerido</div>
        </div>
        <div class="field">
          <label>Segundo apellido</label>
          <input type="text" id="apellidoM" placeholder="Ej. López" />
        </div>
        <div class="field span-2" id="nacionalidadField" style="display:none">
          <label>Nacionalidad <span class="req">*</span></label>
          <input type="text" id="nacionalidad" placeholder="Ej. Estadounidense" list="nacionalidades" />
          <datalist id="nacionalidades">
            <option value="Estadounidense"><option value="Canadiense"><option value="Española">
            <option value="Colombiana"><option value="Argentina"><option value="Francesa"><option value="Alemana">
          </datalist>
          <div class="field-error" id="err-nacionalidad">Requerido</div>
        </div>
      </div>
    </div>

    <!-- ══ PASO 2: CONTACTO Y ESTANCIA ══ -->
    <div class="card-section" id="sec1">
      <div class="section-title-bar">
        <div class="section-icon icon-1">📅</div>
        <div class="section-heading">
          <h2>Contacto y Estancia</h2>
          <p id="estanciaDesc">Detalles de tu visita</p>
        </div>
      </div>
      <div class="form-grid">
        <div class="field">
          <label>Correo electrónico <span class="req">*</span></label>
          <input type="email" id="email" placeholder="correo@ejemplo.com" autocomplete="email" />
          <div class="field-error" id="err-email">Ingresa un correo válido</div>
        </div>
        <div class="field">
          <label>Celular / WhatsApp <span class="req">*</span></label>
          <input type="tel" id="telefono" placeholder="+52 000 000 0000" autocomplete="tel" />
          <div class="field-error" id="err-telefono">Ingresa un teléfono válido</div>
        </div>
        <div class="field span-2">
          <label>Ciudad de residencia <span class="req">*</span> <span class="tip">ciudad, estado / país</span></label>
          <input type="text" id="ciudad" placeholder="Ej. Monterrey, N.L.  ·  Houston, EUA" autocomplete="address-level2" />
          <div class="field-error" id="err-ciudad">Requerido</div>
        </div>
        <div class="field span-2">
          <label>Número de reservación <span class="tip">si reservaste por Airbnb, Vrbo, Booking…</span></label>
          <input type="text" id="reservationCode" placeholder="Ej. HM1234567890" style="text-transform:uppercase" />
        </div>
        <div class="field">
          <label>Check-in <span class="req">*</span></label>
          <input type="date" id="checkin" />
          <div class="field-error" id="err-checkin">Selecciona fecha de llegada</div>
        </div>
        <div class="field">
          <label>Check-out <span class="req">*</span></label>
          <input type="date" id="checkout" />
          <div class="field-error" id="err-checkout">La salida debe ser posterior a la llegada</div>
        </div>
        <div class="field span-2">
          <label>Hora estimada de llegada</label>
          <select id="horaLlegada">
            <option value="">— Opcional —</option>
            <option value="Antes de las 12:00 pm">Antes de las 12:00 pm</option><option>12:00 pm – 3:00 pm</option>
            <option>3:00 pm – 6:00 pm</option><option>6:00 pm – 9:00 pm</option>
            <option value="Después de las 9:00 pm">Después de las 9:00 pm</option>
          </select>
        </div>
      </div>
      <hr class="divider">
      <div class="sub-header">
        <div class="section-icon icon-1" style="width:36px;height:36px;font-size:1rem">👥</div>
        <div>
          <h3>Ocupantes</h3>
          <p class="field-hint" id="capacidadHint">Capacidad máxima del departamento</p>
        </div>
      </div>
      <div class="form-grid">
        <div class="field">
          <label>Adultos (18+) <span class="req">*</span></label>
          <div class="counter-field"><button type="button" class="counter-btn" onclick="counter('adultos',-1)">−</button><span class="counter-val" id="val-adultos">1</span><span class="counter-label">adulto(s)</span><button type="button" class="counter-btn" onclick="counter('adultos',1)">+</button></div>
          <input type="hidden" id="adultos" value="1" />
        </div>
        <div class="field">
          <label>Menores (0–17)</label>
          <div class="counter-field"><button type="button" class="counter-btn" onclick="counter('menores',-1)">−</button><span class="counter-val" id="val-menores">0</span><span class="counter-label">menor(es)</span><button type="button" class="counter-btn" onclick="counter('menores',1)">+</button></div>
          <input type="hidden" id="menores" value="0" />
        </div>
        <div class="field">
          <label>Mascotas <span class="tip">previo acuerdo</span></label>
          <div class="counter-field"><button type="button" class="counter-btn" onclick="counter('mascotas',-1)">−</button><span class="counter-val" id="val-mascotas">0</span><span class="counter-label">mascota(s)</span><button type="button" class="counter-btn" onclick="counter('mascotas',1)">+</button></div>
          <input type="hidden" id="mascotas" value="0" />
        </div>
        <div class="field">
          <label>Total personas</label>
          <div class="counter-field" style="justify-content:center;border-color:rgba(255,255,255,.1)">
            <span class="counter-val" id="val-total" style="font-size:1.5rem;color:var(--accent1)">1</span>
            <span class="counter-label" id="maxLabel">de ? máx.</span>
          </div>
        </div>
      </div>
      <hr class="divider">
      <div class="form-grid">
        <div class="field span-2">
          <label>¿Llegas en auto?</label>
          <div class="radio-group" style="flex-direction:row;gap:2rem">
            <label class="radio-item"><input type="radio" name="tieneVehiculo" value="si" onchange="toggleVehiculo(true)" /><span class="radio-label"><strong>Sí</strong></span></label>
            <label class="radio-item"><input type="radio" name="tieneVehiculo" value="no" onchange="toggleVehiculo(false)" checked /><span class="radio-label"><strong>No</strong></span></label>
          </div>
        </div>
        <div id="vehiculoFields" style="display:none;grid-column:1/-1">
          <div class="form-grid">
            <div class="field">
              <label>Placas <span class="req">*</span></label>
              <input type="text" id="vehiculoPlacas" placeholder="ABC-123-D" style="text-transform:uppercase" />
              <div class="field-error" id="err-vehiculoPlacas">Indica las placas para el acceso</div>
            </div>
            <div class="field"><label>Marca, modelo y color</label><input type="text" id="vehiculoMarca" placeholder="Ej. Nissan Versa blanco" /></div>
            <div class="field-hint span-2" id="vehiculoInfoText"></div>
          </div>
        </div>
      </div>
      <hr class="divider">
      <div class="sub-header">
        <div class="section-icon icon-1" style="width:36px;height:36px;font-size:1rem">🆘</div>
        <div>
          <h3>Contacto de emergencia <span style="font-size:.75rem;color:var(--muted)">(opcional)</span></h3>
          <p class="field-hint">Solo se usará si ocurre una emergencia durante tu estancia.</p>
        </div>
      </div>
      <div class="form-grid">
        <div class="field"><label>Nombre</label><input type="text" id="emergNombre" placeholder="Nombre del contacto" /></div>
        <div class="field"><label>Teléfono</label><input type="tel" id="emergTel" placeholder="+52 000 000 0000" /></div>
      </div>
    </div>

    <!-- ══ PASO 3: ACUERDOS Y FIRMA ══ -->
    <div class="card-section" id="sec2">
      <div class="section-title-bar">
        <div class="section-icon icon-2">📋</div>
        <div class="section-heading">
          <h2>Acuerdos y Firma</h2>
          <p>Último paso</p>
        </div>
      </div>
      <div class="info-box" id="propInfoBox">
        <span class="info-box-icon">🏠</span>
        <div class="info-box-text" id="propInfoText">Cargando información de la propiedad...</div>
      </div>
      <p style="font-family:'DM Mono',monospace;font-size:.56rem;letter-spacing:.15em;text-transform:uppercase;color:rgba(242,232,213,.3);margin-bottom:.8rem">Reglamento de la propiedad</p>
      <ul class="rules-list">
        <li><strong>🚭 No fumar</strong> dentro del departamento. Cargo de $2,000 MXN por incumplimiento.</li>
        <li id="acuRuidoTxt"><strong>🔇 Control de ruido:</strong> sin fiestas ni eventos sin autorización. Silencio a partir de las 10:00 pm.</li>
        <li><strong>🐾 Mascotas</strong> solo con autorización previa.</li>
        <li id="acuDaniosTxt"><strong>🔑 Daños:</strong> el huésped es responsable de daños a las instalaciones.</li>
        <li><strong>👥 Ocupantes:</strong> solo pernoctan las personas declaradas en este registro.</li>
        <li><strong>📅 Cancelaciones y reembolsos:</strong> aplica la política de la plataforma donde reservaste.</li>
      </ul>
      <div class="check-group">
        <label class="check-item">
          <input type="checkbox" id="acuerdos" />
          <span class="check-label"><strong>Soy mayor de 18 años, acepto el reglamento y declaro que la información es verdadera <span style="color:var(--accent2)">*</span></strong></span>
        </label>
        <label class="check-item">
          <input type="checkbox" id="privacidad" />
          <span class="check-label"><strong>Acepto el Aviso de Privacidad <span style="color:var(--accent2)">*</span></strong>
          <details class="privacy-details">
            <summary>Leer aviso de privacidad simplificado</summary>
            <p><strong>Responsable:</strong> el arrendador de <span class="propNameTxt">la propiedad</span>, con apoyo de la plataforma Homi como encargada del tratamiento.</p>
            <p><strong>Datos que recabamos:</strong> nombre, imagen de tu identificación oficial (y los datos que contiene), correo, teléfono, ciudad de residencia, fechas de estancia, número de ocupantes y, si los proporcionas, placas del vehículo y contacto de emergencia. No recabamos datos sensibles ni realizamos reconocimiento facial.</p>
            <p><strong>Lectura automática:</strong> para no pedirte datos que ya vienen en tu identificación, tu propio navegador lee el texto impreso de las fotos (CURP, fechas y número del documento). No se usan para identificarte por tu rostro ni para otros fines.</p>
            <p><strong>Finalidades necesarias:</strong> identificarte como huésped titular, llevar el registro de hospedaje, darte acceso al inmueble y estacionamiento, comunicarnos contigo durante la estancia y atender requerimientos de autoridades competentes (<span id="autoridadNombre">autoridades turísticas</span>).</p>
            <p><strong>Finalidad opcional:</strong> enviarte disponibilidad y promociones, solo si marcas la casilla correspondiente.</p>
            <p><strong>Conservación:</strong> tus datos se conservan solo el tiempo necesario para estas finalidades y obligaciones legales, y después se eliminan de forma segura.</p>
            <p><strong>Derechos ARCO:</strong> puedes acceder, rectificar, cancelar u oponerte al tratamiento de tus datos, o revocar tu consentimiento, escribiendo al arrendador por el mismo medio por el que recibiste este enlace.</p>
            <p>Tratamiento conforme a la Ley Federal de Protección de Datos Personales en Posesión de los Particulares (2025).</p>
          </details>
          </span>
        </label>
        <label class="check-item">
          <input type="checkbox" id="marketing" />
          <span class="check-label">Quiero recibir disponibilidad y promociones del departamento. <span style="color:var(--muted);font-size:.8rem">(opcional)</span></span>
        </label>
      </div>
      <div class="field-error" id="err-acuerdos" style="margin-top:1rem;font-size:.78rem">Debes aceptar el reglamento y el aviso de privacidad.</div>
      <hr class="divider">
      <div class="field">
        <label>Firma electrónica — escribe tu nombre completo <span class="req">*</span></label>
        <input type="text" id="firma" placeholder="Nombre completo" />
        <div class="field-hint">Al escribir tu nombre firmas este registro bajo protesta de decir verdad.</div>
        <div class="field-error" id="err-firma">La firma electrónica es obligatoria</div>
      </div>
    </div>

    <!-- ══ SUCCESS ══ -->
    <div class="success-screen" id="successScreen">
      <div class="success-icon">✅</div>
      <h2>¡Registro <em>completado!</em></h2>
      <p id="successMsg">Tu información ha sido recibida y verificada. Recibirás un correo de confirmación con los detalles de tu estancia.</p>
      <div class="folio-badge" id="folioNum">FOLIO: MH-2026-0000</div>
      <p style="font-size:.8rem;color:var(--muted);margin-bottom:1.5rem">Guarda este folio. Será solicitado al hacer check-in.</p>
      <button class="btn-next" onclick="window.print()">🖨️ &nbsp;Imprimir comprobante</button>
    </div>

    <!-- FOOTER NAV -->
    <div class="card-footer" id="cardFooter">
      <span class="step-indicator" id="stepIndicator">Paso 1 de 5</span>
      <div style="display:flex;gap:.8rem;flex-wrap:wrap">
        <button class="btn-back" id="btnBack" style="display:none" onclick="prevStep()">← Anterior</button>
        <button class="btn-next" id="btnNext" onclick="nextStep()">Continuar →</button>
        <button class="btn-submit" id="btnSubmit" style="display:none" onclick="submitForm()">✓ &nbsp;Enviar Registro</button>
      </div>
    </div>
  </div><!-- /form-card -->

  <div class="legal-notice" id="legalNotice">Cargando información legal...</div>

</div><!-- /page -->

<script>
const BASE_PATH = '<?php echo rtrim(dirname($_SERVER["SCRIPT_NAME"]), "/"); ?>';

/* ═══════════════════════════════════════════════════
   PROPERTY CATALOG
   → Aquí el backoffice inyectará o modificará objetos
   → Cada propiedad tiene: meta, legal, ui, rules
═══════════════════════════════════════════════════ */
const PROPERTIES = {

  bocadelrio: {
    id: "bocadelrio",
    cssClass: "prop-bocadelrio",
    emoji: "🌊",
    // ── Meta ──
    name: "Depto. Malecón 4B",
    address: "Blvd. Manuel Ávila Camacho, Boca del Río, Ver.",
    city: "Boca del Río",
    state: "Veracruz",
    maxPersons: 6,
    checkinTime: "3:00 pm",
    checkoutTime: "12:00 pm",
    depositAmount: "$5,000 MXN",

    // ── Etiquetas personalizadas ──
    ui: {
      headerDesc: "Completa tu registro para confirmar la reservación del departamento en Boca del Río, Veracruz. Tus datos están protegidos bajo la LFPDPPP.",
      sec2Desc:   "Detalles de tu visita al Puerto de Veracruz",
      sec3Desc:   "Registro vehicular para acceso al condominio y contacto de emergencia",
      capacidadHint: "Capacidad máxima del departamento: 6 personas",
      vehiculoInfo: "<strong>Registro vehicular:</strong> Los fraccionamientos y condominios de Boca del Río requieren datos del vehículo para el acceso al estacionamiento y control de acceso.",
      successMsg: "Tu información ha sido recibida. Recibirás confirmación por correo con los detalles de tu estancia en Boca del Río, Veracruz.",
      acuRuido: "<strong>🔇 Control de ruido:</strong> El condominio opera en silencio a partir de las 10:00 pm. No se permiten eventos o fiestas sin autorización.",
      acuDanios: "<strong>🔑 Depósito de garantía:</strong> El huésped es responsable de daños. El depósito cubre hasta $5,000 MXN.",
    },

    // ── Marco legal ──
    legal: {
      badge: "⚖️  LFPDPPP · Ley General de Turismo · Ley de Turismo de Veracruz",
      idInfoTitle: "Marco legal — Boca del Río, Veracruz",
      idInfoBody: "Para tu seguridad y la del inmueble, el arrendador registra la identidad del <strong>huésped titular</strong> conforme a la normativa turística aplicable (<strong>Ley General de Turismo</strong> y <strong>Ley de Turismo del Estado de Veracruz</strong>). Solo pedimos lo indispensable y tus datos se protegen conforme a la <strong>LFPDPPP</strong>.",
      autoridadNombre: "SECTUR Veracruz (SECTURVER) y el Municipio de Boca del Río",
      notice: `Sus datos personales son tratados conforme a la <strong>Ley Federal de Protección de Datos Personales en Posesión de los Particulares (LFPDPPP)</strong>, la <strong>Ley General de Turismo</strong> y la <strong>Ley de Turismo del Estado de Veracruz</strong>. Solo se comparten con autoridades cuando lo requieran legalmente. · MarHost © 2026`,
    }
  },

  xalapa: {
    id: "xalapa",
    cssClass: "prop-xalapa",
    emoji: "🌿",
    // ── Meta ──
    name: "Depto. Brumosa 2A",
    address: "Col. Zona Centro, Xalapa, Veracruz",
    city: "Xalapa",
    state: "Veracruz",
    maxPersons: 4,
    checkinTime: "2:00 pm",
    checkoutTime: "11:00 am",
    depositAmount: "$3,500 MXN",

    // ── Etiquetas personalizadas ──
    ui: {
      headerDesc: "Completa tu registro para confirmar la reservación del departamento en Xalapa, Veracruz. Tus datos están protegidos bajo la LFPDPPP.",
      sec2Desc:   "Detalles de tu visita a la Ciudad de las Flores",
      sec3Desc:   "Registro vehicular para acceso al edificio y contacto de emergencia",
      capacidadHint: "Capacidad máxima del departamento: 4 personas",
      vehiculoInfo: "<strong>Registro vehicular:</strong> El edificio en la Zona Centro de Xalapa requiere datos del vehículo para el acceso al estacionamiento. Las calles del centro histórico tienen restricciones de circulación.",
      successMsg: "Tu información ha sido recibida. Recibirás confirmación por correo con los detalles de tu estancia en Xalapa, Veracruz.",
      acuRuido: "<strong>🔇 Control de ruido:</strong> El edificio y el Reglamento del Centro Histórico de Xalapa establecen silencio a partir de las 10:00 pm. No se permiten eventos sin autorización.",
      acuDanios: "<strong>🔑 Depósito de garantía:</strong> El huésped es responsable de daños. El depósito cubre hasta $3,500 MXN.",
    },

    // ── Marco legal ──
    legal: {
      badge: "⚖️  LFPDPPP · Ley General de Turismo · Ley de Turismo de Veracruz",
      idInfoTitle: "Marco legal — Xalapa, Veracruz",
      idInfoBody: "Para tu seguridad y la del inmueble, el arrendador registra la identidad del <strong>huésped titular</strong> conforme a la normativa turística aplicable (<strong>Ley General de Turismo</strong> y <strong>Ley de Turismo del Estado de Veracruz</strong>). Solo pedimos lo indispensable y tus datos se protegen conforme a la <strong>LFPDPPP</strong>.",
      autoridadNombre: "SECTUR Veracruz (SECTURVER) y el H. Ayuntamiento de Xalapa",
      notice: `Sus datos personales son tratados conforme a la <strong>Ley Federal de Protección de Datos Personales en Posesión de los Particulares (LFPDPPP)</strong>, la <strong>Ley General de Turismo</strong> y la <strong>Ley de Turismo del Estado de Veracruz</strong>. Solo se comparten con autoridades cuando lo requieran legalmente. · MarHost © 2026`,
    }
  }
};

/* ═══════════════════════════════════════════════════
   BOOTSTRAP — leer ?prop= de la URL y aplicar config
═══════════════════════════════════════════════════ */
let PROP = null;
let counts = { adultos:1, menores:0, mascotas:0 };

function getParam(name){
  return new URLSearchParams(window.location.search).get(name);
}

function applyProperty(propId){
  const p = PROPERTIES[propId];

  if(!p){
    // Unknown prop
    document.body.className = 'prop-default';
    document.getElementById('propNotFound').classList.add('show');
    document.getElementById('legalBadge').textContent = PROPERTIES.bocadelrio.legal.badge;
    document.getElementById('legalNotice').innerHTML = PROPERTIES.bocadelrio.legal.notice;
    document.getElementById('legalInfoText').innerHTML = PROPERTIES.bocadelrio.legal.idInfoBody;
    document.getElementById('vehiculoInfoText').innerHTML = 'El registro vehicular puede ser requerido para el acceso al estacionamiento del inmueble.';
    document.getElementById('propInfoText').innerHTML = 'Propiedad · Check-in 3:00 pm · Check-out 12:00 pm';
    document.getElementById('maxLabel').textContent = 'de ? máx.';
    return;
  }

  PROP = p;
  document.body.className = p.cssClass;
  document.title = `MarHost · Registro · ${p.name}`;

  // Logo
  document.getElementById('logoMark').textContent = p.emoji;

  // Banner
  const banner = document.getElementById('propBanner');
  banner.style.display = 'flex';
  document.getElementById('bannerTag').textContent = p.city;
  document.getElementById('bannerName').textContent = p.name;
  document.getElementById('bannerAddress').textContent = p.address;
  document.getElementById('bannerLegal').textContent = `${p.state} · Máx. ${p.maxPersons} pers.`;

  // Header
  document.getElementById('headerDesc').textContent = p.ui.headerDesc;
  document.getElementById('legalBadge').textContent = p.legal.badge;

  // Paso 1 — Identificación
  document.getElementById('legalInfoText').innerHTML = p.legal.idInfoBody;

  // Paso 2 — Contacto y estancia
  document.getElementById('estanciaDesc').textContent = p.ui.sec2Desc;
  document.getElementById('capacidadHint').textContent = p.ui.capacidadHint;
  document.getElementById('maxLabel').textContent = `de ${p.maxPersons} máx.`;
  document.getElementById('vehiculoInfoText').innerHTML = p.ui.vehiculoInfo;

  // Paso 3 — Acuerdos
  document.querySelectorAll('.propNameTxt').forEach(el => el.textContent = p.name);
  document.getElementById('propInfoText').innerHTML =
    `<strong>${p.name}</strong> · ${p.address}<br>Capacidad máx. ${p.maxPersons} personas · Check-in ${p.checkinTime} · Check-out ${p.checkoutTime}`;
  document.getElementById('acuRuidoTxt').innerHTML = p.ui.acuRuido;
  document.getElementById('acuDaniosTxt').innerHTML = p.ui.acuDanios;

  // Autoridad en aviso de privacidad
  document.getElementById('autoridadNombre').textContent = p.legal.autoridadNombre;

  // Success message
  document.getElementById('successMsg').textContent = p.ui.successMsg;

  // Legal notice footer
  document.getElementById('legalNotice').innerHTML = p.legal.notice;
}

/* ═══════════════════════════════════════════════
   BOOTSTRAP — carga propiedad desde la API
   Soporta tanto UUIDs (del backoffice) como
   slugs legacy (bocadelrio, xalapa)
═══════════════════════════════════════════════ */
(async function(){
  const propParam   = getParam('prop') || getParam('propiedad') || getParam('id');
  const tenantParam = getParam('tenant');

  if (!propParam) {
    // Sin parámetro → mostrar error
    applyProperty(null);
    return;
  }

  // Si existe en el catálogo estático (slug legacy), usarlo directamente
  if (PROPERTIES[propParam]) {
    applyProperty(propParam);
    return;
  }

  // Es un UUID del backoffice → consultar la API
  if (tenantParam) {
    try {
      const res  = await fetch(
        `${BASE_PATH}/api/properties.php?action=public&tenant=${encodeURIComponent(tenantParam)}&prop=${encodeURIComponent(propParam)}`
      );
      const data = await res.json();

      if (!res.ok || data.error) {
        applyProperty(null);
        return;
      }

      // Construir objeto compatible con el catálogo local
      const dynamicProp = {
        id:         data.propertyId,
        cssClass:   data.cssClass   || 'prop-bocadelrio',
        emoji:      data.emoji      || '🏠',
        name:       data.name,
        address:    data.address    || '',
        city:       data.city,
        state:      data.state      || 'Veracruz',
        maxPersons: data.maxPersons || 6,
        checkinTime:  data.checkinTime  || '3:00 pm',
        checkoutTime: data.checkoutTime || '12:00 pm',
        depositAmount: data.depositAmount || '$5,000 MXN',
        ui: {
          headerDesc:    `Completa tu registro para confirmar la reservación del departamento en ${data.city}, Veracruz.`,
          sec2Desc:      `Detalles de tu visita a ${data.city}`,
          sec3Desc:      'Registro vehicular y contacto de emergencia',
          capacidadHint: `Capacidad máxima: ${data.maxPersons || 6} personas`,
          vehiculoInfo:  `<strong>Registro vehicular:</strong> Requerido para acceso al estacionamiento en ${data.city}.`,
          successMsg:    `Tu registro ha sido recibido. Recibirás confirmación por correo con los detalles de tu estancia en ${data.name}.`,
          acuRuido:      '<strong>🔇 Control de ruido:</strong> No se permiten fiestas o eventos sin autorización. Silencio a partir de las 10:00 pm.',
          acuDanios:     `<strong>🔑 Depósito de garantía:</strong> El huésped es responsable de daños. Depósito: ${data.depositAmount || '$5,000 MXN'}.`,
        },
        legal: {
          badge:          '⚖️  LFPDPPP · Ley General de Turismo · Ley de Turismo de Veracruz',
          idInfoBody:     PROPERTIES.bocadelrio.legal.idInfoBody,
          autoridadNombre:'SECTUR Veracruz y el H. Ayuntamiento de ' + data.city,
          notice:         `Sus datos son tratados conforme a la <strong>LFPDPPP</strong>, la <strong>Ley General de Turismo</strong> y la <strong>Ley de Turismo del Estado de Veracruz</strong>. · MarHost © ${new Date().getFullYear()}`,
        }
      };

      // Inyectar en el catálogo y aplicar
      PROPERTIES[data.propertyId] = dynamicProp;
      applyProperty(data.propertyId);

    } catch(e) {
      console.error('Error cargando propiedad:', e);
      applyProperty(null);
    }
    return;
  }

  // UUID sin tenant → mostrar error
  applyProperty(null);
})();

/* ═══════════════════════════════
   MULTI-STEP NAVIGATION
═══════════════════════════════ */
let currentStep = 0;
const totalSteps = 3;

function updateProgress(){
  const fill = (currentStep / (totalSteps-1)) * 100;
  document.getElementById('progressFill').style.width = fill + '%';
  for(let i=0;i<totalSteps;i++){
    const dot = document.getElementById('dot'+i);
    const lbl = document.getElementById('lbl'+i);
    dot.className = 'dot-circle ' + (i<currentStep?'done':i===currentStep?'active':'');
    lbl.className = 'dot-label '  + (i<currentStep?'done':i===currentStep?'active':'');
    dot.innerHTML = i<currentStep ? '✓' : '0'+(i+1);
  }
  document.getElementById('stepIndicator').textContent = `Paso ${currentStep+1} de ${totalSteps}`;
  document.getElementById('btnBack').style.display   = currentStep>0?'inline-block':'none';
  document.getElementById('btnNext').style.display   = currentStep<totalSteps-1?'inline-block':'none';
  document.getElementById('btnSubmit').style.display = currentStep===totalSteps-1?'inline-block':'none';
}

function goStep(n){
  if(n>=currentStep) return;
  document.getElementById('sec'+currentStep).classList.remove('active');
  currentStep=n;
  document.getElementById('sec'+currentStep).classList.add('active');
  updateProgress();
  window.scrollTo({top:0,behavior:'smooth'});
}
function nextStep(){ if(!validateStep(currentStep)) return; if(currentStep>=totalSteps-1) return; if(currentStep===0) startIdOcr(); document.getElementById('sec'+currentStep).classList.remove('active'); currentStep++; document.getElementById('sec'+currentStep).classList.add('active'); updateProgress(); window.scrollTo({top:0,behavior:'smooth'}); }
function prevStep(){ if(currentStep<=0) return; document.getElementById('sec'+currentStep).classList.remove('active'); currentStep--; document.getElementById('sec'+currentStep).classList.add('active'); updateProgress(); window.scrollTo({top:0,behavior:'smooth'}); }

/* ═══════════════════════════════
   IDENTIFICACIÓN — INE / PASAPORTE
═══════════════════════════════ */
function isINE(){ return document.getElementById('tipoId').value === 'INE'; }
function isForeign(){ return document.getElementById('tipoId').value === 'Pasaporte Extranjero'; }

function show(id, on){ document.getElementById(id).style.display = on ? '' : 'none'; }

function onTipoId(){
  const ine = isINE(), foreign = isForeign();
  document.getElementById('frontTitle').textContent = ine ? 'Frente de tu INE' : 'Página de datos del pasaporte';
  show('backField', ine);
  show('nacionalidadField', foreign);
}

/* ═══════════════════════════════
   VALIDATION
═══════════════════════════════ */
function setErr(id,show){
  const e=document.getElementById('err-'+id); if(e) e.classList.toggle('show',show);
  const i=document.getElementById(id); if(i) i.classList.toggle('error',show);
}
function clrErr(id){ setErr(id,false); }
function val(id){ return (document.getElementById(id)?.value || '').trim(); }
function requireFields(ids){
  let ok = true;
  ids.forEach(f => { const empty = !val(f); setErr(f, empty); if(empty) ok = false; });
  return ok;
}

function validateStep(step){
  let ok=true;
  if(step===0){
    const ine = isINE(), foreign = isForeign();
    if(!requireFields(['nombre','apellidoP'])) ok=false;

    const ff = document.getElementById('fileFront').files.length===0;
    document.getElementById('err-fileFront').classList.toggle('show',ff); if(ff) ok=false;
    if(ine){
      const fb = document.getElementById('fileBack').files.length===0;
      document.getElementById('err-fileBack').classList.toggle('show',fb); if(fb) ok=false;
    }
    if(foreign && !requireFields(['nacionalidad'])) ok=false;
  }
  if(step===1){
    if(!requireFields(['email','telefono','ciudad','checkin','checkout'])) ok=false;
    if(val('email') && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val('email'))){ setErr('email',true); ok=false; }
    if(val('telefono') && val('telefono').replace(/\D/g,'').length < 10){ setErr('telefono',true); ok=false; }
    if(val('checkin') && val('checkout') && val('checkout') <= val('checkin')){ setErr('checkout',true); ok=false; }
    const conAuto = document.querySelector('input[name=tieneVehiculo]:checked')?.value === 'si';
    if(conAuto && !requireFields(['vehiculoPlacas'])) ok=false;
    const maxP = PROP ? PROP.maxPersons : 6;
    if(counts.adultos+counts.menores>maxP){ alert(`La capacidad máxima de este departamento es ${maxP} personas.`); ok=false; }
  }
  if(step===2){
    const all = ['acuerdos','privacidad'].every(id=>document.getElementById(id).checked);
    document.getElementById('err-acuerdos').classList.toggle('show',!all);
    if(!all) ok=false;
    if(!requireFields(['firma'])) ok=false;
  }
  if(!ok){
    const first = document.querySelector('.card-section.active .error, .card-section.active .field-error.show');
    if(first) first.scrollIntoView({behavior:'smooth', block:'center'});
  }
  return ok;
}

/* ═══════════════════════════════
   SUBIDA DE LA INE
   Reduce fotos grandes antes de subir (más rápido en datos móviles)
═══════════════════════════════ */
async function shrinkImage(file, maxSide = 2000, quality = 0.85){
  if(!/^image\/(jpeg|png|webp)$/.test(file.type)) return file;
  try {
    const bmp = await createImageBitmap(file);
    const scale = Math.min(1, maxSide / Math.max(bmp.width, bmp.height));
    if(scale === 1 && file.size < 2.5*1024*1024) return file;
    const c = document.createElement('canvas');
    c.width = Math.round(bmp.width*scale); c.height = Math.round(bmp.height*scale);
    c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
    const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', quality));
    return blob ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', {type:'image/jpeg'}) : file;
  } catch(e){ return file; }
}

/* ═══════════════════════════════
   LECTURA AUTOMÁTICA DE LA IDENTIFICACIÓN (gratuita, en el navegador)
   Tesseract.js (OCR de código abierto) lee la zona MRZ — las líneas con "<<<"
   del reverso de la INE o de la página del pasaporte — y la CURP y la clave de
   elector del frente de la INE. Solo se aceptan datos cuyo dígito verificador
   cuadra; api/ocr.php vuelve a validar y el anfitrión compara con la foto.
   Arranca al pasar del paso 1 y corre mientras el huésped llena lo demás.
═══════════════════════════════ */
const TESSERACT_URL = 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js';
let ocrPromise = null, ocrKey = '';

function startIdOcr(){
  const front = document.getElementById('fileFront').files[0];
  const back  = document.getElementById('fileBack').files[0];
  const pasaporte = document.getElementById('tipoId').value.startsWith('Pasaporte');
  const fk = f => f ? `${f.name}|${f.size}|${f.lastModified}` : '';
  const key = [pasaporte, fk(front), fk(back)].join('#');
  if (key === ocrKey) return;            // mismas fotos: no repetir
  ocrKey = key;
  ocrPromise = readId(front, pasaporte ? null : back, pasaporte)
    .catch(e => { console.warn('Lectura automática no disponible:', e); return null; });
}

function loadScript(src){
  return new Promise((ok, ko) => {
    const s = document.createElement('script');
    s.src = src; s.onload = ok; s.onerror = () => ko(new Error('No se pudo cargar ' + src));
    document.head.appendChild(s);
  });
}

// Pasa la foto a un canvas (opcionalmente solo la franja inferior, donde va la MRZ)
async function imgToCanvas(file, fromY = 0, maxW = 1800){
  if (!file || !/^image\/(jpeg|png|webp|heic|heif)$/.test(file.type)) return null;
  const bmp = await createImageBitmap(file);
  const sy = Math.round(bmp.height * fromY), sh = bmp.height - sy;
  const s = Math.min(1, maxW / bmp.width);
  const c = document.createElement('canvas');
  c.width = Math.round(bmp.width * s); c.height = Math.round(sh * s);
  c.getContext('2d').drawImage(bmp, 0, sy, bmp.width, sh, 0, 0, c.width, c.height);
  return c;
}

// Correcciones típicas del OCR según la posición sea número o letra
const toNum   = s => s.replace(/[OQDU]/g,'0').replace(/[IL]/g,'1').replace(/Z/g,'2').replace(/S/g,'5').replace(/B/g,'8').replace(/G/g,'6').replace(/T/g,'7');
const toAlpha = s => s.replace(/0/g,'O').replace(/1/g,'I').replace(/2/g,'Z').replace(/5/g,'S').replace(/8/g,'B').replace(/6/g,'G');

// Dígito verificador MRZ (ICAO 9303, pesos 7-3-1)
function mrzCheck(str, digit){
  const v = c => c === '<' ? 0 : /\d/.test(c) ? +c : c.charCodeAt(0) - 55;
  let sum = 0;
  for (let i = 0; i < str.length; i++) sum += v(str[i]) * [7,3,1][i % 3];
  return /^\d$/.test(digit) && sum % 10 === +digit;
}
// Dígito verificador de la CURP (RENAPO)
function curpCheck(curp){
  const dict = '0123456789ABCDEFGHIJKLMNÑOPQRSTUVWXYZ';
  let sum = 0;
  for (let i = 0; i < 17; i++){ const v = dict.indexOf(curp[i]); if (v < 0) return false; sum += v * (18 - i); }
  return String((10 - sum % 10) % 10) === curp[17];
}
const yymmdd = (s, futuro) => {           // AAMMDD → AAAA-MM-DD
  const yy = +s.slice(0,2), now = new Date().getFullYear() % 100;
  const y = futuro ? 2000 + yy : (yy > now ? 1900 + yy : 2000 + yy);
  return `${y}-${s.slice(2,4)}-${s.slice(4,6)}`;
};
const mrzSexo = c => c === 'M' ? 'H' : c === 'F' ? 'M' : '';   // MRZ en inglés → H/M

function parseMrz(text){
  const lines = text.toUpperCase().split('\n').map(l => l.replace(/[^A-Z0-9<]/g,'')).filter(l => l.length >= 20);
  const r = {};
  for (const L of lines){
    // Pasaporte (TD3), 2.ª línea: número(9) dv nacionalidad(3) nacimiento(6) dv sexo vencimiento(6) dv
    for (let i = 0; !r.birth && i + 28 <= L.length; i++){
      const b = toNum(L.substr(i+13,6)), cb = toNum(L[i+19]), e = toNum(L.substr(i+21,6)), ce = toNum(L[i+27]);
      if (/^\d{6}$/.test(b) && /^\d{6}$/.test(e) && mrzCheck(b,cb) && mrzCheck(e,ce) && /^[A-Z<]{3}$/.test(L.substr(i+10,3))){
        r.birth = b; r.sex = L[i+20]; r.exp = e; r.nat = L.substr(i+10,3).replace(/</g,'');
        const doc = L.substr(i,9);
        if (mrzCheck(doc, toNum(L[i+9]))) r.doc = doc.replace(/</g,'');
      }
    }
    // INE (TD1), 2.ª línea: nacimiento(6) dv sexo vencimiento(6) dv nacionalidad(3)
    for (let i = 0; !r.birth && i + 18 <= L.length; i++){
      const b = toNum(L.substr(i,6)), cb = toNum(L[i+6]), e = toNum(L.substr(i+8,6)), ce = toNum(L[i+14]);
      if (/^\d{6}$/.test(b) && /^\d{6}$/.test(e) && mrzCheck(b,cb) && mrzCheck(e,ce)){
        r.birth = b; r.sex = L[i+7]; r.exp = e; r.nat = L.substr(i+15,3).replace(/</g,'');
      }
    }
    // INE (TD1), 1.ª línea: IDMEX + número(9) + dv
    const m = L.match(/IDMEX([0-9A-Z]{9})([0-9A-Z])/);
    if (m && !r.doc){ const n = toNum(m[1]); if (mrzCheck(n, toNum(m[2]))) r.doc = n; }
    // Línea del nombre: APELLIDOS<<NOMBRES (en pasaporte va después de P<XXX)
    if (!r.names && L.includes('<<') && !/\d/.test(L)){
      const body = L.replace(/^P<[A-Z]{3}/, '');   // solo el encabezado de pasaporte "P<MEX"
      const [ap, nom] = body.split('<<');
      const aps = (ap||'').split('<').filter(Boolean), noms = (nom||'').split('<').filter(Boolean);
      if (aps.length && noms.length) r.names = { pat: aps[0], mat: aps.slice(1).join(' '), nom: noms.join(' ') };
    }
  }
  return r.birth ? r : null;
}

// Busca la CURP en el texto del frente (ventana de 18 caracteres con dígito verificador)
function findCurp(text){
  const t = text.toUpperCase().replace(/[^A-Z0-9Ñ]/g,'');
  for (let i = 0; i + 18 <= t.length; i++){
    const w = t.substr(i,18);
    const c = toAlpha(w.slice(0,4)) + toNum(w.slice(4,10)) + w[10] + toAlpha(w.slice(11,16)) + w[16] + toNum(w[17]);
    if (/^[A-ZÑ]{4}\d{6}[HMX][A-ZÑ]{5}[A-Z0-9]\d$/.test(c) && curpCheck(c)) return c;
  }
  return '';
}
// Clave de elector: 6 letras + AAMMDD + entidad(2) + sexo + 3 dígitos; debe traer la misma fecha de nacimiento
function findClave(text, birth6){
  if (!birth6) return '';
  const t = text.toUpperCase().replace(/[^A-Z0-9]/g,'');
  for (let i = 0; i + 18 <= t.length; i++){
    const w = t.substr(i,18);
    const c = toAlpha(w.slice(0,6)) + toNum(w.slice(6,14)) + w[14] + toNum(w.slice(15));
    if (/^[A-Z]{6}\d{8}[HM]\d{3}$/.test(c) && c.slice(6,12) === birth6) return c;
  }
  return '';
}

async function readId(front, back, pasaporte){
  const d = { tipo_documento: pasaporte ? 'Pasaporte' : 'INE', legible: false,
    nombre:'', apellido_paterno:'', apellido_materno:'', curp:'', clave_elector:'', numero_documento:'',
    fecha_nacimiento:'', sexo:'', nacionalidad:'', vigencia:'', observaciones:'' };
  const mrzCanvas   = await imgToCanvas(pasaporte ? front : back, 0.45).catch(() => null);
  const frontCanvas = pasaporte ? null : await imgToCanvas(front).catch(() => null);
  if (!mrzCanvas && !frontCanvas) return null;    // PDF o formato que el navegador no abre

  if (!window.Tesseract) await loadScript(TESSERACT_URL);
  const worker = await Tesseract.createWorker('eng');
  try {
    // 1) Zona MRZ
    if (mrzCanvas){
      await worker.setParameters({ tessedit_char_whitelist: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789<' });
      const mrz = parseMrz((await worker.recognize(mrzCanvas)).data.text);
      if (mrz){
        d.legible = true;
        d.fecha_nacimiento = yymmdd(mrz.birth, false);
        d.sexo = mrzSexo(mrz.sex);
        d.vigencia = pasaporte ? yymmdd(mrz.exp, true) : String(2000 + +mrz.exp.slice(0,2));
        d.nacionalidad = mrz.nat || '';
        if (mrz.doc) d.numero_documento = mrz.doc;
        if (mrz.names){ d.apellido_paterno = mrz.names.pat; d.apellido_materno = mrz.names.mat; d.nombre = mrz.names.nom; }
      }
    }
    // 2) Frente de la INE: CURP, clave de elector y vigencia impresa
    if (frontCanvas){
      await worker.setParameters({ tessedit_char_whitelist: '' });
      const text = (await worker.recognize(frontCanvas)).data.text;
      const curp = findCurp(text);
      if (curp){
        d.legible = true;
        d.curp = curp;
        // Si la MRZ no se leyó, la fecha y el sexo salen de la CURP (pos. 17: dígito = 1900s, letra = 2000s)
        if (!d.fecha_nacimiento) d.fecha_nacimiento = `${/\d/.test(curp[16]) ? 19 : 20}${curp.slice(4,6)}-${curp.slice(6,8)}-${curp.slice(8,10)}`;
        if (!d.sexo) d.sexo = curp[10];
      }
      const b6 = d.fecha_nacimiento ? d.fecha_nacimiento.slice(2).replace(/-/g,'') : '';
      d.clave_elector = findClave(text, b6);
      if (!d.vigencia){
        const v = text.toUpperCase().match(/VIGENCIA\D{0,6}(\d{4})(?:\D{1,4}(\d{4}))?/);
        if (v) d.vigencia = v[2] || v[1];
      }
    }
    return d;
  } finally {
    worker.terminate();
  }
}

async function uploadDoc(guestId, token, inputId, docType){
  const file = document.getElementById(inputId).files[0];
  if(!file) return true;
  const fd = new FormData();
  fd.append('docType', docType);
  fd.append('file', await shrinkImage(file));
  const res = await fetch(`${BASE_PATH}/api/documents.php?action=public-upload&guestId=${encodeURIComponent(guestId)}&token=${encodeURIComponent(token)}`,
    { method:'POST', body: fd });
  return res.ok;
}

async function submitForm(){
  if(!validateStep(2)) return;

  const btnSubmit = document.getElementById('btnSubmit');
  btnSubmit.innerHTML = '⏳ &nbsp;Enviando...';
  btnSubmit.disabled = true;

  const params     = new URLSearchParams(window.location.search);
  const tenantId   = params.get('tenant') || '';
  const propertyId = params.get('prop')   || '';

  const ine = isINE(), foreign = isForeign();
  const conAuto  = document.querySelector('input[name=tieneVehiculo]:checked')?.value === 'si';

  const payload = {
    tenantId, propertyId,
    reservationCode: val('reservationCode').toUpperCase(),
    // Identificación (titular)
    tipoId:       document.getElementById('tipoId').value,
    nombre:       val('nombre'),
    apellidoP:    val('apellidoP'),
    apellidoM:    val('apellidoM'),
    // CURP, clave de elector, vigencia y fecha de nacimiento se toman de la imagen
    nacionalidad: foreign ? val('nacionalidad') : 'Mexicana',
    // Contacto
    email:        val('email').toLowerCase(),
    telefono:     val('telefono'),
    ciudad:       val('ciudad'),
    // Estancia
    checkin:      val('checkin'),
    checkout:     val('checkout'),
    horaLlegada:  val('horaLlegada'),
    adultos:      document.getElementById('adultos').value,
    menores:      document.getElementById('menores').value,
    mascotas:     document.getElementById('mascotas').value,
    // Vehículo (solo si llega en auto)
    vehiculoPlacas: conAuto ? val('vehiculoPlacas').toUpperCase() : '',
    vehiculoMarca:  conAuto ? val('vehiculoMarca') : '',
    // Emergencia (opcional)
    emergNombre:  val('emergNombre'),
    emergTel:     val('emergTel'),
    // Acuerdos — la casilla de reglamento incluye la declaración de veracidad
    privacidad:   document.getElementById('privacidad').checked,
    veracidad:    document.getElementById('acuerdos').checked,
    marketing:    document.getElementById('marketing').checked,
    firma:        val('firma'),
  };

  let data;
  try {
    const res = await fetch(`${BASE_PATH}/api/guests.php?action=register`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Error al enviar');
  } catch(e) {
    btnSubmit.innerHTML = '✓ &nbsp;Enviar Registro';
    btnSubmit.disabled = false;
    alert('Error al enviar: ' + e.message + '\n\nRevisa tu conexión e intenta de nuevo.');
    return;
  }

  // El registro ya quedó guardado; ahora subimos la identificación
  btnSubmit.innerHTML = '⏳ &nbsp;Subiendo identificación...';
  let docsOk = false;
  try {
    const okFront = await uploadDoc(data.guestId, data.uploadToken, 'fileFront', 'id-front');
    const okBack  = await uploadDoc(data.guestId, data.uploadToken, 'fileBack',  'id-back');
    docsOk = okFront && okBack;
  } catch(e) { console.error('Error subiendo identificación:', e); }

  // Lectura automática de la identificación (gratuita, hecha en este navegador mientras
  // el huésped llenaba los otros pasos). Esperamos como máximo 10 s más; si no termina,
  // el registro sigue igual y el anfitrión revisa la foto a mano.
  if (docsOk && ocrPromise) {
    btnSubmit.innerHTML = '⏳ &nbsp;Verificando identificación...';
    const datos = await Promise.race([ocrPromise, new Promise(r => setTimeout(() => r(null), 10000))]);
    if (datos) {
      fetch(`${BASE_PATH}/api/ocr.php?action=client&guestId=${encodeURIComponent(data.guestId)}&token=${encodeURIComponent(data.uploadToken)}`,
        { method:'POST', keepalive:true, headers:{'Content-Type':'application/json'}, body: JSON.stringify({datos}) }).catch(()=>{});
    }
  }

  document.querySelectorAll('.card-section').forEach(s => s.classList.remove('active'));
  document.getElementById('cardFooter').style.display = 'none';
  document.getElementById('successScreen').classList.add('show');
  document.getElementById('progressFill').style.width = '100%';
  for(let i=0;i<totalSteps;i++){
    const d=document.getElementById('dot'+i); d.className='dot-circle done'; d.innerHTML='✓';
    document.getElementById('lbl'+i).className='dot-label done';
  }
  document.getElementById('folioNum').textContent = 'FOLIO: ' + (data.folio || '—');
  if(!docsOk){
    const w = document.createElement('p');
    w.style.cssText = 'color:var(--accent2);font-size:.85rem';
    w.textContent = '⚠️ Tu registro se guardó, pero no pudimos recibir la foto de tu identificación. Por favor envíala a tu anfitrión junto con tu folio.';
    document.getElementById('folioNum').after(w);
  }
  window.scrollTo({top:0,behavior:'smooth'});
}

/* ═══════════════════════════════
   COUNTERS
═══════════════════════════════ */
function counter(field,delta){
  const nv=Math.max(0,counts[field]+delta);
  if(field==='adultos'&&nv<1) return;
  const maxP=PROP?PROP.maxPersons:6;
  const total=(field==='adultos'?nv:counts.adultos)+(field==='menores'?nv:counts.menores);
  if(total>maxP){ alert(`Capacidad máxima: ${maxP} personas`); return; }
  counts[field]=nv;
  document.getElementById('val-'+field).textContent=nv;
  document.getElementById(field).value=nv;
  document.getElementById('val-total').textContent=counts.adultos+counts.menores;
}

/* ═══════════════════════════════
   FILE UPLOAD
═══════════════════════════════ */
function handleFile(inputId,previewId,uploadId,nameId){
  const file=document.getElementById(inputId).files[0]; if(!file) return;
  document.getElementById(nameId).textContent=file.name;
  document.getElementById(previewId).classList.add('show');
  document.getElementById(uploadId).classList.add('has-file');
  const e=document.getElementById('err-'+inputId); if(e) e.classList.remove('show');
}
function removeFile(inputId,previewId,uploadId){
  document.getElementById(inputId).value='';
  document.getElementById(previewId).classList.remove('show');
  document.getElementById(uploadId).classList.remove('has-file');
}

/* ═══════════════════════════════
   VEHICLE TOGGLE
═══════════════════════════════ */
function toggleVehiculo(show){ document.getElementById('vehiculoFields').style.display=show?'block':'none'; }

/* ── Live clear errors ── */
document.querySelectorAll('input,select,textarea').forEach(el=>{
  el.addEventListener('input',()=>{ if(el.value){ el.classList.remove('error'); const e=document.getElementById('err-'+el.id); if(e) e.classList.remove('show'); } });
});

updateProgress();
onTipoId();

/* ═══════════════════════════════════════════════
   PRE-LLENADO DESDE URL
   ?res=HM123 &nombre=Juan+García &email=x@x.com
   &checkin=2026-07-01 &checkout=2026-07-04
   &adultos=2 &menores=1
═══════════════════════════════════════════════ */
(function prefillFromUrl(){
  const p = new URLSearchParams(window.location.search);

  function fill(id, val){
    const el = document.getElementById(id);
    if(el && val) el.value = decodeURIComponent(val);
  }

  // Número de reservación
  const res = p.get('res') || p.get('reservationCode');
  if(res) fill('reservationCode', res.toUpperCase());

  // Nombre — intentar separar en nombre y apellido
  const nombre = p.get('nombre');
  if(nombre){
    const parts = decodeURIComponent(nombre).trim().split(' ');
    if(parts.length >= 2){
      fill('nombre',   parts.slice(0, parts.length-1).join(' '));
      fill('apellidoP', parts[parts.length-1]);
    } else {
      fill('nombre', nombre);
    }
  }

  // Email y teléfono
  fill('email',    p.get('email'));
  fill('telefono', p.get('tel') || p.get('telefono'));

  // Fechas de estancia
  fill('checkin',  p.get('checkin'));
  fill('checkout', p.get('checkout'));

  // Ocupantes
  const adultos = p.get('adultos');
  const menores = p.get('menores');
  if(adultos && parseInt(adultos) > 0){
    counts.adultos = parseInt(adultos);
    const el = document.getElementById('val-adultos');
    if(el) el.textContent = adultos;
    const inp = document.getElementById('adultos');
    if(inp) inp.value = adultos;
    document.getElementById('val-total').textContent =
      counts.adultos + counts.menores;
  }
  if(menores && parseInt(menores) > 0){
    counts.menores = parseInt(menores);
    const el = document.getElementById('val-menores');
    if(el) el.textContent = menores;
    const inp = document.getElementById('menores');
    if(inp) inp.value = menores;
    document.getElementById('val-total').textContent =
      counts.adultos + counts.menores;
  }

  // Mostrar banner informativo si hay datos pre-llenados
  if(res || nombre || p.get('checkin')){
    const banner = document.createElement('div');
    banner.style.cssText = `
      width:100%;max-width:760px;
      background:rgba(26,166,183,.08);
      border:1px solid rgba(26,166,183,.25);
      border-radius:10px;padding:.85rem 1.2rem;
      display:flex;align-items:center;gap:.8rem;
      margin-bottom:1rem;font-size:.85rem;
      color:rgba(242,232,213,.8);line-height:1.5;
    `;
    banner.innerHTML = `
      <span style="font-size:1.2rem;flex-shrink:0">🔗</span>
      <div>
        <strong style="color:var(--sand)">Registro vinculado a tu reservación</strong><br>
        <span style="font-size:.78rem;color:var(--muted)">
          Algunos campos fueron pre-llenados. Revisa y completa la información restante.
          ${res ? '<br>Reservación: <strong style="color:var(--accent)">'+res+'</strong>' : ''}
        </span>
      </div>
    `;
    const page = document.querySelector('.page');
    const header = document.querySelector('.form-header');
    if(page && header) page.insertBefore(banner, header);
  }
})();
</script>
</body>
</html>
