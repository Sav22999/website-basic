<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('my.devices') . " – Notefox");
app_start("devices");
?>
<h1><?php echo te('my.devices'); ?></h1>
<p><?php echo te('my.devices_desc'); ?></p>
<?php echo message_box("sessions-message"); ?>
<ul class="rows" id="sessions-list" aria-live="polite">
    <li class="skeleton skeleton--row" aria-hidden="true"></li>
    <li class="skeleton skeleton--row" aria-hidden="true"></li>
</ul>
<p class="hidden2" id="sessions-others"><button type="button" class="btn btn--secondary" id="revoke-others"><?php echo te('my.disconnect_others'); ?></button></p>
<?php
app_end("devices");
page_scripts(array("my"), array("laptop"), array("/js/settings.js"));
?>
</body>
</html>
