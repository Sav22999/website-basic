<?php
/*
 * Sav Cipresso, the free typeface of the titles and of the logo. The text exists in Italian and English: $s('Italian', 'English').
 * .cip shows a text in Sav Cipresso whatever the language of the page.
 */
$s = fn(string $it, string $en): string => lang_it_en() === 'it' ? $it : $en;
$en = it_en_attributes();
$hd = fn(string $text): string => '<h2 class="hd h2" ' . fit($text) . '>' . $text . '</h2>';
$list = fn(array $items): string => '<ul class="pl"><li>' . implode('</li><li>', $items) . '</li></ul>';
$zip = '/fonts/sav-cipresso.zip';
$size = round(filesize(__DIR__ . '/..' . $zip) / 1000);

// The title of the home page in the languages that Sav Cipresso can write
$lines = [];
foreach (array_keys(LANGS) as $code) {
    if (!in_array($code, ['ar', 'ja', 'ko', 'zh-CN'], true)) $lines[$code] = lang_file($code)['home.h1_1'];
}

$sets = [
    [$s('Maiuscole', 'Capitals'), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'],
    [$s('Minuscole', 'Lowercase'), 'abcdefghijklmnopqrstuvwxyz'],
    [$s('Cifre', 'Figures'), '0123456789'],
    [$s('Segni', 'Signs'), '.,:;…!?¡¿·•&@#%*§©®™°€$£¥+−×÷=()[]{}/|–—«»“”‘’'],
    [$s('Lettere accentate e speciali', 'Accented and special letters'), 'ÀÁÂÃÄÅÆÇČĎÈÉÊËĚĞÍÎÏİŁÑŇÓÔÕÖØŒŘŚŠŞŤÙÚÛÜŮŰÝŸŹŻŽÐÞẞ àáâãäåæçčďèéêëěğíîïıłñňóôõöøœřśšşťùúûüůűýÿźżžðþß'],
    [$s('Cirillico', 'Cyrillic'), 'АБВГҐДЕЁЄЖЗИІЇЙКЛМНОПРСТУЎФХЦЧШЩЪЫЬЭЮЯ абвгґдеёєжзиіїйклмнопрстуўфхцчшщъыьэюя'],
];
$css = "@font-face {\n    font-family: 'Sav Cipresso';\n    src: url('SavCipresso-Regular.woff2') format('woff2');\n}\n\nh1 {\n    font-family: 'Sav Cipresso', sans-serif;\n    font-weight: 400;\n}";

page_start([
    'page' => 'typeface',
    'title' => 'Sav Cipresso',
    'description' => t('meta.typeface_desc'),
    'scripts' => ['typeface.js'],
    'image' => 'typeface-' . lang_it_en(),
    'image_alt' => $s('Sav Cipresso: gratuito e open source, per tutti.', 'Sav Cipresso: free and open source, for everyone.'),
]);
?>
<main class="pages" id="main">
<section class="sheet stack">
    <div class="split rules">
        <h1 class="hd cip big-name" lang="it">Sav<br>Cipresso</h1>
        <div<?= $en ?>>
            <p class="lead"><?= $s('Il carattere dei titoli e del logo di Sav PDF Viewer: alto e stretto, come un cipresso. È gratuito e libero, per tutti e per qualsiasi lavoro.', 'The typeface of the titles and logo of Sav PDF Viewer: tall and narrow, like a cypress. It is free of charge and open, for everyone and for any work.') ?></p>
            <a class="btn" href="<?= $zip ?>" download><?= $s('Scarica Sav Cipresso', 'Download Sav Cipresso') ?></a>
            <p class="soft small"><?= $s("ZIP, $size KB: OTF e TTF per il computer, WOFF2 per i siti, la licenza e i sorgenti. Versione 1.000.", "ZIP, $size KB: OTF and TTF for the computer, WOFF2 for websites, the licence and the sources. Version 1.000.") ?></p>
        </div>
    </div>
    <?php it_en_notice('typeface') ?>

</section>

<section class="sheet stack write"<?= $en ?>>
    <div class="split">
        <?= $hd($s('Provalo', 'Try it')) ?>

        <label class="sizer" hidden><?= $s('Grandezza', 'Size') ?> <input type="range" id="size" min="24" max="240" value="120" autocomplete="off"><output for="size" id="size-out">120 px</output></label>
    </div>
    <label class="vh" for="try"><?= $s('Il testo da provare', 'The text to try') ?></label>
    <textarea class="cip" id="try" rows="2" maxlength="200" spellcheck="false" autocomplete="off"><?= $s('Scrivi qui qualcosa', 'Write something here') ?></textarea>
</section>

<section class="red sheet stack"<?= $en ?>>
    <?= $hd($s('Com’è fatto', 'How it is made')) ?>

    <ul class="feats">
        <li><span class="cip" aria-hidden="true">CSG</span><h3 class="h3"><?= $s('Punte tagliate', 'Slanted ends') ?></h3><p><?= $s('Dove una curva si interrompe, il taglio è obliquo, come fatto con una lama.', 'Where a curve stops, the cut is slanted, as if made with a blade.') ?></p></li>
        <li><span class="cip" aria-hidden="true">BRP</span><h3 class="h3"><?= $s('Vita alta', 'A high waist') ?></h3><p><?= $s('Le lettere si stringono sopra la metà: così restano slanciate.', 'The letters narrow above the middle, so they stay slender.') ?></p></li>
        <li><span class="cip" aria-hidden="true">2.5.5</span><h3 class="h3"><?= $s('Cifre in colonna', 'Figures that line up') ?></h3><p><?= $s('Le cifre hanno tutte la stessa larghezza: date e versioni restano allineate.', 'All the figures have the same width: dates and versions stay aligned.') ?></p></li>
    </ul>
</section>

<section class="sheet stack"<?= $en ?>>
    <div class="split">
        <?= $hd($s('I caratteri', 'The characters')) ?>

        <p class="soft"><?= $s('408 in tutto: quasi tutte le lingue europee scritte con l’alfabeto latino, più il russo, l’ucraino e il bielorusso.', '408 in all: almost all the European languages written in the Latin alphabet, plus Russian, Ukrainian and Belarusian.') ?></p>
    </div>
    <dl class="sets">
<?php foreach ($sets as [$name, $chars]): ?>
        <div><dt><?= $name ?></dt><dd class="cip" lang="mul"><?php foreach (preg_split('//u', $chars, -1, PREG_SPLIT_NO_EMPTY) as $char) echo $char === ' ' ? '<br>' : '<span>' . htmlspecialchars($char) . '</span>' ?></dd></div>
<?php endforeach ?>
    </dl>
</section>

<section class="sheet stack"<?= $en ?>>
    <?= $hd($s('In più lingue', 'In many languages')) ?>

    <ul class="says"><?php foreach ($lines as $code => $line) echo "<li><span lang=\"$code\">" . LANGS[$code][0] . "</span><span class=\"cip\" lang=\"$code\">$line</span></li>" ?></ul>
</section>

<section class="sheet stack"<?= $en ?>>
    <?= $hd($s('Usarlo', 'Using it')) ?>

    <div class="half">
        <div>
            <h3 class="h3"><?= $s('Puoi, senza chiedere', 'You can, without asking') ?></h3>
            <?= $list([
                $s('Usarlo in lavori personali e commerciali: siti, app, stampe, video, loghi.', 'Use it in personal and commercial work: websites, apps, prints, videos, logos.'),
                $s('Metterlo dentro un sito, un’app o un documento.', 'Put it inside a website, an app or a document.'),
                $s('Modificarlo e distribuire la tua versione, con la stessa licenza.', 'Change it and share your version, under the same licence.'),
            ]) ?>

        </div>
        <div>
            <h3 class="h3"><?= $s('Non puoi', 'You cannot') ?></h3>
            <?= $list([
                $s('Vendere il carattere da solo. Dentro un prodotto più grande, invece, sì.', 'Sell the typeface by itself. Inside a larger product, you can.'),
                $s('Distribuirlo senza la sua licenza, o con un’altra licenza.', 'Share it without its licence, or under another licence.'),
                $s('Far credere che Saverio Morelli approvi la tua versione.', 'Suggest that Saverio Morelli endorses your version.'),
            ]) ?>

        </div>
        <div>
            <h3 class="h3"><?= $s('In un sito', 'On a website') ?></h3>
            <pre class="code" tabindex="0" role="region" aria-label="CSS" dir="ltr"><code><?= htmlspecialchars($css) ?></code></pre>
        </div>
        <div class="stack2">
            <div>
                <h3 class="h3"><?= $s('Dove sta bene', 'Where it works best') ?></h3>
                <p class="soft"><?= $s('Nei titoli, nelle insegne e nei numeri grandi, da 24 px in su. Ha un solo peso e non è pensato per i testi lunghi: lì questo sito usa Sofia Sans.', 'In titles, signs and large numbers, from 24 px up. It has a single weight and is not meant for long texts: there this site uses Sofia Sans.') ?></p>
            </div>
            <div>
                <h3 class="h3"><?= $s('La licenza', 'The licence') ?></h3>
                <p class="soft"><?= $s('Sav Cipresso è di Saverio Morelli ed è distribuito con la <a href="/fonts/OFL.txt">SIL Open Font License 1.1</a>, il cui testo è quello che vale. La licenza riguarda il carattere, non il nome e il logo di Sav PDF Viewer: per quelli ci sono le <a href="' . url('logos') . '">regole dei loghi</a>.', 'Sav Cipresso is by Saverio Morelli and is released under the <a href="/fonts/OFL.txt">SIL Open Font License 1.1</a>, whose text is the one that counts. The licence covers the typeface, not the name and logo of Sav PDF Viewer: for those, see the <a href="' . url('logos') . '">logo rules</a>.') ?></p>
            </div>
        </div>
    </div>
</section>
</main>
<?php page_end();
