<?php
/*
 * Rules for the name and logo, and the brand sheet. The text exists in Italian and English: $s('Italian', 'English').
 */
$s = fn(string $it, string $en): string => lang_it_en() === 'it' ? $it : $en;
$en = it_en_attributes();
$hd = fn(string $text): string => '<h2 class="hd h2" ' . fit($text) . '>' . $text . '</h2>';
$list = fn(array $items): string => '<ul class="pl"><li>' . implode('</li><li>', $items) . '</li></ul>';

$brand = 'images/brand/sav-pdf-viewer-';
$files = fn(string $path): string => '<a href="' . asset("$path.svg") . '" download>SVG</a> <a href="' . asset("$path.png") . '" download>PNG</a>';
$img = function (string $file, int $width, int $height, string $class = '', string $style = '', string $alt = 'Sav PDF Viewer'): string {
    return '<img src="' . asset("$file.svg") . "\" width=\"$width\" height=\"$height\" alt=\"$alt\"" . ($class ? " class=\"$class\"" : '') . ($style ? " style=\"$style\"" : '') . '>';
};
$tile = function (string $image, bool $dark, string $caption = '') {
    return '<figure class="tile"><div class="bx' . ($dark ? ' dk' : '') . "\">$image</div>" . ($caption ? "<figcaption>$caption</figcaption>" : '') . '</figure>';
};
$light = $s('Sfondi chiari', 'Light backgrounds');
$dark = $s('Sfondi scuri', 'Dark backgrounds');

$yes = '<svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24"><circle cx="12" cy="12" r="11" fill="#15803D"/><path d="M7 12.5l3.2 3.2L17 9" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$no = '<svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24"><circle cx="12" cy="12" r="11" fill="#1E1E1E" stroke="#fff" stroke-width="1.5"/><path d="M8 8l8 8M16 8l-8 8" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/></svg>';
$example = fn(string $mark, string $picture, string $caption, string $box = ''): string => "<li><div class=\"bx\"$box><div class=\"ex\">$picture</div></div><p>$mark<span>$caption</span></p></li>";
$lockup = fn(int $height, string $style = '', string $alt = ''): string => $img($brand . 'lockup', (int)round($height * 178 / 40), $height, '', $style, $alt);
$app = fn(int $size): string => $img('images/icon', $size, $size, '', '', '');
$sample = '<span style="color: #5A4744">' . $s('Testo di esempio accanto al logo.', 'Sample text next to the logo.') . '</span>';
$good = [
    [$lockup(44, '', 'Sav PDF Viewer'), $s('Su fondo chiaro, con il file per gli sfondi chiari', 'On a light background, with the file for light backgrounds')],
    [$img($brand . 'lockup-dark', 196, 44), $s('Su fondo scuro, con il file per gli sfondi scuri', 'On a dark background, with the file for dark backgrounds'), ' style="background: #18181B"'],
    ['<span class="ex v">' . $app(64) . 'Sav PDF Viewer</span>', $s('Solo icona, come icona di un’app', 'Icon only, as an app icon')],
    ['<span class="ex" style="gap: 24px; padding: 0 20px">' . $lockup(32) . $sample . '</span>', $s('Con lo spazio libero intorno, accanto ad altri contenuti', 'With free space around it, next to other content')],
    ['<span class="ex card">' . $app(40) . '<span><b>Sav PDF Viewer</b><br>savpdfviewer.com</span></span>', $s('In un link che porta al sito, per esempio in un articolo', 'In a link that leads to the site, for example in an article')],
    ['<span class="ex" style="gap: 18px; align-items: flex-start; font-size: 13px"><span class="ph"></span><span class="ex v" style="gap: 6px; font-size: 13px">' . $app(48) . 'Sav PDF Viewer</span><span class="ph"></span></span>', $s('In un elenco di app o di progetti, accanto agli altri', 'In a list of apps or projects, next to the others')],
];
$bad = [
    [$lockup(44, 'transform: scale(.66, 1.55)'), $s('Deformato', 'Stretched')],
    [$lockup(44, 'transform: rotate(-14deg)'), $s('Ruotato', 'Rotated')],
    [$lockup(44, 'filter: hue-rotate(210deg) saturate(1.2)'), $s('Con altri colori', 'Recoloured')],
    [$lockup(44, 'filter: drop-shadow(4px 5px 3px rgba(0, 0, 0, .55))'), $s('Con ombre o contorni', 'With shadows or outlines')],
    [$lockup(44), $s('Senza contrasto', 'Without contrast'), ' style="background: #3A3A3A"'],
    [$lockup(44), $s('Su uno sfondo confuso', 'On a busy background'), ' style="background: repeating-linear-gradient(45deg, #F0B429 0 12px, #2F6FDE 12px 24px, #fff 24px 34px)"'],
    ['<span class="ex" style="gap: 10px; font: italic 700 24px Georgia, serif">' . $app(40) . 'Sav PDF Viewer</span>', $s('Con il nome riscritto in un altro carattere', 'With the name retyped in another typeface')],
    ['<span class="ex" style="gap: 10px">' . $img($brand . 'name', 140, 24, '', '', '') . $app(40) . '</span>', $s('Con le parti spostate', 'With the parts moved around')],
    ['<span class="ex" style="gap: 8px; font-size: 26px; font-weight: 700">' . $lockup(36) . 'Pro</span>', $s('Come nome di un tuo prodotto, per esempio «Sav PDF Viewer Pro»', 'As the name of your own product, for example “Sav PDF Viewer Pro”')],
    ['<span class="ex v">' . $lockup(36) . '<span class="partner">' . $s('Partner ufficiale', 'Official partner') . '</span></span>', $s('Per far credere a una collaborazione o a un sostegno che non c’è', 'To suggest a partnership or support that does not exist')],
    ['<span class="ex v" style="gap: 0">' . $sample . $lockup(32) . $sample . '</span>', $s('Senza spazio intorno', 'Without space around it')],
];
$dot = lang_it_en() === 'it' ? ',' : '.';
$colours = [
    ['#B41E00', '#fff', $s('Icona', 'Icon'), "6{$dot}7:1", "2{$dot}6:1"],
    ['#FFBBBB', '#1E1E1E', $s('Icona', 'Icon'), "1{$dot}6:1", '11:1'],
    ['#1E1E1E', '#fff', $s('Nome, su fondi chiari', 'Name, on light backgrounds'), "16{$dot}7:1", "1{$dot}1:1"],
    ['#FFFFFF', '#1E1E1E', $s('Nome, su fondi scuri', 'Name, on dark backgrounds'), '1:1', "17{$dot}7:1"],
];

