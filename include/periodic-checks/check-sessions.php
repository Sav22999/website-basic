<?php
/**
 * Periodic cleanup of the ended sessions, with their IP addresses, as written
 * in the privacy policy. A session has ended when it has been revoked (logout,
 * password change), when it has expired or when its code has never been used.
 *
 * The statistics count the accounts signed in during the last 30 days, so an
 * ended session goes away 30 days after its sign-in. Active ones are never touched.
 * Intended to be called by a cron job.
 */

require __DIR__ . "/cron-guard.php";
global $logins_table, $tokens_table, $localhost_db, $username_db, $password_db, $database_notefox;

$BATCH = 500;
$TIME_BUDGET_SECONDS = 20;

@set_time_limit(120);
$started = microtime(true);

$c = new mysqli($localhost_db, $username_db, $password_db, $database_notefox);
if (!$c || $c->connect_errno) {
    echo json_encode(array("code" => "500", "status" => "Error", "description" => "Database connection failed"));
    exit;
}
$c->set_charset("utf8mb4");

$ended = "(`verified` IS NOT NULL AND `verified` < NOW() - INTERVAL 30 DAY AND (`status` = 2 OR (`expiry` IS NOT NULL AND `expiry` < NOW())))"
    . " OR (`status` = 0 AND `verified` IS NULL AND `verification-expiry` IS NOT NULL AND `verification-expiry` < NOW() - INTERVAL 1 DAY)";

$deleted = 0;
$remaining = false;
do {
    if (microtime(true) - $started > $TIME_BUDGET_SECONDS) {
        $remaining = true;
        break;
    }
    $rows = $c->query("SELECT `login-id` FROM `$logins_table` WHERE $ended LIMIT $BATCH");
    $ids = $rows === false ? null : array_column($rows->fetch_all(MYSQLI_ASSOC), "login-id");
    if ($ids === array()) {
        break;
    }
    $ok = $ids !== null;
    if ($ok) {
        $list = implode(",", array_map(function ($id) use ($c) {
            return "'" . $c->real_escape_string($id) . "'";
        }, $ids));
        // The token first: without its session it could not be found again
        $ok = $c->query("DELETE FROM `$tokens_table` WHERE `login-id` IN ($list)") !== false
            && $c->query("DELETE FROM `$logins_table` WHERE `login-id` IN ($list) AND ($ended)") !== false;
    }
    if (!$ok) {
        error_log("[periodic-checks] check-sessions.php: " . $c->error);
        $c->close();
        echo json_encode(array("code" => "500", "status" => "Error", "description" => "Cleanup failed"));
        exit;
    }
    $deleted += $c->affected_rows;
} while (count($ids) === $BATCH);

$c->close();
echo json_encode(array("code" => "200", "status" => "Successful", "data" => array("deleted" => $deleted, "remaining" => $remaining)));
