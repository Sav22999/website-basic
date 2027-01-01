<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/i18n.php");
$title = t('help.title');
$description = t('meta.help');
$canonical_path = "/help/";
$selected_menu = "help";
include_once($root_path . "/include/header.php");
include_once($root_path . "/include/release.php");
$topics = array(
    array("/help/first-run/", "play", 'footer.first_steps', 'help.topic_first'),
    array("/help/faq/#features", "all-notes", 'help.topic_notes', 'help.topic_notes_desc'),
    array("/help/faq/#getting-started", "sync", 'help.topic_account', 'help.topic_account_desc'),
    array("/help/import-export-data/", "export", 'help.topic_export', 'help.topic_export_desc'),
    array("/help/faq/#troubleshooting", "tool", 'help.topic_trouble', 'help.topic_trouble_desc'),
    array("/docs/", "code", 'help.topic_dev', 'help.topic_dev_desc')
);
if (released("addon")) {
    array_unshift($topics, array("/help/notefox-6.0/", "star", 'v6.title', 'v6.lead'));
}
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main">
    <section class="band band--tint band--tight">
        <div class="band-inner help-ask">
            <h1><?php echo te('help.ask'); ?></h1>
            <form class="search-box" action="/help/faq/" method="get" role="search">
                <?php echo icon("search", 20, "search-icon"); ?>
                <input type="search" class="search-input" id="help-ask" name="q" placeholder="<?php echo te('help.search'); ?>"
                       aria-label="<?php echo te('help.search'); ?>" autocomplete="off">
            </form>
        </div>
    </section>

    <section class="band band--tight">
        <div class="band-inner flow">
            <a href="/help/status/" class="service-line" id="service-line" data-ok="<?php echo te('status.ok_title'); ?>"
               data-warn="<?php echo te('status.warn_title'); ?>" data-bad="<?php echo te('status.bad_title'); ?>">
                <?php echo icon("shield", 22); ?>
                <span><?php echo te('errors.service_status'); ?></span>
                <?php echo icon("right", 18, "flip"); ?>
            </a>

            <div class="group">
                <h2 class="h2-small"><?php echo te('help.topics'); ?></h2>
                <div class="grid grid--wide">
                    <?php foreach ($topics as $topic): ?>
                        <a href="<?php echo $topic[0]; ?>" class="card">
                            <span class="card-icon"><?php echo icon($topic[1], 32); ?></span>
                            <h3 class="card-title"><?php echo te($topic[2]); ?></h3>
                            <p class="card-text"><?php echo te($topic[3]); ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="group">
                <h2 class="h2-small"><?php echo te('help.questions'); ?></h2>
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <details class="qa"<?php echo $i === 1 ? ' open' : ''; ?>>
                        <summary><?php echo te('help.q' . $i); ?></summary>
                        <div class="qa-body"><p><?php echo te('help.a' . $i); ?></p></div>
                    </details>
                <?php endfor; ?>
            </div>

            <p><a href="/help/faq/" class="link-strong"><?php echo te('help.all_guides') . icon("right", 16, "flip"); ?></a>
                <?php if ($i18n_lang !== "en"): ?><span class="lang-badge lang-badge--grey">EN</span><?php endif; ?></p>

            <div class="banner">
                <div class="banner-text">
                    <strong><?php echo te('help.no_answer'); ?></strong>
                    <p><?php echo te('help.no_answer_desc'); ?></p>
                </div>
                <a href="/contact/" class="btn"><?php echo icon("mail", 18) . te('help.write'); ?></a>
                <a href="https://t.me/sav_projects/7" class="btn btn--secondary" target="_blank" rel="noopener"><span
                            class="icon-mask icon-mask--telegram btn-icon" aria-hidden="true"></span>Telegram</a>
                <a href="https://github.com/Sav22999/websites-notes/issues" class="btn btn--secondary" target="_blank"
                   rel="noopener"><span class="icon-mask icon-mask--github btn-icon" aria-hidden="true"></span>GitHub</a>
            </div>
        </div>
    </section>
</main>

<?php include_once($root_path . "/include/footer.php"); ?>
<script src="<?php echo asset("/js/script.js"); ?>"></script>
<script src="<?php echo asset("/js/service-status.js"); ?>"></script>
<script>
    // while writing, keep only the topics and the questions that contain the words; Enter searches the guides
    document.getElementById("help-ask").addEventListener("input", function () {
        var words = this.value.trim().toLowerCase().split(/\s+/);
        document.querySelectorAll("#main .card, #main .qa").forEach(function (item) {
            var text = item.textContent.toLowerCase();
            item.classList.toggle("hidden2", !words.every(function (word) {
                return text.includes(word);
            }));
        });
        document.querySelectorAll("#main .group").forEach(function (group) {
            group.classList.toggle("hidden2", !group.querySelector(".card:not(.hidden2), .qa:not(.hidden2)"));
        });
    });

    checkService().then(function (result) {
        var line = document.getElementById("service-line");
        var state = result.state === "offline" ? "bad" : result.state;
        line.setAttribute("data-state", state);
        line.querySelector("span").textContent = line.getAttribute("data-" + state);
    });
</script>
</body>
</html>
