<?php
/* Privacy policy and terms of service. The texts are in pages/legal/<page>-it.html and <page>-en.html. */
function legal_page(string $page, string $description): void
{
    $text = file_get_contents(__DIR__ . "/../pages/legal/$page-" . lang_it_en() . '.html');
    $text = str_replace(['{privacy}', '{terms}', '{typeface}'], [url('privacy'), url('terms'), url('typeface')], $text);
    preg_match_all('#<section id="(p\d+)">\s*<h2 class="h3">(\d+)\. (.*?)</h2>#', $text, $sections, PREG_SET_ORDER);
    $index = '<ol' . it_en_attributes() . '>';
    foreach ($sections as [, $id, $number, $name]) $index .= "<li><a href=\"#$id\"><span>$number</span>$name</a></li>";
    $index .= '</ol>';
    page_start(['page' => $page, 'title' => t("$page.title"), 'description' => $description]);
    ?>
<main id="main">
<article class="sheet stack">
    <?= title('h1', 'h1b', "$page.title") ?>

    <?php it_en_notice($page) ?>

    <div class="doc">
        <nav class="idx d" aria-label="<?= t('legal.index') ?>"><?= $index ?></nav>
        <details class="idx m"><summary><?= t('legal.index') ?><?= icon('down', 18) ?></summary><?= $index ?></details>
        <div class="art"<?= it_en_attributes() ?>>
<?= $text ?>
        </div>
    </div>
</article>
</main>
<?php
    page_end();
}
