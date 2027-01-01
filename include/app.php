<?php
/**
 * The pages behind the sign-in: the frame of the sign-in pages (auth_*) and the
 * one of the notes and of the settings (app_*).
 *
 * A page includes this file, calls page_head(), and writes its content between
 * the *_start() and the *_end() function.
 */
global $root_path;
include_once($root_path . "/include/i18n.php");
include_once($root_path . "/include/icons.php");
include_once($root_path . "/include/pickers.php");
include_once($root_path . "/include/release.php");

function page_head($page_title, $more_styles = array())
{
    global $root_path, $title, $noindex, $styles, $canonical_path;
    $title = $page_title;
    $noindex = true;
    $styles = array_merge(array("/css/account.css"), $more_styles);
    $canonical_path = preg_replace('/index\.php$/', '', $_SERVER['SCRIPT_NAME']);
    include_once($root_path . "/include/header.php");
}

function brand_link($class)
{
    return '<a href="/" class="' . $class . '">'
        . '<img class="only-light" src="/images/brand/notefox-lockup.svg" alt="Notefox" width="117" height="32">'
        . '<img class="only-dark" src="/images/brand/notefox-lockup-dark.svg" alt="Notefox" width="117" height="32"></a>';
}

/**
 * The texts and the icons used by the scripts, then the scripts.
 * $sections: sections of the language file. $icons: names for appIcon().
 */
function page_scripts($sections, $icons, $scripts)
{
    global $i18n_lang;
    $texts = array();
    foreach (array_merge(array("js", "err"), $sections) as $section) {
        $texts[$section] = t($section);
    }
    $texts["common"] = array("cancel" => t('common.cancel'), "download" => t('common.download'));
    if (!isset($texts["account"])) {
        $texts["account"] = array("log_in" => t('account.log_in'));
    }
    $drawn = array();
    foreach (array_merge(array("info", "warning", "check", "close"), $icons) as $name) {
        $drawn[$name] = icon($name, 20);
    }
    $flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
    echo '<script>window.NOTEFOX_TEXT = ' . json_encode($texts, $flags) . ';window.NOTEFOX_ICONS = ' . json_encode($drawn, $flags) . ';</script>' . "\n";
    foreach (array_merge(array("/js/script.js", "/js/account.js"), $scripts) as $script) {
        echo '<script src="' . asset($script) . '"></script>' . "\n";
    }
}

function message_box($id)
{
    return '<div id="' . $id . '" class="form-message hidden2" role="alert"></div>';
}

function notice($kind, $icon, $heading, $text)
{
    return '<div class="notice notice--' . $kind . '">' . icon($icon, 20)
        . '<div><strong>' . $heading . '</strong><span>' . $text . '</span></div></div>';
}

/**
 * One field: label, control, and a line under it when there is something to say.
 * Without "required" it stays hidden until a script needs it.
 */
function field($id, $label, $type, $attributes = "", $hint = "")
{
    $hidden = strpos($attributes, "required") === false ? ' hidden2' : '';
    return '<div class="form-field' . $hidden . '" id="' . $id . '-field"><label class="form-label" for="' . $id . '">' . $label . '</label>'
        . '<input class="form-input" type="' . $type . '" id="' . $id . '" ' . $attributes
        . ($hint !== "" ? ' aria-describedby="' . $id . '-hint"' : '') . '>'
        . ($hint !== "" ? '<p class="field-hint" id="' . $id . '-hint">' . $hint . '</p>' : '') . '</div>';
}

function code_field($id, $label, $name = "verification-code")
{
    return field($id, $label, "text", 'name="' . $name . '" data-code maxlength="64" required autocomplete="one-time-code" autocapitalize="characters" spellcheck="false"');
}

/** "It doesn't arrive?" with the button for a new code. */
function code_again($button_id)
{
    return '<div class="notice notice--info">' . icon("info", 20) . '<div><strong>' . te('my.no_code') . '</strong><span>'
        . te('my.no_code_desc') . '</span><button type="button" class="btn btn--white btn--small" id="' . $button_id . '">'
        . te('account.send_new_code') . '</button></div></div>';
}

