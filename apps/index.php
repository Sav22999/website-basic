<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/i18n.php");
include_once($root_path . "/include/release.php");
if (!released("any")) {
    header("Location: /install/", true, 302);
    exit;
}
$title = t('apps.title');
$description = t(released("store") ? 'apps.meta' : 'apps.computer_desc');
$canonical_path = "/apps/";
$selected_menu = "apps";
include_once($root_path . "/include/header.php");
include_once($root_path . "/include/product-card.php");
$computers = available(array("mac", "windows", "linux"));
$stores = available(array("ios", "android", "safari"));

$extras = array();
if ($computers) {
    $extras[] = array("edit", 'apps.quick_title', 'apps.quick_desc');
    $extras[] = array("sticky-open", 'apps.desk_title', 'apps.desk_desc');
}
if (released("phones")) $extras[] = array("send", 'apps.share_title', 'apps.share_desc');
if (released("apps")) $extras[] = array("sync", 'apps.offline_title', 'apps.offline_desc');

$costs = array(t('apps.row_extension') => true, t('apps.row_web') => true, t('apps.row_sync') => true);
if ($computers) $costs[t('apps.row_app', array("systems" => available_names(array("mac", "windows", "linux"))))] = true;
if (released("phones")) $costs[t('apps.row_app', array("systems" => available_names(array("ios", "android"))))] = false;
if (released("safari")) $costs[t('apps.safari_mac')] = false;

$subscription = array(t('apps.sub_trial_price', array("price" => yearly_price())), t('apps.sub_manage'));
if (released("ios") && released("safari")) $subscription[] = t('apps.sub_apple');
if (released("android") && (released("ios") || released("safari"))) $subscription[] = t('apps.sub_separate');
$subscription[] = t('apps.sub_end');
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main">
    <section class="band band--tint band--tight">
        <div class="band-inner">
            <h1><?php echo te('apps.heading'); ?></h1>
            <p class="lead"><?php echo te('apps.lead'); ?></p>
        </div>
    </section>

    <section class="band band--tight">
        <div class="band-inner flow">
            <?php if ($computers): ?>
                <div class="group">
                    <h2 class="h2-small"><?php echo te('apps.computer'); ?></h2>
                    <p class="muted"><?php echo te('apps.computer_desc'); ?></p>
                    <div class="grid"><?php foreach ($computers as $product) echo product_card($product); ?></div>
                </div>
            <?php endif; ?>

            <?php if ($stores): ?>
                <div class="group">
                    <h2 class="h2-small"><?php echo released("safari") ? te(released("phones") ? 'apps.store_heading' : 'apps.safari_mac') : te('apps.phones'); ?></h2>
                    <div class="grid"><?php foreach ($stores as $product) echo product_card($product); ?></div>
                    <div class="banner">
                        <?php echo icon("refresh", 40); ?>
                        <div class="banner-text">
                            <strong><?php echo te('apps.sub_title'); ?></strong>
                            <ul class="plain-list">
                                <?php foreach ($subscription as $sentence): ?>
                                    <li><?php echo htmlspecialchars($sentence); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="banner">
                <?php echo icon("info", 40); ?>
                <div class="banner-text">
                    <strong><?php echo te('apps.know_title'); ?></strong>
                    <ul class="plain-list">
                        <?php if (released("windows")): ?>
                            <li><?php echo te('apps.windows_note'); ?></li>
                        <?php endif; ?>
                        <?php if ($computers): ?>
                            <li><?php echo te('apps.auto_update'); ?></li>
                        <?php endif; ?>
                        <li><?php echo te('apps.update_note'); ?></li>
                    </ul>
                </div>
            </div>

            <?php if ($extras): ?>
                <div class="group">
                    <h2 class="h2-small"><?php echo te('apps.can'); ?></h2>
                    <div class="grid grid--small">
                        <?php foreach ($extras as $extra): ?>
                            <div class="card">
                                <span class="card-icon"><?php echo icon($extra[0], 32); ?></span>
                                <h3 class="card-title"><?php echo te($extra[1]); ?></h3>
                                <p class="card-text"><?php echo te($extra[2]); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="group">
                <h2 class="h2-small"><?php echo te('apps.costs'); ?></h2>
                <ul class="costs">
                    <?php foreach ($costs as $name => $is_free): ?>
                        <li><span><?php echo htmlspecialchars($name); ?></span>
                            <span class="tag <?php echo $is_free ? 'tag--ok' : 'tag--grey'; ?>"><?php echo te($is_free ? 'apps.free' : 'apps.with_sub'); ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="banner">
                <?php echo icon("all-notes", 40); ?>
                <div class="banner-text">
                    <strong><?php echo te('install.no_install_title'); ?></strong>
                    <p><?php echo te('install.no_install_desc'); ?></p>
                </div>
                <a href="/my/account/notes/" class="btn btn--secondary"><?php echo te('home.open_notes'); ?></a>
            </div>
        </div>
    </section>
</main>

<?php include_once($root_path . "/include/footer.php"); ?>
<script src="<?php echo asset("/js/script.js"); ?>"></script>
</body>
</html>
