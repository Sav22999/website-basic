<?php
/**
 * The browsers Notefox is available for, and the one of the visitor.
 */

include_once(__DIR__ . "/release.php");

function notefox_browsers()
{
    return array(
        "firefox" => array("name" => "Firefox", "store" => "Firefox Add-ons",
            "url" => "https://addons.mozilla.org/firefox/addon/websites-notes/"),
        "chrome" => array("name" => "Chrome", "store" => "Chrome Web Store",
            "url" => "https://chromewebstore.google.com/detail/agcdffobijddcccbfnhfjmaohnljefpm"),
        "edge" => array("name" => "Edge", "store" => "Microsoft Edge Add-ons",
            "url" => "https://microsoftedge.microsoft.com/addons/detail/lkahmkadpaibphpoiofpdinacjffddda")
    );
}

/** The app for the phone or the tablet of the visitor, if it can be had now: array(id, product) or null. */
function visitor_app()
{
    $agent = isset($_SERVER["HTTP_USER_AGENT"]) ? $_SERVER["HTTP_USER_AGENT"] : "";
    $id = preg_match('/iPhone|iPad/', $agent) ? "ios" : (stripos($agent, "Android") !== false ? "android" : "");
    $found = $id === "" ? array() : available(array($id));
    return $found ? array($id, $found[$id]) : null;
}

/** "firefox", "chrome", "edge", "safari", "phone" (extensions are installed on computers) or "" when it is another browser. */
function visitor_browser()
{
    $agent = isset($_SERVER["HTTP_USER_AGENT"]) ? $_SERVER["HTTP_USER_AGENT"] : "";
    if (preg_match('/Android|iPhone|iPad|Mobile/i', $agent)) {
        return "phone";
    }
    if (preg_match('/Macintosh.*Version\/[\d.]+ Safari\//', $agent)) {
        return "safari";
    }
    if (strpos($agent, "Firefox/") !== false) {
        return "firefox";
    }
    if (strpos($agent, "Edg/") !== false) {
        return "edge";
    }
    if (strpos($agent, "Chrome/") !== false) {
        return "chrome";
    }
    return "";
}
