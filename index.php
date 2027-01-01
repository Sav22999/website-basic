<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/i18n.php");
include_once($root_path . "/include/browsers.php");
$title = t('home.title');
$description = t('meta.home');
$canonical_path = "/";
$selected_menu = "home";
include_once($root_path . "/include/header.php");
$browsers = notefox_browsers();
$browser = visitor_browser();

function picture_lines($widths)
{
    foreach ($widths as $width) {
        echo '<span class="pic-line" style="width: ' . $width . '%"></span>';
    }
}
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main">
    <section class="band band--tint">
        <div class="band-inner">
            <div class="hero">
                <div class="hero-text">
                    <h1><?php echo t('home.subtitle'); ?></h1>
                    <p class="lead"><?php echo te('home.lead'); ?></p>
                    <div class="hero-actions">
                        <?php if (isset($browsers[$browser])): ?>
                            <a href="<?php echo $browsers[$browser]["url"]; ?>" class="btn btn--large" target="_blank"
                               rel="noopener"><?php echo te('home.add_to', array("browser" => $browsers[$browser]["name"])); ?></a>
                            <a href="/install/" class="link-strong"><?php echo te('home.other_browsers'); ?></a>
                        <?php else: ?>
                            <a href="/install/" class="btn btn--large"><?php echo te('home.install_notefox'); ?></a>
                            <a href="/my/account/notes/" class="btn btn--large btn--white"><?php echo te('home.open_notes'); ?></a>
                        <?php endif; ?>
                    </div>
                    <p class="small muted"><?php echo te(released("store") ? 'apps.fine_print' : 'home.fine_print'); ?></p>
                </div>
                <div class="pic pic-page" role="img" aria-label="<?php echo te('home.pic_page'); ?>">
                    <div class="pic-top"><i></i><i></i><i></i><span class="pic-address"></span><img src="/images/icon.svg" alt=""></div>
                    <div class="pic-body"><?php picture_lines(array(62, 96, 90, 94, 52, 88, 72)); ?></div>
                    <div class="pic-note">
                        <strong><?php echo te('home.sample_4'); ?></strong>
                        <p><?php echo te('home.sample_text'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="band" id="how-it-works">
        <div class="band-inner">
            <h2 class="text-center"><?php echo te('home.how_it_works'); ?></h2>
            <div class="grid">
                <?php for ($i = 1; $i <= 3; $i++): ?>
                    <div class="card">
                        <span class="card-number"><?php echo $i; ?></span>
                        <h3 class="card-title"><?php echo te('home.step' . $i . '_title'); ?></h3>
                        <p class="card-text"><?php echo te('home.step' . $i . '_desc'); ?></p>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </section>

    <section class="band band--tint">
        <div class="band-inner">
            <div class="split">
                <div class="pic pic-web" role="img" aria-label="<?php echo te('home.pic_web'); ?>">
                    <div class="pic-side">
                        <b><?php echo te('home.new_note'); ?></b>
                        <span class="is-on"><?php echo te('home.all_notes'); ?></span>
                        <span><?php echo te('home.sites'); ?></span>
                        <span><?php echo te('home.folders'); ?></span>
                        <span><?php echo te('home.settings'); ?></span>
                    </div>
                    <div class="pic-list">
                        <?php foreach (array("#008080", "#ffd700", "#ff8c00", "#fa8072") as $i => $colour): ?>
                            <div class="pic-item<?php echo $i === 0 ? ' is-on' : ''; ?>" style="--note: <?php echo $colour; ?>">
                                <i></i>
                                <span><strong><?php echo te('home.sample_' . ($i + 1)); ?></strong><?php picture_lines(array(90, 60)); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="pic-open">
                        <strong><?php echo te('home.sample_1'); ?></strong>
                        <?php picture_lines(array(95, 88, 92, 54)); ?>
                    </div>
                </div>
                <div class="split-text">
                    <h2><?php echo te('home.everywhere_title'); ?></h2>
                    <p class="muted"><?php echo te('home.everywhere_text'); ?></p>
                    <ul class="places">
                        <li><?php echo icon("website", 26); ?>
                            <div><strong><?php echo te('home.in_browser'); ?></strong><span><?php echo te(released("safari") ? 'apps.in_browser_safari' : 'home.in_browser_desc'); ?></span></div>
                        </li>
                        <?php if (released("computer")): ?>
                            <li><?php echo icon("laptop", 26); ?>
                                <div><strong><?php echo te('apps.computer'); ?></strong><span><?php echo te('apps.app_for', array("systems" => available_names(array("mac", "windows", "linux")))); ?></span></div>
                            </li>
                        <?php endif; ?>
                        <?php if (released("phones")): ?>
                            <li><?php echo icon("phone", 26); ?>
                                <div><strong><?php echo te('apps.phones'); ?></strong><span><?php echo te('apps.app_for', array("systems" => available_names(array("ios", "android")))); ?></span></div>
                            </li>
                        <?php endif; ?>
                        <li><?php echo icon("all-notes", 26); ?>
                            <div><strong><?php echo te('home.on_web'); ?></strong><span><?php echo te('home.on_web_desc'); ?></span></div>
                        </li>
                    </ul>
                    <div class="btn-group">
                        <a href="/my/signup/" class="btn btn--secondary when-out"><?php echo te('account.create_account'); ?></a>
                        <a href="/my/account/notes/" class="btn btn--plain"><?php echo te('home.open_notes'); ?></a>
                        <?php if (released("any")): ?>
                            <a href="/apps/" class="btn btn--plain"><?php echo te('apps.menu'); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="band">
        <div class="band-inner">
            <h2 class="text-center"><?php echo te('home.why_notefox'); ?></h2>
            <div class="grid grid--wide">
                <?php
                $features = array(
                    array("shield", 'home.feature_private_title', 'home.feature_private_desc'),
                    array("text", 'home.feature_rich_title', released("addon") ? 'v6.rich_desc' : 'home.feature_rich_desc'),
                    array("search", 'home.feature_search_title', 'home.feature_search_desc'),
                    array("sticky-open", 'home.sticky_title', 'home.sticky_desc'),
                    array("tag", 'home.labels_title', 'home.labels_desc'),
                    array("code", 'home.feature_oss_title', 'home.feature_oss_desc')
                );
                foreach ($features as $feature): ?>
                    <div class="card">
                        <span class="card-icon"><?php echo icon($feature[0], 32); ?></span>
                        <h3 class="card-title"><?php echo te($feature[1]); ?></h3>
                        <p class="card-text"><?php echo te($feature[2]); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="band band--last">
        <div class="band-inner">
            <div class="banner">
                <div class="banner-text">
                    <h2><?php echo te('home.donate_title'); ?></h2>
                    <p><?php echo te('home.donate_text'); ?></p>
                </div>
                <a href="/donate/" class="btn btn--secondary"><?php echo icon("donate", 18) . te('donate.heading'); ?></a>
            </div>
        </div>
    </section>
</main>

<?php include_once($root_path . "/include/footer.php"); ?>
<script src="<?php echo asset("/js/script.js"); ?>"></script>
</body>
</html>
