<?php
/**
 * The layout of every email of Notefox, in the language of who asked for it.
 *
 * Tables and inline styles, because that is what mail programs read. The <style> in the head only
 * adds the dark theme and the phone: without it the email is still complete.
 */

/**
 * The text of a key of the "email" section, in the language of the browser (or app) which made the request.
 */
function email_text($key, $values = array())
{
    global $root_path, $i18n, $i18n_lang, $i18n_dir, $i18n_supported;
    if (!function_exists("t")) {
        if (!isset($root_path) || $root_path === "") {
            $root_path = dirname(__DIR__);
        }
        include_once(__DIR__ . "/i18n.php");
    }
    return t("email." . $key, $values);
}

function email_escape($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}

/**
 * Now, written in the language of the email. In UTC: the server does not know the time zone of who reads.
 */
function email_now()
{
    global $i18n_lang;
    email_text("when");
    if (class_exists("IntlDateFormatter")) {
        $format = new IntlDateFormatter($i18n_lang === "ar" ? "ar-u-nu-latn" : $i18n_lang, IntlDateFormatter::LONG, IntlDateFormatter::SHORT, "UTC");
        $text = $format->format(time());
        if ($text !== false) {
            return $text . " (UTC)";
        }
    }
    return gmdate("Y-m-d H:i") . " (UTC)";
}

/**
 * Minutes left before $expiry ("Y-m-d H:i:s", server time).
 */
function email_minutes($expiry)
{
    return max(1, (int)ceil((strtotime($expiry) - time()) / 60));
}

function email_link($path)
{
    return "https://www.notefox.eu" . $path;
}

function email_button($text, $path, $is_main)
{
    $colors = $is_main ? "background:#ff6200;border-color:#ff6200;color:#ffffff" : "background:#ffffff;border-color:#ffffff;color:#a84000";
    return '<a href="' . email_escape(email_link($path)) . '" class="' . ($is_main ? "e-main" : "e-second") . '" style="display:inline-block;'
        . $colors . ';border-style:solid;border-width:2px;border-radius:15px;padding:9px 18px;font-size:15px;line-height:22px;font-weight:700;text-decoration:none">'
        . email_escape($text) . '</a>';
}

function email_anchor($text, $path)
{
    return '<a href="' . email_escape(email_link($path)) . '" class="e-link" style="color:#a84000;text-decoration:underline">' . email_escape($text) . '</a>';
}

/**
 * A paragraph: array(bold text, text, link text, link path). Returns array(html, plain text).
 */
function email_note($note)
{
    list($bold, $text, $anchor, $path) = array_pad($note, 4, null);
    $parts = array();
    $words = array();
    if ($bold !== null) {
        $parts[] = '<strong>' . email_escape($bold) . '</strong>';
        $words[] = $bold;
    }
    if ($text !== null) {
        $parts[] = email_escape($text);
        $words[] = $text;
    }
    if ($anchor !== null) {
        $parts[] = email_anchor($anchor, $path);
        $words[] = $anchor . ": " . email_link($path);
    }
    return array('<p class="e-text" style="margin:0;font-size:15px;line-height:1.55;color:#2b1f18">' . implode(" ", $parts) . '</p>', implode(" ", $words));
}

/**
 * Builds an email. Every text is plain text: it is escaped here.
 *
 * title, preview    the heading, and the line shown in the list of the messages
 * name              who receives it ("" when it is not known; null: no greeting and no signature, for the emails to the developer)
 * text, list        the first paragraph and its list
 * code, minutes     the code, large, and how long it is valid
 * rows              label => value
 * quote             array(label, text): what the person wrote
 * notes             paragraphs: array(bold text, text, link text, link path), all of them optional
 * box               array("title", "text", "main" => array(text, path), "second" => ..., "link" => ...)
 * button            array(text, path)
 * after             paragraphs as in notes, at the end
 * about             the last line, instead of the one about security
 *
 * Returns array("html" => ..., "text" => ...).
 */
