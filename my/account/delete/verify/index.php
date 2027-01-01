<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('account.delete_verify_title'));
app_start("account");
?>
<h1><?php echo te('account.delete_verify_heading'); ?></h1>
<p><?php echo te('account.delete_verify_desc'); ?> <strong><?php echo te('my.no_undo'); ?></strong></p>
<?php echo message_box("delete-verify-message"); ?>
<form id="delete-verify-form" class="settings-form" novalidate>
    <?php echo code_field("delete-verify-code", te('account.delete_verify_code'), "deleting-code"); ?>
    <div class="form-pair">
        <?php
        echo field("delete-verify-email", te('common.email'), "email", 'name="email" maxlength="320" autocomplete="username"');
        echo field("delete-verify-password", te('common.password'), "password", 'name="password" autocomplete="current-password"', te('my.type_again'));
        ?>
    </div>
    <div class="btn-group">
        <button type="submit" class="btn btn--danger" id="delete-verify-submit"><?php echo te('account.delete_verify_submit'); ?></button>
        <a href="/my/account/" class="btn btn--plain"><?php echo te('common.cancel'); ?></a>
    </div>
</form>
<?php echo code_again("delete-resend-code"); ?>
<?php
app_end("account");
page_scripts(array("my"), array(), array("/js/settings.js"));
?>
</body>
</html>
