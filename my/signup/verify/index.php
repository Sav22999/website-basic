<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('account.signup_verify_title'));
auth_start();
?>
<h1><?php echo te('my.check_mail'); ?></h1>
<p id="verify-desc"><?php echo te('account.signup_verify_desc'); ?></p>
<?php echo message_box("verify-message"); ?>
<form id="verify-form" novalidate>
    <?php
    echo code_field("verify-code", te('account.signup_verify_code'));
    echo field("verify-password", te('common.password'), "password", 'name="password" autocomplete="current-password"', te('my.type_again'));
    ?>
    <button type="submit" class="btn btn--block" id="verify-submit"><?php echo te('account.signup_verify_submit'); ?></button>
</form>
<p class="auth-other"><a href="/my/signup/"><?php echo te('account.back_to_signup'); ?></a></p>
<?php echo code_again("resend-code"); ?>
<?php auth_end(); ?>
<?php page_scripts(array("my"), array(), array("/js/sign-in.js")); ?>
</body>
</html>
