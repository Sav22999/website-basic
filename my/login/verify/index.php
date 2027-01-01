<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('account.login_verify_title'));
auth_start();
?>
<h1><?php echo te('my.check_mail'); ?></h1>
<p id="login-verify-desc"><?php echo te('account.login_verify_desc'); ?></p>
<?php echo message_box("login-verify-message"); ?>
<form id="login-verify-form" novalidate>
    <?php
    echo code_field("login-verify-code", te('account.signup_verify_code'));
    echo field("login-verify-email", te('common.email'), "email", 'name="email" maxlength="320" autocomplete="username"');
    echo field("login-verify-password", te('common.password'), "password", 'name="password" autocomplete="current-password"', te('my.type_again'));
    ?>
    <button type="submit" class="btn btn--block" id="login-verify-submit"><?php echo te('account.log_in'); ?></button>
</form>
<p class="auth-other"><a href="/my/login/"><?php echo te('my.back_sign_in'); ?></a></p>
<?php echo code_again("login-resend-code"); ?>
<?php auth_end(); ?>
<?php page_scripts(array("my"), array(), array("/js/sign-in.js")); ?>
</body>
</html>
