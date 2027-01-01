<?php
/* What every page shares: head, top bar with the menus, footer, icons and drawings. */

/** A file with its date in the address, so that browsers load it again when it changes. */
function asset(string $file): string
{
    return '/' . $file . '?v=' . @filemtime(__DIR__ . '/../' . $file);
}

/*
 * Large titles must fit on one screen width in every language, so each one carries the estimated width (in em) of its
 * longest word: the style sheet uses it to reduce the size when needed.
 */
function text_em(string $text): float
{
    $wide = in_array(lang(), ['ar', 'ja', 'ko', 'zh-CN'], true); // these use a wider typeface for titles
    $em = 0;
    foreach (preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) as $char) {
        if (preg_match('/[\x{1100}-\x{11FF}\x{2E80}-\x{9FFF}\x{AC00}-\x{D7AF}\x{FF00}-\x{FFEF}]/u', $char)) $em += 1;
        elseif (preg_match('/\p{Arabic}/u', $char)) $em += .5;
        elseif (preg_match('/\p{Cyrillic}/u', $char)) $em += preg_match('/[жмшщыюфЖМШЩЫЮФ]/u', $char) ? .49 : .35;
        elseif (preg_match('/[\s.,:;!?’\'ijl|()]/u', $char)) $em += $wide ? .28 : .16;
        elseif (preg_match('/[mwMW]/', $char)) $em += $wide ? .88 : .5;
        else $em += $wide ? .6 : .335;
    }
    return $em;
}

function fit(string $text, bool $whole_line = false): string
{
    $words = $whole_line ? [$text] : preg_split('/[\s-]+/u', $text);
    // Japanese and Chinese wrap between characters
    if (!$whole_line && in_array(lang(), ['ja', 'zh-CN'], true)) $words = ['四字四字'];
    return 'style="--em:' . round(max(array_map('text_em', $words)), 2) . '"';
}

/** A title: <h1 class="hd h1" ...>text</h1> */
function title(string $tag, string $class, string $key): string
{
    return "<$tag class=\"hd $class\" " . fit(text_of($key)) . '>' . t($key) . "</$tag>";
}

function icon(string $name, int $size = 22): string
{
    $draw = [
        'night' => '<circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon' => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/>',
        'down' => '<path d="M4 8l8 8 8-8"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21"/>',
        'mark' => '<path d="M6 3h12v18l-6-5-6 5z"/>',
        'minus' => '<path d="M5 12h14"/>',
        'plus' => '<path d="M5 12h14"/><path class="v" d="M12 5v14"/>',
        'alert' => '<circle cx="12" cy="12" r="9.5"/><path d="M12 7v6M12 16.6v.1"/>',
    ][$name];
    return "<svg aria-hidden=\"true\" width=\"$size\" height=\"$size\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2.4\" stroke-linecap=\"round\" stroke-linejoin=\"round\">$draw</svg>";
}

/** The languages in which the text of a page really exists. */
function page_langs(string $page): array
{
    return in_array($page, PAGES_IT_EN, true) ? ['en', 'it'] : array_keys(LANGS);
}

/**
 * $m: title, description, page (address without the language; null for the error pages), nav (menu entry to mark),
 *     scripts (files in js/), head (more HTML for the head), counter (sheet number in the top bar),
 *     image (name of a social image other than the one of the language, in images/opengraph/) and image_alt
 */
