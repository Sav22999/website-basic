<?php
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('error' => 'Method not allowed'));
    exit;
}

include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path;

include_once($root_path . '/include/credentials.php');

if (!defined('NOTEFOX_V2_ROOT')) {
    define('NOTEFOX_V2_ROOT', $root_path);
}
include_once($root_path . '/api/v2/include/mailer.php');
include_once($root_path . '/include/altcha.php');

if (!v2_mailer_available()) {
    http_response_code(500);
    echo json_encode(array('error' => 'Mailer not available'));
    exit;
}

$config_path = $root_path . '/include/mail-config.php';
$altcha_hmac_key = '';
if (file_exists($config_path)) {
    $cfg = include $config_path;
    $altcha_hmac_key = $cfg['altcha_hmac_key'];
}

if (!empty($_POST['website'])) {
    echo json_encode(array('ok' => true));
    exit;
}

$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$topic = isset($_POST['topic']) ? trim($_POST['topic']) : '';
$topic_other = isset($_POST['topic_other']) ? trim($_POST['topic_other']) : '';
$version = isset($_POST['version']) ? trim($_POST['version']) : '';
$browser = isset($_POST['browser']) ? trim($_POST['browser']) : '';
$browser_other = isset($_POST['browser_other']) ? trim($_POST['browser_other']) : '';
$os = isset($_POST['os']) ? trim($_POST['os']) : '';
$os_other = isset($_POST['os_other']) ? trim($_POST['os_other']) : '';
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
$altcha = isset($_POST['altcha']) ? $_POST['altcha'] : '';
$browser_lang = isset($_POST['browser_lang']) ? trim($_POST['browser_lang']) : '';
$timezone = isset($_POST['timezone']) ? trim($_POST['timezone']) : '';

if ($name === '' || $email === '' || $topic === '' || $browser === '' || $message === '') {
    http_response_code(400);
    echo json_encode(array('error' => 'missing_fields'));
    exit;
}

if ($topic === 'other' && $topic_other === '') {
    http_response_code(400);
    echo json_encode(array('error' => 'missing_fields'));
    exit;
}

if ($browser === 'other' && $browser_other === '') {
    http_response_code(400);
    echo json_encode(array('error' => 'missing_fields'));
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(array('error' => 'invalid_email'));
    exit;
}

if ($altcha === '' || !altcha_verify($altcha, $altcha_hmac_key)) {
    http_response_code(400);
    echo json_encode(array('error' => 'captcha_failed'));
    exit;
}

$topic_labels = array('bug' => 'Bug', 'report' => 'Report', 'suggestion' => 'Suggestion', 'donation' => 'Donation', 'pro-features' => 'Donations & support', 'other' => 'Other');
if (!isset($topic_labels[$topic])) {
    $topic = 'other';
}
$topic_display = $topic_labels[$topic];
if ($topic === 'other' && $topic_other !== '') {
    $topic_display = 'Other: ' . $topic_other;
}

$browser_display = ucfirst($browser);
if ($browser === 'other' && $browser_other !== '') {
    $browser_display = 'Other: ' . $browser_other;
}

$os_display = '';
if ($os !== '') {
    $os_labels = array('windows' => 'Windows', 'macos' => 'macOS', 'linux' => 'Linux', 'other' => 'Other');
    $os_display = isset($os_labels[$os]) ? $os_labels[$os] : $os;
    if ($os === 'other' && $os_other !== '') {
        $os_display = 'Other: ' . $os_other;
    }
}

$date = date('d M Y, H:i');

include_once($root_path . '/include/email-layout.php');

$dev_rows = array('Received' => $date);
$details = array('Name' => $name, 'Email' => $email, 'Topic' => $topic_display, 'Version' => $version, 'Browser' => $browser_display, 'OS' => $os_display, 'Language' => $browser_lang, 'Timezone' => $timezone);
foreach ($details as $label => $value) {
    if ($value !== '') {
        $dev_rows[$label] = $value;
    }
}
$dev_mail = email_build(array(
    'title' => 'Message from the website',
    'preview' => preg_replace('/^(.{140}).*$/su', '$1…', $message),
    'name' => null,
    'text' => 'Someone wrote from the contact page.',
    'quote' => array('Topic: ' . $topic_display, $message),
    'rows' => $dev_rows,
    'about' => 'Reply to ' . $email . '.',
));

$topic_label = $topic === 'other' && $topic_other !== '' ? $topic_other : t('contact.topic_' . str_replace('-', '_', $topic));

$user_mail = email_build(array(
    'title' => email_text('contact_title'),
    'preview' => email_text('contact_preview'),
    'name' => $name,
    'text' => email_text('contact_text'),
    'quote' => array(t('contact.topic_label') . ': ' . $topic_label, $message),
    'about' => email_text('contact_about'),
));

$email_subject = 'Contact: ' . $topic_display;

$dev_sent = v2_send_email('saverio.morelli@protonmail.com', $email_subject, $dev_mail['html'], $dev_mail['text']);
$user_sent = v2_send_email($email, email_text('contact_subject'), $user_mail['html'], $user_mail['text']);

if ($dev_sent || $user_sent) {
    echo json_encode(array('ok' => true));
} else {
    http_response_code(500);
    echo json_encode(array('error' => 'send_failed'));
}
