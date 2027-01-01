<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/i18n.php");
$title = t('donate.title');
$description = t('meta.donate');
$canonical_path = "/donate/";
$selected_menu = "donate";
include_once($root_path . "/include/header.php");
$ways = array(
    array("/install/", "star", 'donate.review_title', 'donate.review_desc'),
    array("https://crowdin.com/project/notefox", "translate", 'about.translate_title', 'about.translate_desc'),
    array("https://github.com/Sav22999/websites-notes/issues", "chat", 'about.report_title', 'about.report_desc')
);
$projects = array(
    "Emoji" => "https://emojiaddon.com",
    "Accented Letters" => "https://addons.mozilla.org/firefox/addon/accented-letters/",
    "Sav PDF Viewer" => "https://savpdfviewer.com",
    "Limite" => "https://addons.mozilla.org/firefox/addon/limite/"
);
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main" class="page">
    <div class="container container--mid flow">
        <h1><?php echo te('donate.heading'); ?></h1>
        <p class="lead"><?php echo te('donate.hero_text'); ?></p>
        <div class="grid">
            <a href="https://liberapay.com/Sav22999/" class="card give" target="_blank" rel="noopener">
                <span class="icon-mask icon-mask--liberapay" aria-hidden="true"></span>
                <h2 class="card-title"><?php echo te('donate.liberapay'); ?></h2>
                <p class="card-text"><?php echo te('donate.liberapay_note'); ?></p>
                <span class="btn"><?php echo te('donate.give_with', array("name" => t('donate.liberapay'))); ?></span>
            </a>
            <a href="https://www.paypal.me/saveriomorelli" class="card give" target="_blank" rel="noopener">
                <span class="icon-mask icon-mask--paypal" aria-hidden="true"></span>
                <h2 class="card-title"><?php echo te('donate.paypal'); ?></h2>
                <p class="card-text"><?php echo te('donate.paypal_note'); ?></p>
                <span class="btn btn--white"><?php echo te('donate.give_with', array("name" => t('donate.paypal'))); ?></span>
            </a>
        </div>
        <p class="muted"><?php echo te('donate.thanks'); ?></p>
        <div class="group">
            <h2><?php echo te('donate.no_money'); ?></h2>
            <div class="grid grid--small">
                <?php foreach ($ways as $way): ?>
                    <a href="<?php echo $way[0]; ?>" class="card"<?php if (strpos($way[0], "http") === 0) echo ' target="_blank" rel="noopener"'; ?>>
                        <span class="card-icon"><?php echo icon($way[1], 32); ?></span>
                        <h3 class="card-title"><?php echo te($way[2]); ?></h3>
                        <p class="card-text"><?php echo te($way[3]); ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <p class="muted"><?php echo te('donate.other_projects'); ?>:
            <?php
            $links = array();
            foreach ($projects as $name => $url) {
                $links[] = '<a href="' . $url . '" target="_blank" rel="noopener">' . $name . '</a>';
            }
            echo implode(", ", $links);
            ?></p>
    </div>
</main>

<?php include_once($root_path . "/include/footer.php"); ?>
<script src="<?php echo asset("/js/script.js"); ?>"></script>
</body>
</html>