function page_start(array $m): void
{
    $page = $m['page'] ?? null;
    $lang = lang();
    $full_title = ($m['title'] ?? '') !== '' ? $m['title'] . ' | Sav PDF Viewer' : 'Sav PDF Viewer | ' . t('meta.home_title');
    $image = SITE_URL . asset('images/opengraph/' . ($m['image'] ?? $lang) . '.jpg'); // 1200x630; one per language, with the title of the home page
    $image_alt = $m['image_alt'] ?? 'Sav PDF Viewer: ' . implode(' ', array_map('t', ['home.h1_1', 'home.h1_2', 'home.h1_3']));
    // A page that shows the English text points to the English page
    $canonical = $page === null ? null : SITE_URL . url($page, in_array($lang, page_langs($page), true) ? $lang : 'en');
    $nav = $m['nav'] ?? '';
    ?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $full_title ?></title>
<?php if ($canonical): ?>
    <meta name="description" content="<?= $m['description'] ?>">
    <link rel="canonical" href="<?= $canonical ?>">
<?php foreach (page_langs($page) as $code): ?>
    <link rel="alternate" hreflang="<?= $code ?>" href="<?= SITE_URL . url($page, $code) ?>">
<?php endforeach ?>
    <link rel="alternate" hreflang="x-default" href="<?= SITE_URL . '/' . ($page === '' ? '' : $page . '/') ?>">
<?php else: ?>
    <meta name="robots" content="noindex">
<?php endif ?>
    <script>
        // Before the page shows: the theme, and the language chosen earlier when the server had to guess it (#auto)
        (function (root) {
            function saved(key) { try { return localStorage.getItem(key); } catch (e) { return null; } }
            root.classList.add('js');
            var theme = saved('theme');
            root.dataset.pick = theme === 'dark' || theme === 'light' ? theme : 'auto';
            root.dataset.theme = root.dataset.pick !== 'auto' ? theme : matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            if (location.hash === '#auto') {
                var lang = saved('lang'), langs = <?= json_encode(array_keys(LANGS)) ?>;
                if (lang && lang !== root.lang && langs.indexOf(lang) >= 0) location.replace(location.pathname.replace(/^\/[^\/]+/, '/' + lang) + location.search);
                else history.replaceState(null, '', location.pathname + location.search);
            }
        })(document.documentElement);
    </script>
    <link rel="icon" href="<?= asset('images/icon.svg') ?>" type="image/svg+xml">
    <link rel="alternate icon" href="<?= asset('images/icon.png') ?>">
    <link rel="preload" href="/fonts/SavCipresso-Regular.woff2?v=1.000" as="font" type="font/woff2" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Sofia+Sans:wght@400;500;600;700&amp;display=swap">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('images/brand/credit.css') ?>">
    <script src="<?= asset('js/site.js') ?>" defer></script>
<?php foreach ($m['scripts'] ?? [] as $script): ?>
    <script src="<?= asset("js/$script") ?>" defer></script>
<?php endforeach ?>
    <meta property="og:locale" content="<?= LANGS[$lang][1] ?>">
<?php if ($canonical) foreach (page_langs($page) as $code) if ($code !== $lang): ?>
    <meta property="og:locale:alternate" content="<?= LANGS[$code][1] ?>">
<?php endif ?>
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= $full_title ?>">
<?php if ($canonical): ?>
    <meta property="og:description" content="<?= $m['description'] ?>">
    <meta property="og:url" content="<?= $canonical ?>">
    <meta name="twitter:description" content="<?= $m['description'] ?>">
<?php endif ?>
    <meta property="og:site_name" content="Sav PDF Viewer">
    <meta property="og:image" content="<?= $image ?>">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?= $image_alt ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $full_title ?>">
    <meta name="twitter:image" content="<?= $image ?>">
    <meta name="twitter:image:alt" content="<?= $image_alt ?>">
    <meta name="twitter:site" content="@Sav22999">
    <meta name="twitter:creator" content="@Sav22999">
<?= $m['head'] ?? '' ?>
</head>
<body>
<a class="skip" href="#main"><?= t('nav.skip') ?></a>
<?php if (!empty($GLOBALS['_maintenance_bypass'])): ?>
<p class="bypass">Maintenance mode active</p>
<?php endif ?>
<div class="wrap">
<header class="top">
    <a class="logo" href="<?= url() ?>" aria-label="<?= t('nav.home') ?>">
        <img class="day" src="<?= asset('images/brand/sav-pdf-viewer-lockup.svg') ?>" width="178" height="40" alt="">
        <img class="night" src="<?= asset('images/brand/sav-pdf-viewer-lockup-dark.svg') ?>" width="178" height="40" alt="">
    </a>
    <nav class="nav" id="nav" aria-label="<?= t('nav.main') ?>">
<?php foreach (['install', 'help', 'news', 'donate'] as $entry): ?>
        <a href="<?= url($entry) ?>"<?= $nav === $entry ? ($page === $entry ? ' aria-current="page"' : ' aria-current="true"') : '' ?>><?= t("nav.$entry") ?></a>
<?php endforeach ?>
    </nav>
    <div class="tools">
<?php if (!empty($m['counter'])): ?>
        <span class="count" id="count" aria-hidden="true"></span>
<?php endif ?>
        <details class="drop theme" id="theme">
            <summary class="ico" aria-label="<?= t('nav.theme', ['name' => text_of('theme.auto')]) ?>" data-label="<?= t('nav.theme') ?>"><span class="auto"><?= icon('night') ?></span><span class="light"><?= icon('sun') ?></span><span class="dark"><?= icon('moon') ?></span><?= icon('down', 14) ?></summary>
            <div class="themes" role="group" aria-label="<?= t('nav.choose_theme') ?>">
<?php foreach (['auto' => 'night', 'light' => 'sun', 'dark' => 'moon'] as $theme => $drawing): ?>
                <button type="button" data-theme-pick="<?= $theme ?>" aria-pressed="false"><?= icon($drawing) ?><span><?= t("theme.$theme") ?></span></button>
<?php endforeach ?>
            </div>
        </details>
        <details class="drop" id="lang">
            <summary class="ico" aria-label="<?= t('nav.language', ['name' => LANGS[$lang][0]]) ?>"><?= strtoupper(substr($lang, 0, 2)) ?><?= icon('down', 14) ?></summary>
            <div class="langs" role="group" aria-label="<?= t('nav.choose_language') ?>">
<?php foreach (LANGS as $code => [$name]): ?>
                <a href="<?= url($page ?? '', $code) ?>" hreflang="<?= $code ?>" lang="<?= $code ?>"<?= $code === 'ar' ? ' dir="rtl"' : '' ?><?= $code === $lang ? ' aria-current="true"' : '' ?>><?= $name ?></a>
<?php endforeach ?>
            </div>
        </details>
        <button class="ico burger" id="burger" type="button" aria-expanded="false" aria-controls="nav" aria-label="<?= t('nav.menu') ?>"><?= icon('menu', 24) ?></button>
    </div>
</header>
<?php
}

