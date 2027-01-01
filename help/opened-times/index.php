<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
$title = "Thank you! – Notefox";
$description = "You have opened Notefox many times: thank you. How to send feedback, leave a review or support the project.";
$canonical_path = "/help/opened-times/";
$english_only = true;
$selected_menu = "help";
include_once($root_path . "/include/header.php");
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main" class="page">
    <div class="container">
        <?php i18n_english_only_notice(); ?>
        <a href="/help/" class="back-link">Back to Help</a>
        <h1>Thank you for using Notefox!</h1>

        <p>
            You have opened the Notefox popup so many times that it has become part of your browsing. Thank you!
        </p>

        <h2>Why you are seeing this page</h2>
        <p>
            Notefox counts how many times you open its popup and shows this page only at a few milestones: the
            <strong>1,000th</strong> opening, then the 5,000th, the 20,000th, the 50,000th and so on. The counter is
            saved in your browser and is not sent to the Notefox server. You do not need to do anything: you can
            close this page and go on with your notes.
        </p>

        <h2>Tell us what you think</h2>
        <p>
            You know Notefox better than most people, so your suggestions are especially useful. Write to the
            developer on Telegram or by email, or <a href="https://github.com/Sav22999/websites-notes/issues"
                                                     target="_blank" rel="noopener">open an issue on GitHub</a>.
        </p>
        <div class="btn-group">
            <a href="https://t.me/sav_projects/7" class="btn" target="_blank" rel="noopener">Telegram</a>
            <a href="/contact/" class="btn btn--secondary">Email</a>
        </div>

        <h2>Leave a review</h2>
        <p>A review helps other people find Notefox. You can write one in the store of your browser:</p>
        <ul>
            <li><a href="https://addons.mozilla.org/firefox/addon/websites-notes/" target="_blank" rel="noopener">Firefox
                    Add-ons</a></li>
            <li><a href="https://chromewebstore.google.com/detail/agcdffobijddcccbfnhfjmaohnljefpm" target="_blank"
                   rel="noopener">Chrome Web Store</a></li>
            <li><a href="https://microsoftedge.microsoft.com/addons/detail/lkahmkadpaibphpoiofpdinacjffddda"
                   target="_blank" rel="noopener">Microsoft Edge Add-ons</a></li>
        </ul>

        <h2>Support the project</h2>
        <p>
            Notefox is <strong>free and open-source</strong>, and it lives on donations. Even a small recurring
            donation helps cover the server costs and keep the project alive.
        </p>
        <div class="btn-group">
            <a href="https://liberapay.com/Sav22999/donate" class="btn" target="_blank" rel="noopener">Donate on
                LiberaPay</a>
            <a href="/donate/" class="btn btn--secondary">Other ways to donate</a>
        </div>
    </div>
</main>

<?php include_once($root_path . "/include/footer.php"); ?>
<script src="<?php echo asset("/js/script.js"); ?>"></script>
</body>
</html>
