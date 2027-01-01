<?php
/** The release notes of 6.0, product by product: each one appears only when it can be had. */
include_once(__DIR__ . "/release.php");

function release_notes_6()
{
    $groups = array("addon" => array("firefox", "chrome", "edge"), "computer" => array("mac", "windows", "linux"));
    $notes = array(
        "addon" => array(available_names($groups["addon"]), array(
            "[new] A new look, the same in the popup, in \"All notes\", in the settings and in the sticky notes, with a light and a dark theme",
            "[new] Coloured text: red, orange, green, blue and purple, easy to read in the light and in the dark theme",
            "[new] Every sticky note can have its own sheet colour: yellow, lime, cyan, pink, white or black",
            "[new] \"All notes\": the list of websites and folders, and notes edited right in the page",
            "[new] Search with more than one term: each one can, must or must not be there, in the note or in the saved page",
            "[new] Write a note in full screen",
            "[new] Changing the address moves all the notes of the page, and it can be undone",
            "[new] Messages of Notefox: news and important warnings above the notes. Close one and it doesn't come back",
            "[new] Search in the settings",
            "[new] Connected devices, real state of the synchronisation, and previous versions which can be restored",
            "[new] Import with a preview of the notes which are new, different or identical",
            "[changed] Statistics stay off until you turn them on. They may contain the name of a site, never the full address of a page",
            "[improved] When you sign out you choose whether to keep the notes in the browser",
            "[improved] The fonts come with the extension: no more requests to Google Fonts",
            "[improved] Arabic from right to left",
            "[fixed] When two devices have different notes on the same page, the first sign-in keeps both. With 5.1 only one is left: if you use Notefox on more than one device, update all of them",
            "[fixed] After a deletion or a change of tab, the text of a sticky note could end up on another note",
            "[fixed] The style of some websites changed how sticky notes looked",
            "[updated] Updated translations"
        )),
        "safari" => array("Safari", array(
            "[new] Notefox comes to Safari on the Mac, with the same notes, sticky notes and settings as the other browsers",
            "[new] Yearly subscription on the App Store, with 7 days free"
        )),
        "ios" => array("iPhone, iPad", array(
            "[new] First version of the app for iPhone and iPad, with the extension for Safari inside",
            "[new] Share a page or a text from another app to make it a note",
            "[new] Works without a connection: the notes are synced when it is back",
            "[new] Yearly subscription on the App Store, with 7 days free"
        )),
        "android" => array("Android", array(
            "[new] First version of the app for Android phones and tablets",
            "[new] Share a page or a text from another app to make it a note",
            "[new] Works without a connection: the notes are synced when it is back",
            "[new] Yearly subscription on Google Play, with 7 days free"
        )),
        "computer" => array(available_names($groups["computer"]), array(
            "[new] First version of the app for computers: your notes on websites, without opening the browser. Free, with or without an account",
            "[new] All your notes by site, folder or label, the same ones of the browser extension",
            "[new] Sticky notes always on top of the other windows, with six colours and opacity",
            "[new] Quick note from any program, from the menu bar (or the tray) or with a shortcut",
            "[new] Search with more than one term: each one can, must or must not be there",
            "[new] Messages of Notefox: news and important warnings",
            "[new] Pictures in the text of the note, coloured and highlighted text",
            "[new] 16 themes, or the one of your system, and five icons to choose from in the menu bar",
            "[new] Works without a connection: the notes are synced when it is back",
            "It is a first version: on Windows and Linux it has only been tried with automatic tests. If something is wrong, please tell us",
            "If you sync with an account, update the extension to 6.0 on all your devices as soon as it is in your store: with 5.1, if two devices have different notes on the same page, only one is left after the first sign-in. 6.0 keeps both"
        ))
    );
    $list = array();
    $days = array();
    foreach ($notes as $id => $note) {
        $out = available(isset($groups[$id]) ? $groups[$id] : array($id));
        if (!$out) continue;
        $day = min(array_map("strtotime", array_column($out, "date")));
        $list[] = array("Release 6.0 (" . $note[0] . ") – " . date("j M Y", $day), $note[1]);
        $days[] = -$day;
    }
    // the last one that came out is first, then the order of above
    $order = array_keys($list);
    array_multisort($days, $order, $list);
    // what came after 6.0: write the other browsers in the title when their store has it
    array_unshift($list, array("Release 6.0.1 (Firefox, Firefox for Android, Edge) – 1 Jan 2027", array(
        "[new] Every button of the formatting bar can be chosen, also text colour, highlighter, headings, lists and code: Settings > General > Formatting",
        "[new] Firefox for Android: Notefox 6 is here, with the new look, search with more than one term and the other news of 6.0",
        "[new] Firefox for Android: sticky notes",
        "[fixed] Firefox for Android: errors at start"
    )));
    array_unshift($list, array("Release 6.0.2 (Mac, Windows, Linux) – 1 Jan 2027", array(
        "[new] The apps update themselves: they download the new version and ask you to restart. From 6.0, download this one by hand for the last time",
        "[new] Every button of the formatting bar can be chosen, also text colour, highlighter, headings, lists and code: in Settings > General",
        "[fixed] The words you search are coloured also in notes with titles or lists, and the colour is no longer as tall as the picture next to them"
    )));
    array_unshift($list, array("Release 6.0.2 (Firefox, Firefox for Android, Chrome, Edge) – 1 Jan 2027", array(
        "[changed] Notefox no longer has the optional permission \"downloads\", which was never used. Exporting your notes works as before"
    )));
    return $list;
}
