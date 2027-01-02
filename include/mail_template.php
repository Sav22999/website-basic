<?php
/*
 * The two emails of the contact form, drawn as a page of the site: a white sheet on the pink ground, dark where the mail
 * program follows the device. The pictures (images/email/) and the typeface travel inside the email, so that nothing is
 * loaded from the internet; programs that ignore the typeface show the title in their own.
 */
require_once __DIR__ . '/i18n.php';

/** name used in the HTML (cid:) => file. By day they have the pink ground: readable also where the program darkens it. */
function mail_pictures(): array
{
    $credit = 'credit-' . lang_it_en();
    $pictures = [];
    foreach (['logo', 'logo-dark', $credit, "$credit-dark"] as $name) $pictures["$name.png"] = __DIR__ . "/../images/email/$name.png";
    return $pictures;
}

function mail_picture(string $name, int $width, int $height, string $alt): string
{
    $size = "width=\"$width\" height=\"$height\" alt=\"" . h($alt) . '"';
    return "<img class=\"day\" src=\"cid:$name.png\" $size style=\"display:block;border:0;\">"
        . "<img class=\"night\" src=\"cid:$name-dark.png\" $size style=\"display:none;mso-hide:all;border:0;\">";
}

function mail_font(): string
{
    return "font-family:'Sofia Sans','Helvetica Neue',Helvetica,Arial,'Geeza Pro','Hiragino Sans','Apple SD Gothic Neo','PingFang SC',sans-serif;";
}

/**
 * $m: subject, title (two lines, the second highlighted), lead, rows (label => HTML), width (of the labels), label and
 *     text of the message, note (HTML, optional), link (address and text, at the bottom). Everything else is plain text.
 */
