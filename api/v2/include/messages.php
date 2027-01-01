<?php
/**
 * Sav Account API v2 - messages from the developers to who uses Notefox.
 *
 * An administrator writes them (admin/messages/*), every product downloads the
 * same list (messages/) and chooses ON THE DEVICE what to show: language,
 * system, version and account are never sent here.
 *
 * Texts are always plain text. The table can be declared in
 * include/credentials.php ($messages_table); block 15 of
 * install/migration.sql creates it. Without it the list is empty.
 */

define("MSG_DEFAULT_TABLE", "sav_messages");
define("MSG_MAX_PUBLIC", 20);
define("MSG_MAX_LISTED", 200);
define("MSG_MAX_TITLE", 120);
define("MSG_MAX_TEXT", 600);
define("MSG_MAX_BUTTON", 40);
define("MSG_MAX_URL", 500);
define("MSG_MAX_LANGUAGES", 60);

function v2_messages_table()
{
    global $messages_table;
    return isset($messages_table) && is_string($messages_table) && $messages_table !== "" ? $messages_table : MSG_DEFAULT_TABLE;
}

function v2_messages_available($c)
{
    return db_has_table($c, v2_messages_table());
}

/** The values the products know. An empty list in a message means all of them. */
function v2_messages_choices()
{
    return array(
        "kind" => array("news", "warning", "important"),
        "products" => array("firefox", "chrome", "edge", "safari", "web", "mobile", "desktop"),
        "systems" => array("windows", "macos", "linux", "android", "ios"),
        "account" => array("all", "with", "without"),
    );
}

function v2_message_language_valid($code)
{
    return is_string($code) && preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})?$/D', $code) === 1;
}

/**
 * 6.10 is after 6.9, and 6.0 is the same as 6.0.0.
 */
function v2_message_version_compare($a, $b)
{
    $a = array_map("intval", explode(".", $a));
    $b = array_map("intval", explode(".", $b));
    for ($i = 0; $i < max(count($a), count($b)); $i++) {
        $difference = (isset($a[$i]) ? $a[$i] : 0) - (isset($b[$i]) ? $b[$i] : 0);
        if ($difference !== 0) {
            return $difference < 0 ? -1 : 1;
        }
    }
    return 0;
}

/**
 * "2027-01-02T00:00:00Z" to "2027-01-02 00:00:00" (always UTC), or null. A day which
 * doesn't exist is refused instead of becoming another one.
 */
function v2_message_date($value)
{
    if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', $value) !== 1) {
        return null;
    }
    $date = DateTime::createFromFormat("Y-m-d\TH:i:s\Z", $value, new DateTimeZone("UTC"));
    return $date !== false && $date->format("Y-m-d\TH:i:s\Z") === $value ? $date->format("Y-m-d H:i:s") : null;
}

function v2_message_iso($date)
{
    return $date === null ? null : str_replace(" ", "T", substr((string)$date, 0, 19)) . "Z";
}