function page_end(): void
{
    ?>
<footer class="foot">
    <a class="sm-credit" href="<?= URL_AUTHOR ?>"><?= t('footer.by') ?> Saverio Morelli</a>
    <nav aria-label="<?= t('footer.legal') ?>">
        <a href="<?= url('privacy') ?>"><?= t('footer.privacy_policy') ?></a>
        <a href="<?= url('terms') ?>"><?= t('footer.terms') ?></a>
        <a href="<?= url('logos') ?>"><?= t('footer.logos') ?></a>
        <a href="<?= url('typeface') ?>"><?= t('footer.typeface') ?></a>
        <a href="<?= URL_GITHUB ?>">GitHub</a>
    </nav>
</footer>
</div>
</body>
</html>
<?php
}

/** For the pages with text in Italian and English only, in the other languages. */
function it_en_notice(string $page): void
{
    if (in_array(lang(), page_langs($page), true)) return;
    echo '<p class="only">' . t('legal.it_en_only') . ' <a href="' . url($page, 'it') . '" hreflang="it" lang="it">Italiano</a> <a href="' . url($page, 'en') . '" hreflang="en" lang="en">English</a></p>';
}

/** lang and dir for the English text shown in the other languages. */
function it_en_attributes(): string
{
    return lang() === lang_it_en() ? '' : ' lang="en" dir="ltr"';
}
