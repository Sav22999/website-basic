<?php
/**
 * POST /api/v2/messages - the messages for who uses Notefox.
 *
 * No account, no parameters, no cookies: the answer is the same for everybody
 * and the device chooses what to show (language, system, version, account).
 *
 * The address of who asks is only used to limit the requests, hashed, and the
 * counter is deleted after its ten minutes.
 */

include_once(__DIR__ . "/../include/bootstrap.php");

req_require_post();

$c = db();

v2_rate_limit_expire($c, "messages", 600);
v2_rate_limit($c, "messages", req_ip_address(), 60, 600, 600);

api_ok(array("messages" => v2_messages_public($c)));
?>
