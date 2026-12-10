<?php
// =====================================================
// includes/lang.php — Arabic / English interface
//
// Arabic is the source language: every visible text is written in Arabic and
// wrapped in __('...'). In English mode the text is looked up in lang/en.php;
// a text with no translation (e.g. content typed by the coach) is shown as written.
// The visitor switches with ?lang=en or ?lang=ar; the choice is kept in a cookie.
// =====================================================

const SUPPORTED_LANGS = ['ar', 'en'];
const LANG_COOKIE = 'gym_lang';

function current_lang(): string
{
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }
    $requested = $_GET['lang'] ?? null;
    if (is_string($requested) && in_array($requested, SUPPORTED_LANGS, true)) {
        $lang = $requested;
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            setcookie(LANG_COOKIE, $lang, ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
        }
        return $lang;
    }
    $cookie = $_COOKIE[LANG_COOKIE] ?? 'ar';
    $lang = in_array($cookie, SUPPORTED_LANGS, true) ? $cookie : 'ar';
    return $lang;
}

/** Translate an Arabic text into the current language. */
function __(string $text): string
{
    static $dictionary = null;
    if (current_lang() === 'ar') {
        return $text;
    }
    $dictionary ??= require __DIR__ . '/../lang/en.php';
    return $dictionary[$text] ?? $text;
}

/** Translate a text that contains placeholders: __f('ينتهي خلال %d يوم', 3) */
function __f(string $text, ...$args): string
{
    return vsprintf(__($text), $args);
}

function is_rtl(): bool
{
    return current_lang() === 'ar';
}

/** <html> attributes for the current language. */
function html_lang_attrs(): string
{
    return 'lang="' . current_lang() . '" dir="' . (is_rtl() ? 'rtl' : 'ltr') . '"';
}

/** Link to the same page in the other language. */
function lang_switch_link(string $class = 'lang-switch'): string
{
    $other = current_lang() === 'ar' ? 'en' : 'ar';
    $query = $_GET;
    $query['lang'] = $other;
    $href = strtok($_SERVER['REQUEST_URI'] ?? '', '?') . '?' . http_build_query($query);
    $label = $other === 'en' ? 'English' : 'العربية';
    return '<a class="' . htmlspecialchars($class, ENT_QUOTES) . '" href="' . htmlspecialchars($href, ENT_QUOTES) . '" lang="' . $other . '" hreflang="' . $other . '">🌐 ' . $label . '</a>';
}

/** A translated text as a JavaScript string literal, safe inside <script>. */
function js_t(string $text): string
{
    return json_encode(__($text), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
