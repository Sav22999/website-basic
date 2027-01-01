<?php
/**
 * What is already available to everybody. The website must never say that a product can be had before it can:
 * set "ready" to true only then, and write its address where there is one. Without the address it stays hidden.
 * "date" is the day of 6.0: write another one for a product which comes out later.
 * NOTEFOX_RELEASED ("firefox,mac", "addon", "messages", "all" or "none") says exactly what is on in a local test server, never on the website.
 */
function notefox_products()
{
    static $products = null;
    if ($products === null) {
        $products = array(
            // Notefox 6.0 in the stores of the three browsers: the addresses are in browsers.php
            "firefox" => array("ready" => true, "date" => "1 Jan 2027", "name" => "Firefox"),
            "chrome" => array("ready" => false, "date" => "1 Jan 2027", "name" => "Chrome"),
            "edge" => array("ready" => true, "date" => "1 Jan 2027", "name" => "Edge"),
            // the paid ones, from the stores
            "safari" => array("ready" => false, "date" => "1 Jan 2027", "url" => "", "name" => t('apps.safari_mac'), "icon" => "website", "store" => "App Store", "needs" => ""),
            "ios" => array("ready" => false, "date" => "1 Jan 2027", "url" => "", "name" => "iPhone, iPad", "icon" => "phone", "store" => "App Store", "needs" => "iOS 17.2, iPadOS 17.2"),
            "android" => array("ready" => false, "date" => "1 Jan 2027", "url" => "", "name" => "Android", "icon" => "phone", "store" => "Google Play", "needs" => "Android 8"),
            // the free ones, from this website or from GitHub
            "mac" => array("ready" => true, "date" => "1 Jan 2027", "url" => "https://github.com/Sav22999/websites-notes/releases/download/6.0.2-desktop/Notefox-6.0.2-mac.dmg", "name" => "Mac", "icon" => "laptop", "needs" => "macOS 12"),
            "windows" => array("ready" => true, "date" => "1 Jan 2027", "url" => "https://github.com/Sav22999/websites-notes/releases/tag/6.0.2-desktop", "name" => "Windows", "icon" => "laptop", "needs" => "Windows 10"),
            "linux" => array("ready" => true, "date" => "1 Jan 2027", "url" => "https://github.com/Sav22999/websites-notes/releases/tag/6.0.2-desktop", "name" => "Linux", "icon" => "laptop", "needs" => "WebKitGTK 4.1")
        );
        $test = getenv("NOTEFOX_RELEASED");
        if ($test) {
            $test = explode(",", str_replace(array("all", "addon"), array(implode(",", array_keys($products)), "firefox,chrome,edge"), $test));
            foreach ($products as $id => $product) {
                $products[$id]["ready"] = in_array($id, $test, true);
                if (isset($product["url"]) && $product["url"] === "") $products[$id]["url"] = "https://example.com/" . $id;
            }
        }
    }
    return $products;
}

/** The messages of the developer above the notes of the website: turned on by hand. What /privacy/ says about them comes with the first product, which asks for them. */
function site_messages()
{
    $test = getenv("NOTEFOX_RELEASED");
    return $test ? preg_match('/\b(messages|all)\b/', $test) === 1 : true;
}

/** The real day on which the parts about 6.0 of /privacy/ and /terms/ appear, that is the one of the first product. */
function legal_day()
{
    return "31 Dec 2026";
}

/** The price of a year in the stores, as it is written in the language of the page. */
function yearly_price()
{
    global $i18n_lang;
    $price = "0.99"; // euros: the other countries have the one which the store works out
    if (in_array($i18n_lang, array("en", "ja", "zh-CN", "ar"), true)) return "€" . $price;
    $price = str_replace(".", ",", $price);
    return $i18n_lang === "nl" ? "€ " . $price : $price . " €";
}

/** "31 dic 2026": the day of the last change of /privacy/ or /terms/, which are in Italian and in English; $written is the one of before 6.0, $changed is for a change after it. */
function legal_date($written, $changed = null)
{
    global $i18n_lang;
    if (!released("legal")) return $written;
    $day = strtotime($changed ? $changed : legal_day());
    $months = array("gen", "feb", "mar", "apr", "mag", "giu", "lug", "ago", "set", "ott", "nov", "dic");
    return $i18n_lang === "it" ? date("j", $day) . " " . $months[date("n", $day) - 1] . " " . date("Y", $day) : date("j M Y", $day);
}

/** The products of a list that can be had now. */
function available($ids)
{
    return array_filter(array_intersect_key(notefox_products(), array_flip($ids)), function ($product) {
        return $product["ready"] && (!isset($product["url"]) || $product["url"] !== "");
    });
}

/** A product, or one of the groups below. */
function released($product)
{
    $groups = array(
        "addon" => array("firefox", "chrome", "edge"),
        "computer" => array("mac", "windows", "linux"),
        "phones" => array("ios", "android"),
        "store" => array("safari", "ios", "android"), // what needs the subscription
        "apps" => array("ios", "android", "mac", "windows", "linux"), // what can open notefox:// links
        "any" => array("safari", "ios", "android", "mac", "windows", "linux") // what is in /apps/
    );
    // the parts about 6.0 of /privacy/ and /terms/ come with the first product
    $groups["legal"] = array_keys(notefox_products());
    if ($product === "messages") return site_messages();
    return count(available(isset($groups[$product]) ? $groups[$product] : array($product))) > 0;
}

/** "Mac, Windows, Linux": the names of some products, in the language of the page. */
function product_names($products)
{
    global $i18n_lang;
    $separators = array("ja" => "、", "zh-CN" => "、", "ar" => "، ");
    $separator = isset($separators[$i18n_lang]) ? $separators[$i18n_lang] : ", ";
    return str_replace(", ", $separator, implode(", ", array_column($products, "name")));
}

/** The names of the products of a list that can be had now. */
function available_names($ids)
{
    return product_names(available($ids));
}