page_start(['page' => 'logos', 'title' => t('logos.title'), 'description' => t('meta.logos_desc'), 'scripts' => ['logos.js']]);
?>
<main class="pages" id="main">
<section class="sheet stack">
    <div class="split rules">
        <?= title('h1', 'h1b', 'logos.title') ?>

        <div<?= $en ?>>
            <p class="soft"><?= $s('Il nome e il logo di Sav PDF Viewer appartengono a Saverio Morelli. Il codice è libero secondo la GNU General Public License v3.0, ma la licenza del codice non dà diritti sul nome e sul logo: queste regole dicono come puoi usarli.', 'The name and logo of Sav PDF Viewer belong to Saverio Morelli. The code is free under the GNU General Public License v3.0, but the licence of the code gives no rights to the name and logo: these rules say how you can use them.') ?></p>
            <a class="btn" href="<?= asset('images/brand/sav-pdf-viewer-logos.zip') ?>" download><?= $s('Scarica tutti i loghi', 'Download all the logos') ?></a>
            <p class="soft small"><?= $s('ZIP, 98 KB: tutte le versioni in SVG e PNG, con colori, carattere e link a queste regole.', 'ZIP, 98 KB: every version as SVG and PNG, with the colours, the typeface and the link to these rules.') ?></p>
        </div>
    </div>
    <?php it_en_notice('logos') ?>

</section>

