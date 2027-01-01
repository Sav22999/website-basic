<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/i18n.php");
$title = t('about.title');
$description = t('meta.about');
$canonical_path = "/about/";
$selected_menu = "about";
include_once($root_path . "/include/header.php");
$facts = array(
    array("heart", 'about.free_title', 'about.free_desc'),
    array("code", 'Open source', 'about.oss_desc'),
    array("translate", 'about.langs_title', 'about.langs_desc')
);
$ways = array(
    array("https://github.com/Sav22999/websites-notes/issues", "chat", 'about.report_title', 'about.report_desc'),
    array("https://crowdin.com/project/notefox", "translate", 'about.translate_title', 'about.translate_desc'),
    array("/donate/", "donate", 'donate.heading', 'about.support_desc')
);
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main" class="page">
    <div class="container container--mid flow">
        <h1><?php echo te('about.who'); ?></h1>
        <p class="lead"><?php echo te('about.lead'); ?></p>
        <div class="grid grid--small">
            <?php foreach ($facts as $fact): ?>
                <div class="card">
                    <span class="card-icon"><?php echo icon($fact[0], 32); ?></span>
                    <h2 class="card-title"><?php echo te($fact[1]); ?></h2>
                    <p class="card-text"><?php echo te($fact[2]); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="group">
            <h2><?php echo te('about.help_title'); ?></h2>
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
        <p class="muted"><?php echo te('about.thanks'); ?></p>
    </div>
</main>

<?php include_once($root_path . "/include/footer.php"); ?>
<script src="<?php echo asset("/js/script.js"); ?>"></script>
</body>
</html>
