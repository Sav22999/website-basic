<?php
$latest = releases()[0]['version'];
$json_ld = [
    '@context' => 'https://schema.org',
    '@type' => 'SoftwareApplication',
    'name' => 'Sav PDF Viewer',
    'operatingSystem' => 'Android',
    'applicationCategory' => 'UtilitiesApplication',
    'description' => text_of('meta.home_desc'),
    'inLanguage' => lang(),
    'url' => SITE_URL . url(),
    'author' => ['@type' => 'Person', 'name' => 'Saverio Morelli', 'url' => URL_AUTHOR],
    'license' => 'https://opensource.org/licenses/GPL-3.0',
    'offers' => ['@type' => 'Offer', 'price' => number_format(APP_PRICE, 2, '.', ''), 'priceCurrency' => 'EUR', 'url' => URL_PLAY],
    'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => number_format(APP_RATING, 1, '.', ''), 'ratingCount' => (string)APP_REVIEWS],
    'installUrl' => URL_PLAY,
    'image' => SITE_URL . '/images/icon.png',
    'screenshot' => SITE_URL . '/images/screen-reading.png',
    'softwareVersion' => $latest,
    'permissions' => 'none',
];
page_start([
    'page' => '',
    'description' => t('meta.home_desc'),
    'scripts' => ['home.js'],
    'counter' => true,
    'head' => '    <script type="application/ld+json">' . json_encode($json_ld, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . "</script>\n",
]);

// Reviews on Google Play, as written by their authors
$reviews = [
    ['Best PDF viewer. Simple and quick with plenty of features when you need them. I had a small issue and the app developer was super responsive.', 'Ben G', 5, '2026-08'],
    ['I have used this app for years. This is the best PDF viewer in the Play Store.', 'John Keisers', 5, '2026-03'],
    ['Although it doesn’t offer as many options, found it opened pdfs quicker than my multi-format viewers and requires less disk space. Probably the best quick pdf viewer I’ve tried.', 'Klaatu58', 4, '2023-10'],
];
// The latest three releases that say something more than "updated translations"
$news = array_slice(array_filter(releases(), fn($r) => $r['changes'][0][0] !== 'other'), 0, 3);
$hero = [text_of('home.h1_1'), text_of('home.h1_2'), text_of('home.h1_3')];
?>
<main class="pages" id="main">

<section class="sheet hero" data-sheet="1">
    <h1 class="hd" style="--em:<?= round(max(array_map('text_em', $hero)), 2) ?>"><?= t('home.h1_1') ?><br><?= t('home.h1_2') ?><br><span class="sel"><?= t('home.h1_3') ?><i></i><i></i></span></h1>
    <p class="lead"><?= t('home.lead') ?></p>
    <div class="get">
        <a class="btn" href="<?= url('install') ?>"><?= t('home.install_btn') ?></a>
        <p><strong><?= t('home.price', ['price' => format_price(APP_PRICE)]) ?></strong><br><span class="soft"><?= t('home.rating', ['rating' => format_decimal(APP_RATING, 1), 'reviews' => APP_REVIEWS]) ?></span></p>
    </div>
    <div class="phone"><img src="<?= asset('images/home/phone-select.webp') ?>" width="720" height="1616" alt="<?= t('home.phone_alt') ?>"></div>
</section>

<section class="sheet try" data-sheet="2">
    <div>
        <?= title('h2', 'h2', 'home.feature_lightweight_title') ?>

        <p class="soft"><?= t('home.feature_lightweight_desc') ?></p>
        <p><strong><?= t('home.try') ?></strong></p>
    </div>
    <div class="reader" id="reader">
        <div class="bar">
            <div class="find">
                <label class="vh" for="find"><?= t('reader.search_label') ?></label>
                <?= icon('search', 18) ?>

                <input id="find" type="text" value="<?= t('reader.word') ?>" placeholder="<?= t('reader.search') ?>" autocomplete="off">
                <span id="hits" aria-live="polite" data-forms="<?= plural_json('reader.results') ?>"></span>
            </div>
            <div class="btns">
                <button class="ico" id="mark" type="button" aria-pressed="false" aria-label="<?= t('reader.bookmark') ?>"><?= icon('mark') ?></button>
                <button class="ico" id="zoom-out" type="button" aria-label="<?= t('reader.zoom_out') ?>"><?= icon('minus') ?></button>
                <span class="zoom" id="zoom">100%</span>
                <button class="ico" id="zoom-in" type="button" aria-label="<?= t('reader.zoom_in') ?>"><?= icon('plus') ?></button>
                <button class="ico" id="paper-night" type="button" aria-pressed="false" aria-label="<?= t('reader.night') ?>"><?= icon('night') ?></button>
            </div>
        </div>
        <div class="paper" id="paper">
            <svg id="ribbon" hidden aria-hidden="true" width="30" height="48" viewBox="0 0 30 48"><path d="M0 0h30v48L15 36 0 48z" fill="#C62828"/></svg>
            <div class="scroll" id="document" tabindex="0" role="region" aria-label="<?= t('reader.title') ?>">
                <p class="d1"><?= t('reader.title') ?></p>
<?php for ($i = 1; $i <= 4; $i++): ?>
                <p class="d2"><?= t("reader.s{$i}_title") ?></p>
                <p><?= t("reader.s$i") ?></p>
<?php endfor ?>
            </div>
        </div>
    </div>
</section>

<section class="sheet stack" data-sheet="3">
    <div class="split">
        <?= title('h2', 'h2', 'home.viewer_title') ?>

        <p class="soft"><?= t('home.viewer_desc') ?></p>
    </div>
    <div class="two">
<?php foreach (['search' => 'select', 'bookmarks' => 'bookmarks', 'recent' => 'recents', 'password' => 'password'] as $feature => $image): ?>
        <article class="shot">
            <img src="<?= asset("images/home/crop-$image.webp") ?>" width="1000" height="593" loading="lazy" alt="<?= t("home.feature_{$feature}_alt") ?>">
            <h3 class="h3"><?= t("home.feature_{$feature}_title") ?></h3>
            <p class="soft"><?= t("home.feature_{$feature}_desc") ?></p>
        </article>
<?php endforeach ?>
    </div>
</section>

<section class="sheet red know" data-sheet="4">
    <div>
        <?= title('h2', '', 'home.know_title') ?>

        <p class="big"><?= t('home.claim') ?></p>
        <p><?= t('home.privacy_desc') ?></p>
        <div class="btns">
            <a class="btn out" href="<?= URL_GITHUB ?>"><?= t('home.privacy_github') ?></a>
            <a class="btn out" href="<?= url('privacy') ?>"><?= t('home.privacy_policy') ?></a>
        </div>
    </div>
    <div class="card">
        <h3><?= t('home.card_title') ?></h3>
        <dl>
<?php foreach (['name', 'place', 'phone', 'files', 'use'] as $row): ?>
            <div><dt><?= t("home.card_$row") ?></dt><dd><?= t("home.card_{$row}_value") ?></dd></div>
<?php endforeach ?>
        </dl>
        <p><span><?= t('home.card_total') ?></span><span class="hd num">0</span></p>
    </div>
</section>

<section class="sheet stack" data-sheet="5">
    <?= title('h2', 'h2', 'home.reviews_title') ?>

    <figure class="quote">
        <blockquote lang="en" dir="ltr">This is how all apps should be. I love this app because <mark>the loading time of files is incredible</mark>, and the viewing experience is one of the best. The auto hide top bar is simply genius. Making it my default PDF viewer. RECOMMEND!</blockquote>
        <figcaption><strong>Bento Pereira</strong><?= comma() ?><bdi>Google Play</bdi><?= comma() ?><?= format_date('2026-08', '_months') ?></figcaption>
    </figure>
    <div class="three">
<?php foreach ($reviews as [$text, $author, $stars, $month]): ?>
        <figure>
            <blockquote lang="en" dir="ltr"><?= $text ?></blockquote>
            <figcaption><strong><?= $author ?></strong><?= comma() . tn('home.stars', $stars) . comma() ?><?= format_date($month, '_months') ?></figcaption>
        </figure>
<?php endforeach ?>
    </div>
</section>

<section class="sheet two solo" data-sheet="6">
    <div>
        <?= title('h2', 'h2', 'home.solo_title') ?>

        <p class="soft"><?= t('home.solo_desc') ?></p>
        <a class="btn" href="<?= url('donate') ?>"><?= t('donate.title') ?></a>
    </div>
    <div>
        <h3 class="h3" style="margin-bottom: 12px"><?= t('news.title') ?></h3>
        <ul class="latest">
<?php foreach ($news as $release): ?>
            <li><strong><?= $release['version'] ?></strong><span><?= news_line($release['changes'][0][1]) ?></span><span class="soft small"><?= format_date($release['date']) ?></span></li>
<?php endforeach ?>
        </ul>
        <a class="key" href="<?= url('news') ?>"><?= t('home.news_all') ?></a>
    </div>
</section>
</main>

<section class="end">
    <div>
        <?= title('h2', '', 'home.cta_title') ?>

        <a class="btn" href="<?= url('install') ?>"><?= t('home.install_btn') ?></a>
    </div>
    <div class="qr">
        <img src="/images/qr-google-play.svg" width="148" height="148" alt="<?= t('qr.alt') ?>">
        <p><?= t('qr.text') ?></p>
    </div>
</section>
<?php page_end();
