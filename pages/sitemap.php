<?php
/* All the pages in all their languages, for the search engines. */
header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
foreach (array_keys(PAGES) as $page) {
    $page = (string)$page;
    $links = '';
    foreach (page_langs($page) as $code) $links .= '<xhtml:link rel="alternate" hreflang="' . $code . '" href="' . SITE_URL . url($page, $code) . '"/>';
    $links .= '<xhtml:link rel="alternate" hreflang="x-default" href="' . SITE_URL . '/' . ($page === '' ? '' : $page . '/') . '"/>';
    foreach (page_langs($page) as $code) echo '<url><loc>' . SITE_URL . url($page, $code) . '</loc>' . $links . "</url>\n";
}
echo "</urlset>\n";
