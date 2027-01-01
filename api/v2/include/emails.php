<?php
/**
 * Sav Account API v2 - email messages.
 *
 * The layout is include/email-layout.php and the texts are in lang/*.json ("email"), in the language of the request.
 * Every function takes the recipient address as it was resolved from the server side user record.
 */

include_once(dirname(dirname(dirname(__DIR__))) . "/include/email-layout.php");

/**
 * The rows with when and from where. $label and $source only when the client said what it is.
 */
function v2_email_rows($ip_address, $label = null, $source = null)
{
    $rows = array();
    if ($label !== null && in_array($source, array("addon", "web", "app"), true)) {
        $rows[email_text($label)] = email_text("source_" . $source);
    }
    $rows[email_text("when")] = email_now();
    if ($ip_address !== null && $ip_address !== "") {
        $rows[email_text("ip")] = $ip_address;
    }
    return $rows;
}

function v2_email_action($text, $path)
{
    return array(email_text($text), $path);
}

function v2_email_send($to, $subject, $mail)
{
    $built = email_build($mail);
    return v2_send_email($to, $subject, $built["html"], $built["text"]);
}

function v2_email_signup_code($to, $username, $code, $ip_address, $expiry, $new_code = false)
{
    $minutes = email_minutes($expiry);
    return v2_email_send($to, email_text("signup_subject"), array(
        "title" => email_text("signup_title"),
        "preview" => email_text("code_preview", array("code" => $code, "minutes" => $minutes)),
        "name" => $username,
        "text" => email_text("signup_text"),
        "code" => $code,
        "minutes" => $minutes,
        "notes" => array(array(null, email_text("signup_not"))),
    ));
}

function v2_email_signed_up($to, $username, $ip_address)
{
    return v2_email_send($to, email_text("created_subject"), array(
        "title" => email_text("created_title"),
        "preview" => email_text("created_preview"),
        "name" => $username,
        "text" => email_text("created_text"),
        "box" => array("title" => email_text("created_keep"), "text" => email_text("created_keep_text")),
        "button" => array(t("home.open_notes"), "/my/account/notes/"),
        "after" => array(array(null, email_text("created_not"), email_text("support"), "/contact/")),
    ));
}

function v2_email_login_code($to, $username, $code, $ip_address, $expiry, $new_code = false, $source = null)
{
    $minutes = email_minutes($expiry);
    return v2_email_send($to, email_text("login_subject"), array(
        "title" => email_text("login_title"),
        "preview" => email_text("code_preview", array("code" => $code, "minutes" => $minutes)),
        "name" => $username,
        "text" => email_text("login_text"),
        "code" => $code,
        "minutes" => $minutes,
        "rows" => v2_email_rows($ip_address, "requested_by", $source),
        "box" => array("title" => email_text("not_signing"), "text" => email_text("login_not_text"), "second" => v2_email_action("change_password", "/my/account/password/")),
    ));
}

function v2_email_logged_in($to, $username, $ip_address, $source = null)
{
    return v2_email_send($to, email_text("entered_subject"), array(
        "title" => email_text("entered_title"),
        "preview" => email_text("entered_preview"),
        "name" => $username,
        "text" => email_text("entered_text"),
        "rows" => v2_email_rows($ip_address, "from", $source),
        "box" => array(
            "title" => email_text("entered_not"),
            "text" => email_text("entered_not_text"),
            "main" => v2_email_action("change_password", "/my/account/password/"),
            "link" => v2_email_action("see_devices", "/my/account/sessions/"),
        ),
    ));
}

function v2_email_password_change_code($to, $username, $code, $ip_address, $expiry, $new_code = false)
{
    $minutes = email_minutes($expiry);
    return v2_email_send($to, email_text("password_subject"), array(
        "title" => email_text("password_title"),
        "preview" => email_text("code_inside", array("minutes" => $minutes)),
        "name" => $username,
        "text" => email_text("password_text"),
        "code" => $code,
        "minutes" => $minutes,
        "rows" => v2_email_rows($ip_address),
        "box" => array(
            "title" => email_text("not_asked"),
            "text" => email_text("password_not_text"),
            "second" => v2_email_action("change_password", "/my/account/password/"),
            "link" => v2_email_action("see_devices", "/my/account/sessions/"),
        ),
    ));
}

