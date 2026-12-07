// i18n-static.js — Switch ES / EN para las páginas .html estáticas (guías para huéspedes).
// La página define antes window.I18N_EN = { 'texto en español': 'English text' }, con cada texto
// tal como se ve (espacios juntados). El idioma sale de ?lang= o de la cookie `lang`, la misma que
// usan las páginas PHP (i18n.php). Traduce textos, alt/title/placeholder/aria-label, el <title> y
// la descripción, y también lo que la página pinte después (MutationObserver).
(function () {
  var dict = window.I18N_EN || {};
  var q = new URLSearchParams(location.search).get('lang');
  if (q === 'en' || q === 'es') document.cookie = 'lang=' + q + ';path=/;max-age=31536000;samesite=lax';
  var lang = (q === 'en' || q === 'es') ? q : ((document.cookie.match(/(?:^|; )lang=(en|es)/) || [])[1] || 'es');

  // Traduce un texto si está en el diccionario; conserva los espacios de los lados
  function tr(s) {
    var k = s.replace(/\s+/g, ' ').trim();
    if (!k || !Object.prototype.hasOwnProperty.call(dict, k)) return s;
    return s.replace(/\S(?:[\s\S]*\S)?/, function () { return dict[k]; });
  }
  function walk(n) {
    if (n.nodeType === 3) { var v = tr(n.nodeValue); if (v !== n.nodeValue) n.nodeValue = v; return; }
    if (n.nodeType !== 1 || n.tagName === 'SCRIPT' || n.tagName === 'STYLE') return;
    ['alt', 'title', 'placeholder', 'aria-label'].forEach(function (a) {
      var v = n.getAttribute(a); if (v) { var t = tr(v); if (t !== v) n.setAttribute(a, t); }
    });
    for (var c = n.firstChild; c; c = c.nextSibling) walk(c);
  }

  if (lang === 'en') {
    document.documentElement.lang = 'en';
    document.title = tr(document.title);
    var meta = document.querySelector('meta[name="description"]');
    if (meta) meta.content = tr(meta.content);
    walk(document.body);
    new MutationObserver(function (list) {
      list.forEach(function (m) { m.addedNodes.forEach(walk); });
    }).observe(document.body, { childList: true, subtree: true });
  }

  // El switch: fijo arriba a la derecha, igual que en acceso.html / access.html
  var to = lang === 'en' ? 'es' : 'en';
  var url = new URL(location.href); url.searchParams.set('lang', to);
  var a = document.createElement('a');
  a.href = url.href; a.lang = to; a.hreflang = to;
  a.setAttribute('aria-label', to === 'en' ? 'View in English' : 'Ver en español');
  a.setAttribute('data-click', to === 'en' ? 'Cambiar a inglés' : 'Cambiar a español');   // etiqueta para track.js
  a.innerHTML = lang === 'en' ? '<span style="opacity:.6">ES</span> / <b>EN</b>' : '<b>ES</b> / <span style="opacity:.6">EN</span>';
  a.style.cssText = 'position:fixed;top:12px;right:12px;z-index:1000;background:#fff;color:#0E284A;padding:6px 12px;border-radius:99px;font:500 14px/1.2 system-ui,sans-serif;text-decoration:none;box-shadow:0 2px 10px rgba(0,0,0,.25)';
  document.body.appendChild(a);
})();
