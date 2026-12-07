<?php
// i18n.php — Switch ES/EN de las páginas (index.php, backoffice.php).
// El idioma llega por ?lang=en|es y se recuerda en la cookie `lang` (compartida por las dos páginas).
// En inglés, la página se escribe en español como siempre y se traduce al salir con strtr()
// y el diccionario de esa página (index.en.php, backoffice.en.php).

function page_lang(string $dictFile): string {
    $lang = ($_GET['lang'] ?? $_COOKIE['lang'] ?? 'es') === 'en' ? 'en' : 'es';
    if (isset($_GET['lang'])) setcookie('lang', $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
    if ($lang === 'en') {
        $dict = require $dictFile;
        ob_start(fn($html) => strtr($html, $dict));
    }
    return $lang;
}

// El enlace ES / EN; el idioma actual va en negritas. Conserva el resto de la URL
// (registro.php?tenant=…&prop=…, r.php?c=…, acceso-salida.php?reservation=…).
function lang_switch(string $lang, string $class, string $style = ''): string {
    $to   = $lang === 'en' ? 'es' : 'en';
    $href = htmlspecialchars('?' . http_build_query(['lang' => $to] + $_GET), ENT_QUOTES, 'UTF-8');
    if ($style) $class .= '" style="' . $style;
    return $lang === 'en'
        ? '<a class="' . $class . '" href="' . $href . '" hreflang="es" lang="es" aria-label="Ver en español"><span class="muted">ES</span>&nbsp;/&nbsp;<b>EN</b></a>'
        : '<a class="' . $class . '" href="' . $href . '" hreflang="en" lang="en" aria-label="View in English"><b>ES</b>&nbsp;/&nbsp;<span class="muted">EN</span></a>';
}
