<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
include_once($root_path . "/include/savaccount.php");
page_head(t('account.signup_title'));
auth_start();
?>
<h1><?php echo te('account.signup_heading'); ?></h1>
<p><?php echo te('my.sign_up_desc'); ?></p>
<?php echo message_box("signup-message"); ?>
<?php savaccount_box('my.or_create'); ?>
<form id="signup-form" novalidate>
    <?php
    echo field("signup-username", te('account.signup_username'), "text", 'name="username" maxlength="256" required autocomplete="nickname"');
    echo field("signup-email", te('common.email'), "email", 'name="email" maxlength="320" required autocomplete="username"', te('my.email_hint'));
    ?>
    <div class="form-pair">
        <?php
        echo field("signup-password", te('common.password'), "password", 'name="password" required autocomplete="new-password"');
        echo field("signup-password-confirm", te('account.signup_confirm_password'), "password", 'name="password-confirm" required autocomplete="new-password"');
        ?>
    </div>
    <?php echo notice("warning", "warning", te('my.lose_title'), te('my.lose_desc')); ?>
    <p class="contact-consent"><?php echo t('account.signup_consent'); ?></p>
    <button type="submit" class="btn btn--block" id="signup-submit"><?php echo te('account.signup_submit'); ?></button>
</form>
<p class="auth-other"><?php echo t('account.signup_has_account'); ?> <a href="/my/login/"><?php echo te('account.log_in'); ?></a></p>
<?php auth_end(); ?>
<?php page_scripts(array("my", "savaccount"), array(), array("/js/savaccount.js", "/js/sign-in.js")); ?>
</body>
</html>
