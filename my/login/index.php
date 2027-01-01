<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
include_once($root_path . "/include/savaccount.php");
page_head(t('account.login_title'));
auth_start();
?>
<h1><?php echo te('my.sign_in_title'); ?></h1>
<?php echo message_box("login-message"); ?>
<?php savaccount_box('my.or_notefox'); ?>
<form id="login-form" novalidate>
    <?php
    echo field("login-email", te('common.email'), "email", 'name="email" maxlength="320" required autocomplete="username"');
    echo field("login-password", te('common.password'), "password", 'name="password" required autocomplete="current-password"');
    ?>
    <label class="check-line"><input type="checkbox" id="login-stay"><span><?php echo te('my.stay'); ?></span></label>
    <button type="submit" class="btn btn--block" id="login-submit"><?php echo te('account.log_in'); ?></button>
</form>
<p class="auth-other"><?php echo t('account.login_no_account'); ?> <a href="/my/signup/"><?php echo te('my.sign_up'); ?></a></p>
<?php auth_end(); ?>
<?php page_scripts(array("my", "savaccount"), array(), array("/js/savaccount.js", "/js/sign-in.js")); ?>
</body>
</html>
