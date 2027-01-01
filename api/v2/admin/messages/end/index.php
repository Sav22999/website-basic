<?php
/**
 * POST /api/v2/admin/messages/end - ends now a message which is being shown.
 *
 * Body: { "login-id": "...", "token": "...", "id": 12 }
 *
 * A message which has not begun goes back to the drafts instead, with the changes
 * which had not been published yet.
 */

include_once(__DIR__ . "/../../../include/bootstrap.php");

req_require_post();

$c = db();

$session = v2_require_auth($c);
v2_require_admin($session);

v2_rate_limit($c, "admin-messages-write", $session["user-id"], 60, 600, 600);

$table = v2_messages_require($c);
$id = (int)v2_message_require_row($c)["id"];

db_tx($c, function ($c) use ($table, $id) {
    $row = v2_message_row($c, $id, true);
    $now = gmdate("Y-m-d H:i:s");
    $state = $row === null ? null : v2_message_state($row, $now);
    if ($state !== "active" && $state !== "scheduled") {
        return;
    }
    $stored = v2_message_stored($row);
    $beside = array("revision" => v2_message_new_revision(), "key" => isset($stored["key"]) ? $stored["key"] : null);
    if ($state === "active") {
        $stored["revision"] = $beside["revision"];
        v2_message_write($c, "UPDATE `$table` SET `content` = ?, `end-date` = ?, `updated-date` = ? WHERE `id` = ?", "sssi", array(v2_message_encode($stored), $now, $now, $id));
        return;
    }
    $draft = isset($stored["pending"]) ? $stored["pending"] : $stored + array("start" => $row["start-date"], "end" => $row["end-date"]);
    unset($draft["saved"], $draft["pending"], $draft["revision"], $draft["key"]);
    v2_message_write(
        $c,
        "UPDATE `$table` SET `status` = 'draft', `content` = ?, `start-date` = ?, `end-date` = ?, `updated-date` = ? WHERE `id` = ?",
        "ssssi",
        array(v2_message_content($draft, $beside), $draft["start"], $draft["end"], $now, $id)
    );
});

$row = v2_message_row($c, $id);
if ($row === null) {
    api_error(ERR_MISSING_PARAMETERS, array("field" => "id", "language" => null, "reason" => "not-valid"));
}

api_ok(array("message" => v2_message_for_admin($row)));
?>
