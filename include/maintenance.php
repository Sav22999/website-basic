<?php
/*
 * With a .maintenance file in the main folder the site answers 503 "Be right back". The file holds a key: opening any page
 * with ?bypass=<key> shows the site for 24 hours on that browser only.
 */
$_maintenance_file = __DIR__ . '/../.maintenance';
$GLOBALS['_maintenance_bypass'] = false;

if (file_exists($_maintenance_file)) {
    $bypass_key = trim(file_get_contents($_maintenance_file));

    if ($bypass_key && !empty($_GET['bypass']) && $_GET['bypass'] === $bypass_key) {
        setcookie('maintenance_bypass', hash('sha256', $bypass_key), time() + 86400, '/', '', false, true);
        $GLOBALS['_maintenance_bypass'] = true;
    } elseif ($bypass_key && !empty($_COOKIE['maintenance_bypass']) && $_COOKIE['maintenance_bypass'] === hash('sha256', $bypass_key)) {
        $GLOBALS['_maintenance_bypass'] = true;
    } else {
        show_error(503);
    }
}
