<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/i18n.php");
$title = t('footer.first_steps') . " – Notefox";
$description = t('help.topic_first');
$canonical_path = "/help/first-run/";
$selected_menu = "help";
include_once($root_path . "/include/header.php");
include_once($root_path . "/include/release.php");
$steps = array(
    array('install.pin_title', 'install.pin_desc'),
    array('install.first_title', 'install.first_desc'),
    array('home.step3_title', 'home.step3_desc')
);
$features = array(
    array("shield", 'home.feature_private_title', 'home.feature_private_desc'),
    array("text", 'home.feature_rich_title', released("addon") ? 'v6.rich_desc' : 'home.feature_rich_desc'),
    array("search", 'home.feature_search_title', 'home.feature_search_desc'),
    array("sticky-open", 'home.sticky_title', 'home.sticky_desc')
);
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main">
    <section class="band band--tint band--tight">
        <div class="band-inner welcome">
            <img src="/images/icon.svg" alt="" width="80" height="80">
            <h1><?php echo te('footer.first_steps'); ?></h1>
            <p class="lead"><?php echo te('home.lead'); ?></p>
        </div>
    </section>

    <section class="band band--tight">
        <div class="band-inner flow">
            <div class="grid">
                <?php foreach ($steps as $i => $step): ?>
                    <div class="card">
                        <span class="card-number"><?php echo $i + 1; ?></span>
                        <h2 class="card-title"><?php echo te($step[0]); ?></h2>
                        <p class="card-text"><?php echo te($step[1]); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="group">
                <h2 class="h2-small"><?php echo te('home.why_notefox'); ?></h2>
                <div class="grid grid--small">
                    <?php foreach ($features as $feature): ?>
                        <div class="card">
                            <span class="card-icon"><?php echo icon($feature[0], 32); ?></span>
                            <h3 class="card-title"><?php echo te($feature[1]); ?></h3>
                            <p class="card-text"><?php echo te($feature[2]); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="banner">
                <?php echo icon("sync", 40); ?>
                <div class="banner-text">
                    <strong><?php echo te('install.signin_title'); ?></strong>
                    <p><?php echo te('install.signin_desc'); ?></p>
                </div>
                <a href="/my/signup/" class="btn"><?php echo te('account.create_account'); ?></a>
                <a href="/help/" class="btn btn--secondary"><?php echo te('nav.help'); ?></a>
            </div>
        </div>
    </section>
</main>

<?php include_once($root_path . "/include/footer.php"); ?>
<script src="<?php echo asset("/js/script.js"); ?>"></script>
</body>
</html>
