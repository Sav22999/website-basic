<?php
page_start(['page' => 'install', 'nav' => 'install', 'title' => t('install.title'), 'description' => t('meta.install_desc')]);
?>
<main class="pages" id="main">
<section class="sheet stack">
    <div>
        <?= title('h1', 'h1', 'install.title') ?>

        <p class="lead" style="margin-top: 16px"><?= t('install.lead') ?></p>
    </div>
    <div class="stores">
        <div>
            <div class="rows">
                <article>
                    <div>
                        <h2>Google Play</h2>
                        <p class="soft"><?= t('install.play_desc', ['price' => format_price(APP_PRICE)]) ?></p>
                    </div>
                    <a class="btn" href="<?= URL_PLAY ?>"><?= t('install.play_btn') ?></a>
                </article>
                <article>
                    <div>
                        <h2>GitHub</h2>
                        <p class="soft"><?= t('install.github_desc') ?></p>
                    </div>
                    <a class="btn out" href="<?= URL_GITHUB ?>/releases"><?= t('install.github_btn') ?></a>
                </article>
            </div>
            <p class="soft small"><?= t('install.other_stores') ?></p>
        </div>
        <div class="qr">
            <img src="/images/qr-google-play.svg" width="272" height="272" alt="<?= t('qr.alt') ?>">
            <p><?= t('qr.text') ?></p>
        </div>
    </div>
</section>

<section class="sheet why">
<?php foreach (['privacy', 'viewer', 'independent'] as $reason): ?>
    <div>
        <h2 class="h3"><?= t("install.feature_{$reason}_title") ?></h2>
        <p class="soft"><?= t("install.feature_{$reason}_desc") ?></p>
    </div>
<?php endforeach ?>
</section>
</main>
<?php page_end();
