<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/i18n.php");
$title = t('terms.title');
$description = t('meta.terms');
$canonical_path = "/terms/";
$selected_menu = "terms";
include_once($root_path . "/include/release.php");
include_once($root_path . "/include/header.php");

$_saved_i18n = $i18n;
$_saved_lang = $i18n_lang;
$_default_tab = ($i18n_lang === "it") ? "it" : "en";
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main" class="page">
    <div class="container">
        <?php
        if ($_saved_lang !== "it" && $_saved_lang !== "en") {
            i18n_english_only_notice();
        }
        ?>
        <div class="lang-tabs">
            <button type="button" class="lang-tab" aria-pressed="<?php echo $_default_tab === 'it' ? 'true' : 'false'; ?>" lang="it" data-lang="it">
                Italiano
            </button>
            <button type="button" class="lang-tab" aria-pressed="<?php echo $_default_tab === 'en' ? 'true' : 'false'; ?>" lang="en" data-lang="en">
                English
            </button>
        </div>

        <?php
        // ── Italian version ──
        i18n_load("it");
        ?>
        <div class="lang-content<?php if ($_default_tab === 'it') echo ' active'; ?>" data-lang="it">
            <div class="lang-notice"><?php echo t('terms.binding_note'); ?></div>

            <h1><?php echo t('terms.heading'); ?></h1>
            <p><strong><?php echo t('terms.last_update'); ?></strong> <?php echo legal_date(t('terms.last_update_date')); ?></p>
            <p><?php echo t('terms.intro'); ?></p>

            <h2><?php echo t('terms.s1_title'); ?></h2>
            <p><?php echo t('terms.s1_text'); ?></p>

            <h2><?php echo t('terms.s2_title'); ?></h2>
            <p><?php echo t('terms.s2_text'); ?></p>

            <h2><?php echo t('terms.s3_title'); ?></h2>
            <p><?php echo t('terms.s3_p1'); ?></p>
            <p><?php echo t('terms.s3_p2'); ?></p>
            <p><?php echo t('terms.s3_p3'); ?></p>

            <h3><?php echo t('terms.s3_v1_title'); ?></h3>
            <p><?php echo t('terms.s3_v1_text'); ?></p>

            <?php if (released("legal")): ?>
                <h2 id="apps"><?php echo t('terms.s_apps_title'); ?></h2>
                <p><?php echo t('terms.s_apps_free'); ?></p>
                <p><?php echo t('terms.s_apps_subscription'); ?></p>
                <p><?php echo t('terms.s_apps_renewal'); ?></p>
                <p><?php echo t('terms.s_apps_end'); ?></p>
                <p><?php echo t('terms.s_apps_refund'); ?></p>
            <?php endif; ?>

            <h2><?php echo t('terms.s4_title'); ?></h2>
            <p><?php echo t('terms.s4_rate'); ?></p>

            <h2><?php echo t('terms.s5_title'); ?></h2>
            <p><?php echo t('terms.s5_intro'); ?></p>
            <ul>
                <li><?php echo t('terms.s5_item_ip'); ?></li>
                <li><?php echo t('terms.s5_item_telemetry'); ?></li>
                <li><?php echo t('terms.s5_item_errors'); ?></li>
            </ul>
            <p><?php echo t('terms.s5_usage'); ?></p>
            <p><?php echo t('terms.s5_retention_intro'); ?></p>
            <ul>
                <li><?php echo t('terms.s5_retention_ip_sessions'); ?></li>
                <li><?php echo t('terms.s5_retention_ip_sync'); ?></li>
                <li><?php echo t('terms.s5_retention_rate'); ?></li>
                <li><?php echo t('terms.s5_retention_errors'); ?></li>
                <li><?php echo t('terms.s5_retention_telemetry'); ?></li>
                <li><?php echo t('terms.s5_retention_history'); ?></li>
                <li><?php echo t('terms.s5_retention_account'); ?></li>
                <li><?php echo t('terms.s5_retention_ip_creation'); ?></li>
            </ul>

            <h2><?php echo t('terms.s6_title'); ?></h2>
            <p><?php echo t('terms.s6_p1'); ?></p>
            <p><?php echo t('terms.s6_p2'); ?></p>

            <h2><?php echo t('terms.s7_title'); ?></h2>
            <p><?php echo t('terms.s7_p1'); ?></p>
            <p><?php echo t('terms.s7_p2'); ?></p>
            <p><?php echo t('terms.s7_p3'); ?></p>
            <p><?php echo t('terms.s7_p4'); ?></p>

            <h2><?php echo t('terms.s8_title'); ?></h2>
            <p><?php echo t('terms.s8_text'); ?></p>

            <h2><?php echo t('terms.s9_title'); ?></h2>
            <p><?php echo t('terms.s9_p1'); ?></p>
            <p><?php echo t('terms.s9_p2'); ?></p>
            <p><?php echo t('terms.s9_p3'); ?></p>

            <h2><?php echo t('terms.s10_title'); ?></h2>
            <p><?php echo t('terms.s10_text'); ?></p>
        </div>

        <?php
        // ── English version ──
        i18n_load("en");
        ?>
        <div class="lang-content<?php if ($_default_tab === 'en') echo ' active'; ?>" data-lang="en">
            <div class="lang-notice"><?php echo t('terms.en_disclaimer'); ?></div>

            <h1><?php echo t('terms.heading'); ?></h1>
            <p><strong><?php echo t('terms.last_update'); ?></strong> <?php echo legal_date(t('terms.last_update_date')); ?></p>
            <p><?php echo t('terms.intro'); ?></p>

            <h2><?php echo t('terms.s1_title'); ?></h2>
            <p><?php echo t('terms.s1_text'); ?></p>

            <h2><?php echo t('terms.s2_title'); ?></h2>
            <p><?php echo t('terms.s2_text'); ?></p>

            <h2><?php echo t('terms.s3_title'); ?></h2>
            <p><?php echo t('terms.s3_p1'); ?></p>
            <p><?php echo t('terms.s3_p2'); ?></p>
            <p><?php echo t('terms.s3_p3'); ?></p>

            <h3><?php echo t('terms.s3_v1_title'); ?></h3>
            <p><?php echo t('terms.s3_v1_text'); ?></p>

            <?php if (released("legal")): ?>
                <h2><?php echo t('terms.s_apps_title'); ?></h2>
                <p><?php echo t('terms.s_apps_free'); ?></p>
                <p><?php echo t('terms.s_apps_subscription'); ?></p>
                <p><?php echo t('terms.s_apps_renewal'); ?></p>
                <p><?php echo t('terms.s_apps_end'); ?></p>
                <p><?php echo t('terms.s_apps_refund'); ?></p>
            <?php endif; ?>

            <h2><?php echo t('terms.s4_title'); ?></h2>
            <p><?php echo t('terms.s4_rate'); ?></p>

            <h2><?php echo t('terms.s5_title'); ?></h2>
            <p><?php echo t('terms.s5_intro'); ?></p>
            <ul>
                <li><?php echo t('terms.s5_item_ip'); ?></li>
                <li><?php echo t('terms.s5_item_telemetry'); ?></li>
                <li><?php echo t('terms.s5_item_errors'); ?></li>
            </ul>
            <p><?php echo t('terms.s5_usage'); ?></p>
            <p><?php echo t('terms.s5_retention_intro'); ?></p>
            <ul>
                <li><?php echo t('terms.s5_retention_ip_sessions'); ?></li>
                <li><?php echo t('terms.s5_retention_ip_sync'); ?></li>
                <li><?php echo t('terms.s5_retention_rate'); ?></li>
                <li><?php echo t('terms.s5_retention_errors'); ?></li>
                <li><?php echo t('terms.s5_retention_telemetry'); ?></li>
                <li><?php echo t('terms.s5_retention_history'); ?></li>
                <li><?php echo t('terms.s5_retention_account'); ?></li>
                <li><?php echo t('terms.s5_retention_ip_creation'); ?></li>
            </ul>

            <h2><?php echo t('terms.s6_title'); ?></h2>
            <p><?php echo t('terms.s6_p1'); ?></p>
            <p><?php echo t('terms.s6_p2'); ?></p>

            <h2><?php echo t('terms.s7_title'); ?></h2>
            <p><?php echo t('terms.s7_p1'); ?></p>
            <p><?php echo t('terms.s7_p2'); ?></p>
            <p><?php echo t('terms.s7_p3'); ?></p>
            <p><?php echo t('terms.s7_p4'); ?></p>

            <h2><?php echo t('terms.s8_title'); ?></h2>
            <p><?php echo t('terms.s8_text'); ?></p>

            <h2><?php echo t('terms.s9_title'); ?></h2>
            <p><?php echo t('terms.s9_p1'); ?></p>
            <p><?php echo t('terms.s9_p2'); ?></p>
            <p><?php echo t('terms.s9_p3'); ?></p>

            <h2><?php echo t('terms.s10_title'); ?></h2>
            <p><?php echo t('terms.s10_text'); ?></p>
        </div>
    </div>
</main>

<?php
$i18n = $_saved_i18n;
$i18n_lang = $_saved_lang;
include_once($root_path . "/include/footer.php");
?>
<script src="<?php echo asset("/js/script.js"); ?>"></script>
</body>
</html>
