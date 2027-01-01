<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('my.security') . " – Notefox");
app_start("security");
?>
<h1><?php echo te('my.security'); ?></h1>

<section class="settings-group" id="two-factor">
    <h2><?php echo te('my.sign_in_group'); ?></h2>
    <ul class="rows">
        <?php echo setting_row("mail", te('account.otp_title'), te('my.otp_desc'),
            '<button type="button" class="toggle" role="switch" id="otp-toggle" aria-checked="false" aria-label="' . te('account.otp_title') . '" disabled></button>'); ?>
    </ul>
    <?php echo message_box("otp-message"); ?>
    <form id="otp-form" class="settings-form hidden2" novalidate>
        <h3 id="otp-heading"></h3>
        <p id="otp-hint"></p>
        <div class="form-pair" id="otp-credentials">
            <?php
            echo field("otp-email", te('common.email'), "email", 'name="email" maxlength="320" autocomplete="username" required');
            echo field("otp-password", te('common.password'), "password", 'name="password" autocomplete="current-password" required');
            ?>
        </div>
        <?php echo field("otp-code", te('account.signup_verify_code'), "text", 'name="verification-code" data-code maxlength="64" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false"'); ?>
        <div class="btn-group">
            <button type="submit" class="btn" id="otp-submit"></button>
            <button type="button" class="btn btn--plain" id="otp-cancel"><?php echo te('common.cancel'); ?></button>
        </div>
    </form>
</section>

<section class="settings-group" id="password">
    <h2><?php echo te('account.change_password'); ?></h2>
    <p><?php echo te('my.password_desc'); ?></p>
    <?php echo message_box("password-message"); ?>
    <form id="password-form" novalidate>
        <div id="password-fields">
            <div class="form-pair">
                <?php
                echo field("password-email", te('common.email'), "email", 'name="email" maxlength="320" autocomplete="username" required');
                echo field("password-current", te('account.password_current'), "password", 'name="password" autocomplete="current-password" required');
                echo field("password-new", te('account.password_new'), "password", 'name="new-password" minlength="8" autocomplete="new-password" required');
                echo field("password-new-confirm", te('account.password_new_confirm'), "password", 'autocomplete="new-password" required');
                ?>
            </div>
            <?php echo notice("warning", "warning", te('my.keep_title'), te('my.keep_desc')); ?>
        </div>
        <?php echo field("password-code", te('account.signup_verify_code'), "text", 'name="verification-code" data-code maxlength="64" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false"'); ?>
        <div class="btn-group">
            <button type="submit" class="btn" id="password-submit"><?php echo te('account.password_send_code'); ?></button>
            <button type="button" class="btn btn--plain hidden2" id="password-resend-code"><?php echo te('account.send_new_code'); ?></button>
        </div>
    </form>
</section>
<?php
app_end("security");
page_scripts(array("my", "account"), array(), array("/js/settings.js"));
?>
</body>
</html>
