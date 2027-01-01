<?php
/** The card of an app: what it is for, what it needs, and where it is taken. */
function product_card($product)
{
    $in_store = isset($product["store"]);
    $needs = $product["needs"] === "" ? "" : '<p class="card-text card-needs">' . te('apps.requires', array("version" => $product["needs"])) . '</p>';
    return '<a href="' . htmlspecialchars($product["url"]) . '" class="card"' . ($in_store ? ' target="_blank" rel="noopener"' : '') . '>'
        . '<span class="card-icon">' . icon($product["icon"], 32) . '</span>'
        . '<h3 class="card-title">' . htmlspecialchars($product["name"]) . '</h3>' . $needs
        . '<span class="card-foot">' . ($in_store ? $product["store"] . icon("external-link", 15) : te('apps.download_for', array("system" => $product["name"]))) . '</span></a>';
}