function auth_start()
{
    global $root_path;
    $points = array(
        array("website", 'my.same_title', 'my.same_desc'),
        array("laptop", 'my.anywhere_title', 'my.anywhere_desc'),
        array("lock", 'my.encrypted_title', 'my.encrypted_desc')
    );
    ?>
    <body class="auth-page">
    <a href="#main" class="skip-link"><?php echo te('common.skip_to_content'); ?></a>
    <?php include($root_path . "/include/maintenance-banner.php"); ?>
    <div class="auth">
        <div class="auth-side">
            <?php echo brand_link("auth-logo"); ?>
            <p class="auth-claim"><?php echo preg_replace('/[!！\s\x{00A0}]+$/u', '', t('home.subtitle')); ?></p>
            <ul class="auth-points">
                <?php foreach ($points as $point): ?>
                    <li><?php echo icon($point[0], 22); ?><div><strong><?php echo te($point[1]); ?></strong><span><?php echo te($point[2]); ?></span></div></li>
                <?php endforeach; ?>
            </ul>
            <a href="/help/" class="auth-help"><?php echo te('nav.help'); ?></a>
        </div>
        <main id="main" class="auth-main">
            <div class="auth-box">
    <?php
}

function auth_end()
{
    ?>
            </div>
            <div class="auth-foot">
                <?php echo language_picker() . theme_picker(true); ?>
                <a href="/privacy/"><?php echo te('footer.privacy'); ?></a>
                <a href="/terms/"><?php echo te('footer.terms'); ?></a>
            </div>
        </main>
    </div>
    <?php
}

/**
 * $section: "notes", one of the sections of the settings, or an administrators' page ("admin-*").
 */
function app_start($section)
{
    global $root_path;
    $in_settings = $section !== "notes"; // the frame with a column of its own
    $links = array(
        "notes" => array("/my/account/notes/", "all-notes", 'my.all_notes'),
        "sites" => array("/my/account/notes/#sites", "website", 'my.sites'),
        "folders" => array("/my/account/notes/#folders", "folder", 'my.folders'),
        "settings" => array("/my/account/", "settings", 'my.settings'),
        // seen only when requireSession() finds an administrator; what matters is the check of the server
        "admin" => array("/my/account/admin/", "tool", 'admin.title', 'admin.tab')
    );
    $current = strpos($section, "admin-") === 0 ? "admin" : ($in_settings ? "settings" : "notes");
    ?>
    <body class="app-page app-page--<?php echo $in_settings ? "settings" : "notes"; ?>" data-section="<?php echo $section; ?>">
    <a href="#main" class="skip-link"><?php echo te('common.skip_to_content'); ?></a>
    <?php include($root_path . "/include/maintenance-banner.php"); ?>
    <div class="app">
        <div class="app-side">
            <?php echo brand_link("app-logo"); ?>
            <a href="/my/account/notes/#new" class="btn app-new" title="<?php echo te('my.new_note'); ?>"><?php echo icon("plus", 18) . te('my.new_note'); ?></a>
            <nav class="app-links" aria-label="<?php echo te('nav.main'); ?>">
                <?php foreach ($links as $name => $link): ?>
                    <?php if ($name === "folders") echo '<div class="app-fold">'; ?>
                    <a href="<?php echo $link[0]; ?>" class="app-link" title="<?php echo te($link[2]); ?>" data-nav="<?php echo $name; ?>"<?php if ($name === $current) echo ' aria-current="page"'; ?>><?php
                        echo icon($link[1], 20); ?><span><?php echo te($link[2]); ?></span><small data-count="<?php echo $name; ?>"></small></a>
                    <?php if ($name === "folders"): ?>
                        <button type="button" class="icon-button hidden2" id="app-fold" aria-expanded="false" aria-controls="app-folders" aria-label="<?php echo te($link[2]); ?>"><?php echo icon("right", 18); ?></button></div>
                        <div class="app-folders hidden2" id="app-folders"></div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
            <div class="app-side-end">
                <a href="/my/account/notes/" class="app-sync" id="app-sync"><?php echo icon("sync", 20); ?><span><strong id="app-sync-state"><?php echo te('my.synced'); ?></strong><small id="app-sync-time"></small></span></a>
                <div class="app-user"><a href="/my/account/" class="app-account" id="app-account" title="<?php echo te('nav.account'); ?>"><?php
                    echo icon("user", 20); ?><strong id="app-username"><?php echo te('nav.account'); ?></strong><?php echo icon("right", 16, "app-go"); ?></a><a href="/help/" class="icon-button" aria-label="<?php echo te('nav.help'); ?>" title="<?php echo te('nav.help'); ?>"><?php echo icon("help", 20); ?></a></div>
            </div>
        </div>
    <?php if ($in_settings) settings_start($section); ?>
    <?php
    $GLOBALS["app_tabs"] = array($links, $current);
}

