<?php
/**
 * The page of an HTTP error: $error_code is set by the page that includes this file.
 */
global $root_path, $path, $error_code, $own_button;
include_once($root_path . "/include/i18n.php");
$title = t('errors.' . $error_code . '_title');
$noindex = true;
$selected_menu = "";
$own_button = true;
include_once($root_path . "/include/header.php");
$server_side = $error_code === "500" || $error_code === "503";
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main" class="page">
    <div class="container error-page">
        <img src="/images/icon.svg" alt="" width="88" height="88">
        <p class="error-code"><?php echo te('errors.' . $error_code . '_code'); ?></p>
        <h1><?php echo te('errors.' . $error_code . '_heading'); ?></h1>
        <p class="lead"><?php echo te('errors.' . $error_code . '_message'); ?></p>
        <div class="btn-group">
            <?php if ($server_side): ?>
                <button type="button" onclick="location.reload()" class="btn"><?php echo te('errors.refresh'); ?></button>
                <a href="<?php echo $error_code === "503" ? "https://t.me/sav_projects/7" : "/help/status/"; ?>"
                   class="btn btn--secondary"><?php echo te('errors.service_status'); ?></a>
            <?php else: ?>
                <a href="<?php echo $error_code === "401" ? "/my/login/" : "/"; ?>" class="btn"><?php
                    echo $error_code === "401" ? te('account.log_in') : te('errors.go_to_homepage'); ?></a>
                <a href="/help/" class="btn btn--secondary"><?php echo te('nav.help'); ?></a>
                <a href="/my/account/notes/" class="btn btn--secondary"><?php echo te('nav.my_notes'); ?></a>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include_once($root_path . "/include/footer.php"); ?>
<script src="<?php echo asset("/js/script.js"); ?>"></script>
</body>
</html>