function v2_email_password_changed($to, $username, $ip_address)
{
    return v2_email_send($to, email_text("changed_subject"), array(
        "title" => email_text("changed_title"),
        "preview" => email_text("changed_preview"),
        "name" => $username,
        "text" => email_text("changed_text"),
        "rows" => v2_email_rows($ip_address),
        "box" => array("title" => email_text("not_done"), "text" => email_text("changed_not_text"), "main" => v2_email_action("support", "/contact/")),
    ));
}

function v2_email_otp_disable_code($to, $username, $code, $ip_address, $expiry)
{
    $minutes = email_minutes($expiry);
    return v2_email_send($to, email_text("unlock_subject"), array(
        "title" => email_text("unlock_title"),
        "preview" => email_text("code_inside", array("minutes" => $minutes)),
        "name" => $username,
        "text" => email_text("unlock_text"),
        "code" => $code,
        "minutes" => $minutes,
        "rows" => v2_email_rows($ip_address),
        "box" => array("title" => email_text("not_asked"), "text" => email_text("unlock_not_text"), "second" => v2_email_action("change_password", "/my/account/password/")),
    ));
}

function v2_email_otp_changed($to, $username, $enabled, $ip_address)
{
    $box = array("title" => email_text("not_done"), "text" => email_text($enabled ? "knows" : "off_not_text"), "main" => v2_email_action("change_password", "/my/account/password/"));
    if (!$enabled) {
        $box["link"] = v2_email_action("off_again", "/my/account/two-factor/");
    }
    return v2_email_send($to, email_text($enabled ? "on_title" : "off_title"), array(
        "title" => email_text($enabled ? "on_title" : "off_title"),
        "preview" => email_text($enabled ? "on_text" : "off_text"),
        "name" => $username,
        "text" => email_text($enabled ? "on_text" : "off_text"),
        "rows" => v2_email_rows($ip_address),
        "box" => $box,
    ));
}

function v2_email_savaccount_linked($to, $username, $linked, $ip_address)
{
    $kind = $linked ? "linked" : "unlinked";
    return v2_email_send($to, email_text($kind . "_subject"), array(
        "title" => email_text($kind . "_title"),
        "preview" => email_text($kind . "_text"),
        "name" => $username,
        "text" => email_text($kind . "_text"),
        "rows" => v2_email_rows($ip_address),
        "box" => array("title" => email_text("not_done"), "text" => email_text($linked ? "linked_not_text" : "knows"), "main" => v2_email_action("change_password", "/my/account/password/")),
    ));
}

function v2_email_delete_code($to, $username, $code, $ip_address, $expiry, $new_code = false)
{
    $minutes = email_minutes($expiry);
    return v2_email_send($to, email_text("delete_subject"), array(
        "title" => email_text("delete_title"),
        "preview" => email_text("delete_preview"),
        "name" => $username,
        "text" => email_text("delete_text"),
        "list" => array(email_text("delete_notes"), email_text("delete_shots"), email_text("delete_access")),
        "code" => $code,
        "minutes" => $minutes,
        "notes" => array(array(email_text("delete_mind"), email_text("delete_mind_text"), email_text("delete_copy"), "/help/import-export-data/")),
        "box" => array("title" => email_text("not_asked"), "text" => email_text("knows"), "second" => v2_email_action("change_password", "/my/account/password/")),
    ));
}

function v2_email_login_verification_failed($to, $username, $ip_address)
{
    return v2_email_send($to, email_text("failed_subject"), array(
        "title" => email_text("failed_title"),
        "preview" => email_text("failed_preview"),
        "name" => $username,
        "text" => email_text("failed_text"),
        "rows" => v2_email_rows($ip_address),
        "notes" => array(array(null, email_text("failed_you"))),
        "box" => array("title" => email_text("not_done"), "text" => email_text("knows"), "main" => v2_email_action("change_password", "/my/account/password/")),
    ));
}

function v2_email_deleted($to, $username)
{
    return v2_email_send($to, email_text("deleted_subject"), array(
        "title" => email_text("deleted_title"),
        "preview" => email_text("deleted_preview"),
        "name" => $username,
        "text" => email_text("deleted_text"),
        "notes" => array(array(null, email_text("deleted_thanks"))),
        "about" => email_text("deleted_about"),
    ));
}
