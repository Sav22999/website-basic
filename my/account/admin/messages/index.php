<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
$is_editor = isset($_GET["edit"]) || isset($_GET["copy"]);
$heading = !$is_editor ? 'message.title' : (isset($_GET["edit"]) && $_GET["edit"] !== "new" ? 'message.edit' : 'message.new');
page_head(t($heading) . " – Notefox", array("/css/admin.css"));
app_start("admin-messages");

/** One group of choices: the buttons are written by js/admin-messages.js. */
function choice_field($id, $label, $class, $hint = "")
{
    return '<div class="form-field"><strong class="form-label" id="' . $id . '-label">' . $label . '</strong>'
        . '<div class="' . $class . '" id="' . $id . '" role="group" aria-labelledby="' . $id . '-label" data-field="' . $id . '" tabindex="-1"></div>'
        . ($hint !== "" ? '<p class="field-hint">' . $hint . '</p>' : '') . '</div>';
}

function message_field($id, $label, $control)
{
    return '<div class="form-field"><label class="form-label" for="message-' . $id . '">' . $label . '</label>' . $control . '</div>';
}
?>
<?php echo admin_denied(); ?>
<div id="admin-content">
<?php if (!$is_editor): ?>
    <div class="admin-head">
        <h1><?php echo te('message.title'); ?></h1>
        <a class="btn" id="message-new" href="/my/account/admin/messages/?edit=new"><?php echo icon("plus", 18) . te('message.new'); ?></a>
    </div>
    <p><?php echo te('message.desc'); ?></p>
    <div class="chips" id="messages-filters" role="group" aria-label="<?php echo te('message.title'); ?>"></div>
    <?php echo message_box("messages-message"); ?>
    <p class="admin-count" id="messages-count" role="status"></p>
    <div id="messages-skeleton" aria-hidden="true"><?php echo str_repeat('<div class="skeleton skeleton--row"></div>', 4); ?></div>
    <ul class="rows admin-messages" id="messages"></ul>
<?php else: ?>
    <a href="/my/account/admin/messages/" class="admin-back"><?php echo icon("left", 18) . te('message.title'); ?></a>
    <h1><?php echo te($heading); ?></h1>
    <?php echo message_box("messages-message"); ?>
    <div id="messages-skeleton" aria-hidden="true"><?php echo str_repeat('<div class="skeleton skeleton--row"></div>', 4); ?></div>
    <div class="notice message-found hidden2" id="message-found"></div>
    <form class="message-editor hidden2" id="message-editor" novalidate>
        <div>
            <section class="settings-group">
                <h2><?php echo te('message.text'); ?></h2>
                <div class="form-field">
                    <div class="segments" id="kind" role="group" aria-label="<?php echo te('message.text'); ?>" data-field="kind" tabindex="-1"></div>
                    <p class="field-hint" id="kind-hint" role="status"></p>
                </div>
                <div class="form-field">
                    <div class="chips" id="texts" role="group" aria-label="<?php echo te('message.language'); ?>" data-field="texts" tabindex="-1"></div>
                    <p class="field-hint"><?php echo te('message.fallback'); ?></p>
                </div>
                <?php echo message_field("title", te('message.heading'), '<input class="form-input" type="text" id="message-title" data-field="title" maxlength="120" dir="auto" autocomplete="off">'); ?>
                <?php echo message_field("text", te('message.body'), '<textarea class="form-input" id="message-text" data-field="text" maxlength="600" rows="4" dir="auto"></textarea>'); ?>
                <div class="form-pair">
                    <?php echo message_field("button", te('message.button'), '<input class="form-input" type="text" id="message-button" data-field="button" maxlength="40" dir="auto" autocomplete="off">'); ?>
                    <?php echo message_field("url", te('message.opens'), '<input class="form-input" type="url" id="message-url" data-field="url" maxlength="500" dir="ltr" placeholder="https://" autocomplete="off">'); ?>
                </div>
            </section>
            <section class="settings-group">
                <h2><?php echo te('message.who'); ?></h2>
                <?php
                echo choice_field("products", te('message.product'), "chips");
                echo choice_field("systems", te('message.system'), "chips");
                echo choice_field("languages", te('message.language'), "chips");
                echo choice_field("account", te('message.account'), "segments");
                echo choice_field("versions", te('message.version'), "segments");
                ?>
                <div class="form-pair" id="versions-fields">
                    <?php echo message_field("version-min", te('message.version_min'), '<input class="form-input" type="text" id="message-version-min" data-field="version-min" inputmode="decimal" maxlength="19" placeholder="6.0" dir="ltr" autocomplete="off">'); ?>
                    <?php echo message_field("version-max", te('message.version_max'), '<input class="form-input" type="text" id="message-version-max" data-field="version-max" inputmode="decimal" maxlength="19" placeholder="6.0" dir="ltr" autocomplete="off">'); ?>
                </div>
            </section>
            <section class="settings-group">
                <h2><?php echo te('message.when'); ?></h2>
                <div class="form-pair">
                    <?php echo message_field("start", te('message.from'), '<input class="form-input" type="date" id="message-start" data-field="start">'); ?>
                    <?php echo message_field("end", te('message.to'), '<input class="form-input" type="date" id="message-end" data-field="end">'); ?>
                </div>
            </section>
        </div>
        <aside class="message-aside">
            <h2><?php echo te('message.preview'); ?></h2>
            <div class="message-preview" id="message-preview" inert></div>
            <h3><?php echo te('message.sees'); ?></h3>
            <ul id="message-who"></ul>
            <?php echo message_box("message-nobody"); ?>
            <p class="field-hint hidden2" id="message-closed"><?php echo te('message.closed_hint'); ?></p>
            <button type="submit" class="btn btn--block" id="message-schedule"></button>
            <button type="button" class="btn btn--plain btn--block" id="message-draft"></button>
            <p class="message-state" id="message-state" role="status" aria-live="polite"></p>
            <div class="notice message-found hidden2" id="message-conflict" role="status"></div>
            <button type="button" class="btn btn--plain btn--small hidden2" id="message-discard"><?php echo te('message.discard'); ?></button>
        </aside>
    </form>
<?php endif; ?>
</div>
<?php
app_end("admin-messages");
page_scripts(array("my", "admin", "message"), array("star", "more", "plus", "copy", "trash", "edit", "clock"), array("/js/messages.js", "/js/admin-messages.js", "/js/admin.js"));
?>
</body>
</html>