/**
 * The settings have their own column, and so do the pages of the administrators ("admin-*").
 */
function settings_start($section)
{
    $is_admin = strpos($section, "admin-") === 0;
    $heading = $is_admin ? 'admin.title' : 'my.settings';
    $sections = $is_admin ? array(
        "admin-stats" => array("/my/account/admin/", "chart", 'admin.stats', ""),
        "admin-logs" => array("/my/account/admin/logs/", "page", 'admin.logs', ""),
        "admin-messages" => array("/my/account/admin/messages/", "chat", 'message.title', "")
    ) : array(
        "account" => array("/my/account/", "user", 'nav.account', ""),
        "security" => array("/my/account/security/", "shield", 'my.security', 'my.security_short'),
        "devices" => array("/my/account/sessions/", "laptop", 'my.devices', 'my.devices_short'),
        "data" => array("/my/account/sync-history/", "sync", 'my.data', 'my.data_short'),
        "appearance" => array("/my/account/appearance/", "palette", 'my.appearance', 'my.appearance_short')
    );
    ?>
        <div class="app-top">
            <?php if ($section === "account" || $is_admin): ?>
                <strong><?php echo te($heading); ?></strong>
            <?php else: ?>
                <a href="/my/account/" class="app-back"><?php echo icon("left", 20) . te('my.settings'); ?></a>
            <?php endif; ?>
            <a href="/help/"><?php echo te('nav.help'); ?></a>
        </div>
        <nav class="settings-nav" aria-label="<?php echo te($heading); ?>">
            <strong><?php echo te($heading); ?></strong>
            <?php foreach ($sections as $name => $item): ?>
                <a href="<?php echo $item[0]; ?>" data-settings="<?php echo $name; ?>"<?php if ($name === $section) echo ' aria-current="page"'; ?>><?php
                    echo icon($item[1], 20); ?><span><?php echo te($item[2]); ?><?php if ($item[3] !== "") echo '<small>' . te($item[3]) . '</small>'; ?></span><?php echo icon("right", 18, "settings-go"); ?></a>
            <?php endforeach; ?>
        </nav>
        <main id="main" class="settings-main">
            <div class="settings-content">
    <?php
}

function app_end($section)
{
    list($links, $current) = $GLOBALS["app_tabs"];
    if ($section !== "notes") {
        echo '</div></main>';
    }
    ?>
        <nav class="app-tabs" aria-label="<?php echo te('nav.main'); ?>">
            <?php foreach ($links as $name => $link): ?>
                <a href="<?php echo $link[0]; ?>" data-nav="<?php echo $name; ?>"<?php if ($name === $current) echo ' aria-current="page"'; ?>><?php echo icon($link[1], 22); ?><span><?php echo te(isset($link[3]) ? $link[3] : $link[2]); ?></span></a>
            <?php endforeach; ?>
        </nav>
    </div>
    <?php
}

/** A group of rows with its heading; the rows come from setting_row(). */
function settings_group($heading, $rows, $id = "")
{
    // with an id it stays hidden until a script shows it
    return '<section class="settings-group' . ($id !== "" ? ' hidden2" id="' . $id : '') . '"><h2>' . $heading . '</h2><ul class="rows">' . $rows . '</ul></section>';
}

/** One row: icon, name, explanation, and what is on its right side. */
function setting_row($icon, $name, $text, $end, $id = "")
{
    return '<li' . ($id !== "" ? ' id="' . $id . '"' : '') . '>' . icon($icon, 20) . '<div class="row-text"><strong>' . $name . '</strong>'
        . ($text !== "" ? '<span>' . $text . '</span>' : '') . '</div>' . $end . '</li>';
}

/** What an administrator's page shows to anybody else. */
function admin_denied()
{
    return '<div class="hidden2" id="admin-denied"><h1>' . te('admin.title') . '</h1>'
        . notice("info", "lock", te('admin.only_admins'), te('admin.only_admins_desc'))
        . '<p><a href="/my/account/" class="btn btn--secondary">' . te('admin.to_account') . '</a></p></div>';
}
