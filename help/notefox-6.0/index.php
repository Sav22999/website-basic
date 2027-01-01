<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/i18n.php");
include_once($root_path . "/include/release.php");
if (!released("addon")) {
    header("Location: /help/", true, 302);
    exit;
}
$title = t('v6.title') . " – Notefox";
$description = t('v6.lead');
$canonical_path = "/help/notefox-6.0/";
$selected_menu = "help";
include_once($root_path . "/include/header.php");
$news = array("color" => "text", "sticky" => "sticky-open", "all" => "all-notes", "search" => "search", "devices" => "laptop",
    "export" => "export", "sign" => "login", "stats" => "shield", "news" => "chat", "old" => "sync");
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main">
    <section class="band band--tint band--tight">
        <div class="band-inner">
            <h1><?php echo te('v6.title'); ?></h1>
            <p class="lead"><?php echo te('v6.lead'); ?></p>
        </div>
    </section>

    <section class="band band--tight">
        <div class="band-inner flow">
            <div class="grid grid--wide">
                <?php foreach ($news as $id => $icon): ?>
                    <div class="card<?php echo $id === "old" ? " card--row" : ""; ?>" id="<?php echo $id; ?>">
                        <span class="card-icon"><?php echo icon($icon, 32); ?></span>
                        <h2 class="card-title"><?php echo te('v6.' . $id . '_title'); ?></h2>
                        <p class="card-text"><?php echo te('v6.' . $id . '_desc'); ?></p>
                        <?php if ($id === "color"): ?>
                            <p class="card-text note-colors" aria-hidden="true"><?php foreach (array("red", "orange", "green", "blue", "purple") as $color): ?><b data-text-color="<?php echo $color; ?>">Notefox</b> <?php endforeach; ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (released("any")): ?>
                <p><a href="/apps/" class="link-strong"><?php echo te('apps.see_all') . icon("right", 16, "flip"); ?></a></p>
            <?php endif; ?>
            <p><a href="/news/" class="link-strong"><?php echo te('nav.news') . icon("right", 16, "flip"); ?></a></p>
        </div>
    </section>
</main>

<?php include_once($root_path . "/include/footer.php"); ?>
<script src="<?php echo asset("/js/script.js"); ?>"></script>
</body>
</html>
