<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/i18n.php");
include_once($root_path . "/include/browsers.php");
$title = t('install.title');
$description = t('meta.install');
$canonical_path = "/install/";
$selected_menu = "install";
include_once($root_path . "/include/header.php");
$browsers = notefox_browsers();
$browser = visitor_browser();
$safari = available(array("safari"));
if ($browser === "safari" && !$safari) $browser = "";
$app = visitor_app();
$computers = available(array("mac", "windows", "linux"));
$phones = available(array("ios", "android"));
include_once($root_path . "/include/product-card.php");
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main">
    <section class="band band--tint band--tight">
        <div class="band-inner">
            <h1><?php echo te('install.heading'); ?></h1>
            <?php if ($browser === "safari" || $app): $mine = $app ? $app[1] : $safari["safari"]; ?>
                <div class="install-main">
                    <?php echo icon($mine["icon"], 52); ?>
                    <div class="banner-text">
                        <strong><?php echo $app ? te('apps.row_app', array("systems" => $mine["name"])) : te('install.using', array("browser" => "Safari")); ?></strong>
                        <p><?php echo te('apps.trial_from', array("store" => $mine["store"])); ?></p>
                    </div>
                    <a href="<?php echo htmlspecialchars($mine["url"]); ?>" class="btn btn--large" target="_blank" rel="noopener"><?php
                        echo te('apps.open_store', array("store" => $mine["store"])) . icon("external-link", 18); ?></a>
                </div>
            <?php elseif ($browser === "phone"): ?>
                <div class="install-main">
                    <?php echo icon("laptop", 52); ?>
                    <div class="banner-text">
                        <strong><?php echo te('install.phone_title'); ?></strong>
                        <p><?php echo te('install.phone_desc'); ?></p>
                    </div>
                    <button type="button" class="btn btn--large hidden2" id="share-page"><?php echo icon("send", 20) . te('install.share'); ?></button>
                    <a href="/my/account/notes/" class="btn btn--large btn--secondary"><?php echo te('home.open_notes'); ?></a>
                </div>
            <?php elseif ($browser !== ""): $mine = $browsers[$browser]; ?>
                <div class="install-main">
                    <span class="icon-mask icon-mask--<?php echo $browser; ?>" aria-hidden="true"></span>
                    <div class="banner-text">
                        <strong><?php echo te('install.using', array("browser" => $mine["name"])); ?></strong>
                        <p><?php echo te('install.from_store', array("store" => $mine["store"])); ?></p>
                    </div>
                    <a href="<?php echo $mine["url"]; ?>" class="btn btn--large" target="_blank" rel="noopener"><?php
                        echo te('home.add_to', array("browser" => $mine["name"])) . icon("external-link", 18); ?></a>
                </div>
            <?php else: ?>
                <p class="lead"><?php echo te('install.subtitle'); ?></p>
            <?php endif; ?>
        </div>
    </section>

    <section class="band band--tight">
        <div class="band-inner flow">
            <div class="group">
                <?php if ($browser !== ""): ?>
                    <h2 class="h2-small"><?php echo $browser === "phone" ? te('home.in_browser') : te('home.other_browsers'); ?></h2>
                <?php endif; ?>
                <div class="grid grid--small">
                    <?php foreach ($browsers as $id => $item): if ($id === $browser) continue; ?>
                        <a href="<?php echo $item["url"]; ?>" class="card" target="_blank" rel="noopener">
                            <span class="card-icon"><span class="icon-mask icon-mask--<?php echo $id; ?>" aria-hidden="true"></span></span>
                            <h3 class="card-title"><?php echo $item["name"]; ?></h3>
                            <span class="card-foot"><?php echo $item["store"] . icon("external-link", 15); ?></span>
                        </a>
                    <?php endforeach; ?>
                    <?php if ($safari && $browser !== "safari"): ?>
                        <a href="<?php echo htmlspecialchars($safari["safari"]["url"]); ?>" class="card" target="_blank" rel="noopener">
                            <span class="card-icon"><?php echo icon("website", 32); ?></span>
                            <h3 class="card-title">Safari</h3>
                            <span class="card-foot">App Store<?php echo icon("external-link", 15); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($computers): ?>
                <div class="group">
                    <h2 class="h2-small"><?php echo te('apps.computer'); ?></h2>
                    <p class="muted"><?php echo te('apps.computer_desc'); ?></p>
                    <div class="grid"><?php foreach ($computers as $product) echo product_card($product); ?></div>
                </div>
            <?php endif; ?>

            <?php if ($phones): ?>
                <div class="group">
                    <h2 class="h2-small"><?php echo te('apps.phones'); ?></h2>
                    <p class="muted"><?php echo te('apps.sub_trial_price', array("price" => yearly_price())); ?></p>
                    <div class="grid"><?php foreach ($phones as $product) echo product_card($product); ?></div>
                </div>
            <?php endif; ?>

            <?php if (released("any")): ?>
                <p><a href="/apps/" class="link-strong"><?php echo te('apps.see_all') . icon("right", 16, "flip"); ?></a></p>
            <?php endif; ?>

            <?php if ($browser !== "phone"): ?>
                <div class="banner">
                    <?php echo icon("all-notes", 40); ?>
                    <div class="banner-text">
                        <strong><?php echo te('install.no_install_title'); ?></strong>
                        <p><?php echo te('install.no_install_desc'); ?></p>
                    </div>
                    <a href="/my/account/notes/" class="btn btn--secondary"><?php echo te('home.open_notes'); ?></a>
                </div>
            <?php endif; ?>

            <?php if (!$app): // these steps are about the extension ?>
            <div class="group">
                <h2 class="h2-small"><?php echo te('install.after'); ?></h2>
                <div class="grid">
                    <?php foreach (array("pin", "first", "signin") as $i => $step): ?>
                        <div class="card">
                            <span class="card-number"><?php echo $i + 1; ?></span>
                            <h3 class="card-title"><?php echo te('install.' . $step . '_title'); ?></h3>
                            <p class="card-text"><?php echo te('install.' . $step . '_desc'); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <p><a href="/help/first-run/" class="link-strong"><?php echo te('install.read_steps') . icon("right", 16, "flip"); ?></a></p>
            <p class="small muted"><?php echo te('install.github_note'); ?>:
                <a href="https://github.com/Sav22999/websites-notes" target="_blank" rel="noopener"><?php echo te('install.view_on_github'); ?></a></p>
        </div>
    </section>
</main>

<?php include_once($root_path . "/include/footer.php"); ?>
<script src="<?php echo asset("/js/script.js"); ?>"></script>
<script>
    (function () {
        var share = document.getElementById("share-page");
        if (!share || !navigator.share) return;
        share.classList.remove("hidden2");
        share.addEventListener("click", function () {
            navigator.share({title: "Notefox", url: "https://www.notefox.eu/install/"}).catch(function () {
            });
        });
    })();
</script>
</body>
</html>
