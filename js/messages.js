/**
 * Messages from the developers to who uses Notefox.
 *
 * Everybody downloads the same list, at most every six hours and only when a person opens the page:
 * language, system, version and account are compared here and never sent. What has been closed stays
 * in this browser. The texts are always added as text, never as markup.
 *
 * Needs js/account.js (newElement, appIcon, appText, pageLanguage).
 */

var NOTEFOX_VERSION = "6.0";
var NOTEFOX_MESSAGES_KEY = "notefox-messages";
var NOTEFOX_MESSAGES_CLOSED_KEY = "notefox-messages-closed";
var NOTEFOX_MESSAGES_PAUSE = 6 * 3600 * 1000;
var NOTEFOX_MESSAGE_KINDS = {news: "star", warning: "warning", important: "warning"};
var NOTEFOX_MESSAGE_FIELDS = ["id", "kind", "products", "systems", "languages", "account", "version-min", "version-max", "start", "end", "url", "texts"];

/* ── What to show ── */

/** 6.10 is after 6.9, and 6.0 is the same as 6.0.0. */
function compareVersions(a, b) {
    a = a.split(".").map(Number);
    b = b.split(".").map(Number);
    for (var i = 0; i < Math.max(a.length, b.length); i++) {
        var difference = (a[i] || 0) - (b[i] || 0);
        if (difference !== 0) {
            return difference;
        }
    }
    return 0;
}

/** The text in the language of the page, in the same language without the region, or in English. */
function messageText(message, language) {
    var texts = message["texts"] || {};
    var names = [language, language.split("-")[0], "en"];
    for (var i = 0; i < names.length; i++) {
        var text = Object.prototype.hasOwnProperty.call(texts, names[i]) ? texts[names[i]] : null;
        if (text && typeof text["title"] === "string" && typeof text["text"] === "string" && text["title"] && text["text"]) {
            return text;
        }
    }
    return null;
}

/** Only https: an address of another kind could run something in the page. */
function messageAddress(value) {
    try {
        var address = new URL(value);
        return address.protocol === "https:" ? address.href : null;
    } catch (e) {
        return null;
    }
}

/**
 * device: {product, system, language, version, account: true|false}
 * Anything this version doesn't know makes the message be skipped, instead of being shown to the wrong people.
 */
function isMessageForMe(message, device, now) {
    function isList(value) {
        return Array.isArray(value) && value.every(function (item) {
            return typeof item === "string";
        });
    }

    function isDate(value) {
        return value === null || typeof value === "string" && !isNaN(Date.parse(value));
    }

    function isVersion(value) {
        return value === null || typeof value === "string" && /^\d+(\.\d+)*$/.test(value);
    }

    if (!message || typeof message !== "object" || typeof message["id"] !== "number"
        || !Object.keys(message).every(function (name) {
            return NOTEFOX_MESSAGE_FIELDS.indexOf(name) !== -1;
        })
        || !Object.prototype.hasOwnProperty.call(NOTEFOX_MESSAGE_KINDS, message["kind"])
        || ["all", "with", "without"].indexOf(message["account"]) === -1
        || !isList(message["products"]) || !isList(message["systems"]) || !isList(message["languages"])
        || !isDate(message["start"]) || !isDate(message["end"]) || !isVersion(message["version-min"]) || !isVersion(message["version-max"])
        || message["url"] !== null && !messageAddress(message["url"])) {
        return false;
    }

    function isIn(list, value) {
        return list.length === 0 || list.indexOf(value) !== -1;
    }

    return isIn(message["products"], device.product)
        && isIn(message["systems"], device.system)
        && (isIn(message["languages"], device.language) || message["languages"].indexOf(device.language.split("-")[0]) !== -1)
        && (message["account"] === "all" || (message["account"] === "with") === device.account)
        && (message["version-min"] === null || compareVersions(device.version, message["version-min"]) >= 0)
        && (message["version-max"] === null || compareVersions(device.version, message["version-max"]) <= 0)
        && (message["start"] === null || Date.parse(message["start"]) <= now)
        && (message["end"] === null || Date.parse(message["end"]) >= now)
        && messageText(message, device.language) !== null;
}

/** The warnings first, then the most recent. */
function sortMessages(messages) {
    return messages.slice().sort(function (a, b) {
        return (b["kind"] === "warning") - (a["kind"] === "warning")
            || (Date.parse(b["start"]) || 0) - (Date.parse(a["start"]) || 0) || b["id"] - a["id"];
    });
}

/* ── How it looks: also in the preview of the administrators ── */

function messageLink(message, text, kind) {
    var address = message["url"] && messageAddress(message["url"]);
    return address && text["button"] ? newElement("a", {
        "class": "btn " + kind, "href": address, "target": "_blank", "rel": "noopener noreferrer"
    }, text["button"]) : null;
}

function messageNotice(message, text, close) {
    return newElement("div", {"class": "notice message" + (message["kind"] === "warning" ? " notice--warning" : ""), "role": "group", "aria-label": text["title"]}, [
        appIcon(NOTEFOX_MESSAGE_KINDS[message["kind"]], 20),
        newElement("div", {}, [
            newElement("strong", {"dir": "auto"}, text["title"]),
            newElement("span", {"dir": "auto"}, text["text"]),
            messageLink(message, text, "btn--white btn--small")
        ]),
        newElement("button", {"type": "button", "class": "icon-button", "aria-label": appText("js.close"), "title": appText("js.close"), "click": close}, appIcon("close", 18))
    ]);
}

