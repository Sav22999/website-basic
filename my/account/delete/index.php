<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('account.delete_title'));
app_start("account");
?>
<h1><?php echo te('my.delete_ask'); ?></h1>
<p><?php echo te('my.delete_what') . ' ' . te('my.delete_row_desc'); ?> <strong><?php echo te('my.no_undo'); ?></strong></p>
<p><button type="button" class="btn btn--secondary" id="export-notes"><?php echo icon("export", 18) . te('my.export_notes'); ?></button></p>
<?php echo message_box("delete-message"); ?>
<form id="delete-form" class="settings-form" novalidate>
    <div class="form-pair">
        <?php
        echo field("delete-email", te('common.email'), "email", 'name="email" maxlength="320" autocomplete="username" required');
        echo field("delete-password", te('common.password'), "password", 'name="password" autocomplete="current-password" required');
        ?>
    </div>
    <p><?php echo te('my.delete_how'); ?></p>
    <div class="btn-group">
        <button type="submit" class="btn btn--danger" id="delete-submit"><?php echo te('my.send_code'); ?></button>
        <a href="/my/account/" class="btn btn--plain"><?php echo te('common.cancel'); ?></a>
    </div>
</form>
<?php
app_end("account");
page_scripts(array("my"), array(), array("/js/settings.js"));
?>
</body>
</html>