function mail_page(array $m): string
{
    $font = mail_font();
    $start = is_rtl() ? 'right' : 'left';
    $end = is_rtl() ? 'left' : 'right';
    // The alphabets that Sav Cipresso does not have are wider
    $wide = in_array(lang(), ['ar', 'ja', 'ko', 'zh-CN'], true);
    $size = $wide ? 38 : 58;
    $phone = $wide ? 30 : 44;
    $title = ($wide ? $font : "font-family:'Sav Cipresso','Avenir Next Condensed','Roboto Condensed','Arial Narrow','Helvetica Neue',Arial,sans-serif;")
        . "font-size:{$size}px;line-height:" . ($wide ? '1.35' : '1.15') . ';font-weight:700;';
    $typeface = $wide ? '' : "\n<style>@font-face { font-family: 'Sav Cipresso'; font-weight: 100 900; src: url('data:font/woff2;base64,"
        . base64_encode((string)file_get_contents(__DIR__ . '/../fonts/SavCipresso-Regular.woff2')) . "') format('woff2') }</style>";

    $rows = '';
    foreach ($m['rows'] as $label => $value) {
        $cell = "padding:13px 0;border-top:1px solid #E6D3D0;{$font}font-size:17px;line-height:1.35;";
        $rows .= "<tr><td class=\"ink2 line\" width=\"{$m['width']}\" align=\"$start\" valign=\"top\" style=\"{$cell}color:#5A4744;\">" . h($label) . '</td>'
            . "<td class=\"ink line\" align=\"$end\" valign=\"top\" style=\"{$cell}padding-$start:12px;font-weight:700;color:#1E1E1E;word-break:break-word;overflow-wrap:anywhere;\">$value</td></tr>\n";
    }
    $note = empty($m['note']) ? '' : "\n<p class=\"ink2\" style=\"margin:28px 0 0;{$font}font-size:16px;line-height:1.5;color:#5A4744;\">"
        . str_replace('<a ', '<a class="ink2" style="color:#5A4744;" ', $m['note']) . '</p>';

    return '<!DOCTYPE html>
<html lang="' . lang() . '" dir="' . (is_rtl() ? 'rtl' : 'ltr') . '">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<title>' . h($m['subject']) . '</title>
<style>
@media (max-width: 560px) {
    .out { padding: 0 10px !important }
    .sheet { padding: 32px 22px !important }
    .title { font-size: ' . $phone . 'px !important }
    .foot { display: block !important; width: auto !important; text-align: ' . $start . ' !important }
    .foot + .foot { padding-top: 14px !important }
}
@media (prefers-color-scheme: dark) {
    .ground { background: #0D0B0B !important }
    .sheet { background: #1E1E1E !important }
    .ink { color: #F5EDEB !important }
    .ink2 { color: #CDBDB9 !important }
    .line { border-color: #453A38 !important }
    .sel { background: #8F1800 !important; color: #F5EDEB !important }
    .field { background: #2B2523 !important }
    .day { display: none !important }
    .night { display: block !important }
}
</style>' . $typeface . '
</head>
<body class="ground" style="margin:0;padding:0;background:#FFBBBB;">
<div style="display:none;mso-hide:all;max-height:0;overflow:hidden;">' . h($m['lead']) . '</div>
<table role="presentation" class="ground" dir="' . (is_rtl() ? 'rtl' : 'ltr') . '" width="100%" cellpadding="0" cellspacing="0" style="background:#FFBBBB;"><tr><td class="out" align="center" style="padding:0 20px;">
<table role="presentation" width="620" cellpadding="0" cellspacing="0" style="width:100%;max-width:620px;">

<tr><td align="' . $start . '" style="padding:20px 0;"><a href="' . SITE_URL . url() . '" style="text-decoration:none;">' . mail_picture('logo', 178, 40, 'Sav PDF Viewer') . '</a></td></tr>

<tr><td class="sheet" align="' . $start . '" style="background:#FFFFFF;padding:48px;">
<h1 class="title ink" style="margin:0 0 20px;' . $title . 'color:#1E1E1E;">' . h($m['title'][0]) . '<br><span class="sel" style="background:#FFBBBB;color:#1E1E1E;">' . h($m['title'][1]) . '</span></h1>
<p class="ink" style="margin:0 0 30px;' . $font . 'font-size:18px;line-height:1.5;color:#1E1E1E;">' . h($m['lead']) . '</p>
<table role="presentation" class="line" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 32px;border-bottom:1px solid #E6D3D0;">
' . $rows . '</table>
<p class="ink" style="margin:0 0 10px;' . $font . 'font-size:18px;line-height:1.3;font-weight:700;color:#1E1E1E;">' . h($m['label']) . '</p>
<div class="field ink" dir="auto" style="padding:18px 20px;background:#FFF4F2;border-radius:10px;text-align:start;' . $font . 'font-size:17px;line-height:1.55;color:#1E1E1E;word-break:break-word;overflow-wrap:anywhere;">' . nl2br(h($m['text'])) . '</div>' . $note . '
</td></tr>

<tr><td style="padding:24px 0 36px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
<td class="foot" align="' . $start . '" valign="middle"><a href="' . URL_AUTHOR . '" style="text-decoration:none;">' . mail_picture('credit-' . lang_it_en(), 226, 18, (lang() === 'it' ? 'Sviluppato da' : 'Developed by') . ' Saverio Morelli') . '</a></td>
<td class="foot ink" align="' . $end . '" valign="middle" style="' . $font . 'font-size:15px;line-height:1.4;color:#1E1E1E;"><a class="ink" href="' . h($m['link'][0]) . '" style="color:#1E1E1E;">' . h($m['link'][1]) . '</a></td>
</tr></table></td></tr>

</table>
</td></tr></table>
</body>
</html>';
}

/** The same email without HTML, for the programs and the people who prefer it. */
function mail_plain(array $m): string
{
    $clean = fn(string $html): string => html_entity_decode(strip_tags(preg_replace('#<a href="(https:[^"]+)">(.*?)</a>#', '$2 ($1)', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $lines = [implode(' ', $m['title']), '', $m['lead'], ''];
    foreach ($m['rows'] as $label => $value) $lines[] = "$label: " . $clean($value);
    array_push($lines, '', $m['label'] . ':', $m['text']);
    if (!empty($m['note'])) array_push($lines, '', $clean($m['note']));
    array_push($lines, '', '-- ', 'Sav PDF Viewer', SITE_URL . url());
    return implode("\n", $lines);
}

/** To who wrote, in the language of the page. */
function mail_confirmation(array $f): array
{
    $rows = [text_of('email.topic') => h($f['topic'] === 'other' ? $f['topic_other'] : text_of('email.topic_' . $f['topic']))];
    if ($f['app_version'] !== '') $rows[text_of('email.app_version')] = h($f['app_version']);
    if ($f['os_version'] !== '') $rows[text_of('email.os_version')] = h($f['os_version']);
    return [
        'subject' => 'Sav PDF Viewer — ' . text_of('email.mail_subject'),
        'title' => [text_of('email.mail_title_1'), text_of('email.mail_title_2')],
        'lead' => fill(text_of('email.mail_text'), ['name' => $f['name']]),
        'rows' => $rows,
        'width' => '50%',
        'label' => text_of('email.description'),
        'text' => $f['description'],
        'note' => t_html('email.support', ['telegram' => URL_TELEGRAM]),
        'link' => [SITE_URL . url('privacy'), text_of('footer.privacy_policy')],
    ];
}

/** To the developer, always in English: call it after lang('en'). */
function mail_request(array $f, string $browser_lang, string $country): array
{
    $other = $f['topic'] === 'other';
    $rows = ['Name' => h($f['name']), 'Email' => '<a class="ink" href="mailto:' . h($f['user_email']) . '" style="color:#1E1E1E;">' . h($f['user_email']) . '</a>'];
    if ($other) $rows['Topic'] = h($f['topic_other']);
    if ($f['app_version'] !== '') $rows['App version'] = h($f['app_version']);
    if ($f['os_version'] !== '') $rows['Android version'] = h($f['os_version']);
    if ($country !== '') $rows['Country'] = h($country);
    if ($browser_lang !== '') $rows['Browser language'] = h($browser_lang);
    return [
        'subject' => '[' . ($other ? $f['topic_other'] : ucfirst($f['topic'])) . '] Sav PDF Viewer',
        'title' => ['New message:', text_of($other ? 'email.other' : 'email.topic_' . $f['topic'])],
        'lead' => 'From the contact form of the website. Reply to this email to answer ' . $f['name'] . '.',
        'rows' => $rows,
        'width' => '26%',
        'label' => 'Description',
        'text' => $f['description'],
        'link' => [SITE_URL . url(), 'savpdfviewer.com'],
    ];
}
