<?php
global $root_path, $selected_menu, $own_button, $maintenance_bypass_active;
if (!isset($selected_menu)) {
    $selected_menu = "";
}
include_once($root_path . "/include/icons.php");
include_once($root_path . "/include/pickers.php");

function site_link($href, $slug, $label, $icon, $phone_only = false)
{
    global $selected_menu;
    $current = $slug !== "" && $selected_menu === $slug ? ' aria-current="page"' : '';
    return '<a href="' . $href . '" class="site-link' . ($phone_only ? ' site-link--phone' : '') . '"' . $current . '>'
        . icon($icon, 22) . $label . '</a>';
}

// these pages already have their own main button; any other says it with $own_button
$install_style = !empty($own_button) || in_array($selected_menu, array("install", "home", "donate", "help"), true) ? "btn--secondary" : "btn--primary";
?>
<a href="#main" class="skip-link"><?php echo te('common.skip_to_content'); ?></a>

<header class="site-header">
    <div class="site-bar">
        <a href="/" class="site-logo">
            <img class="only-light" src="/images/brand/notefox-lockup.svg" alt="Notefox" width="117" height="32">
            <img class="only-dark" src="/images/brand/notefox-lockup-dark.svg" alt="Notefox" width="117" height="32">
        </a>
        <div class="site-menu" id="site-menu">
            <nav class="site-links" aria-label="<?php echo te('nav.main'); ?>">
                <?php echo site_link("/help/", "help", te('nav.help'), "help"); ?>
                <?php echo site_link("/news/", "news", te('nav.news'), "star"); ?>
                <?php echo site_link("/donate/", "donate", te('nav.donate'), "donate"); ?>
                <?php echo site_link("/contact/", "", te('contact.heading'), "mail", true); ?>
                <?php echo site_link("/help/status/", "", te('errors.service_status'), "shield", true); ?>
            </nav>
            <div class="site-pickers">
                <?php echo language_picker(true); ?>
                <?php echo theme_picker(); ?>
            </div>
            <div class="site-actions">
                <a href="/my/account/" class="btn btn--plain when-in"<?php echo $selected_menu === "my" ? ' aria-current="page"' : ''; ?>><?php echo te('nav.account'); ?></a>
                <a href="/my/account/notes/" class="btn btn--secondary site-wide when-in"><?php echo icon("all-notes", 18) . te('nav.my_notes'); ?></a>
                <a href="/my/login/" class="btn btn--plain site-wide when-out"><?php echo te('account.log_in'); ?></a>
                <a href="/install/" class="btn <?php echo $install_style; ?> when-out"><?php echo te('nav.install'); ?></a>
            </div>
        </div>
        <a href="/my/login/" class="btn btn--secondary site-quick when-out"><?php echo te('account.log_in'); ?></a>
        <a href="/my/account/notes/" class="btn btn--secondary site-quick when-in"><?php echo te('nav.my_notes'); ?></a>
        <button type="button" class="site-toggle" aria-expanded="false" aria-controls="site-menu"
                aria-label="<?php echo te('nav.open_menu'); ?>">
            <?php echo icon("menu", 24, "icon-open") . icon("close", 24, "icon-close"); ?>
        </button>
    </div>
</header>
<?php include($root_path . "/include/maintenance-banner.php"); ?>