<section class="sheet half"<?= $en ?>>
    <div>
        <?= $hd($s('Puoi, senza chiedere', 'You can, without asking')) ?>

        <?= $list([
            $s('Usarli per parlare di Sav PDF Viewer: articoli, recensioni, guide, video, presentazioni, lezioni ed elenchi di app.', 'Use them to talk about Sav PDF Viewer: articles, reviews, guides, videos, presentations, lessons and lists of apps.'),
            $s('Usarli per portare a Sav PDF Viewer, a questo sito o alla sua pagina nei negozi di app.', 'Use them to lead people to Sav PDF Viewer, this site or its page in the app stores.'),
            $s('Usare il logo così com’è, scaricandolo da questa pagina.', 'Use the logo as it is, downloading it from this page.'),
        ]) ?>

    </div>
    <div>
        <?= $hd($s('Non puoi', 'You cannot')) ?>

        <?= $list([
            $s('Modificare il logo: colori, proporzioni, rotazione, ritagli, ombre o altri effetti, parti aggiunte o tolte.', 'Change the logo: colours, proportions, rotation, cropping, shadows or other effects, parts added or removed.'),
            $s('Usare il nome o il logo, o uno simile che possa confondere, per un tuo prodotto, app, servizio, account o dominio.', 'Use the name or the logo, or a confusingly similar one, for your own product, app, service, account or domain.'),
            $s('Far credere che Sav PDF Viewer o Saverio Morelli ti sostenga, ti approvi o collabori con te, se non è così.', 'Suggest that Sav PDF Viewer or Saverio Morelli supports, endorses or works with you, when that is not so.'),
            $s('Usarli su oggetti da vendere (magliette, adesivi, gadget) o nella pubblicità, senza un permesso scritto.', 'Use them on goods for sale (T-shirts, stickers, gadgets) or in advertising without written permission.'),
            $s('Usarli in contenuti illeciti, ingannevoli o offensivi.', 'Use them in unlawful, misleading or offensive content.'),
        ]) ?>

    </div>
    <div>
        <h3 class="h3"><?= $s('Se modifichi il codice', 'If you change the code') ?></h3>
        <p class="soft"><?= $s('Una versione modificata che pubblichi, anche nei negozi di app, deve avere un nome, un logo e un identificativo del pacchetto diversi e dire chiaramente che non è Sav PDF Viewer. Puoi scrivere che è basata su Sav PDF Viewer, con un collegamento.', 'A modified version you publish, app stores included, must have a different name, logo and package identifier and say clearly that it is not Sav PDF Viewer. You can write that it is based on Sav PDF Viewer, with a link.') ?></p>
    </div>
    <div>
        <h3 class="h3"><?= $s('Altri usi', 'Other uses') ?></h3>
        <p class="soft"><?= $s('Per tutto ciò che queste regole non prevedono, scrivi prima dalla <a href="https://www.saveriomorelli.com/contact-me/">pagina dei contatti</a>. Il permesso di usare il nome e il logo può essere revocato a chi non rispetta queste regole. I marchi dei negozi di app appartengono ai loro titolari.', 'For anything these rules do not cover, write first from the <a href="https://www.saveriomorelli.com/contact-me/">contact page</a>. Permission to use the name and logo can be withdrawn from anyone who does not follow these rules. The marks of app stores belong to their owners.') ?></p>
    </div>
</section>

<section class="sheet stack"<?= $en ?>>
    <div class="split">
        <?= $hd($s('Le versioni', 'The versions')) ?>

        <p class="soft"><?= $s('Ogni versione ha un file per gli sfondi chiari e uno per gli sfondi scuri. Usa sempre questi file: non riscrivere il nome a mano.', 'Each version has a file for light backgrounds and one for dark backgrounds. Always use these files: do not type the name yourself.') ?></p>
    </div>
    <div class="ver main">
        <div class="vt">
            <h3 class="h3"><?= $s('Icona e nome', 'Icon and name') ?></h3>
            <p class="soft"><?= $s('La versione principale: usala quando c’è spazio.', 'The main version: use it when there is room.') ?></p>
        </div>
        <div class="pr"><?= $tile($img($brand . 'lockup', 391, 88, 'wide'), false, "$light " . $files($brand . 'lockup')) . $tile($img($brand . 'lockup-dark', 391, 88, 'wide'), true, "$dark " . $files($brand . 'lockup-dark')) ?></div>
    </div>
    <div class="vers">
        <div class="ver">
            <div class="vt">
                <h3 class="h3"><?= $s('Solo icona', 'Icon only') ?></h3>
                <p class="soft"><?= $s('Per gli spazi piccoli o quadrati: icona di un’app, immagine di un profilo, favicon. Lo stesso file va bene su fondi chiari e scuri.', 'For small or square spaces: an app icon, a profile picture, a favicon. The same file works on light and dark backgrounds.') . ' ' . $files('images/icon') ?></p>
            </div>
            <div class="pr"><?= $tile($img('images/icon', 72, 72), false) . $tile($img('images/icon', 72, 72), true) ?></div>
        </div>
        <div class="ver">
            <div class="vt">
                <h3 class="h3"><?= $s('Solo nome', 'Name only') ?></h3>
                <p class="soft"><?= $s('Quando l’icona è già vicina o non c’è posto in altezza, per esempio in una riga di testo.', 'When the icon is already close by or there is no room in height, for example in a line of text.') ?></p>
            </div>
            <div class="pr"><?= $tile($img($brand . 'name', 175, 30, 'mid'), false, $s('Chiari', 'Light') . ' ' . $files($brand . 'name')) . $tile($img($brand . 'name-dark', 175, 30, 'mid'), true, $s('Scuri', 'Dark') . ' ' . $files($brand . 'name-dark')) ?></div>
        </div>
        <div class="ver">
            <div class="vt">
                <h3 class="h3"><?= $s('Icona a un colore', 'One-colour icon') ?></h3>
                <p class="soft"><?= $s('Per la stampa a un colore, i timbri e i fondi su cui i colori non si vedono.', 'For one-colour printing, stamps and backgrounds where the colours do not show.') ?></p>
            </div>
            <div class="pr"><?= $tile($img('images/icon-monocolor', 72, 72), false, $s('Nero', 'Black') . ' ' . $files('images/icon-monocolor')) . $tile($img('images/icon-monocolor-white', 72, 72), true, $s('Bianco', 'White') . ' ' . $files('images/icon-monocolor-white')) ?></div>
        </div>
    </div>
