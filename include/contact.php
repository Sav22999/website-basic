<?php
/*
 * The contact form: checks the request, sends it to the developer and a confirmation to who wrote it.
 * The anti-spam check is Altcha (https://altcha.org): the browser has to find the number of a signed challenge.
 */
require_once __DIR__ . '/mail_template.php';

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

const CONTACT_TOPICS = ['bug', 'problem', 'suggestion', 'feature', 'other'];

function contact_secret(): string
{
    return hash('sha256', __DIR__ . date('Y-m'));
}

function contact_challenge(): string
{
    $salt = bin2hex(random_bytes(12));
    $challenge = hash('sha256', $salt . random_int(1000, 100000));
    return json_encode([
        'algorithm' => 'SHA-256',
        'challenge' => $challenge,
        'maxnumber' => 100000,
        'salt' => $salt,
        'signature' => hash_hmac('sha256', $challenge, contact_secret()),
    ]);
}

function contact_is_human(): bool
{
    if (!empty($_POST['website'])) return false; // a field that people do not see
    $altcha = $_POST['altcha'] ?? '';
    $payload = is_string($altcha) ? json_decode(base64_decode($altcha), true) : null;
    if (!is_array($payload) || !isset($payload['salt'], $payload['number'], $payload['challenge'], $payload['signature'])
        || array_filter($payload, 'is_array')) return false;
    $check = hash('sha256', $payload['salt'] . $payload['number']);
    return hash_equals($check, (string)$payload['challenge'])
        && hash_equals(hash_hmac('sha256', $check, contact_secret()), (string)$payload['signature']);
}

/** The fields of the form, as sent. */
function contact_fields(): array
{
    $fields = [];
    foreach (['name', 'user_email', 'topic', 'topic_other', 'description', 'app_version', 'os_version'] as $name) {
        $value = $_POST[$name] ?? '';
        $fields[$name] = is_string($value) ? trim($value) : '';
    }
    return $fields;
}

/** field => key of the text that explains the error */
function contact_errors(array $f): array
{
    $errors = [];
    if ($f['name'] === '') $errors['name'] = 'email.error_name';
    if ($f['user_email'] === '') $errors['user_email'] = 'email.error_email_empty';
    elseif (!filter_var($f['user_email'], FILTER_VALIDATE_EMAIL)) $errors['user_email'] = 'email.error_email';
    if (!in_array($f['topic'], CONTACT_TOPICS, true)) $errors['topic'] = 'email.error_topic';
    elseif ($f['topic'] === 'other' && $f['topic_other'] === '') $errors['topic_other'] = 'email.error_other';
    if ($f['description'] === '') $errors['description'] = 'email.error_description';
    if (!contact_is_human()) $errors['altcha'] = 'email.error_captcha';
    return $errors;
}

function contact_country(): string
{
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    if (!$ip) return '';
    $address = 'http://ip-api.com/json/' . urlencode($ip) . '?fields=country';
    $json = @file_get_contents($address, false, stream_context_create(['http' => ['timeout' => 3]]));
    if (!$json && function_exists('curl_init')) {
        $ch = curl_init($address);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3]);
        $json = curl_exec($ch);
    }
    return $json ? (string)(json_decode($json, true)['country'] ?? '') : '';
}

function contact_send(array $f): bool
{
    // Both are on the server only, not in the repository
    if (!is_file(__DIR__ . '/../vendor/autoload.php') || !is_file(__DIR__ . '/../.mail_config.php')) return false;
    require_once __DIR__ . '/../vendor/autoload.php';
    $config = require __DIR__ . '/../.mail_config.php';
    $topic = $f['topic'] === 'other' ? $f['topic_other'] : ucfirst($f['topic']);
    $browser_lang = (is_string($_POST['browser_lang'] ?? null) ? trim($_POST['browser_lang']) : '') ?: (string)strtok($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', ',;');

    try {
        $mailer = new Mailer(Transport::fromDsn(sprintf(
            'smtps://%s:%s@%s:%d',
            urlencode($config['smtp_user']),
            urlencode($config['smtp_pass']),
            $config['smtp_host'],
            $config['smtp_port']
        )));
        $from = new Address($config['smtp_user'], $config['from_name']);
        $writer = new Address($f['user_email'], $f['name']);

        $mailer->send((new Email())
            ->from($from)
            ->to('saverio.morelli@protonmail.com')
            ->replyTo($writer)
            ->subject("[$topic] Sav PDF Viewer")
            ->html(mail_template("[$topic] Sav PDF Viewer", mail_developer_body($f['name'], $f['user_email'], $topic, $f['app_version'], $f['os_version'], $f['description'], $browser_lang, contact_country()))));

        $mailer->send((new Email())
            ->from($from)
            ->to($writer)
            ->subject('Sav PDF Viewer — Request received')
            ->html(mail_template('Sav PDF Viewer — Request received', mail_confirmation_body($f['name'], $topic, $f['app_version'], $f['os_version'], $f['description']))));
        return true;
    } catch (\Exception $e) {
        return false;
    }
}
