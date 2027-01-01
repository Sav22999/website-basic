<?php
/*
 * Languages: every page has one address per language (/it/help/). The texts are in lang/<code>.json, the changelog in
 * lang/news/<code>.json; a missing text falls back to English.
 */
const SITE_URL = 'https://www.savpdfviewer.com';

const LANGS = [
    'en' => ['English', 'en_US'],
    'it' => ['Italiano', 'it_IT'],
    'ar' => ['العربية', 'ar_AR'],
    'cs' => ['Čeština', 'cs_CZ'],
    'de' => ['Deutsch', 'de_DE'],
    'es' => ['Español', 'es_ES'],
    'fr' => ['Français', 'fr_FR'],
    'ja' => ['日本語', 'ja_JP'],
    'ko' => ['한국어', 'ko_KR'],
    'pl' => ['Polski', 'pl_PL'],
    'pt-BR' => ['Português (Brasil)', 'pt_BR'],
    'pt-PT' => ['Português (Portugal)', 'pt_PT'],
    'ru' => ['Русский', 'ru_RU'],
    'zh-CN' => ['简体中文', 'zh_CN'],
];

/** Address of each page (without the language) => file in pages/. */
const PAGES = [
    '' => 'home',
    'install' => 'install',
    'help' => 'help',
    'email' => 'email',
    'news' => 'news',
    'donate' => 'donate',
    'privacy' => 'privacy',
    'terms' => 'terms',
    'logos' => 'logos',
    'typeface' => 'typeface',
];

/** Pages whose text exists in Italian and English only: the other languages show the English text with a notice. */
const PAGES_IT_EN = ['privacy', 'terms', 'logos', 'typeface'];

function lang(?string $set = null): string
{
    static $lang = 'en';
    return $set === null ? $lang : $lang = $set;
}

function is_rtl(): bool
{
    return lang() === 'ar';
}

/** Language of a text that exists in Italian and English only. */
function lang_it_en(): string
{
    return lang() === 'it' ? 'it' : 'en';
}

/** The code as written in LANGS, whatever the case: "pt-br" => "pt-BR"; null if the language is not there. */
function known_lang(string $code): ?string
{
    foreach (LANGS as $known => $_) {
        if (strcasecmp($known, $code) === 0) return $known;
    }
    return null;
}

/** The best language for the browser, from Accept-Language. */
function preferred_lang(): string
{
    $wanted = [];
    foreach (explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '') as $i => $part) {
        if (!preg_match('/^\s*([A-Za-z]{2,3}(?:-[A-Za-z0-9]+)*)\s*(?:;\s*q=([\d.]+))?\s*$/', $part, $m)) continue;
        $wanted[] = [(float)($m[2] ?? 1), -$i, $m[1]];
    }
    rsort($wanted);
    foreach ($wanted as [$q, , $code]) {
        if ($q <= 0) continue;
        $short = strtolower(strtok($code, '-'));
        $found = known_lang($code) ?? known_lang($short) ?? ['pt' => 'pt-PT', 'zh' => 'zh-CN'][$short] ?? null;
        if ($found) return $found;
    }
    return 'en';
}

function lang_file(string $file): array
{
    static $files = [];
    $path = __DIR__ . '/../lang/' . $file . '.json';
    return $files[$file] ??= (is_file($path) ? json_decode(file_get_contents($path), true) ?: [] : []);
}

function text_of(string $key)
{
    return lang_file(lang())[$key] ?? lang_file('en')[$key] ?? $key;
}

function fill(string $text, array $vars): string
{
    foreach ($vars as $name => $value) $text = str_replace('{' . $name . '}', (string)$value, $text);
    return $text;
}

function h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** A text of the page, safe both in HTML and in attributes. */
function t(string $key, array $vars = []): string
{
    return h(fill(text_of($key), $vars));
}

/** A text that contains HTML (links). The values of $vars must already be safe. */
function t_html(string $key, array $vars = []): string
{
    return fill(text_of($key), $vars);
}

/** A text with a number: "1 version", "3 versions". */
function tn(string $key, int $n): string
{
    $forms = text_of($key);
    return h(fill($forms[plural_form(lang(), $n)] ?? $forms['other'] ?? end($forms), ['n' => $n]));
}

/** Same categories as Intl.PluralRules, for whole numbers and the languages of the site. */
function plural_form(string $lang, int $n): string
{
    $d = $n % 10;
    $c = $n % 100;
    switch ($lang) {
        case 'ja':
        case 'ko':
        case 'zh-CN':
            return 'other';
        case 'fr':
        case 'pt-BR':
            return $n <= 1 ? 'one' : 'other';
        case 'cs':
            return $n === 1 ? 'one' : ($n >= 2 && $n <= 4 ? 'few' : 'other');
        case 'pl':
            return $n === 1 ? 'one' : ($d >= 2 && $d <= 4 && ($c < 12 || $c > 14) ? 'few' : 'many');
        case 'ru':
            return $d === 1 && $c !== 11 ? 'one' : ($d >= 2 && $d <= 4 && ($c < 12 || $c > 14) ? 'few' : 'many');
        case 'ar':
            return [0 => 'zero', 1 => 'one', 2 => 'two'][$n] ?? ($c >= 3 && $c <= 10 ? 'few' : ($c >= 11 ? 'many' : 'other'));
        default:
            return $n === 1 ? 'one' : 'other';
    }
}

/** The forms of a text with a number, for the scripts. */
function plural_json(string $key): string
{
    return h(json_encode(text_of($key), JSON_UNESCAPED_UNICODE));
}

/** $style: _dates ("23 November 2026"), _days ("23 November") or _months ("November 2026"). */
function format_date(string $iso, string $style = '_dates'): string
{
    [$y, $m, $d] = array_map('intval', explode('-', $iso . '-01'));
    return h(fill(text_of($style)[$m - 1], ['d' => $d, 'y' => $y]));
}

function format_decimal(float $n, int $digits): string
{
    return number_format($n, $digits, text_of('_decimal'), '');
}

function format_price(float $eur): string
{
    $price = fill(text_of('_price'), ['n' => format_decimal($eur, 2)]);
    return is_rtl() ? "\u{2068}$price\u{2069}" : $price; // keeps number and symbol together in a right-to-left sentence
}

function format_percent(float $n): string
{
    $percent = fill(text_of('_percent'), ['n' => format_decimal($n, $n == floor($n) ? 0 : 1)]);
    return is_rtl() ? "\u{2068}$percent\u{2069}" : $percent;
}

/** "Ben G, 5 stars, August 2026" with the comma of the language. */
function comma(): string
{
    return ['ar' => '، ', 'ja' => '、', 'zh-CN' => '，'][lang()] ?? ', ';
}

/** Address of a page: url('help') => /it/help/ */
function url(string $page = '', ?string $lang = null): string
{
    return '/' . ($lang ?? lang()) . '/' . ($page === '' ? '' : $page . '/');
}

/** A line of the changelog in the language of the page (English if nobody has translated it yet). */
function news_line(string $english): string
{
    return h(lang_file('news/' . lang())[$english] ?? $english);
}
