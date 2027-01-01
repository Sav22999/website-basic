<?php
page_start(['page' => 'donate', 'nav' => 'donate', 'title' => t('donate.title'), 'description' => t('meta.donate_desc')]);
$ways = ['review' => [URL_PLAY, 'install.play_btn'], 'translate' => [URL_CROWDIN, 'donate.crowdin_btn'], 'contribute' => [URL_GITHUB, 'donate.github_btn']];
?>
<main class="pages" id="main">
<section class="sheet split ask">
    <?= title('h1', 'h1', 'donate.title') ?>

    <div>
        <p class="lead"><?= t('donate.lead') ?></p>
        <p class="soft"><?= t('donate.desc') ?></p>
    </div>
</section>
<div class="give">
    <section class="sheet red">
        <div>
            <h2 class="hd num name" lang="en">LiberaPay</h2>
            <p class="note"><?= t('donate.liberapay_note') ?></p>
        </div>
        <p class="push"><span class="hd num"><?= format_percent(0) ?></span></p>
        <p class="big"><?= t('donate.liberapay_desc') ?></p>
        <p class="fees"><?= t('donate.fees', ['stripe' => format_percent(FEE_STRIPE), 'paypal' => format_percent(FEE_PAYPAL)]) ?> <a href="<?= URL_FEES ?>"><?= t('donate.source') ?></a></p>
        <a class="btn inv" href="<?= URL_LIBERAPAY ?>"><?= t('donate.liberapay_btn') ?></a>
    </section>
    <section class="sheet">
        <h2 class="hd num name" lang="en">PayPal</h2>
        <p class="soft lead push"><?= t('donate.paypal_desc') ?></p>
        <a class="btn out" href="<?= URL_PAYPAL ?>"><?= t('donate.paypal_btn') ?></a>
    </section>
</div>
<section class="sheet stack">
    <?= title('h2', 'h2', 'donate.other_ways_title') ?>

    <div class="rows">
<?php foreach ($ways as $way => [$link, $button]): ?>
        <div>
            <div><h3><?= t("donate.way_{$way}_title") ?></h3><p class="soft"><?= t("donate.way_{$way}_desc") ?></p></div>
            <a class="btn out" href="<?= $link ?>"><?= t($button) ?></a>
        </div>
<?php endforeach ?>
    </div>
</section>
</main>
<section class="others">
    <h2 class="h3"><?= t('donate.other_projects') ?></h2>
    <p class="hd" lang="en" dir="ltr">
        <a href="https://www.savoffice.eu/">SavOffice</a>
        <a href="https://www.savaccount.eu/">SavAccount</a>
        <a href="https://www.savcomponents.com/">SavComponents</a>
        <a href="https://emojiaddon.com">Emoji</a>
        <a href="https://notefox.eu">Notefox</a>
        <a href="https://addons.mozilla.org/firefox/addon/accented-letters/">Accented Letters</a>
        <a href="https://addons.mozilla.org/firefox/addon/limite/">Limite</a>
    </p>
</section>
<?php page_end();
