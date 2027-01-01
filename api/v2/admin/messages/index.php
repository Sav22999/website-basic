<?php
/**
 * POST /api/v2/admin/messages - every message, for administrators.
 *
 * Body: { "login-id": "...", "token": "..." }
 *
 * The newest change first. "state" is draft, scheduled, active or ended.
 */

include_once(__DIR__ . "/../../include/bootstrap.php");

req_require_post();

$c = db();

$session = v2_require_auth($c);
v2_require_admin($session);

v2_rate_limit($c, "admin-messages", $session["user-id"], 60, 60, 60);

$table = v2_messages_table();
if (!v2_messages_available($c)) {
    api_ok(array("available" => false, "reason" => "table-missing", "table" => $table, "messages" => array()));
}

$rows = db_select($c, "SELECT * FROM `$table` ORDER BY `updated-date` DESC, `id` DESC LIMIT " . MSG_MAX_LISTED);

api_ok(array(
    "available" => true,
    "messages" => array_values(array_filter(array_map("v2_message_for_admin", $rows))),
));
?>
