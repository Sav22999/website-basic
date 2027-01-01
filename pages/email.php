<?php
require_once __DIR__ . '/../include/contact.php';

$fields = contact_fields();
$errors = [];
$sent = false;
$failed = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = contact_errors($fields);
    if (!$errors) {
        $sent = contact_send($fields);
        $failed = !$sent;
    }
}

/** The message under a field: always in the page, so that the script can show it too. */
function field_error(string $name, array $errors): string
{
    return "<p class=\"err\" id=\"$name-error\"" . (isset($errors[$name]) ? '' : ' hidden') . '>' . icon('alert', 18)
        . '<span>' . (isset($errors[$name]) ? t($errors[$name]) : '') . '</span></p>';
}

function field_label(string $name, string $text, bool $required): string
{
    return "<label for=\"$name\"><span>" . t($text) . '</span><span class="opt">' . t($required ? 'email.required' : 'email.optional') . '</span></label>';
}

page_start([
    'page' => 'email',
    'nav' => 'help',
    'title' => t('email.title'),
    'description' => t('meta.email_desc'),
    'scripts' => $sent ? [] : ['email.js'],
    // A fixed version: the newer ones have different files and a different challenge
    'head' => $sent ? '' : '    <script src="https://cdn.jsdelivr.net/npm/altcha@2.3.0/dist/altcha.min.js" type="module" async></script>' . "\n",
]);
?>
<main id="main">
<?php if ($sent): ?>
<section class="sheet stack sent">
    <?= title('h1', 'h1', 'email.success_title') ?>

    <p class="lead"><?= t('email.success_text') ?> <strong><?= h($fields['user_email']) ?></strong></p>
    <div class="btns">
        <a class="btn" href="<?= url('help') ?>"><?= t('email.success_back') ?></a>
        <a class="btn out" href="<?= url('email') ?>"><?= t('email.success_again') ?></a>
    </div>
</section>
<?php else: ?>
<section class="sheet form2">
    <div class="side">
        <?= title('h1', '', 'email.title') ?>

        <p class="lead"><?= t('email.lead') ?></p>
        <p class="soft"><?= t_html('email.support', ['telegram' => URL_TELEGRAM]) ?></p>
    </div>
    <form id="contact" method="post" action="<?= url('email') ?>" novalidate>
        <p class="alert" id="summary" role="alert"<?= $errors || $failed ? '' : ' hidden' ?> data-text="<?= t('email.error_summary') ?>"><?= $failed ? t('email.error_send') : ($errors ? t('email.error_summary') : '') ?></p>
        <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
        <input type="hidden" name="browser_lang" id="browser_lang">
        <div class="pair">
            <div class="fld">
                <?= field_label('name', 'email.name', true) ?>

                <input id="name" name="name" type="text" autocomplete="name" required maxlength="200" value="<?= h($fields['name']) ?>" aria-describedby="name-error" aria-invalid="<?= isset($errors['name']) ? 'true' : 'false' ?>" data-empty="<?= t('email.error_name') ?>">
                <?= field_error('name', $errors) ?>

            </div>
            <div class="fld">
                <?= field_label('user_email', 'email.email_addr', true) ?>

                <input id="user_email" name="user_email" type="email" autocomplete="email" required maxlength="254" dir="ltr" value="<?= h($fields['user_email']) ?>" placeholder="<?= t('email.email_placeholder') ?>" aria-describedby="user_email-error" aria-invalid="<?= isset($errors['user_email']) ? 'true' : 'false' ?>" data-empty="<?= t('email.error_email_empty') ?>" data-wrong="<?= t('email.error_email') ?>">
                <?= field_error('user_email', $errors) ?>

            </div>
        </div>
        <fieldset class="fld" id="topic" aria-describedby="topic-error" data-empty="<?= t('email.error_topic') ?>">
            <legend><span><?= t('email.topic') ?></span><span class="opt"><?= t('email.required') ?></span></legend>
            <div class="chips">
<?php foreach (CONTACT_TOPICS as $topic): ?>
                <label class="chip"><input type="radio" name="topic" value="<?= $topic ?>" required<?= $fields['topic'] === $topic ? ' checked' : '' ?>><span><?= t($topic === 'other' ? 'email.other' : "email.topic_$topic") ?></span></label>
<?php endforeach ?>
            </div>
            <?= field_error('topic', $errors) ?>

        </fieldset>
        <div class="fld" id="other"<?= $fields['topic'] === 'other' ? '' : ' data-closed' ?>>
            <?= field_label('topic_other', 'email.topic_other_label', true) ?>

            <input id="topic_other" name="topic_other" type="text" maxlength="200" value="<?= h($fields['topic_other']) ?>" aria-describedby="topic_other-error" aria-invalid="<?= isset($errors['topic_other']) ? 'true' : 'false' ?>" data-empty="<?= t('email.error_other') ?>">
            <?= field_error('topic_other', $errors) ?>

        </div>
        <div class="fld">
            <?= field_label('description', 'email.description', true) ?>

            <textarea id="description" name="description" rows="6" required placeholder="<?= t('email.description_placeholder') ?>" aria-describedby="description-error" aria-invalid="<?= isset($errors['description']) ? 'true' : 'false' ?>" data-empty="<?= t('email.error_description') ?>"><?= h($fields['description']) ?></textarea>
            <?= field_error('description', $errors) ?>

        </div>
        <div class="pair">
            <div class="fld">
                <?= field_label('app_version', 'email.app_version', false) ?>

                <input id="app_version" name="app_version" type="text" maxlength="50" value="<?= h($fields['app_version']) ?>" placeholder="<?= t('email.app_version_placeholder', ['version' => releases()[0]['version']]) ?>" aria-describedby="app_version-hint">
                <p class="hint" id="app_version-hint"><?= t('email.app_version_help') ?></p>
            </div>
            <div class="fld">
                <?= field_label('os_version', 'email.os_version', false) ?>

                <input id="os_version" name="os_version" type="text" maxlength="50" value="<?= h($fields['os_version']) ?>" placeholder="<?= t('email.os_version_placeholder') ?>" aria-describedby="os_version-hint">
                <p class="hint" id="os_version-hint"><?= t('email.os_version_help') ?></p>
            </div>
        </div>
        <div class="fld">
            <div class="robot" id="altcha"<?= isset($errors['altcha']) ? ' data-bad' : '' ?> data-empty="<?= t('email.error_captcha') ?>">
                <altcha-widget hidefooter hidelogo challengejson="<?= h(contact_challenge()) ?>" strings="<?= h(json_encode([
                    'label' => text_of('email.captcha_label'),
                    'verifying' => text_of('email.captcha_verifying'),
                    'verified' => text_of('email.captcha_verified'),
                    'error' => text_of('email.captcha_error'),
                    'waitAlert' => text_of('email.captcha_verifying'),
                ], JSON_UNESCAPED_UNICODE)) ?>"></altcha-widget>
                <span class="soft small"><?= t('email.captcha_powered') ?> <a href="https://altcha.org">Altcha</a></span>
            </div>
            <?= field_error('altcha', $errors) ?>

        </div>
        <div class="send">
            <button class="btn" type="submit"><?= t('email.submit') ?></button>
            <p><?= t_html('email.consent', ['terms' => url('terms'), 'privacy' => url('privacy')]) ?></p>
        </div>
    </form>
</section>
<?php endif ?>
</main>
<?php page_end();
