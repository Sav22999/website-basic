<?php
/*
 * Every address that is not a file arrives here (see .htaccess):
 *   /it/help/   the page, in that language
 *   /help/      goes to the page in the language of the browser
 * To try the site on your computer: php -S localhost:8000 index.php
 */
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))
    && !preg_match('#/\.(?!well-known/)|^/(include|pages|vendor)/|\.php$#', $_SERVER['REQUEST_URI'])) {
    return false;
}

require __DIR__ . '/include/i18n.php';
require __DIR__ . '/include/app.php';
require __DIR__ . '/include/layout.php';

function redirect_to(string $address, int $status): void
{
    header('Location: ' . $address, true, $status);
    exit;
}

function show_error(int $status): void
{
    http_response_code($status);
    if ($status === 503) header('Retry-After: 3600');
    require __DIR__ . '/pages/error.php';
    exit;
}

$path = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$query = empty($_SERVER['QUERY_STRING']) || isset($_GET['error']) ? '' : '?' . $_SERVER['QUERY_STRING'];

// The language: from the address, otherwise from the browser
$parts = explode('/', $path, 2);
$address_lang = known_lang($parts[0]);
lang($address_lang ?? preferred_lang());

require __DIR__ . '/include/maintenance.php';

if ($path === 'sitemap.xml') {
    require __DIR__ . '/pages/sitemap.php';
    exit;
}

// Errors found by the web server (ErrorDocument in .htaccess)
if (in_array($_GET['error'] ?? '', ['401', '403', '404', '500', '503'], true)) show_error((int)$_GET['error']);

// Addresses of the old site
if (preg_match('#^(?:old(?:/(.*))?|(help)/why-no-.*)$#', $path, $m)) {
    $old = strtok($m[2] ?? $m[1] ?? '', '/') ?: '';
    if ($old === 'api') show_error(404);
    if ($old === 'redirect') $old = 'help'; // both led to an answer of the help page
    redirect_to('/' . (isset(PAGES[$old]) && $old !== '' ? $old . '/' : ''), 301);
}

$page = $address_lang ? trim($parts[1] ?? '', '/') : $path;
if (!isset(PAGES[$page])) show_error(404);

if (!$address_lang) {
    // #auto tells the page that nobody chose this language: a language chosen earlier from the menu wins (see layout.php)
    header('Vary: Accept-Language');
    header('Cache-Control: private, no-cache');
    redirect_to(url($page) . $query . '#auto', 302);
}

// Only one way to write each address: /pt-br/help -> /pt-BR/help/
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) !== url($page)) redirect_to(url($page) . $query, 301);

require __DIR__ . '/pages/' . PAGES[$page] . '.php';