</section>

<section class="sheet stack"<?= $en ?>>
    <div class="split">
        <?= $hd($s('I colori', 'The colours')) ?>

        <p class="soft"><?= $s('Il contrasto è calcolato come nelle WCAG 2.2, contro il bianco e contro un grigio molto scuro (#18181B).', 'Contrast is worked out as in WCAG 2.2, against white and against a very dark grey (#18181B).') ?></p>
    </div>
    <ul class="cols">
<?php foreach ($colours as [$colour, $ink, $use, $on_white, $on_dark]): ?>
        <li style="background: <?= $colour ?>; color: <?= $ink ?>"><span class="hd num"><?= $colour ?></span><span><b><?= $use ?></b><br><?= $s("$on_white su bianco, $on_dark su scuro", "$on_white on white, $on_dark on dark") ?></span></li>
<?php endforeach ?>
    </ul>
</section>

<section class="sheet stack"<?= $en ?>>
    <div class="sp">
        <div>
            <?= $hd($s('Dimensioni e spazio', 'Size and space')) ?>

            <?= $list([
                $s('Icona: almeno 16 px sullo schermo e 5 mm in stampa.', 'Icon: at least 16 px on screen and 5 mm in print.'),
                $s('Icona e nome: icona alta almeno 20 px sullo schermo e 6 mm in stampa.', 'Icon and name: the icon at least 20 px tall on screen and 6 mm in print.'),
                $s('Solo nome: alto almeno 12 px sullo schermo e 4 mm in stampa.', 'Name only: at least 12 px tall on screen and 4 mm in print.'),
                $s('Spazio libero intorno: almeno un quarto dell’altezza dell’icona su ogni lato (per il solo nome, metà della sua altezza). Dentro questo spazio non vanno testi, bordi o altre immagini.', 'Free space around: at least a quarter of the icon’s height on every side (for the name alone, half its height). No text, borders or other images inside this space.'),
                $s('Per ingrandire o rimpicciolire, cambia larghezza e altezza insieme.', 'To scale it, change width and height together.'),
            ]) ?>

        </div>
        <figure>
            <div class="bx"><div><?= $img($brand . 'lockup', 391, 88) ?></div></div>
            <figcaption class="cap"><?= $s('Lo spazio libero: un quarto dell’altezza dell’icona.', 'The free space: a quarter of the icon’s height.') ?></figcaption>
        </figure>
    </div>
    <div class="tri" id="more">
        <details open>
            <summary><h3 class="h3"><?= $s('Il carattere', 'The typeface') ?></h3><?= icon('down', 18) ?></summary>
            <p><?= $s('<a href="' . url('typeface') . '">Sav Cipresso</a>, tutto in maiuscolo: è il carattere disegnato per Sav PDF Viewer, gratuito e libero, e puoi usarlo anche tu. Nel logo, però, lo spazio tra le lettere è regolato apposta: usa i file e non riscrivere il nome. Per i testi accanto al logo il sito usa Sofia Sans.', '<a href="' . url('typeface') . '">Sav Cipresso</a>, all in capitals: it is the typeface drawn for Sav PDF Viewer, free and open, and you can use it too. In the logo, though, the space between the letters is set on purpose: use the files and do not retype the name. For text next to the logo the site uses Sofia Sans.') ?></p>
        </details>
        <details open>
            <summary><h3 class="h3"><?= $s('Il contrasto', 'Contrast') ?></h3><?= icon('down', 18) ?></summary>
            <?= $list([
                $s('Tra il logo e lo sfondo serve un contrasto di almeno 3:1 (WCAG 2.2, criterio 1.4.11): usa il file per gli sfondi scuri sui fondi scuri e quello per gli sfondi chiari sui fondi chiari.', 'The logo needs a contrast of at least 3:1 with its background (WCAG 2.2, success criterion 1.4.11): use the file for dark backgrounds on dark backgrounds and the one for light backgrounds on light ones.'),
                $s('Su una foto o un motivo, metti il logo su una zona uniforme o su un riquadro pieno.', 'On a photo or a pattern, put the logo on an even area or on a solid panel.'),
                $s('Se nessun colore del logo ha abbastanza contrasto con lo sfondo, usa un’altra versione o cambia lo sfondo, non i colori del logo.', 'If no colour of the logo stands out enough from the background, use another version or change the background, not the colours of the logo.'),
            ]) ?>

        </details>
        <details open>
            <summary><h3 class="h3"><?= $s('Accessibilità', 'Accessibility') ?></h3><?= icon('down', 18) ?></summary>
            <?= $list([
                $s('Come testo alternativo usa il nome: <code>alt="Sav PDF Viewer"</code>. Se il logo porta alla pagina iniziale, di’ dove porta: <code>aria-label="Sav PDF Viewer, pagina iniziale"</code>.', 'As alternative text use the name: <code>alt="Sav PDF Viewer"</code>. If the logo leads to the home page, say where it goes: <code>aria-label="Sav PDF Viewer, home page"</code>.'),
                $s('Se il nome è già scritto accanto all’icona, l’icona è decorativa: <code>alt=""</code>, così chi usa un lettore di schermo non lo sente due volte.', 'If the name is already written next to the icon, the icon is decorative: <code>alt=""</code>, so people using a screen reader do not hear it twice.'),
                $s('In un SVG messo direttamente nella pagina usa <code>role="img"</code> e un <code>&lt;title&gt;</code> con il nome: i file SVG di questa pagina li hanno già.', 'In an SVG put straight into the page, use <code>role="img"</code> and a <code>&lt;title&gt;</code> with the name: the SVG files on this page already have them.'),
                $s('Un pulsante o un link fatto solo con il logo deve avere un nome leggibile, con un testo nascosto o un <code>aria-label</code>.', 'A button or link made only of the logo needs a name that can be read, with hidden text or an <code>aria-label</code>.'),
                $s('Non scrivere frasi o titoli dentro un’immagine del logo: il testo resta testo.', 'Do not write sentences or titles inside an image of the logo: text stays text.'),
                $s('Se animi il logo, fermalo per chi ha chiesto meno movimento (<code>prefers-reduced-motion</code>).', 'If you animate the logo, stop it for people who asked for less motion (<code>prefers-reduced-motion</code>).'),
            ]) ?>

        </details>
    </div>
</section>

<section class="sheet stack"<?= $en ?>>
    <?= $hd($s('Usi corretti', 'Correct uses')) ?>

    <ul class="exs"><?php foreach ($good as $g) echo $example($yes, ...$g) ?></ul>
    <?= $hd($s('Usi sbagliati', 'Wrong uses')) ?>

    <ul class="exs"><?php foreach ($bad as $b) echo $example($no, ...$b) ?></ul>
    <p class="soft"><?= $s('Ultimo aggiornamento: 1 gennaio 2027. Il logo è stato ridisegnato: se usi i file di prima, sostituiscili con questi.', 'Last update: 1 January 2027. The logo has been redrawn: if you use the earlier files, replace them with these.') ?></p>
</section>
</main>
<?php page_end();
