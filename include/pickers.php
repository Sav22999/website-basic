<?php
/**
 * Language and theme pickers, used in the header and in the footer.
 */

function language_names()
{
    return array(
        "ar" => "العربية", "de" => "Deutsch", "en" => "English", "es" => "Español", "fr" => "Français",
        "it" => "Italiano", "nl" => "Nederlands", "pl" => "Polski", "pt-BR" => "Português (BR)",
        "pt-PT" => "Português (PT)", "ru" => "Русский", "ja" => "日本語", "zh-CN" => "中文(简体)"
    );
}

function language_picker($short = false)
{
    global $i18n_lang, $i18n_supported;
    $names = language_names();
    $code = strtoupper(substr($i18n_lang, -2));
    $name = $names[$i18n_lang];
    $label = $short
        ? '<span class="picker-short">' . $code . '</span><span class="picker-long">' . $name . '</span>'
        : $name;
    $html = '<div class="picker picker--language' . ($short ? '' : ' picker--up') . '">'
        . '<button type="button" class="picker-button" aria-expanded="false" aria-label="' . te('nav.language') . ': ' . $name . '">'
        . icon("globe", 18) . $label . icon("down", 14) . '</button><div class="picker-menu">';
    foreach ($names as $lang => $label) {
        if (in_array($lang, $i18n_supported, true)) {
            $html .= '<a class="picker-item" href="?lang=' . $lang . '" lang="' . $lang . '" hreflang="' . $lang . '"'
                . ($lang === $i18n_lang ? ' aria-current="true"' : '') . '>' . $label . icon("check", 16) . '</a>';
        }
    }
    return $html . '</div></div>';
}

function theme_picker($up = false)
{
    $options = array("auto" => t('nav.as_system'), "light" => t('nav.theme_light'), "dark" => t('nav.theme_dark'));
    $html = '<div class="picker picker--theme' . ($up ? ' picker--up' : '') . '">'
        . '<button type="button" class="picker-button" aria-expanded="false">' . icon("palette", 18)
        . '<span>' . te('nav.theme') . '</span>' . icon("down", 14) . '</button>'
        . '<div class="picker-menu" role="radiogroup" aria-label="' . te('nav.theme') . '">';
    foreach ($options as $value => $label) {
        $html .= '<button type="button" class="picker-item" role="radio" aria-checked="false" data-theme-value="' . $value . '">'
            . htmlspecialchars($label) . icon("check", 16) . '</button>';
    }
    return $html . '</div></div>';
}
