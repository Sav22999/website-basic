<!DOCTYPE html>
<html lang="it">
<head>
    <?php
    $title = "Uso del nome e del logo";
    $description = "Come usare il nome e il logo di Sav PDF Viewer: cosa puoi fare senza chiedere, cosa no, e i file da scaricare.";
    $canonical_path = "/logos/";
    include_once($_SERVER['DOCUMENT_ROOT'] . "/include/header.php");
    ?>
</head>
<body>
<?php
$selected_menu = "logos";
include_once($_SERVER['DOCUMENT_ROOT'] . "/include/menu.php");
?>

<main class="page-content">
    <div class="horizontal-center">
        <h1 class="title-section" data-i18n="logos.title">Uso del nome e del logo</h1>
    </div>
    <br class="big-space">
    <div class="horizontal-center width-80-perc">

        <div class="legal-lang-tabs">
            <button type="button" class="legal-lang-tab active" onclick="switchLegalLang('it', this)">Italiano</button>
            <button type="button" class="legal-lang-tab" onclick="switchLegalLang('en', this)">English</button>
        </div>

        <div class="legal-lang-content active" id="legal-it" lang="it">
            <p class="justify">Il nome e il logo di Sav PDF Viewer appartengono a Saverio Morelli. Il codice è libero secondo la GNU General Public License v3.0, ma la licenza del codice non dà diritti sul nome e sul logo: queste regole dicono come puoi usarli.</p>
            <h2 class="logos-h">Puoi, senza chiedere</h2>
            <ul class="logos-list"><li>Usarli per parlare di Sav PDF Viewer: articoli, recensioni, guide, video, presentazioni, lezioni ed elenchi di app.</li><li>Usarli per portare a Sav PDF Viewer, a questo sito o alla sua pagina nei negozi di app.</li><li>Usare il logo così com’è, scaricandolo da questa pagina.</li></ul>
            <h2 class="logos-h">Non puoi</h2>
            <ul class="logos-list"><li>Modificare il logo: colori, proporzioni, rotazione, ritagli, ombre o altri effetti, parti aggiunte o tolte.</li><li>Usare il nome o il logo, o uno simile che possa confondere, per un tuo prodotto, app, servizio, account o dominio.</li><li>Far credere che Sav PDF Viewer o Saverio Morelli ti sostenga, ti approvi o collabori con te, se non è così.</li><li>Usarli su oggetti da vendere (magliette, adesivi, gadget) o nella pubblicità, senza un permesso scritto.</li><li>Usarli in contenuti illeciti, ingannevoli o offensivi.</li></ul>
            <h2 class="logos-h">Se modifichi il codice</h2>
            <p class="justify">Una versione modificata che pubblichi, anche nei negozi di app, deve avere un nome, un logo e un identificativo del pacchetto diversi e dire chiaramente che non è Sav PDF Viewer. Puoi scrivere che è basata su Sav PDF Viewer, con un collegamento.</p>
            <h2 class="logos-h">Altri usi</h2>
            <p class="justify">Per tutto ciò che queste regole non prevedono, scrivi prima dalla pagina dei contatti. Il permesso di usare il nome e il logo può essere revocato a chi non rispetta queste regole. I marchi dei negozi di app appartengono ai loro titolari.</p>
            <p class="justify"><a href="https://www.saveriomorelli.com/contact-me/" target="_blank" rel="noopener noreferrer">https://www.saveriomorelli.com/contact-me/</a></p>
            <?php readfile($_SERVER['DOCUMENT_ROOT'] . "/images/brand/sheet-it.html"); // versions, colours, typeface, space, correct and wrong uses ?>
            <p class="justify"><em>Ultimo aggiornamento: 6 dicembre 2026</em></p>
        </div>

        <div class="legal-lang-content" id="legal-en" lang="en">
            <p class="justify">The name and logo of Sav PDF Viewer belong to Saverio Morelli. The code is free under the GNU General Public License v3.0, but the licence of the code gives no rights to the name and logo: these rules say how you can use them.</p>
            <h2 class="logos-h">You can, without asking</h2>
            <ul class="logos-list"><li>Use them to talk about Sav PDF Viewer: articles, reviews, guides, videos, presentations, lessons and lists of apps.</li><li>Use them to lead people to Sav PDF Viewer, this site or its page in the app stores.</li><li>Use the logo as it is, downloading it from this page.</li></ul>
            <h2 class="logos-h">You cannot</h2>
            <ul class="logos-list"><li>Change the logo: colours, proportions, rotation, cropping, shadows or other effects, parts added or removed.</li><li>Use the name or the logo, or a confusingly similar one, for your own product, app, service, account or domain.</li><li>Suggest that Sav PDF Viewer or Saverio Morelli supports, endorses or works with you, when that is not so.</li><li>Use them on goods for sale (T-shirts, stickers, gadgets) or in advertising without written permission.</li><li>Use them in unlawful, misleading or offensive content.</li></ul>
            <h2 class="logos-h">If you change the code</h2>
            <p class="justify">A modified version you publish, app stores included, must have a different name, logo and package identifier and say clearly that it is not Sav PDF Viewer. You can write that it is based on Sav PDF Viewer, with a link.</p>
            <h2 class="logos-h">Other uses</h2>
            <p class="justify">For anything these rules do not cover, write first from the contact page. Permission to use the name and logo can be withdrawn from anyone who does not follow these rules. The marks of app stores belong to their owners.</p>
            <p class="justify"><a href="https://www.saveriomorelli.com/contact-me/" target="_blank" rel="noopener noreferrer">https://www.saveriomorelli.com/contact-me/</a></p>
            <?php readfile($_SERVER['DOCUMENT_ROOT'] . "/images/brand/sheet-en.html"); // versions, colours, typeface, space, correct and wrong uses ?>
            <p class="justify"><em>Last update: 6 December 2026</em></p>
        </div>

    </div>
</main>

<footer>
    <span data-i18n="footer.developed">Sviluppato con</span>
    <span class="image-heart image-background-primary image-square-20px"></span>
    <span data-i18n="footer.by">da</span> <a href="https://saveriomorelli.com" class="author-name" target="_blank"
                                             rel="noopener noreferrer">Saverio Morelli</a>
    <div class="footer-links">
        <a href="/privacy/" data-i18n="footer.privacy_policy">Informativa sulla privacy</a>
        <span class="footer-sep">·</span>
        <a href="/terms/" data-i18n="footer.terms">Termini di servizio</a>
        <span class="footer-sep">·</span>
        <a href="/logos/" data-i18n="footer.logos">Loghi</a>
        <span class="footer-sep">·</span>
        <a href="https://github.com/Sav22999/sav-pdf-viewer-pro" target="_blank" rel="noopener noreferrer">GitHub</a>
    </div>
</footer>

<script>
    function switchLegalLang(lang, btn) {
        document.querySelectorAll('.legal-lang-tab').forEach(function (t) {
            t.classList.remove('active');
        });
        document.querySelectorAll('.legal-lang-content').forEach(function (c) {
            c.classList.remove('active');
        });
        btn.classList.add('active');
        var target = document.getElementById('legal-' + lang);
        if (target) target.classList.add('active');
    }
</script>

</body>
</html>
