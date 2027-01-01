<?php
/**
 * Periodic cleanup of the telemetry, as written in the privacy policy:
 *   - deletes the events older than 12 months;
 *   - keeps only the site of the older addresses ("https://example.com"), never the page.
 * Intended to be called by a cron job. It works in small batches and within a
 * time budget: when the answer says "remaining": true, the next run carries on.
 */

require __DIR__ . "/cron-guard.php";
global $telemetry_table, $localhost_db, $username_db, $password_db, $database_notefox;

$BATCH = 1000;
$TIME_BUDGET_SECONDS = 20;

@set_time_limit(120);
$started = microtime(true);

$c = new mysqli($localhost_db, $username_db, $password_db, $database_notefox);
if (!$c || $c->connect_errno) {
    echo json_encode(array("code" => "500", "status" => "Error", "description" => "Database connection failed"));
    exit;
}
$c->set_charset("utf8mb4");

$queries = array(
    "deleted" => "DELETE FROM `$telemetry_table` WHERE `server-datetime` < NOW() - INTERVAL 12 MONTH LIMIT $BATCH",
    "shortened" => "UPDATE `$telemetry_table` SET `url` = SUBSTRING_INDEX(`url`, '/', 3) WHERE `url` LIKE 'http%://%/%' LIMIT $BATCH",
);
$done = array("deleted" => 0, "shortened" => 0);
$remaining = false;

foreach ($queries as $name => $sql) {
    do {
        if (microtime(true) - $started > $TIME_BUDGET_SECONDS) {
            $remaining = true;
            break;
        }
        if ($c->query($sql) === false) {
            error_log("[periodic-checks] check-telemetry.php: " . $c->error);
            $c->close();
            echo json_encode(array("code" => "500", "status" => "Error", "description" => "Cleanup failed"));
            exit;
        }
        $affected = $c->affected_rows;
        $done[$name] += $affected;
    } while ($affected === $BATCH);
}

$c->close();
echo json_encode(array("code" => "200", "status" => "Successful", "data" => $done + array("remaining" => $remaining)));