/** What is inside the window of an important message. */
function messageWindow(message, text, close, titleId) {
    var link = messageLink(message, text, "");
    if (link) {
        link.addEventListener("click", close);
    }
    return [
        newElement("h2", {"id": titleId || null}, [appIcon(NOTEFOX_MESSAGE_KINDS[message["kind"]], 22), newElement("span", {"dir": "auto"}, text["title"])]),
        newElement("p", {"dir": "auto"}, text["text"]),
        newElement("div", {"class": "dialog-actions"}, [
            newElement("button", {"type": "button", "class": "btn" + (link ? " btn--plain" : ""), "click": close}, appText("js.got_it")), link
        ])
    ];
}

/* ── In the page of the notes ── */

function readSaved(key) {
    try {
        return JSON.parse(localStorage.getItem(key));
    } catch (e) {
        return null;
    }
}

/** Without a place where to remember, what was closed comes back at the next visit. */
function writeSaved(key, value) {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch (e) {
    }
}

function pageSystem() {
    var name = navigator.userAgentData && navigator.userAgentData.platform || "";
    var agent = navigator.userAgent;
    // an iPad says that it is a Mac, but a Mac has no touch screen
    return /android/i.test(name + agent) ? "android" : /iphone|ipad|ipod/i.test(agent) || /mac/i.test(agent) && navigator.maxTouchPoints > 1 ? "ios"
        : /mac/i.test(name + agent) ? "macos" : /win/i.test(name + agent) ? "windows" : /linux/i.test(name + agent) ? "linux" : "";
}

/** The list, asked at most every six hours: without an answer the last one is still good. */
function loadMessages() {
    var saved = readSaved(NOTEFOX_MESSAGES_KEY) || {};
    var messages = Array.isArray(saved["messages"]) ? saved["messages"] : [];
    var now = Date.now();
    // with the clock moved back the next time could be years away
    if (typeof saved["next"] === "number" && now < saved["next"] && saved["next"] - now <= NOTEFOX_MESSAGES_PAUSE) {
        return Promise.resolve(messages);
    }
    return notefoxApi("/messages", {}).then(function (data) {
        messages = data && Array.isArray(data["messages"]) ? data["messages"].slice(0, 20) : [];
        return NOTEFOX_MESSAGES_PAUSE;
    }, function (error) {
        // no connection: it can be tried again before
        return error.code === null ? 600000 : NOTEFOX_MESSAGES_PAUSE;
    }).then(function (pause) {
        writeSaved(NOTEFOX_MESSAGES_KEY, {next: now + pause, messages: messages});
        return messages;
    });
}

/** Somebody is writing, or something else is open over the page. */
function isPageBusy() {
    var active = document.activeElement;
    return document.hidden || document.querySelector("dialog[open], .popover, .nf-select-panel") !== null
        || !!active && (active.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(active.tagName));
}

function startMessages(place) {
    var device = {product: "web", system: pageSystem(), language: pageLanguage(), version: NOTEFOX_VERSION, account: getSession() !== null};
    var messages = [];

    function closed() {
        var ids = readSaved(NOTEFOX_MESSAGES_CLOSED_KEY);
        return Array.isArray(ids) ? ids : [];
    }

    function choose(isWindow) {
        var ids = closed();
        return sortMessages(messages.filter(function (message) {
            return isMessageForMe(message, device, Date.now()) && (message["kind"] === "important") === isWindow && ids.indexOf(message["id"]) === -1;
        }))[0];
    }

    function close(message) {
        writeSaved(NOTEFOX_MESSAGES_CLOSED_KEY, closed().concat(message["id"]));
    }

    function showNotice(hasFocus) {
        var message = choose(false);
        place.replaceChildren(message ? messageNotice(message, messageText(message, device.language), function () {
            close(message);
            messages = messages.filter(function (other) {
                return other !== message;
            });
            showNotice(true);
        }) : "");
        if (hasFocus) {
            var button = place.querySelector("button");
            var next = button || document.getElementById("list-title");
            if (!button) next.setAttribute("tabindex", "-1");
            next.focus({preventScroll: true});
        }
    }

    function showWindow() {
        var message = choose(true);
        if (!message) {
            return;
        }
        if (isPageBusy()) {
            setTimeout(showWindow, 3000);
            return;
        }
        // only once, whatever closes it
        close(message);
        var dialog = newElement("dialog", {"class": "dialog dialog--message", "aria-labelledby": "message-window-title"});
        dialog.append.apply(dialog, messageWindow(message, messageText(message, device.language), function () {
            dialog.close();
        }, "message-window-title"));
        dialog.addEventListener("close", function () {
            dialog.remove();
        });
        document.body.append(dialog);
        dialog.showModal();
    }

    loadMessages().then(function (list) {
        messages = list;
        showNotice(false);
        showWindow();
    });
}

if (document.getElementById("news") && getSession() !== null) {
    startMessages(document.getElementById("news"));
}
