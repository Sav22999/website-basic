<?php
/**
 * POST /api/v2/admin/messages/save - creates or changes a message.
 *
 * Body:
 *   login-id, token   authentication
 *   id                the message to change; without it a new one is created
 *   status            "draft" | "scheduled"
 *   message           the content, in the format of POST /messages without "id"
 *   auto              true when the page saves by itself: it never publishes and never
 *                     changes what is published. Of a published message it writes only
 *                     the changes still to be published ("pending"), whatever else is asked
 *   base              the "revision" the page started from. When the message has another
 *                     one by now nothing is written and the answer is 409 with
 *                     data { "message" }. With "auto" it is always checked
 *   revision          the name of the new revision, chosen by the page (16-64 a-z 0-9 -)
 *   key               the name of a new message: sent twice, only one is created
 *
 * A wrong field answers 400 with data { "field", "language", "reason" }.
 */

include_once(__DIR__ . "/../../../include/bootstrap.php");

req_require_post();

$c = db();

$session = v2_require_auth($c);
v2_require_admin($session);

$body = req_body();
$is_auto = isset($body["auto"]) && $body["auto"] === true;
if ($is_auto) {
    // its own counter: saving often can't stop who publishes
    v2_rate_limit($c, "admin-messages-auto", $session["user-id"], 150, 600, 60);
} else {
    v2_rate_limit($c, "admin-messages-write", $session["user-id"], 60, 600, 600);
}

$table = v2_messages_require($c);

$status = isset($body["status"]) ? $body["status"] : null;
if ($status !== "draft" && $status !== "scheduled") {
    api_error(ERR_MISSING_PARAMETERS, array("field" => "status", "language" => null, "reason" => "not-valid"));
}
if ($is_auto) {
    $status = "draft";
}
if (isset($body["id"])) {
    v2_message_require_row($c);
}

list($message, $error) = v2_message_parse(isset($body["message"]) ? $body["message"] : null, $status === "scheduled");
if ($error !== null) {
    api_error(ERR_MISSING_PARAMETERS, $error);
}

$now = gmdate("Y-m-d H:i:s");
$key = v2_message_name(isset($body["key"]) ? $body["key"] : null);
$revision = v2_message_new_revision(isset($body["revision"]) ? $body["revision"] : null);

// array(id, is it a conflict): what the row is now decides what can be written, so it is read and written in one go
list($id, $is_conflict) = db_tx($c, function ($c) use ($table, $body, $is_auto, $status, $message, $now, $key, $revision) {
    $row = isset($body["id"]) ? v2_message_row($c, $body["id"], true) : ($key !== null ? v2_message_row_of_key($c, $key) : null);
    if ($row === null) {
        if (isset($body["id"])) {
            return array(null, false);
        }
        v2_message_write(
            $c,
            "INSERT INTO `$table` (`status`, `content`, `start-date`, `end-date`, `updated-date`, `created-date`) VALUES (?, ?, ?, ?, ?, ?)",
            "ssssss",
            array($status, v2_message_content($message, array("revision" => $revision, "key" => $key)), $message["start"], $message["end"], $now, $now)
        );
        return array($c->insert_id, false);
    }

    $id = (int)$row["id"];
    $is_known = !isset($body["id"]);
    if (($is_auto || $is_known || array_key_exists("base", $body)) && (!isset($body["base"]) || $body["base"] !== v2_message_revision($row))) {
        return array($id, true);
    }

    $stored = v2_message_stored($row);
    if ($is_auto && $row["status"] === "scheduled") {
        // written again as it is published: there is nothing left to publish
        $is_same = v2_message_content($message) === v2_message_content(array_diff_key($stored, array("revision" => 0, "key" => 0, "pending" => 0)))
            && $message["start"] === $row["start-date"] && $message["end"] === $row["end-date"];
        unset($stored["pending"]);
        if (!$is_same) {
            $stored["pending"] = $message + array("saved" => $now);
        }
        $stored["revision"] = $revision;
        v2_message_write($c, "UPDATE `$table` SET `content` = ? WHERE `id` = ?", "si", array(v2_message_encode($stored), $id));
        return array($id, false);
    }

    $beside = array("revision" => $revision, "key" => isset($stored["key"]) ? $stored["key"] : null);
    v2_message_write(
        $c,
        "UPDATE `$table` SET `status` = ?, `content` = ?, `start-date` = ?, `end-date` = ?, `updated-date` = ? WHERE `id` = ?",
        "sssssi",
        array($status, v2_message_content($message, $beside), $message["start"], $message["end"], $now, $id)
    );
    return array($id, false);
});

$row = $id === null ? null : v2_message_row($c, $id);
if ($row === null) {
    // deleted in the meantime
    api_error(ERR_MISSING_PARAMETERS, array("field" => "id", "language" => null, "reason" => "not-valid"));
}
if ($is_conflict) {
    api_error(ERR_REVISION_CONFLICT, array("message" => v2_message_for_admin($row)));
}

api_ok(array("message" => v2_message_for_admin($row)));
?>
