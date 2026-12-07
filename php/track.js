// track.js — Estadísticas de visita para las páginas .html estáticas (guías para huéspedes).
// Se carga así:  <script src="track.js?v=2" data-page="homy-boca-guia-barrio" defer></script>
// (sube el ?v= de la página cada vez que cambies este archivo: el navegador lo guarda en caché)
// La página marca sus zonas con data-track="Etiqueta en español". Cada segundo que la página está
// a la vista y con actividad reciente, se suma 1 s al total y 1 s a la zona que queda al centro de
// la pantalla. Los acumulados se mandan a api/track.php, que guarda una fila por visita (`view`) y
// se queda con el valor más alto, así que reenviar no duplica nada.
// También cuenta los clics en enlaces y botones: la etiqueta es su data-click (en español, para que
// no cambie con el idioma) o, si no tiene, su texto.
// No rastrea navegadores automatizados ni URLs con ?notrack=1.
(function () {
  var script = document.currentScript;
  if (!script) return;
  var page = script.getAttribute('data-page');
  if (!page || navigator.webdriver) return;
  if (/[?&]notrack=1(?:&|$)/.test(location.search)) return;

  // api/track.php vive junto a este archivo, sin importar desde qué carpeta se sirva la página
  var endpoint;
  try { endpoint = new URL('api/track.php', script.src).href; } catch (e) { return; }

  var IDLE_MS = 60000;   // sin interacción en este tiempo, la pestaña se toma por abandonada
  var SEND_EVERY = 15;   // segundos entre envíos periódicos

  function uuid() {
    try { if (window.crypto && crypto.randomUUID) return crypto.randomUUID(); } catch (e) {}
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
      var r = Math.random() * 16 | 0;
      return (c === 'x' ? r : (r & 3 | 8)).toString(16);
    });
  }

  // view: uno por carga de página. visitor: se recuerda en este navegador para contar personas distintas.
  var view = uuid();
  var visitor = '';
  try {
    visitor = localStorage.getItem('homi_vid') || '';
    if (!visitor) { visitor = uuid(); localStorage.setItem('homi_vid', visitor); }
  } catch (e) { visitor = visitor || uuid(); }

  var seconds = 0, sections = {}, clicks = {}, maxScroll = 0;
  var lastActivity = Date.now();
  var dirty = true;      // hay algo sin mandar (el primer envío cuenta la visita)
  var sinceSend = 0;
  var clickTimer = 0;

  function lang() {
    var l = document.documentElement.lang || (document.cookie.match(/(?:^|; )lang=(en|es)/) || [])[1] || 'es';
    return String(l).slice(0, 2).toLowerCase();
  }

  // Zona que contiene el centro vertical de la pantalla; si ninguna, la más cercana a él.
  // Se consulta en cada tick porque la lista de lugares se vuelve a pintar al filtrar.
  function currentZone() {
    var els = document.querySelectorAll('[data-track]');
    var mid = (window.innerHeight || document.documentElement.clientHeight) / 2;
    var best = null, bestDist = Infinity;
    for (var i = 0; i < els.length; i++) {
      var r = els[i].getBoundingClientRect();
      if (!r.width && !r.height) continue;   // oculto (display:none)
      var d = mid < r.top ? r.top - mid : (mid > r.bottom ? mid - r.bottom : 0);
      if (d < bestDist) { bestDist = d; best = els[i]; if (d === 0) break; }
    }
    return best ? best.getAttribute('data-track') : null;
  }

  function measureScroll() {
    var doc = document.documentElement;
    var vh = window.innerHeight || doc.clientHeight;
    var full = Math.max(doc.scrollHeight, document.body ? document.body.scrollHeight : 0);
    var top = window.pageYOffset || doc.scrollTop || 0;
    var pct = full <= vh ? 100 : Math.round((top + vh) / full * 100);
    if (pct > 100) pct = 100;
    if (pct > maxScroll) { maxScroll = pct; dirty = true; }
  }

  function send() {
    if (!dirty) return;
    dirty = false; sinceSend = 0;
    var json = JSON.stringify({
      page: page, view: view, visitor: visitor,
      seconds: seconds, sections: sections, clicks: clicks, scroll: maxScroll,
      lang: lang(), ref: document.referrer || '', w: window.innerWidth || 0
    });
    try {
      if (navigator.sendBeacon && navigator.sendBeacon(endpoint, new Blob([json], { type: 'application/json' }))) return;
    } catch (e) {}
    try {
      fetch(endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: json, keepalive: true })
        .catch(function () {});
    } catch (e) {}
  }

  function tick() {
    if (document.visibilityState !== 'visible') return;
    if (Date.now() - lastActivity > IDLE_MS) return;
    seconds++;
    var z = currentZone();
    if (z) sections[z] = (sections[z] || 0) + 1;
    dirty = true;
    if (++sinceSend >= SEND_EVERY) send();
  }

  function active() { lastActivity = Date.now(); }
  ['scroll', 'click', 'keydown', 'mousemove', 'touchstart', 'touchmove'].forEach(function (ev) {
    window.addEventListener(ev, active, { passive: true });
  });
  window.addEventListener('scroll', measureScroll, { passive: true });

  // Clics: en captura, para contarlos aunque la página vuelva a pintar el elemento. Se manda
  // casi enseguida (si el enlace saca al visitante de la página, lo manda antes el pagehide).
  document.addEventListener('click', function (e) {
    var el = e.target && e.target.closest ? e.target.closest('[data-click],a,button') : null;
    if (!el) return;
    var label = el.getAttribute('data-click') || (el.textContent || '').replace(/\s+/g, ' ').trim();
    label = label.slice(0, 60);
    if (!label) return;
    clicks[label] = (clicks[label] || 0) + 1;
    dirty = true;
    clearTimeout(clickTimer);
    clickTimer = setTimeout(send, 400);
  }, true);

  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') send(); else active();
  });
  window.addEventListener('pagehide', send);

  measureScroll();
  send();                      // cuenta la visita aunque se vayan enseguida
  setInterval(tick, 1000);
})();