/** Only https, with a real host and without a user name in front of it. */
function v2_message_url_valid($url)
{
    if (!is_string($url) || strlen($url) > MSG_MAX_URL || preg_match('/[\s\x00-\x1F\x7F<>"\'\\\\]/', $url) === 1
        || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    $parts = parse_url($url);
    return is_array($parts) && isset($parts["scheme"], $parts["host"]) && strtolower($parts["scheme"]) === "https"
        && strpos($parts["host"], ".") !== false && !isset($parts["user"]) && !isset($parts["pass"]);
}

/**
 * Plain text: one kind of line break, no invisible control characters. Returns null when it isn't a text.
 */
function v2_message_text($value, $is_multiline)
{
    if ($value === null) {
        return "";
    }
    if (!is_string($value)) {
        return null;
    }
    $value = str_replace(array("\r\n", "\r"), "\n", $value);
    // the second list changes the direction of what is around it
    $value = preg_replace(array('/[\x00-\x09\x0B-\x1F\x7F\x{2028}\x{2029}]/u', '/[\x{202A}-\x{202E}\x{2066}-\x{2069}]/u'), array(" ", ""), $value);
    if ($value === null) {
        return null;
    }
    return trim($is_multiline ? $value : str_replace("\n", " ", $value));
}

function v2_message_has_markup($text)
{
    return preg_match('/<\/?[a-z!?][^>]*>/i', $text) === 1;
}

/**
 * Checks a whole message. $is_scheduled: ready to be shown, so nothing can be missing; a draft can be incomplete, never wrong.
 *
 * Returns array($message, $error): one of the two is null. The error says the field and why:
 * array("field" => "title", "language" => "it", "reason" => "too-long").
 */
function v2_message_parse($input, $is_scheduled, $now = null)
{
    $choices = v2_messages_choices();
    $now = $now === null ? gmdate("Y-m-d H:i:s") : $now;
    $error = function ($field, $reason, $language = null) {
        return array(null, array("field" => $field, "language" => $language, "reason" => $reason));
    };
    if (!is_array($input)) {
        return $error("message", "missing");
    }
    $get = function ($name, $default = null) use ($input) {
        return isset($input[$name]) ? $input[$name] : $default;
    };

    $message = array("kind" => $get("kind"), "account" => $get("account", "all"));
    foreach (array("kind", "account") as $name) {
        if (!in_array($message[$name], $choices[$name], true)) {
            return $error($name, "not-valid");
        }
    }

    foreach (array("products", "systems", "languages") as $name) {
        $list = $get($name, array());
        if (!is_array($list) || count($list) > MSG_MAX_LANGUAGES) {
            return $error($name, "not-valid");
        }
        foreach ($list as $value) {
            if ($name === "languages" ? !v2_message_language_valid($value) : !in_array($value, $choices[$name], true)) {
                return $error($name, "not-valid");
            }
        }
        $message[$name] = array_values(array_unique($list));
    }

    foreach (array("version-min", "version-max") as $name) {
        $version = $get($name);
        if ($version !== null && (!is_string($version) || preg_match('/^\d{1,4}(\.\d{1,4}){0,3}$/D', $version) !== 1)) {
            return $error($name, "not-valid");
        }
        $message[$name] = $version;
    }
    if ($message["version-min"] !== null && $message["version-max"] !== null
        && v2_message_version_compare($message["version-min"], $message["version-max"]) > 0) {
        return $error("version-max", "before-start");
    }

    foreach (array("start", "end") as $name) {
        $message[$name] = null;
        if ($get($name) !== null) {
            $message[$name] = v2_message_date($get($name));
            if ($message[$name] === null) {
                return $error($name, "not-valid");
            }
        }
    }
    if ($is_scheduled && $message["start"] === null) {
        $message["start"] = $now;
    }
    if ($message["end"] !== null && $message["start"] !== null && $message["end"] <= $message["start"]) {
        return $error("end", "before-start");
    }
    if ($is_scheduled && $message["end"] !== null && $message["end"] <= $now) {
        return $error("end", "in-the-past");
    }

    $message["url"] = $get("url");
    if ($message["url"] !== null && !v2_message_url_valid($message["url"])) {
        return $error("url", "not-valid");
    }

    $texts = $get("texts", array());
    if (!is_array($texts) || count($texts) > MSG_MAX_LANGUAGES) {
        return $error("texts", "not-valid");
    }
    $limits = array("title" => MSG_MAX_TITLE, "text" => MSG_MAX_TEXT, "button" => MSG_MAX_BUTTON);
    $message["texts"] = array();
    foreach ($texts as $language => $text) {
        if (!v2_message_language_valid($language) || !is_array($text)) {
            return $error("texts", "not-valid", is_string($language) ? substr($language, 0, 12) : null);
        }
        $clean = array();
        foreach ($limits as $name => $limit) {
            $value = v2_message_text(isset($text[$name]) ? $text[$name] : null, $name === "text");
            if ($value === null) {
                return $error($name, "not-valid", $language);
            }
            if (mb_strlen($value, "UTF-8") > $limit) {
                return $error($name, "too-long", $language);
            }
            if (v2_message_has_markup($value)) {
                return $error($name, "markup", $language);
            }
            $clean[$name] = $value;
        }
        if (implode("", $clean) !== "") {
            $message["texts"][$language] = $clean;
        }
    }

    if ($is_scheduled) {
        // English is what everybody gets when there is no translation
        if (!isset($message["texts"]["en"])) {
            return $error("title", "missing", "en");
        }
        foreach ($message["texts"] as $language => $text) {
            foreach (array("title", "text") as $name) {
                if ($text[$name] === "") {
                    return $error($name, "missing", $language);
                }
            }
            if ($message["url"] !== null && $text["button"] === "") {
                return $error("button", "missing", $language);
            }
            if ($message["url"] === null && $text["button"] !== "") {
                return $error("url", "missing");
            }
        }
    }
    return array($message, null);
}

/**
 * What is stored in `content`: the message, and beside it what only the administrators get:
 *   revision  changes at every save, to notice that somebody else saved in the meantime
 *   key       given by the page to a new message, so that sending it twice doesn't create two
 *   pending   the changes to a published message which have not been published yet, dates included
 * Dates and status of the message have their own columns.
 */
function v2_message_content($message, $beside = array())
{
    unset($message["start"], $message["end"]);
    return v2_message_encode($message + array_filter($beside));
}

function v2_message_encode($content)
{
    $content["texts"] = (object)(isset($content["texts"]) ? $content["texts"] : array());
    if (isset($content["pending"])) {
        $content["pending"]["texts"] = (object)(isset($content["pending"]["texts"]) ? $content["pending"]["texts"] : array());
    }
    return json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/** What is stored in `content`, or an empty list when it can't be read. */
function v2_message_stored($row)
{
    $content = json_decode($row["content"], true);
    return is_array($content) ? $content : array();
}

/** A name chosen by the page for a revision or for a new message, or null. */
function v2_message_name($value)
{
    return is_string($value) && preg_match('/^[a-z0-9-]{16,64}$/D', $value) === 1 ? $value : null;
}

function v2_message_new_revision($value = null)
{
    $name = v2_message_name($value);
    return $name !== null ? $name : bin2hex(random_bytes(12));
}

/** The messages saved before the revisions have the one of what they contain. */
function v2_message_revision($row)
{
    $content = v2_message_stored($row);
    return isset($content["revision"]) ? $content["revision"]
        : md5(implode("|", array($row["status"], $row["content"], (string)$row["start-date"], (string)$row["end-date"])));
}

/** The fields the products read, in this order: nothing else of what is stored can get out from here. */
function v2_message_fields($content, $start, $end)
{
    $message = array();
    foreach (array("kind", "products", "systems", "languages", "account", "version-min", "version-max") as $name) {
        $message[$name] = isset($content[$name]) ? $content[$name] : null;
    }
    $message["start"] = v2_message_iso($start);
    $message["end"] = v2_message_iso($end);
    $message["url"] = isset($content["url"]) ? $content["url"] : null;
    $message["texts"] = (object)(isset($content["texts"]) ? $content["texts"] : array());
    return $message;
}

/** A row as the products read it, or null when what is stored can't be read. */
function v2_message_from_row($row)
{
    $content = json_decode($row["content"], true);
    return is_array($content) ? array("id" => (int)$row["id"]) + v2_message_fields($content, $row["start-date"], $row["end-date"]) : null;
}

/** draft, scheduled (not begun yet), active or ended. */
function v2_message_state($row, $now = null)
{
    $now = $now === null ? gmdate("Y-m-d H:i:s") : $now;
    if ($row["status"] !== "scheduled") {
        return "draft";
    }
    if ($row["end-date"] !== null && $row["end-date"] <= $now) {
        return "ended";
    }
    return $row["start-date"] !== null && $row["start-date"] > $now ? "scheduled" : "active";
}

/** What an administrator sees of a row. */
function v2_message_for_admin($row, $now = null)
{
    $message = v2_message_from_row($row);
    if ($message === null) {
        return null;
    }
    $message["state"] = v2_message_state($row, $now);
    $message["created"] = v2_message_iso($row["created-date"]);
    $message["updated"] = v2_message_iso($row["updated-date"]);
    $content = v2_message_stored($row);
    $message["revision"] = v2_message_revision($row);
    $message["key"] = isset($content["key"]) ? $content["key"] : null;
    $message["pending"] = null;
    if (isset($content["pending"])) {
        $pending = $content["pending"];
        $message["pending"] = v2_message_fields($pending, $pending["start"], $pending["end"]);
        $message["pending"]["saved"] = v2_message_iso($pending["saved"]);
    }
    return $message;
}

/** Scheduled and not ended: first the ones which can be shown now, the most recent before. */
function v2_messages_public($c)
{
    if (!v2_messages_available($c)) {
        return array();
    }
    $table = v2_messages_table();
    $now = gmdate("Y-m-d H:i:s");
    $rows = db_select(
        $c,
        "SELECT * FROM `$table` WHERE `status` = 'scheduled' AND (`end-date` IS NULL OR `end-date` > ?) ORDER BY (`start-date` > ?) ASC, `start-date` DESC, `id` DESC LIMIT " . MSG_MAX_PUBLIC,
        "ss",
        array($now, $now)
    );
    return array_values(array_filter(array_map("v2_message_from_row", $rows)));
}

/** For db_tx(): a write which fails undoes the whole transaction. */
function v2_message_write($c, $sql, $types, $params)
{
    if (db_execute($c, $sql, $types, $params) < 0) {
        throw new RuntimeException("The message can't be written");
    }
}

/** The table, or the answer which says that it isn't there. */
function v2_messages_require($c)
{
    if (!v2_messages_available($c)) {
        api_error(ERR_UNAVAILABLE, array("reason" => "table-missing", "table" => v2_messages_table()));
    }
    return v2_messages_table();
}

/** $is_locked: inside a transaction, nobody else can change the row until its end. */
function v2_message_row($c, $id, $is_locked = false)
{
    $table = v2_messages_table();
    return db_select_one($c, "SELECT * FROM `$table` WHERE `id` = ? LIMIT 1" . ($is_locked ? " FOR UPDATE" : ""), "i", array((int)$id));
}

/** The message a page has already created with this key, when the answer never arrived there. */
function v2_message_row_of_key($c, $key)
{
    $table = v2_messages_table();
    // the quotes inside a text are stored with a backslash, so a text can't look like this
    return db_select_one($c, "SELECT * FROM `$table` WHERE `content` LIKE ? ORDER BY `id` LIMIT 1 FOR UPDATE", "s", array('%"key":"' . $key . '"%'));
}

/** The "id" of the body, which has to be the one of an existing message. */
function v2_message_require_row($c)
{
    $body = req_body();
    $row = isset($body["id"]) && is_int($body["id"]) && $body["id"] > 0 ? v2_message_row($c, $body["id"]) : null;
    if ($row === null) {
        api_error(ERR_MISSING_PARAMETERS, array("field" => "id", "language" => null, "reason" => "not-valid"));
    }
    return $row;
}
?>
