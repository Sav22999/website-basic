<?php
global $root_path;
include_once($root_path . "/include/i18n.php");
include_once($root_path . "/include/icons.php");
include_once($root_path . "/include/pickers.php");
include_once($root_path . "/include/release.php");
$footer_groups = array(
    "Notefox" => array(
        "/install/" => t('nav.install'),
        "/my/account/notes/" => t('footer.web_notes'),
        "/news/" => t('nav.news'),
        "/help/status/" => t('errors.service_status')
    ),
    t('nav.help') => array(
        "/help/faq/" => t('help.card_faq_title'),
        "/help/first-run/" => t('footer.first_steps'),
        "/contact/" => t('contact.heading'),
        "https://github.com/Sav22999/websites-notes/issues" => t('help.card_issue_title')
    ),
    t('footer.project') => array(
        "/about/" => t('footer.about'),
        "/donate/" => t('nav.donate'),
        "https://github.com/Sav22999/websites-notes" => t('footer.source'),
        "/docs/" => "API",
        "/logos/" => t('footer.logos')
    ),
    t('footer.rules') => array(
        "/privacy/" => t('footer.privacy'),
        "/terms/" => t('footer.terms')
    )
);
if (released("any")) {
    $footer_groups["Notefox"] = array_slice($footer_groups["Notefox"], 0, 1, true) + array("/apps/" => t('apps.menu')) + $footer_groups["Notefox"];
}
?>
<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-groups">
            <?php foreach ($footer_groups as $group => $links): ?>
                <nav class="footer-group" aria-label="<?php echo htmlspecialchars($group); ?>">
                    <strong><?php echo htmlspecialchars($group); ?></strong>
                    <?php foreach ($links as $href => $label): ?>
                        <a href="<?php echo $href; ?>"<?php if (strpos($href, "http") === 0) echo ' target="_blank" rel="noopener"'; ?>><?php echo htmlspecialchars($label); ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endforeach; ?>
        </div>
        <div class="footer-end">
            <p><a class="sm-credit" href="https://www.saveriomorelli.com/" target="_blank" rel="noopener"><?php echo te('footer.developed_by'); ?> Saverio Morelli</a></p>
            <p class="footer-free"><?php echo te(released("store") ? 'apps.footer_free' : 'footer.free'); ?></p>
            <div class="footer-pickers">
                <?php echo theme_picker(true); ?>
                <?php echo language_picker(); ?>
            </div>
        </div>
    </div>
</footer>
