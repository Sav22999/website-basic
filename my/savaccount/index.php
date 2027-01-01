<?php
header("Referrer-Policy: no-referrer");
header("Cache-Control: no-store");
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('savaccount.title'));
auth_start();
?>
<div aria-live="polite">
    <div id="savaccount-working">
        <h1>SavAccount</h1>
        <p><?php echo te('savaccount.loading'); ?></p>
    </div>

    <div id="savaccount-elsewhere" class="hidden2">
        <h1><?php echo te('savaccount.elsewhere_heading'); ?></h1>
        <?php if (released("apps")): ?>
            <p><?php echo te('my.app_desc'); ?></p>
            <a href="/my/login/" id="savaccount-app" class="btn btn--block"><?php echo te('my.app_open'); ?></a>
        <?php else: ?>
            <p><?php echo te('savaccount.elsewhere_desc'); ?></p>
        <?php endif; ?>
    </div>

    <div id="savaccount-problem" class="hidden2">
        <h1>SavAccount</h1>
        <?php echo message_box("savaccount-problem-message"); ?>
        <a href="/my/login/" id="savaccount-retry" class="btn btn--block"><?php echo te('savaccount.try_again'); ?></a>
    </div>

    <div id="savaccount-link" class="hidden2">
        <h1 id="savaccount-link-heading"></h1>
        <p id="savaccount-link-desc"></p>
        <?php echo message_box("savaccount-link-message"); ?>
        <form id="savaccount-link-form" novalidate>
            <input type="email" id="savaccount-link-email" autocomplete="username" readonly hidden>
            <?php echo field("savaccount-link-password", te('savaccount.password'), "password", 'autocomplete="current-password" required'); ?>
            <button type="submit" class="btn btn--block" id="savaccount-link-submit"></button>
        </form>
    </div>

    <div id="savaccount-signup" class="hidden2">
        <h1><?php echo te('account.signup_heading'); ?></h1>
        <p id="savaccount-signup-desc"></p>
        <?php echo message_box("savaccount-signup-message"); ?>
        <form id="savaccount-signup-form" novalidate>
            <input type="email" id="savaccount-signup-email" autocomplete="username" readonly hidden>
            <?php echo field("savaccount-signup-username", te('account.signup_username'), "text", 'maxlength="256" autocomplete="nickname" required'); ?>
            <div class="form-pair">
                <?php
                echo field("savaccount-signup-password", te('common.password'), "password", 'minlength="8" autocomplete="new-password" required');
                echo field("savaccount-signup-confirm", te('account.signup_confirm_password'), "password", 'autocomplete="new-password" required');
                ?>
            </div>
            <?php echo notice("warning", "warning", te('my.lose_title'), te('my.lose_desc')); ?>
            <p class="contact-consent"><?php echo t('account.signup_consent'); ?></p>
            <button type="submit" class="btn btn--block"><?php echo te('account.signup_submit'); ?></button>
        </form>
        <p class="auth-other"><a href="/my/login/"><?php echo te('savaccount.other_account'); ?></a></p>
    </div>
</div>
<?php auth_end(); ?>
<?php page_scripts(array("my", "savaccount"), array(), array("/js/savaccount.js")); ?>
<script>
    document.addEventListener("DOMContentLoaded", savaccountFinish);
</script>
</body>
</html>
