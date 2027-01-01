<?php
page_start(['page' => 'help', 'nav' => 'help', 'title' => t('help.title'), 'description' => t('meta.help_desc'), 'scripts' => ['help.js']]);
?>
<main class="pages" id="main">
<section class="sheet stack">
    <div class="split">
        <?= title('h1', 'h1', 'help.title') ?>

        <p class="lead"><?= t_html('help.lead') ?></p>
    </div>
    <div class="faq">
        <div class="bar">
            <div class="find">
                <label class="vh" for="find"><?= t('help.search_label') ?></label>
                <?= icon('search', 20) ?>

                <input id="find" type="text" placeholder="<?= t('help.search') ?>" autocomplete="off">
                <span id="hits" aria-live="polite" data-forms="<?= plural_json('help.results') ?>"></span>
            </div>
        </div>
        <div class="list">
<?php for ($i = 1; $i <= 12; $i++): ?>
            <details class="qa"<?= $i === 1 ? ' open' : '' ?>>
                <summary><h2><?= t("help.faq{$i}_q") ?></h2><?= icon('down') ?></summary>
                <p><?= t("help.faq{$i}_a") ?></p>
            </details>
<?php endfor ?>
            <p class="none" id="none" hidden data-text="<?= t('help.none') ?>"></p>
        </div>
    </div>
</section>

<section class="sheet stack" id="contact">
    <div class="split">
        <?= title('h2', 'h2', 'help.contact_title') ?>

        <p class="soft"><?= t('help.contact_desc') ?></p>
    </div>
    <div class="rows">
        <div>
            <div><h3>Telegram</h3><p class="soft"><?= t('help.telegram_desc') ?></p></div>
            <a class="btn" href="<?= URL_TELEGRAM ?>"><?= t('help.telegram_btn') ?></a>
        </div>
        <div>
            <div><h3>Email</h3><p class="soft"><?= t('help.email_desc') ?></p></div>
            <a class="btn" href="<?= url('email') ?>"><?= t('help.email_btn') ?></a>
        </div>
        <div>
            <div><h3>GitHub</h3><p class="soft"><?= t('help.github_desc') ?></p></div>
            <a class="btn out" href="<?= URL_GITHUB ?>/issues"><?= t('help.github_btn') ?></a>
        </div>
    </div>
</section>
</main>
<?php page_end();
