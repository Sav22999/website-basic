<?php
/**
 * POST /api/v2/error-logs/insert
 *
 * Body (same parameters as v1, batch form):
 *   { "error-logs": [ { "datetime": "...", "context": "...", "error": "...",
 *                       "url": "...", "notefox-version": "...",
 *                       "anonymous-userid": "...", "count": 3 }, ... ] }
 *
 * A single log may also be sent flat (without the "error-logs" wrapper).
 * "count" is optional: how many times the same log happened (1-100000).
 *
 * No authentication is required, exactly like v1.
 *
 * One log never stops the others, or a device would send the same queue for
 * ever: the versions before 6.0 empty it only after a 200. So a log without a
 * text is dropped, what is too long is cut, a missing or wrong date becomes
 * now. The answer is 400 only when the body can't be read or has no logs in it.
 *
 * Differences with v1:
 *   - the IP is rate limited ("error-logs" bucket), v1 accepted an unlimited
 *     number of logs from anybody;
 *   - every field is cut to the size of its column here, and `datetime` is
 *     validated before touching a TIMESTAMP column;
 *   - of the address only the site is saved;
 *   - what isn't an error is dropped, and the equal logs of a request become
 *     one row, with " (×N)" at the end of the text and the date of the first;
 *   - at most ERROR_LOGS_MAX_ITEMS rows for a request, the most recent ones;
 *   - the batch is written inside a transaction and the errors of the
 *     statements are actually checked (v1 ignored the result of execute()).
 */

include_once(__DIR__ . "/../../include/bootstrap.php");

req_require_post();

define("ERROR_LOGS_MAX_ITEMS", 200); // all that a device keeps from 5.0.0.3 on; before there was no limit
define("ERROR_LOGS_MAX_COUNT", 100000);
define("ERROR_LOGS_MAX_TEXT", 65535);

$c = db();

v2_rate_limit($c, "error-logs", req_ip_address(), 30, 600, 600);

$body = req_body(true); // a half emoji in one of them must not stop the others
if (isset($body["error-logs"])) {
    $items = $body["error-logs"];
} else {
    // Flat form: one single log described by the body itself.
    $items = isset($body["context"]) || isset($body["error"]) ? array($body) : null;
}
if (!is_array($items)) {
    api_error(ERR_MISSING_PARAMETERS);
}

$logs = array();
foreach ($items as $item) {
    $error = is_array($item) ? req_entry_text($item, "error", ERROR_LOGS_MAX_TEXT) : null;
    if ($error === null || error_logs_is_noise($item)) {
        continue;
    }
    $context = req_entry_text($item, "context", 500);
    $log = array(
        "local-date" => req_entry_datetime($item, "datetime"),
        "context" => $context !== null ? $context : "unknown",
        "error" => $error,
        "url" => req_entry_site($item, "url"),
        "notefox-version" => req_entry_text($item, "notefox-version", 20),
        "anonymous-userid" => req_entry_text($item, "anonymous-userid", 50),
    );
    $count = error_logs_count($item);

    $same = $log;
    unset($same["local-date"]);
    $key = serialize($same);
    if (isset($logs[$key])) {
        $logs[$key]["count"] += $count;
        $logs[$key]["local-date"] = min($logs[$key]["local-date"], $log["local-date"]);
    } else {
        $logs[$key] = $log + array("count" => $count);
    }
}

if (count($logs) === 0) {
    api_ok(null);
}
// the queue is in the order in which the errors happened
$logs = array_slice(array_values($logs), -ERROR_LOGS_MAX_ITEMS);

global $error_logs_table;
$now = getTimestamp();

try {
    db_tx($c, function ($c) use ($logs, $now, $error_logs_table) {
        foreach ($logs as $log) {
            // a date can be right on the device and not exist here (the hour skipped in March)
            foreach (array($log["local-date"], $now) as $date) {
                $affected = db_execute(
                    $c,
                    "INSERT INTO `$error_logs_table` (`id`, `local-date`, `inserted-date`, `context`, `error`, `url`, `notefox-version`, `anonymous-userid`) VALUES (NULL, ?, ?, ?, ?, ?, ?, ?)",
                    "sssssss",
                    array(
                        $date,
                        $now,
                        $log["context"],
                        error_logs_text($log["error"], $log["count"]),
                        $log["url"],
                        $log["notefox-version"],
                        $log["anonymous-userid"],
                    )
                );
                if ($affected >= 0) {
                    break;
                }
                if (!req_entry_is_unwritable()) {
                    throw new RuntimeException("error log insert failed");
                }
            }
        }
    });
} catch (Throwable $e) {
    error_log("[sav-account] error-logs/insert: " . $e->getMessage());
    api_error(ERR_INTERNAL);
}

api_ok(null);

/**
 * Up to 5.1 the add-on writes this every five minutes when no page of Notefox
 * is open: it isn't an error.
 */
function error_logs_is_noise($item)
{
    return isset($item["context"]) && is_string($item["context"]) && trim($item["context"]) === "background.js::syncUpdateFromServer"
        && trim((string)$item["error"]) === "{}";
}

/**
 * How many times the log happened. A wrong number counts as one: it isn't a
 * reason to refuse the errors of a device.
 */
function error_logs_count($item)
{
    return isset($item["count"]) && is_int($item["count"]) && $item["count"] > 1
        ? min($item["count"], ERROR_LOGS_MAX_COUNT)
        : 1;
}

/**
 * The text with " (×N)" when the log happened more than once, always within
 * the size of the column.
 */
function error_logs_text($text, $count)
{
    if ($count < 2) {
        return $text;
    }
    $suffix = " (×" . $count . ")";
    return mb_strcut($text, 0, ERROR_LOGS_MAX_TEXT - strlen($suffix), "UTF-8") . $suffix;
}

?>
