<?php
page_start(['page' => 'news', 'nav' => 'news', 'title' => t('news.title'), 'description' => t('meta.news_desc'), 'scripts' => ['news.js']]);
$latest = releases()[0];
$years = [];
foreach (releases() as $release) $years[substr($release['date'], 0, 4)][] = $release;
$types = ['new', 'improved', 'fixed', 'other'];
?>
<main class="pages" id="main">
<section class="sheet last">
    <?= title('h1', 'h1', 'news.title') ?>

    <div>
        <p><strong><?= t('news.latest', ['date' => html_entity_decode(format_date($latest['date']), ENT_QUOTES)]) ?></strong></p>
        <p class="hd num"><?= $latest['version'] ?></p>
        <p class="lead"><?= news_line($latest['changes'][0][1]) ?></p>
        <a class="btn" href="<?= url('install') ?>"><?= t('news.install_btn') ?></a>
    </div>
</section>

<section class="sheet stack">
    <div class="split">
        <?= title('h2', 'h2', 'news.all_title') ?>

        <div class="flts" id="filters" role="group" aria-label="<?= t('news.show') ?>">
            <button type="button" class="flt" data-type="" aria-pressed="true"><?= t('news.filter_all') ?></button>
<?php foreach ($types as $type): ?>
            <button type="button" class="flt" data-type="<?= $type ?>" aria-pressed="false"><?= t("news.type_$type") ?></button>
<?php endforeach ?>
        </div>
    </div>
    <div>
<?php $first = true; foreach ($years as $year => $list): ?>
        <section class="year<?= $first ? '' : ' shut' ?>">
            <div class="yh">
                <h3 class="hd num" id="y<?= $year ?>"><?= $year ?></h3>
                <button type="button" class="yb" aria-expanded="<?= $first ? 'true' : 'false' ?>" aria-describedby="y<?= $year ?>"><span><span class="if-shut" data-forms="<?= plural_json('news.show_versions') ?>"><?= tn('news.show_versions', count($list)) ?></span><span class="if-open" data-forms="<?= plural_json('news.hide_versions') ?>"><?= tn('news.hide_versions', count($list)) ?></span></span><?= icon('down', 18) ?></button>
            </div>
            <div class="rels">
<?php foreach ($list as $release): ?>
                <article class="rel">
                    <div>
                        <h4 class="hd num"><?= $release['version'] ?></h4>
                        <p><?php if ($release['also']): ?><?= t('news.and', ['versions' => $release['also']]) ?><br><?php endif ?><time datetime="<?= $release['date'] ?>"><?= format_date($release['date'], '_days') ?></time></p>
                    </div>
                    <ul>
<?php foreach ($release['changes'] as [$type, $text]): ?>
                        <li data-type="<?= $type ?>"><span class="tag <?= $type ?>"><?= t("news.type_$type") ?></span><span><?= news_line($text) ?></span></li>
<?php endforeach ?>
                    </ul>
                </article>
<?php endforeach ?>
            </div>
        </section>
<?php $first = false; endforeach ?>
    </div>
</section>
</main>
<?php page_end();
