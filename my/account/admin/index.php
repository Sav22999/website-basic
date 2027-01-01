<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('admin.stats') . " – Notefox", array("/css/admin.css"));
app_start("admin-stats");
?>
<?php echo admin_denied(); ?>
<div id="admin-content">
    <div class="admin-head">
        <h1><?php echo te('admin.stats'); ?></h1>
        <button type="button" class="btn btn--secondary btn--small" id="stats-refresh" disabled><?php echo icon("refresh", 16) . te('admin.refresh'); ?></button>
    </div>
    <p><?php echo te('admin.stats_desc'); ?> <span id="stats-updated" role="status"></span></p>
    <?php echo message_box("stats-message"); ?>
    <div class="admin-tiles" id="stats-skeleton" aria-hidden="true"><?php echo str_repeat('<div class="skeleton admin-tile-wait"></div>', 8); ?></div>
    <div id="stats"></div>
</div>
<?php
app_end("admin-stats");
page_scripts(array("my", "admin"), array("user", "clock", "sync", "laptop"), array("/js/admin.js"));
?>
</body>
</html>
