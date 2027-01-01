<?php
/**
 * POST /api/v2/admin/messages/discard - forgets the changes to a published message
 * which have not been published yet. What is published doesn't change.
 *
 * Body: { "login-id": "...", "token": "...", "id": 12 }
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
    $stored = $row === null ? array() : v2_message_stored($row);
    if (isset($stored["pending"])) {
        unset($stored["pending"]);
        $stored["revision"] = v2_message_new_revision();
        v2_message_write($c, "UPDATE `$table` SET `content` = ? WHERE `id` = ?", "si", array(v2_message_encode($stored), $id));
    }
});

$row = v2_message_row($c, $id);
if ($row === null) {
    api_error(ERR_MISSING_PARAMETERS, array("field" => "id", "language" => null, "reason" => "not-valid"));
}

api_ok(array("message" => v2_message_for_admin($row)));
?>
