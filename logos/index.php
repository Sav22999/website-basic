<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/i18n.php");
$title = t('footer.logos') . ' – Notefox';
$description = "How to use the name and logo of Notefox: what you can do without asking, what you cannot, and the files to download.";
$canonical_path = "/logos/";
$selected_menu = "logos";
include_once($root_path . "/include/header.php");

$_default_tab = ($i18n_lang === "it") ? "it" : "en";

// the rules, in Italian and English (the same text as the other projects of Saverio Morelli)
$texts = array(
    "it" => array(
        "h1" => "Uso del nome e del logo",
        "updated" => "Ultimo aggiornamento: 6 dicembre 2026",
        "intro" => "Il nome e il logo di Notefox appartengono a Saverio Morelli. Il codice è libero secondo la sua licenza, ma la licenza del codice non dà diritti sul nome e sul logo: queste regole dicono come puoi usarli.",
        "rules" => array(
            array("Puoi, senza chiedere", array("Usarli per parlare di Notefox: articoli, recensioni, guide, video, presentazioni, lezioni ed elenchi di estensioni.", "Usarli per portare a Notefox, a questo sito o alla sua pagina nei negozi di estensioni.", "Usare il logo così com’è, scaricandolo da questa pagina.")),
            array("Non puoi", array("Modificare il logo: colori, proporzioni, rotazione, ritagli, ombre o altri effetti, parti aggiunte o tolte.", "Usare il nome o il logo, o uno simile che possa confondere, per un tuo prodotto, estensione, servizio, account, app o dominio.", "Far credere che Notefox o Saverio Morelli ti sostenga, ti approvi o collabori con te, se non è così.", "Usarli su oggetti da vendere (magliette, adesivi, gadget) o nella pubblicità, senza un permesso scritto.", "Usarli in contenuti illeciti, ingannevoli o offensivi.")),
            array("Se modifichi il codice", array("Una versione modificata che pubblichi deve avere un nome e un logo diversi e dire chiaramente che non è Notefox. Puoi scrivere che è basata su Notefox, con un collegamento.")),
            array("Altri usi", array("Per tutto ciò che queste regole non prevedono, scrivi prima dalla pagina dei contatti. Il permesso di usare il nome e il logo può essere revocato a chi non rispetta queste regole. I marchi dei browser e dei negozi di estensioni appartengono ai loro titolari.")),
        ),
        "contact" => "Contatti",
    ),
    "en" => array(
        "h1" => "Using the name and logo",
        "updated" => "Last updated: 6 December 2026",
        "intro" => "The name and logo of Notefox belong to Saverio Morelli. The code is free under its licence, but the licence of the code gives no rights to the name and logo: these rules say how you can use them.",
        "rules" => array(
            array("You can, without asking", array("Use them to talk about Notefox: articles, reviews, guides, videos, presentations, lessons and lists of extensions.", "Use them to lead people to Notefox, this site or its page in the extension stores.", "Use the logo as it is, downloading it from this page.")),
            array("You cannot", array("Change the logo: colours, proportions, rotation, cropping, shadows or other effects, parts added or removed.", "Use the name or the logo, or a confusingly similar one, for your own product, extension, service, account, app or domain.", "Suggest that Notefox or Saverio Morelli supports, endorses or works with you, when that is not so.", "Use them on goods for sale (T-shirts, stickers, gadgets) or in advertising without written permission.", "Use them in unlawful, misleading or offensive content.")),
            array("If you change the code", array("A modified version you publish must have a different name and logo and say clearly that it is not Notefox. You can write that it is based on Notefox, with a link.")),
            array("Other uses", array("For anything these rules do not cover, write first from the contact page. Permission to use the name and logo can be withdrawn from anyone who does not follow these rules. The marks of browsers and extension stores belong to their owners.")),
        ),
        "contact" => "Contact",
    ),
);
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main" class="page">
    <div class="container">
        <?php if ($i18n_lang !== "it" && $i18n_lang !== "en") i18n_english_only_notice(); ?>
        <div class="lang-tabs">
            <button type="button" class="lang-tab<?php if ($_default_tab === 'it') echo ' active'; ?>" data-lang="it">Italiano</button>
            <button type="button" class="lang-tab<?php if ($_default_tab === 'en') echo ' active'; ?>" data-lang="en">English</button>
        </div>
        <?php foreach ($texts as $l => $x): ?>
            <div class="lang-content<?php if ($_default_tab === $l) echo ' active'; ?>" data-lang="<?php echo $l; ?>" lang="<?php echo $l; ?>">
                <h1><?php echo htmlspecialchars($x["h1"]); ?></h1>
                <p><strong><?php echo htmlspecialchars($x["updated"]); ?></strong></p>
                <p><?php echo htmlspecialchars($x["intro"]); ?></p>
                <?php foreach ($x["rules"] as $r): ?>
                    <h2><?php echo htmlspecialchars($r[0]); ?></h2>
                    <?php if (count($r[1]) === 1): ?>
                        <p><?php echo htmlspecialchars($r[1][0]); ?></p>
                    <?php else: ?>
                        <ul><?php foreach ($r[1] as $item): ?><li><?php echo htmlspecialchars($item); ?></li><?php endforeach; ?></ul>
                    <?php endif; ?>
                <?php endforeach; ?>
                <p><a href="/contact/"><?php echo htmlspecialchars($x["contact"]); ?></a></p>

                <?php readfile($root_path . "/images/brand/sheet-" . $l . ".html"); // versions, colours, typeface, space, correct and wrong uses ?>
            </div>
        <?php endforeach; ?>
    </div>
</main>

<?php include_once($root_path . "/include/footer.php"); ?>
<script src="/js/script.js"></script>
<script>
    document.querySelectorAll(".lang-tab").forEach(function (tab) {
        tab.addEventListener("click", function () {
            var lang = this.getAttribute("data-lang");
            document.querySelectorAll(".lang-tab").forEach(function (t) {
                t.classList.remove("active");
            });
            document.querySelectorAll(".lang-content").forEach(function (c) {
                c.classList.remove("active");
            });
            this.classList.add("active");
            document.querySelector('.lang-content[data-lang="' + lang + '"]').classList.add("active");
        });
    });
</script>
</body>
</html>
