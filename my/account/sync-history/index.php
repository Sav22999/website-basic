<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('my.data') . " – Notefox");
app_start("data");
?>
<h1><?php echo te('my.data'); ?></h1>
<?php echo message_box("data-message"); ?>
<?php
echo settings_group(te('my.your_notes'),
    setting_row("export", te('my.copy_notes'), te('my.copy_notes_desc'),
        '<button type="button" class="btn btn--secondary btn--small" id="export-notes">' . te('my.export') . '</button>')
    . '<li id="space-row" class="hidden2">' . icon("camera", 20) . '<div class="row-text"><strong>' . te('my.space')
    . '</strong><span id="space-text"></span><progress id="space-bar" max="100" value="0" aria-label="' . te('my.space') . '"></progress></div></li>');
?>
<section class="settings-group hidden2" id="history-group">
    <h2><?php echo te('account.sync_history'); ?></h2>
    <p><?php echo te('my.history_desc'); ?></p>
    <ul class="rows" id="history-list"></ul>
</section>
<?php
app_end("data");
page_scripts(array("my"), array("clock"), array("/js/settings.js"));
?>
</body>
</html>
