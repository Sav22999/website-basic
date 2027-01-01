<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/app.php");
page_head(t('account.notes_title'), array("/css/notes.css"));
app_start("notes");

function tool($id, $icon, $label, $attributes = "")
{
    return '<button type="button" class="icon-button" id="' . $id . '" aria-label="' . $label . '" title="' . $label . '" ' . $attributes . '>' . icon($icon, 20) . '</button>';
}

function format_button($name, $icon, $label, $attributes = "")
{
    return '<button type="button" data-format="' . $name . '" aria-label="' . $label . '" title="' . $label . '" ' . $attributes . '>' . $icon . '</button>';
}

$types = array("all" => 'note.all', "global" => 'account.notes_global', "domain" => 'account.notes_domain', "page" => 'account.notes_page');
$sorts = array("newest", "oldest", "name_az", "name_za", "url");
$pressed = 'aria-pressed="false"';
$opens = 'aria-haspopup="dialog" aria-expanded="false"';
$ink = '<span class="ink-icon"><b>A</b><i></i></span>';
?>
<main id="main" class="notes" data-view="notes">
    <section class="notes-column" aria-labelledby="list-title">
        <div class="notes-bar">
            <?php echo brand_link("notes-logo"); ?>
            <button type="button" class="icon-button" id="notes-sync" aria-label="<?php echo te('my.sync_now'); ?>"><?php echo icon("sync", 22); ?></button>
            <a href="#new" class="btn"><?php echo icon("plus", 18) . te('my.new_note'); ?></a>
        </div>
        <?php if (released("messages")) echo '<div class="notes-news" id="news"></div>'; ?>
        <div class="notes-heading">
            <a href="#folders" class="icon-button hidden2" id="list-back" aria-label="<?php echo te('my.folders'); ?>"><?php echo icon("left", 20); ?></a>
            <h1 id="list-title"><?php echo te('my.all_notes'); ?></h1>
            <a href="/my/account/" class="icon-button notes-account" aria-label="<?php echo te('nav.account'); ?>" title="<?php echo te('nav.account'); ?>"><?php echo icon("user", 22); ?></a>
        </div>
        <div class="notes-find">
            <div class="search-field" id="search-field"><?php echo icon("search", 18); ?><span class="search-terms"><input type="search" id="search" aria-label="<?php echo te('note.search'); ?>" aria-describedby="search-hint" placeholder="<?php echo te('note.search'); ?>" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="enter"></span><button type="button" class="icon-button hidden2" id="search-clear" aria-label="<?php echo te('search.clear'); ?>" title="<?php echo te('search.clear'); ?>"><?php echo icon("close", 16); ?></button></div>
            <button type="button" class="filter-button" id="filter" aria-label="<?php echo te('account.notes_filters'); ?>" title="<?php echo te('account.notes_filters'); ?>" <?php echo $opens; ?>><?php echo icon("filter", 18); ?><span id="filter-count"></span></button>
        </div>
        <p class="search-hint hidden2" id="search-hint"><?php echo te('search.hint'); ?></p>
        <div class="search-below" id="search-below"></div>
        <div class="segments" id="types" role="group" aria-label="<?php echo te('note.where'); ?>">
            <?php foreach ($types as $name => $key): ?>
                <button type="button" data-type="<?php echo $name; ?>" aria-pressed="<?php echo $name === "all" ? "true" : "false"; ?>"><?php echo te($key); ?></button>
            <?php endforeach; ?>
        </div>
        <div class="notes-line">
            <span><span id="list-count" role="status"></span><a href="#archive" id="archive-link" class="hidden2"></a></span>
            <label class="sort-field"><?php echo icon("sort", 16); ?><select id="sort" aria-label="<?php echo te("note.sort"); ?>">
                <?php foreach ($sorts as $name): ?>
                    <option value="<?php echo $name; ?>"><?php echo te('account.notes_sort_' . $name); ?></option>
                <?php endforeach; ?>
            </select></label>
        </div>
        <?php echo message_box("notes-message"); ?>
        <div class="notes-list" id="list" aria-busy="true">
            <?php echo str_repeat('<div class="skeleton skeleton--card" aria-hidden="true"></div>', 4); ?>
        </div>
    </section>

    <section class="notes-pane" id="pane">
        <div class="pane-empty" id="pick"><p id="pick-text"></p></div>

        <div class="pane-empty hidden2" id="welcome">
            <?php echo icon("all-notes", 48); ?>
            <h2><?php echo te('note.empty_title'); ?></h2>
            <p><?php echo te('note.empty_desc'); ?></p>
            <div class="btn-group">
                <a href="/install/" class="btn btn--secondary"><?php echo te('note.empty_install'); ?></a>
                <a href="/help/notefox-account/" class="btn btn--plain"><?php echo te('note.empty_how'); ?></a>
            </div>
        </div>

        <div class="site hidden2" id="site"></div>

        <article class="note hidden2" id="note" aria-label="<?php echo te('account.notes_edit'); ?>">
            <div class="note-top">
                <a href="#" class="app-back" id="note-back"><?php echo icon("left", 20); ?><span></span></a>
                <div class="note-where" id="note-where"></div>
                <div class="note-tools">
                    <?php
                    echo tool("undo-top", "undo", te('format.undo'), 'data-format="undo"');
                    echo tool("redo-top", "redo", te('format.redo'), 'data-format="redo"');
                    echo tool("note-copy", "copy", te('account.notes_copy'));
                    echo tool("note-archive", "archive", te('account.notes_archive'));
                    echo tool("note-delete", "trash", te('account.notes_delete'));
                    echo tool("note-move", "pin", te('note.where'));
                    ?>
                </div>
            </div>
            <div class="note-body">
                <textarea class="note-title" id="note-title" rows="1" autocomplete="off" aria-label="<?php echo te('note.title'); ?>" placeholder="<?php echo te('note.title'); ?>"></textarea>
                <div class="note-facts">
                    <div class="chips" id="note-chips"></div>
                    <div class="note-state" id="note-state"></div>
                </div>
                <?php echo message_box("note-message"); ?>
                <div class="note-text" id="note-text" contenteditable="true" role="textbox" aria-multiline="true" aria-label="<?php echo te('note.text'); ?>" data-placeholder="<?php echo te('note.write'); ?>"></div>
                <div class="shots" id="note-shots"></div>
            </div>
            <div class="format-bar" id="format-bar" role="toolbar" aria-label="<?php echo te('format.label'); ?>">
                <div class="format-history"><?php
                    echo format_button("undo", icon("undo", 20), te('format.undo'));
                    echo format_button("redo", icon("redo", 20), te('format.redo'));
                    ?></div>
                <div><?php
                    echo format_button("bold", icon("bold", 20), te('format.bold'), $pressed);
                    echo format_button("italic", icon("italic", 20), te('format.italic'), $pressed);
                    echo format_button("underline", icon("underline", 20), te('format.underline'), $pressed);
                    echo format_button("strike", icon("strikethrough", 20), te('format.strike'), $pressed);
                    echo format_button("color", $ink, te('format.color'), $opens);
                    ?></div>
                <div><?php
                    echo format_button("highlight", icon("highlighter", 20), te('format.highlight'), $pressed);
                    echo format_button("bullets", icon("bullet-list", 20), te('account.notes_ul'), $pressed);
                    echo format_button("numbers", icon("numbered-list", 20), te('account.notes_ol'), $pressed . ' data-wide');
                    ?></div>
                <div data-wide><?php echo format_button("link", icon("link", 20), te('format.link'), $opens); ?></div>
                <div><?php echo format_button("more", icon("more", 20), te('format.more'), $opens); ?></div>
            </div>
        </article>
    </section>
</main>
<?php
app_end("notes");
page_scripts(
    array("my", "note", "search", "color", "format", "account"),
    array("all-notes", "website", "page", "folder", "tag", "plus", "external-link", "left", "right", "link", "archive", "trash", "copy", "undo", "redo", "numbered-list", "heading", "code", "clear-format", "camera", "star"),
    array_merge(array("/js/select.js", "/js/note-editor.js", "/js/notes-sync.js", "/js/note-search.js", "/js/notes.js"), released("messages") ? array("/js/messages.js") : array())
);
?>
</body>
</html>
