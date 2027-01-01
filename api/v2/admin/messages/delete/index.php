<?php
/**
 * POST /api/v2/admin/messages/delete - deletes a message for good.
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
$row = v2_message_require_row($c);

if (db_execute($c, "DELETE FROM `$table` WHERE `id` = ?", "i", array((int)$row["id"])) < 0) {
    api_error(ERR_INTERNAL);
}

api_ok(array("id" => (int)$row["id"]));
?>
