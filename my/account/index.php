<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('account.dashboard_title'));
app_start("account");

function row_button($id, $label, $kind = "secondary", $class = "")
{
    return '<button type="button" class="btn btn--' . $kind . ' btn--small' . $class . '" id="' . $id . '">' . $label . '</button>';
}

?>
<h1><?php echo te('nav.account'); ?></h1>
<?php echo message_box("account-message"); ?>
<?php
echo settings_group(te('my.account_data'),
    setting_row("user", te('account.signup_username'), "", '<span class="row-value" id="account-username"></span>')
    . setting_row("mail", te('common.email'), te('my.email_desc'), "")
    . '<li id="savaccount-row" class="hidden2">' . icon("login", 20)
    . '<div class="row-text"><strong>SavAccount</strong><span>' . te('savaccount.card_desc') . '</span></div>'
    . row_button("savaccount-connect", te('savaccount.connect'), "secondary", " hidden2")
    . row_button("savaccount-unlink", te('savaccount.unlink'), "secondary", " hidden2")
    // only when the email of the SavAccount is not the one of the account (445)
    . '<form id="savaccount-connect-form" class="row-form hidden2" novalidate><div class="form-pair">'
    . field("savaccount-connect-email", te('common.email'), "email", 'maxlength="320" autocomplete="username" required')
    . field("savaccount-connect-password", te('savaccount.password'), "password", 'autocomplete="current-password" required')
    . '</div><button type="submit" class="btn btn--small">' . te('savaccount.link') . '</button></form></li>'
    . setting_row("help", te('my.support_code'), te('my.support_code_desc'), row_button("copy-login-id", te('account.login_id_copy'))));

echo settings_group(te('my.disconnect'),
    setting_row("logout", te('my.from_browser'), te('my.from_browser_desc'), row_button("logout-button", te('my.disconnect')))
    . setting_row("laptop", te('my.from_all'), te('my.from_all_desc'), row_button("logout-all-button", te('my.disconnect_all'))));

echo settings_group(te('account.delete_account'),
    setting_row("trash", te('my.delete_row'), te('my.delete_row_desc'),
        '<a href="/my/account/delete/" class="btn btn--danger-soft btn--small">' . te('my.delete_button') . '</a>'));
app_end("account");
page_scripts(array("my", "savaccount", "account"), array(), array("/js/savaccount.js", "/js/settings.js"));
?>
</body>
</html>
