<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('my.appearance') . " – Notefox");
app_start("appearance");

function picker_choice($options, $current, $id)
{
    $html = '<select class="form-input" id="' . $id . '" aria-labelledby="' . $id . '-label">';
    foreach ($options as $value => $label) {
        $html .= '<option value="' . $value . '"' . ($value === $current ? ' selected' : '') . '>' . htmlspecialchars($label) . '</option>';
    }
    return $html . '</select>';
}

/** A card for each theme, with a small page drawn in its colours; "auto" is half and half. */
function theme_cards($themes)
{
    $html = '<div class="themes" id="theme-choice" role="radiogroup" aria-labelledby="theme-choice-label">';
    foreach ($themes as $value => $label) {
        $html .= '<label class="theme-card"><input type="radio" name="theme" value="' . $value . '" autocomplete="off"' . ($value === "auto" ? ' checked' : '') . '>'
            . '<span class="theme-preview" aria-hidden="true">';
        foreach ($value === "auto" ? array("light", "dark") : array($value) as $theme) $html .= '<i class="theme-' . $theme . '"><b></b><b></b></i>';
        $html .= '</span><span>' . htmlspecialchars($label) . '</span></label>';
    }
    return $html . '</div>';
}

/** The buttons of the formatting bar of a note: what is not checked is taken out of the bar and of "More formats". */
function format_choice()
{
    global $i18n_lang;
    $comma = $i18n_lang === "ja" || $i18n_lang === "zh-CN" ? "、" : ($i18n_lang === "ar" ? "، " : ", ");
    $formats = array(
        "history" => t('format.undo') . $comma . t('format.redo'),
        "styles" => implode($comma, array(t('format.bold'), t('format.italic'), t('format.underline'), t('format.strike'))),
        "color" => t('format.color'), "highlight" => t('format.highlight'), "bullets" => t('account.notes_ul'), "numbers" => t('account.notes_ol'),
        "link" => t('format.link'), "heading" => t('format.heading'), "code" => t('format.code'), "clear" => t('account.notes_clear_format')
    );
    $html = '<div class="format-choice" id="format-choice" role="group" aria-labelledby="format-choice-label">';
    foreach ($formats as $value => $label) {
        $html .= '<label class="check-line"><input type="checkbox" value="' . $value . '" autocomplete="off" checked><span>' . htmlspecialchars($label) . '</span></label>';
    }
    return $html . '</div>';
}

$languages = array_intersect_key(language_names(), array_flip($i18n_supported));
$themes = array("auto" => t('nav.as_system'), "light" => t('nav.theme_light'), "dark" => t('nav.theme_dark'));
?>
<h1><?php echo te('my.appearance'); ?></h1>
<?php echo settings_group(te('my.this_browser'),
    '<li>' . icon("palette", 20) . '<div class="row-text"><strong id="theme-choice-label">' . te('nav.theme') . '</strong></div>' . theme_cards($themes) . '</li>'
    . '<li>' . icon("globe", 20) . '<div class="row-text"><strong id="language-choice-label">' . te('nav.language') . '</strong></div>' . picker_choice($languages, $i18n_lang, "language-choice") . '</li>'); ?>
<p><?php echo te('my.appearance_desc'); ?></p>
<section class="settings-group">
    <h2 id="format-choice-label"><?php echo te('my.format_bar'); ?></h2>
    <?php echo format_choice(); ?>
</section>
<?php
app_end("appearance");
page_scripts(array("my"), array(), array("/js/select.js", "/js/settings.js"));
?>
</body>
</html>
