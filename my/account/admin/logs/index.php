<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('admin.logs') . " – Notefox", array("/css/admin.css"));
app_start("admin-logs");
$types = array("errors" => 'admin.errors', "telemetry" => 'admin.telemetry');
$periods = array(0 => 'admin.any_time', 1 => 'admin.last_24h', 7 => 'admin.last_7d', 30 => 'admin.last_30d');
?>
<?php echo admin_denied(); ?>
<div id="admin-content">
    <h1><?php echo te('admin.logs'); ?></h1>
    <div class="segments" id="logs-types" role="group" aria-label="<?php echo te('admin.logs'); ?>">
        <?php foreach ($types as $name => $key): ?>
            <button type="button" data-type="<?php echo $name; ?>" aria-pressed="<?php echo $name === "errors" ? "true" : "false"; ?>"><?php echo te($key); ?></button>
        <?php endforeach; ?>
    </div>
    <div class="admin-find">
        <label class="search-field"><?php echo icon("search", 18); ?><input type="search" id="logs-search" aria-label="<?php echo te('admin.search_errors'); ?>" placeholder="<?php echo te('admin.search_errors'); ?>" autocomplete="off" maxlength="100"></label>
        <select id="logs-days" class="form-input" aria-label="<?php echo te('admin.period'); ?>">
            <?php foreach ($periods as $days => $key): ?>
                <option value="<?php echo $days; ?>"><?php echo te($key); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="chips admin-filters" id="logs-filters"></div>
    <?php echo message_box("logs-message"); ?>
    <p class="admin-count" id="logs-count" role="status"></p>
    <div id="logs-skeleton" aria-hidden="true"><?php echo str_repeat('<div class="skeleton skeleton--row"></div>', 5); ?></div>
    <ul class="admin-logs" id="logs-list"></ul>
    <button type="button" class="btn btn--secondary hidden2" id="logs-clear"><?php echo te('admin.clear'); ?></button>
    <button type="button" class="btn btn--secondary hidden2" id="logs-more"><?php echo te('admin.more'); ?></button>
</div>
<?php
app_end("admin-logs");
page_scripts(array("my", "admin"), array("filter", "down", "copy"), array("/js/select.js", "/js/admin.js"));
?>
</body>
</html>
