<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/root-path.php");
global $root_path, $path;
include_once($root_path . "/include/i18n.php");
$title = t('errors.service_status') . " – Notefox";
$description = t('help.card_status_desc');
$canonical_path = "/help/status/";
$selected_menu = "help";
include_once($root_path . "/include/header.php");
$services = array("sync" => "sync", "signin" => "login", "email" => "mail");
$texts = array();
foreach (array("checking", "ok_title", "ok_desc", "warn_title", "warn_desc", "bad_title", "bad_desc", "offline_title",
             "offline_desc", "works", "down", "last") as $key) {
    $texts[$key] = t('status.' . $key);
}
?>
<body>
<?php include_once($root_path . "/include/menu.php"); ?>

<main id="main" class="page">
    <div class="container flow">
        <h1><?php echo te('errors.service_status'); ?></h1>

        <div class="status-now" id="status-now" role="status">
            <?php echo icon("check", 40, "state-ok") . icon("warning", 40, "state-bad"); ?>
            <div class="banner-text">
                <strong id="status-title"><?php echo te('status.checking'); ?></strong>
                <p id="status-text"></p>
            </div>
            <button type="button" class="btn" id="status-again"><?php echo icon("refresh", 18) . te('status.again'); ?></button>
        </div>

        <ul class="rows">
            <?php foreach ($services as $service => $icon): ?>
                <li>
                    <?php echo icon($icon, 22); ?>
                    <div class="row-text">
                        <strong><?php echo te('status.' . $service); ?></strong>
                        <span><?php echo te('status.' . $service . '_desc'); ?></span>
                    </div>
                    <span class="tag" data-service="<?php echo $service; ?>">…</span>
                </li>
            <?php endforeach; ?>
        </ul>

        <details class="more">
            <summary><?php echo te('status.details'); ?></summary>
            <pre id="status-details" lang="en">…</pre>
        </details>

        <p class="muted"><span id="status-last"></span> <?php echo te('status.still'); ?>
            <a href="/contact/"><?php echo te('help.write'); ?></a></p>
    </div>
</main>

<?php include_once($root_path . "/include/footer.php"); ?>
<script src="<?php echo asset("/js/script.js"); ?>"></script>
<script src="<?php echo asset("/js/service-status.js"); ?>"></script>
<script>
    (function () {
        var texts = <?php echo json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>;
        var box = document.getElementById("status-now");
        var again = document.getElementById("status-again");

        function show(id, text) {
            document.getElementById(id).textContent = text;
        }

        function clockDifference(details) {
            if (!details["server-time"]) return null;
            var server = new Date(details["server-time"].replace(" ", "T") + (details["server-timezone"] === "UTC" ? "Z" : ""));
            return isNaN(server.getTime()) ? null : Math.round(Math.abs(Date.now() - server.getTime()) / 1000);
        }

        function describe(result) {
            var details = result.details;
            var lines = [
                "GET /api/v2/status/  " + (result.http === null ? "no answer" : "HTTP " + result.http + ", " + result.ms + " ms"),
                "API version: " + (details["api-version"] || "-"),
                "Database: " + (details.database === true ? "ok" : "not available"),
                "Schema: " + (details.schema === true ? "ok" : "not complete"),
                "Mailer: " + (details.mailer === true ? "ok" : "not available"),
                "Services: " + ((details.services || []).join(", ") || "-"),
                "Server time: " + (details["server-time"] || "-")
            ];
            var difference = clockDifference(details);
            if (difference !== null) lines.push("Clock difference with this device: " + difference + " s");
            var parts = details["schema-details"] || {};
            Object.keys(parts).forEach(function (name) {
                lines.push("  " + name + ": " + (parts[name] === true ? "ok" : "missing"));
            });
            return lines.join("\n");
        }

        function check() {
            again.disabled = true;
            box.removeAttribute("data-state");
            show("status-title", texts.checking);
            show("status-text", "");
            checkService().then(function (result) {
                again.disabled = false;
                box.setAttribute("data-state", result.state === "offline" ? "bad" : result.state);
                show("status-title", texts[result.state + "_title"]);
                show("status-text", texts[result.state + "_desc"]);
                document.querySelectorAll("[data-service]").forEach(function (tag) {
                    var works = result[tag.getAttribute("data-service")];
                    tag.className = "tag " + (works ? "tag--ok" : "tag--bad");
                    tag.textContent = works ? texts.works : texts.down;
                });
                show("status-last", texts.last.replace("{time}", new Date().toLocaleTimeString(document.documentElement.lang)) + ".");
                show("status-details", describe(result));
            });
        }

        again.addEventListener("click", check);
        check();
    })();
</script>
</body>
</html>
