<?php
/**
 * POST /api/v2/telemetry/insert
 *
 * Body (same parameters as v1, batch form):
 *   { "telemetry": [ { "notefox-account": true, "anonymous-userid": "...",
 *                      "client-datetime": "...", "language": "...",
 *                      "action": "...", "context": "...", "url": "...",
 *                      "browser": "...", "browser-version": "...",
 *                      "notefox-version": "...", "os": "...",
 *                      "other": "..." }, ... ] }
 *
 * A single event may also be sent flat (without the "telemetry" wrapper).
 *
 * No authentication is required, exactly like v1: the events are anonymous.
 *
 * One event never stops the others, or a device would send the same queue for
 * ever: the versions before 6.0 empty it only after a 200. So an event without
 * a required field (anonymous-userid, language, action, browser,
 * notefox-version) is dropped, what is too long is cut, a missing or wrong date
 * becomes now. The answer is 400 only when the body can't be read or has no
 * events in it.
 *
 * Differences with v1:
 *   - the IP is rate limited ("telemetry" bucket);
 *   - every field is cut to the size of its column here, and `client-datetime`
 *     is validated before touching a TIMESTAMP column; `server-datetime` is
 *     written by the server;
 *   - of the address only the site is saved;
 *   - at most TELEMETRY_MAX_ITEMS events for a request, the most recent ones;
 *   - the batch is written inside a transaction and the errors of the
 *     statements are actually checked (v1 ignored the result of execute()).
 */

include_once(__DIR__ . "/../../include/bootstrap.php");

req_require_post();

define("TELEMETRY_MAX_ITEMS", 1000);
define("TELEMETRY_ROWS_PER_INSERT", 100);

$c = db();

v2_rate_limit($c, "telemetry", req_ip_address(), 30, 600, 600);

$body = req_body(true); // a half emoji in one of them must not stop the others
if (isset($body["telemetry"])) {
    $items = $body["telemetry"];
} else {
    // Flat form: one single event described by the body itself.
    $items = isset($body["action"]) ? array($body) : null;
}
if (!is_array($items)) {
    api_error(ERR_MISSING_PARAMETERS);
}

$events = array();
foreach ($items as $item) {
    if (!is_array($item)) {
        continue;
    }
    $event = array(
        "notefox-account" => telemetry_flag($item, "notefox-account"),
        "anonymous-userid" => req_entry_text($item, "anonymous-userid", 50),
        "client-datetime" => req_entry_datetime($item, "client-datetime"),
        "language" => req_entry_text($item, "language", 20),
        "action" => req_entry_text($item, "action", 500),
        "context" => req_entry_text($item, "context", 500),
        "url" => req_entry_site($item, "url"),
        "browser" => req_entry_text($item, "browser", 20),
        "browser-version" => req_entry_text($item, "browser-version", 20),
        "notefox-version" => req_entry_text($item, "notefox-version", 20),
        "os" => req_entry_text($item, "os", 20),
        "other" => req_entry_text($item, "other", 65535),
    );
    if (isset($event["anonymous-userid"], $event["language"], $event["action"], $event["browser"], $event["notefox-version"])) {
        $events[] = $event;
    }
}

if (count($events) === 0) {
    api_ok(null);
}
// the queue is in the order in which the events happened
$events = array_slice($events, -TELEMETRY_MAX_ITEMS);

global $telemetry_table;
$now = getTimestamp();

try {
    db_tx($c, function ($c) use ($events, $now, $telemetry_table) {
        foreach (array_chunk($events, TELEMETRY_ROWS_PER_INSERT) as $rows) {
            if (telemetry_write($c, $telemetry_table, $rows, $now)) {
                continue;
            }
            // one of them can't be written: the others can
            foreach ($rows as $event) {
                // a date can be right on the device and not exist here (the hour skipped in March)
                telemetry_write($c, $telemetry_table, array($event), $now)
                    || telemetry_write($c, $telemetry_table, array(array("client-datetime" => $now) + $event), $now);
            }
        }
    });
} catch (Throwable $e) {
    error_log("[sav-account] telemetry/insert: " . $e->getMessage());
    api_error(ERR_INTERNAL);
}

api_ok(null);

/**
 * Writes some events with one statement. False when what they contain can't be
 * written, an exception for anything else.
 */
function telemetry_write($c, $table, $rows, $now)
{
    $values = array();
    foreach ($rows as $event) {
        array_push(
            $values,
            $event["notefox-account"],
            $event["anonymous-userid"],
            $event["client-datetime"],
            $now,
            $event["language"],
            $event["action"],
            $event["context"],
            $event["url"],
            $event["browser"],
            $event["browser-version"],
            $event["notefox-version"],
            $event["os"],
            $event["other"]
        );
    }
    $affected = db_execute(
        $c,
        "INSERT INTO `$table` (`id`, `notefox-account`, `anonymous-userid`, `client-datetime`, `server-datetime`, `language`, `action`, `context`, `url`, `browser`, `browser-version`, `notefox-version`, `os`, `other`) VALUES "
            . implode(", ", array_fill(0, count($rows), "(NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")),
        str_repeat("issssssssssss", count($rows)),
        $values
    );
    if ($affected < 0 && !req_entry_is_unwritable()) {
        throw new RuntimeException("telemetry insert failed");
    }
    return $affected >= 0;
}

/**
 * The optional `notefox-account` flag of an event (a tinyint column).
 */
function telemetry_flag($item, $key)
{
    if (!isset($item[$key])) {
        return null;
    }

    $value = $item[$key];
    if (is_bool($value)) {
        return $value ? 1 : 0;
    }
    if (is_int($value)) {
        return $value !== 0 ? 1 : 0;
    }
    if (is_string($value)) {
        return (strtolower(trim($value)) === "true" || trim($value) === "1") ? 1 : 0;
    }

    return null;
}

?>