function email_build($mail)
{
    global $i18n_lang, $i18n_dir;
    $hello = (string)$mail["name"] !== "" ? email_text("hello", array("name" => $mail["name"])) : email_text("hello_nobody");
    $has_hello = $mail["name"] !== null;
    $end = $i18n_dir === "rtl" ? "left" : "right";
    $start = $i18n_dir === "rtl" ? "right" : "left";
    $font = "font-family:'Open Sans',Arial,Helvetica,sans-serif;";
    $blocks = array();
    $plain = array($mail["title"], ($has_hello ? $hello . "\n" : "") . $mail["text"]);

    $first = '<p class="e-text" style="margin:0;font-size:16px;line-height:1.55;color:#2b1f18">' . ($has_hello ? email_escape($hello) . '<br>' : '') . email_escape($mail["text"]) . '</p>';
    if (!empty($mail["list"])) {
        $first .= '<ul class="e-text" style="margin:8px 0 0;padding:0;padding-' . $start . ':22px;font-size:16px;line-height:1.6;color:#2b1f18">';
        foreach ($mail["list"] as $item) {
            $first .= '<li>' . email_escape($item) . '</li>';
        }
        $first .= '</ul>';
        $plain[] = "- " . implode("\n- ", $mail["list"]);
    }
    $blocks[] = $first;

    if (isset($mail["code"])) {
        $valid = email_text("valid", array("minutes" => $mail["minutes"]));
        $blocks[] = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td align="center" class="e-code" style="background:#ffefe5;border-radius:15px;padding:20px 12px 16px">'
            . '<div dir="ltr" class="e-text e-digits" style="font-family:\'Source Code Pro\',Menlo,Consolas,monospace;font-size:36px;line-height:44px;font-weight:700;letter-spacing:8px;padding-left:8px;color:#2b1f18">' . email_escape($mail["code"]) . '</div>'
            . '<div class="e-soft" style="font-size:14px;line-height:22px;color:#66503f">' . email_escape($valid) . '</div></td></tr></table>';
        $plain[] = $mail["code"] . "\n" . $valid;
    }

    if (isset($mail["quote"])) {
        $blocks[] = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="e-code e-text" style="background:#ffefe5;border-radius:15px;padding:16px 18px;font-size:15px;line-height:1.55;color:#2b1f18">'
            . '<div class="e-soft" style="font-size:13px;color:#66503f">' . email_escape($mail["quote"][0]) . '</div>' . nl2br(email_escape($mail["quote"][1])) . '</td></tr></table>';
        $plain[] = $mail["quote"][0] . "\n" . $mail["quote"][1];
    }

    if (!empty($mail["rows"])) {
        $table = '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size:14px;line-height:22px">';
        $lines = array();
        foreach ($mail["rows"] as $label => $value) {
            $line = count($lines) ? "border-top:1px solid #d3cac4;" : "";
            $table .= '<tr><th scope="row" align="' . $start . '" class="e-soft e-line" style="' . $line . 'width:124px;padding:7px 0;padding-' . $end . ':12px;font-weight:400;vertical-align:top;color:#66503f">' . email_escape($label) . '</th>'
                . '<td class="e-text e-line" style="' . $line . 'padding:7px 0;font-weight:600;color:#2b1f18">' . email_escape($value) . '</td></tr>';
            $lines[] = $label . ": " . $value;
        }
        $blocks[] = $table . '</table>';
        $plain[] = implode("\n", $lines);
    }

    foreach (isset($mail["notes"]) ? $mail["notes"] : array() as $note) {
        list($blocks[], $plain[]) = email_note($note);
    }

    if (isset($mail["box"])) {
        $box = $mail["box"];
        $html = '<strong class="e-text" style="font-size:15px;line-height:24px;color:#2b1f18">' . email_escape($box["title"]) . '</strong>'
            . '<div class="e-soft" style="font-size:15px;line-height:1.5;color:#66503f">' . email_escape($box["text"]) . '</div>';
        $lines = array($box["title"], $box["text"]);
        $actions = array();
        foreach (array("main", "second") as $kind) {
            if (isset($box[$kind])) {
                $actions[] = email_button($box[$kind][0], $box[$kind][1], $kind === "main");
                $lines[] = $box[$kind][0] . ": " . email_link($box[$kind][1]);
            }
        }
        if (isset($box["link"])) {
            $actions[] = '<span style="display:inline-block;padding:11px 0;font-size:15px;line-height:22px">' . email_anchor($box["link"][0], $box["link"][1]) . '</span>';
            $lines[] = $box["link"][0] . ": " . email_link($box["link"][1]);
        }
        if ($actions) {
            $html .= '<div style="padding-top:10px">' . implode(' &nbsp; ', $actions) . '</div>';
        }
        $blocks[] = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="e-box" style="background:#f6f1ed;border-radius:15px;padding:16px 18px">' . $html . '</td></tr></table>';
        $plain[] = implode("\n", $lines);
    }

    if (isset($mail["button"])) {
        $blocks[] = email_button($mail["button"][0], $mail["button"][1], true);
        $plain[] = $mail["button"][0] . ": " . email_link($mail["button"][1]);
    }

    foreach (isset($mail["after"]) ? $mail["after"] : array() as $note) {
        list($blocks[], $plain[]) = email_note($note);
    }

    $about = isset($mail["about"]) ? $mail["about"] : email_text("about");
    $footer = !$has_hello ? email_escape($about) : '<div class="e-text" style="font-family:\'Merienda\',\'Open Sans\',Arial,sans-serif;font-size:15px;line-height:22px;padding-bottom:6px;color:#2b1f18">' . email_escape(email_text("sign")) . '</div>'
        . email_escape($about);
    if (!isset($mail["about"])) {
        $footer .= '<br>' . email_anchor(t("nav.help"), "/help/") . ' &nbsp; ' . email_anchor(t("footer.privacy"), "/privacy/") . ' &nbsp; ' . email_anchor("notefox.eu", "/");
    }
    $plain[] = ($has_hello ? email_text("sign") . "\n" : "") . $about;

    $rows = '';
    foreach ($blocks as $block) {
        $rows .= '<tr><td style="padding-top:18px;' . $font . '">' . $block . '</td></tr>';
    }

    $html = '<!DOCTYPE html><html lang="' . $i18n_lang . '" dir="' . $i18n_dir . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="color-scheme" content="light dark"><meta name="supported-color-schemes" content="light dark"><title>' . email_escape($mail["title"]) . '</title><style>'
        . ':root{color-scheme:light dark}'
        . '@media (max-width:480px){.e-page{padding:12px 8px 20px!important}.e-card{padding:22px 18px 20px!important}.e-digits{font-size:30px!important;letter-spacing:6px!important}}'
        . '@media (prefers-color-scheme:dark){.e-body,.e-page{background:#000000!important}.e-card{background:#222222!important}.e-text{color:#f7eee8!important}.e-soft{color:#cbb9ad!important}'
        . '.e-code{background:#3a2a20!important}.e-box{background:#333333!important}.e-link{color:#ffa56f!important}.e-second{background:#222222!important;border-color:#222222!important;color:#ffa56f!important}.e-line{border-color:#4d423b!important}}'
        . '</style></head>'
        . '<body class="e-body" style="margin:0;padding:0;background:#f6f1ed">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;font-size:1px;line-height:1px">' . email_escape($mail["preview"]) . str_repeat("&#847;&zwnj;&nbsp;", 60) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td align="center" class="e-page" style="background:#f6f1ed;padding:24px 16px 30px">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px"><tr><td align="' . $start . '" class="e-card" style="background:#ffffff;border-radius:15px;padding:30px 32px 26px;text-align:' . $start . '">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'
        . '<tr><td><img src="' . email_link("/images/brand/notefox-lockup.png") . '" alt="Notefox" width="139" height="38" style="display:block;border:0;width:139px;height:38px;font-size:22px;color:#ff6200"></td></tr>'
        . '<tr><td style="padding-top:20px;' . $font . '"><h1 class="e-text" style="margin:0;font-size:24px;line-height:1.3;font-weight:700;color:#2b1f18">' . email_escape($mail["title"]) . '</h1></td></tr>'
        . $rows
        . '<tr><td style="padding-top:22px;' . $font . '"><div class="e-soft e-line" style="border-top:1px solid #d3cac4;padding-top:16px;font-size:13px;line-height:20px;color:#66503f">' . $footer . '</div></td></tr>'
        . '</table></td></tr></table></td></tr></table></body></html>';

    return array("html" => $html, "text" => implode("\n\n", $plain));
}
