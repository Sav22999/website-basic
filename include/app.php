<?php
/*
 * Facts about the app shown on the site. The version and its date come from include/releases.json.
 * Update price, rating and number of reviews here when they change on Google Play.
 */
const APP_PRICE = 2.49; // EUR
const APP_RATING = 4.4;
const APP_REVIEWS = 755;

/* What the payment services keep on average of a LiberaPay donation, in %: they change, see URL_FEES. */
const FEE_STRIPE = 3;
const FEE_PAYPAL = 5.1;
const URL_FEES = 'https://liberapay.com/about/faq';

const URL_PLAY = 'https://play.google.com/store/apps/details?id=com.saverio.pdfviewer';
const URL_GITHUB = 'https://github.com/Sav22999/sav-pdf-viewer-pro';
const URL_TELEGRAM = 'https://t.me/sav_projects';
const URL_LIBERAPAY = 'https://liberapay.com/Sav22999/';
const URL_PAYPAL = 'https://www.paypal.me/saveriomorelli';
const URL_CROWDIN = 'https://crowdin.com/project/sav-pdf-viewer';
const URL_AUTHOR = 'https://www.saveriomorelli.com/';

/** All the releases, newest first: version, also (other versions of the same release), date, changes [type, English text]. */
function releases(): array
{
    static $releases = null;
    return $releases ??= json_decode(file_get_contents(__DIR__ . '/releases.json'), true);
}
