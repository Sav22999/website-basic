/**
 * Notefox Account - the messages to who uses Notefox, for the administrators.
 * Needs js/account.js, js/messages.js and js/admin.js. The server checks everything again.
 */

var MESSAGE_PRODUCTS = ["firefox", "chrome", "edge", "safari", "web", "mobile", "desktop"];
var MESSAGE_SYSTEMS = {windows: "Windows", macos: "macOS", linux: "Linux", android: "Android", ios: "iOS"};
// the languages of the interface of the products; the first ones are always in sight
var MESSAGE_LANGUAGES = ["en", "it", "fr", "es", "de", "af", "ar", "ca", "cs", "da", "el", "fi", "fy", "he", "hu", "ia", "ja", "ko", "nl", "no",
    "pl", "pt-BR", "pt-PT", "ro", "ru", "sr", "sv", "tr", "uk", "vi", "zh-CN", "zh-TW"];
var MESSAGE_LANGUAGES_SEEN = 5;
var MESSAGES_PAGE = "/my/account/admin/messages/";
// the first version which shows the messages
var MESSAGES_SINCE = "6.0";
// a message saves by itself this long after the last change, and at least this often while it is being written
var AUTOSAVE_AFTER = 5000;
var AUTOSAVE_WITHIN = 15000;
// when it didn't work
var AUTOSAVE_AGAIN = 30000;
var AUTOSAVE_TIMEOUT = 10000;

function messageWord(key, values) {
    return appText("message." + key, values);
}

function messagesPart() {
    if (document.getElementById("message-editor")) {
        messageEditor();
    } else {
        messageList();
    }
}

function languageLabel(code) {
    try {
        return firstUpper(new Intl.DisplayNames(pageLanguage(), {type: "language"}).of(code));
    } catch (e) {
        return code;
    }
}

function productLabel(name) {
    return {firefox: "Firefox", chrome: "Chrome", edge: "Edge", safari: "Safari"}[name] || messageWord(name);
}

/** What limits who sees it: [name of the field, words]; the first and the last one are always there. */
function messageLimits(message, isShort) {
    function names(list, label, any) {
        return list.length === 0 ? any : list.length > 3 && isShort ? list.slice(0, 2).map(label).join(", ") + " +" + (list.length - 2) : list.map(label).join(", ");
    }

    var min = message["version-min"];
    var max = message["version-max"];
    return [
        names(message["products"], productLabel, messageWord("any_product")),
        message["systems"].length > 0 ? names(message["systems"], function (name) {
            return MESSAGE_SYSTEMS[name] || name;
        }) : null,
        message["account"] !== "all" ? messageWord(message["account"]) : null,
        !min && !max ? null : min === max ? messageWord("only_version", {version: min})
            : min && max ? messageWord("between_versions", {first: min, last: max})
                : min ? messageWord("from_version", {version: min}) : messageWord("to_version", {version: max}),
        names(message["languages"], languageLabel, messageWord("any_language"))
    ].filter(Boolean);
}

function messageDates(message) {
    var format = new Intl.DateTimeFormat(pageLanguage(), {dateStyle: "medium"});
    var start = toDate(message["start"]);
    var end = toDate(message["end"]);
    if (start && end) {
        return start <= end ? format.formatRange(start, end) : format.format(start) + " – " + format.format(end);
    }
    return start ? messageWord("from_date", {date: format.format(start)}) : end ? messageWord("to_date", {date: format.format(end)}) : messageWord("no_dates");
}

function messageTitle(message) {
    var texts = message["texts"] || {};
    var text = messageText(message, pageLanguage());
    if (text) {
        return text["title"];
    }
    // a draft can have half of it
    for (var language in texts) {
        if (texts[language]["title"] || texts[language]["text"]) {
            return texts[language]["title"] || texts[language]["text"].slice(0, 120);
        }
    }
    return messageWord("untitled");
}

/* ── List ── */

function messageList() {
    var FILTERS = {all: "all", active: "active", scheduled: "scheduled", draft: "drafts", ended: "ended"};
    var list = document.getElementById("messages");
    var filters = document.getElementById("messages-filters");
    var count = document.getElementById("messages-count");
    var address = new URLSearchParams(location.search);
    var filter = Object.prototype.hasOwnProperty.call(FILTERS, address.get("show")) ? address.get("show") : "all";
    var messages = null;
    var menu = null;

    if (["draft", "scheduled", "active"].indexOf(address.get("saved")) !== -1) {
        showFormMessage("messages-message", messageWord("saved_" + address.get("saved")), false);
        address.delete("saved");
        saveAddress();
    }

    function saveAddress() {
        var query = address.toString();
        history.replaceState(null, "", location.pathname + (query ? "?" + query : ""));
    }

    function closeMenu(returnsFocus) {
        if (!menu) return;
        var closed = menu;
        menu = null;
        closed.button.setAttribute("aria-expanded", "false");
        closed.element.remove();
        if (returnsFocus) closed.button.focus();
    }

    function openMenu(button, message) {
        var wasOpen = menu && menu.button === button;
        closeMenu();
        if (wasOpen) return;

        function item(icon, text, action) {
            return newElement(typeof action === "string" ? "a" : "button", typeof action === "string"
                ? {"role": "menuitem", "tabindex": "-1", "href": action}
                : {"type": "button", "role": "menuitem", "tabindex": "-1", "click": function () {
                    closeMenu(true);
                    action();
                }}, [appIcon(icon, 18), newElement("span", {}, text)]);
        }

        var state = message["state"];
        var element = newElement("div", {"class": "admin-menu", "role": "menu", "aria-label": button.getAttribute("aria-label")}, [
            item("edit", messageWord("change"), MESSAGES_PAGE + "?edit=" + message["id"]),
            item("copy", messageWord("duplicate"), MESSAGES_PAGE + "?copy=" + message["id"]),
            state === "active" ? item("clock", messageWord("end_now"), function () {
                change("end", message);
            }) : null,
            state === "scheduled" ? item("clock", messageWord("to_draft"), function () {
                change("draft", message);
            }) : null,
            item("trash", messageWord("delete"), function () {
                change("delete", message);
            })
        ]);
        element.addEventListener("keydown", function (event) {
            var items = Array.from(element.children);
            var index = items.indexOf(document.activeElement);
            var next = {ArrowDown: index + 1, ArrowUp: index - 1, Home: 0, End: items.length - 1}[event.key];
            if (next !== undefined) {
                event.preventDefault();
                items[(next + items.length) % items.length].focus();
            } else if (event.key === "Escape") {
                event.preventDefault();
                closeMenu(true);
            } else if (event.key === "Tab") {
                closeMenu(true);
            }
        });
        menu = {button: button, element: element};
        button.setAttribute("aria-expanded", "true");
        document.body.append(element);
        placeMenu();
        element.firstChild.focus({preventScroll: true});
    }

    function placeMenu() {
        if (!menu) return;
        var box = menu.button.getBoundingClientRect();
        var size = menu.element.getBoundingClientRect();
        var width = document.documentElement.clientWidth;
        var left = document.documentElement.dir === "rtl" ? box.left : box.right - size.width;
        var isBelow = window.innerHeight - box.bottom - 12 >= size.height || box.top < size.height + 12;
        menu.element.style.left = Math.max(8, Math.min(left, width - size.width - 8)) + "px";
        menu.element.style.top = Math.max(8, isBelow ? box.bottom + 4 : box.top - size.height - 4) + "px";
    }

    document.addEventListener("pointerdown", function (event) {
        if (menu && !menu.element.contains(event.target) && !menu.button.contains(event.target)) closeMenu();
    });
    window.addEventListener("resize", placeMenu);
    document.addEventListener("scroll", placeMenu, true);

    // what: end | draft | delete
    function change(what, message) {
        var words = {
            end: ["end_ask", "end_text", "end_now", "primary"], draft: ["draft_ask", "draft_text", "to_draft", "primary"], "delete": ["delete_ask", "delete_text", "delete", "danger"]
        }[what];
        askDialog({
            title: messageWord(words[0], {title: messageTitle(message)}),
            text: messageWord(words[1]),
            buttons: [{name: "yes", label: messageWord(words[2]), kind: words[3]}]
        }).then(function (answer) {
            if (answer !== "yes") return;
            hideFormMessage("messages-message");
            // a message which hasn't begun goes back to the drafts with the same request
            return notefoxAuthenticatedApi("/admin/messages/" + (what === "delete" ? "delete" : "end"), {id: message["id"]}).then(function () {
                if (what === "delete") removeCopy(draftPlace(message["id"]));
                showFormMessage("messages-message", messageWord({end: "done_end", draft: "done_draft", "delete": "done_delete"}[what]), false);
                return load();
            }).then(function () {
                // the row may not be there any more
                (list.querySelector('[data-id="' + message["id"] + '"] .icon-button') || filters.querySelector('[aria-pressed="true"]')).focus();
            });
        }).catch(function (error) {
            showAdminError("messages-message", error);
        });
    }

    function row(message) {
        var title = messageTitle(message);
        var state = message["state"];
        var more = newElement("button", {
            "type": "button", "class": "icon-button", "aria-haspopup": "menu", "aria-expanded": "false",
            "aria-label": messageWord("actions", {title: title}), "title": messageWord("actions", {title: title}), "click": function () {
                openMenu(more, message);
            }
        }, appIcon("more", 20));
        return newElement("li", {"data-id": message["id"]}, [
            appIcon(NOTEFOX_MESSAGE_KINDS[message["kind"]], 20),
            newElement("div", {"class": "row-text"}, [
                newElement("a", {"href": MESSAGES_PAGE + "?edit=" + message["id"]}, newElement("strong", {"dir": "auto"}, title)),
                newElement("div", {"class": "admin-tags"}, [newElement("small", {}, messageWord(message["kind"]))].concat(messageLimits(message, true).map(function (text) {
                    return newElement("span", {}, text);
                })))
            ]),
            newElement("div", {"class": "admin-state is-" + state}, [newElement("strong", {}, messageWord("is_" + state)), newElement("span", {}, messageDates(message)),
                message["pending"] ? newElement("span", {"class": "is-pending"}, messageWord("pending")) : null]),
            more
        ]);
    }

    function show() {
        closeMenu();
        filters.replaceChildren.apply(filters, Object.keys(FILTERS).map(function (name) {
            var total = messages === null ? null : messages.filter(function (message) {
                return name === "all" || message["state"] === name;
            }).length;
            return newElement("button", {
                "type": "button", "class": "chip", "data-filter": name, "aria-pressed": String(name === filter), "click": function () {
                    filter = name;
                    if (name === "all") address.delete("show"); else address.set("show", name);
                    saveAddress();
                    show();
                    filters.querySelector('[data-filter="' + name + '"]').focus();
                }
            }, [newElement("span", {}, messageWord(FILTERS[name])), total ? newElement("small", {}, formatNumber(total)) : null]);
        }));
        if (messages === null) return;
        var seen = messages.filter(function (message) {
            return filter === "all" || message["state"] === filter;
        });
        list.replaceChildren.apply(list, seen.map(row));
        count.textContent = seen.length > 0 ? "" : messageWord(messages.length === 0 ? "empty" : "empty_filter");
    }

    /**
     * What an editor has sent while it was being closed is on the server by now: the copy in this browser isn't needed any more.
     * Returns true when something is still on its way.
     */
    function clearCopies() {
        var place = draftPlace("");
        var isWaiting = false;
        try {
            Object.keys(localStorage).forEach(function (name) {
                var copy = name.indexOf(place) === 0 ? readCopy(name) : null;
                if (!copy || !copy["is-sent"]) return;
                var isThere = messages.some(function (message) {
                    return message["revision"] === copy["sent"][copy["sent"].length - 1];
                });
                if (isThere) localStorage.removeItem(name); else if (Date.now() - copy["time"] < 10000) isWaiting = true;
            });
        } catch (e) {
        }
        return isWaiting;
    }

    function load(isAgain) {
        return notefoxAuthenticatedApi("/admin/messages", {}).then(function (data) {
            var isAvailable = data["available"];
            document.getElementById("messages-skeleton").classList.add("hidden2");
            document.getElementById("message-new").classList.toggle("hidden2", !isAvailable);
            filters.classList.toggle("hidden2", !isAvailable);
            messages = data["messages"] || [];
            show();
            if (clearCopies() && !isAgain) {
                setTimeout(function () {
                    if (!menu && !document.querySelector("dialog") && !list.contains(document.activeElement)) load(true).catch(function () {
                    });
                }, 1500);
            }
            if (!isAvailable) {
                count.textContent = unavailableText(data) + " " + messageWord("no_table_hint", {file: "api/v2/install/messages.sql"});
            }
        });
    }

    show();
    load().catch(function (error) {
        document.getElementById("messages-skeleton").classList.add("hidden2");
        showAdminError("messages-message", error);
    });
}

/* ── The copy in this browser of what the server doesn't have yet ── */

function readCopy(place) {
    try {
        var copy = JSON.parse(localStorage.getItem(place));
        return copy && typeof copy === "object" && copy["message"] && typeof copy["message"] === "object" && Array.isArray(copy["sent"]) ? copy : null;
    } catch (e) {
        return null;
    }
}

function writeCopy(place, copy) {
    try {
        localStorage.setItem(place, JSON.stringify(copy));
    } catch (e) {
        // blocked or full: the page says that it isn't saved
    }
}

function removeCopy(place) {
    try {
        localStorage.removeItem(place);
    } catch (e) {
    }
}

/** For a revision, a new message, a tab: nobody else has the same. */
function newName() {
    return Array.from(crypto.getRandomValues(new Uint8Array(12)), function (value) {
        return value.toString(16).padStart(2, "0");
    }).join("");
}

/* ── New message, or change of one ── */

function messageEditor() {
    var form = document.getElementById("message-editor");
    var address = new URLSearchParams(location.search);
    var id = /^\d+$/.test(address.get("edit") || "") ? Number(address.get("edit")) : null;
    var from = id || (/^\d+$/.test(address.get("copy") || "") ? Number(address.get("copy")) : null);
    var EMPTY = {
        kind: "news", products: [], systems: [], languages: [], account: "all", "version-min": null, "version-max": null,
        start: null, end: null, url: null, texts: {}
    };
    var message = Object.assign({}, EMPTY, {texts: {}});
    var state = "draft";
    var saved = "";
    var isSending = false;
    var language = "en";
    var textLanguages = [];
    var versions = "any";
    // the lists with every language, closed until they are asked for
    var isOpen = {texts: false, languages: false};

    function byId(name) {
        return document.getElementById(name);
    }

    function current() {
        return message["texts"][language] || (message["texts"][language] = {title: "", text: "", button: ""});
    }

    /* The day in the date fields is the one of who writes: from its first second to its last one. */

    function toDay(value) {
        var date = toDate(value);
        return date === null ? "" : date.getFullYear() + "-" + String(date.getMonth() + 1).padStart(2, "0") + "-" + String(date.getDate()).padStart(2, "0");
    }

    function fromDay(day, isEnd) {
        var date = day ? new Date(day + (isEnd ? "T23:59:59" : "T00:00:00")) : null;
        return date === null || isNaN(date.getTime()) ? null : date.toISOString().slice(0, 19) + "Z";
    }

    /** A message in the only form which can be compared with another one: same fields, same order, no empty language. */
    function contentOf(source) {
        var result = {};
        Object.keys(EMPTY).forEach(function (name) {
            result[name] = source[name] === undefined ? EMPTY[name] : source[name];
        });
        var texts = source["texts"] || {};
        result["texts"] = {};
        Object.keys(texts).sort().forEach(function (name) {
            var text = {};
            ["title", "text", "button"].forEach(function (part) {
                text[part] = (texts[name][part] || "").trim();
            });
            if (text["title"] || text["text"] || text["button"]) result["texts"][name] = text;
        });
        return result;
    }

    function content() {
        var result = contentOf(message);
        result["version-min"] = versions === "from" || versions === "between" || versions === "only" ? message["version-min"] : null;
        result["version-max"] = versions === "only" ? message["version-min"] : versions === "to" || versions === "between" ? message["version-max"] : null;
        return result;
    }

    /* ── Fields ── */

    function pressed(isPressed, text, click, className) {
        return newElement("button", {"type": "button", "class": className || null, "aria-pressed": String(isPressed), "click": click}, text);
    }

    /** Draws a group again and leaves the focus on the same button. */
    function draw(groupId, buttons) {
        var group = byId(groupId);
        var index = Array.from(group.children).indexOf(document.activeElement);
        group.replaceChildren.apply(group, buttons.filter(Boolean));
        if (index !== -1) {
            group.children[Math.min(index, group.children.length - 1)].focus({preventScroll: true});
        }
    }

    function drawOne(groupId, names, value, label, choose) {
        draw(groupId, names.map(function (name) {
            return pressed(name === value, label(name), function () {
                choose(name);
                show();
            });
        }));
    }

    function drawMany(field, names, label, any, more) {
        draw(field, [pressed(message[field].length === 0, any, function () {
            message[field] = [];
            show();
        }, "chip")].concat(names.map(function (name) {
            var isIn = message[field].indexOf(name) !== -1;
            return pressed(isIn, label(name), function () {
                message[field] = isIn ? message[field].filter(function (other) {
                    return other !== name;
                }) : message[field].concat(name);
                show();
            }, "chip");
        }), more));
    }

    function moreButton(field, text) {
        return isOpen[field] ? null : newElement("button", {
            "type": "button", "class": "chip chip--add", "aria-expanded": "false", "click": function () {
                isOpen[field] = true;
                show();
            }
        }, [appIcon("plus", 14), newElement("span", {}, text)]);
    }

    function drawTexts() {
        var languages = isOpen["texts"] ? textLanguages.concat(MESSAGE_LANGUAGES.filter(function (code) {
            return textLanguages.indexOf(code) === -1;
        })) : textLanguages;
        draw("texts", languages.map(function (code) {
            var isAdded = textLanguages.indexOf(code) !== -1;
            return newElement("button", {
                "type": "button", "class": "chip" + (isAdded ? "" : " chip--add"), "aria-pressed": String(code === language), "data-language": code, "click": function () {
                    if (!isAdded) textLanguages.push(code);
                    language = code;
                    isOpen["texts"] = false;
                    showFields();
                    show();
                    byId("texts").querySelector('[data-language="' + code + '"]').focus();
                }
            }, [isAdded ? null : appIcon("plus", 14), newElement("span", {}, languageLabel(code))]);
        }).concat(moreButton("texts", messageWord("add_language")), language === "en" || isOpen["texts"] ? null : newElement("button", {
            "type": "button", "class": "chip", "click": function () {
                delete message["texts"][language];
                textLanguages.splice(textLanguages.indexOf(language), 1);
                language = textLanguages[0];
                showFields();
                show();
                byId("texts").querySelector('[aria-pressed="true"]').focus();
            }
        }, [appIcon("trash", 14), newElement("span", {}, messageWord("remove_language", {name: languageLabel(language)}))])));
    }

    /** Writes in the fields what the message has. */
    function showFields() {
        ["title", "text", "button"].forEach(function (name) {
            byId("message-" + name).value = current()[name] || "";
            byId("message-" + name).lang = language;
        });
        byId("message-url").value = message["url"] || "";
        byId("message-version-min").value = message["version-min"] || "";
        byId("message-version-max").value = message["version-max"] || "";
        byId("message-start").value = toDay(message["start"]);
        byId("message-end").value = toDay(message["end"]);
        clearErrors();
    }

    /** Everything which follows from the message: choices, preview, who sees it, buttons. */
    function show() {
        drawOne("kind", Object.keys(NOTEFOX_MESSAGE_KINDS), message["kind"], messageWord, function (name) {
            message["kind"] = name;
        });
        byId("kind-hint").textContent = messageWord("about_" + message["kind"]);
        drawTexts();
        drawMany("products", MESSAGE_PRODUCTS, productLabel, messageWord("any_product"));
        drawMany("systems", Object.keys(MESSAGE_SYSTEMS), function (name) {
            return MESSAGE_SYSTEMS[name];
        }, messageWord("any_system"));
        drawMany("languages", MESSAGE_LANGUAGES.filter(function (code, index) {
            return isOpen["languages"] || index < MESSAGE_LANGUAGES_SEEN || message["languages"].indexOf(code) !== -1;
        }), languageLabel, messageWord("any_language"), moreButton("languages", messageWord("other_languages")));
        drawOne("account", ["all", "with", "without"], message["account"], function (name) {
            return messageWord(name === "all" ? "any_account" : name);
        }, function (name) {
            message["account"] = name;
        });
        drawOne("versions", ["any", "from", "to", "between", "only"], versions, function (name) {
            return messageWord("version_" + name);
        }, function (name) {
            versions = name;
            clearErrors();
        });
        byId("versions-fields").classList.toggle("hidden2", versions === "any");
        setField("version-min", versions !== "any" && versions !== "to", versions === "only" ? adminText("version") : messageWord("version_min"));
        setField("version-max", versions === "to" || versions === "between", messageWord("version_max"));
        showResult();
    }

    function setField(name, isVisible, label) {
        var field = byId("message-" + name).closest(".form-field");
        field.classList.toggle("hidden2", !isVisible);
        field.querySelector("label").textContent = label;
    }

    function showResult() {
        var now = content();
        var text = Object.assign({}, now["texts"][language] || {});
        text["title"] = text["title"] || messageWord("heading");
        text["text"] = text["text"] || messageWord("body");
        var close = function () {
        };
        var preview = byId("message-preview");
        preview.className = "message-preview" + (now["kind"] === "important" ? " message-preview--window" : "");
        preview.replaceChildren(now["kind"] === "important"
            ? newElement("div", {"class": "dialog dialog--message"}, messageWindow(now, text, close)) : messageNotice(now, text, close));

        byId("message-who").replaceChildren.apply(byId("message-who"), messageLimits(now).concat(messageDates(now)).map(function (line) {
            return newElement("li", {}, line);
        }));
        var isForNobody = /^\d+(\.\d+)*$/.test(now["version-max"] || "") && compareVersions(now["version-max"], MESSAGES_SINCE) < 0;
        if (isForNobody) {
            showFormMessage("message-nobody", messageWord("too_old", {version: MESSAGES_SINCE}), true);
        } else {
            hideFormMessage("message-nobody");
        }

        var isLater = now["start"] !== null && Date.parse(now["start"]) > Date.now();
        byId("message-schedule").textContent = messageWord(isLater ? "schedule" : state === "active" ? "save" : "show_now");
        byId("message-draft").textContent = messageWord(state === "active" || state === "scheduled" ? "to_draft" : "save_draft");
        byId("message-closed").classList.toggle("hidden2", id === null || state === "draft");
        changed();
    }

    /* ── Errors ── */

    function clearErrors() {
        form.querySelectorAll(".field-error").forEach(function (element) {
            element.remove();
        });
        form.querySelectorAll("[aria-invalid]").forEach(function (element) {
            element.removeAttribute("aria-invalid");
            element.removeAttribute("aria-describedby");
        });
    }

    /** error: {field, language, reason}, as the server answers. */
    function showFieldError(error) {
        var field = error["field"] === "texts" ? "title" : error["field"];
        var element = form.querySelector('[data-field="' + field + '"]');
        if (!element) {
            showFormMessage("messages-message", appText("err.fields"), true);
            return;
        }
        if (error["language"] && MESSAGE_LANGUAGES.indexOf(error["language"]) !== -1) {
            language = error["language"];
            if (textLanguages.indexOf(language) === -1) textLanguages.push(language);
            showFields();
            show();
        }
        clearErrors();
        var words = {
            "missing": {title: language === "en" ? "err_english" : "err_missing", button: "err_button", url: "err_url_missing"}[field] || "err_missing",
            "not-valid": {url: "err_url", "version-min": "err_version", "version-max": "err_version"}[field] || "err_not_valid",
            "too-long": "err_long", "markup": "err_markup", "in-the-past": "err_past",
            "before-start": field === "version-max" ? "err_versions" : "err_dates"
        };
        element.setAttribute("aria-invalid", "true");
        element.setAttribute("aria-describedby", "message-error");
        element.after(newElement("p", {"class": "field-error", "id": "message-error", "role": "alert"}, messageWord(words[error["reason"]] || "err_not_valid")));
        element.focus();
        element.scrollIntoView({block: "center"});
    }

    /* ── Saving by itself ── */

    var tab = newName();
    var places = draftPlace("");
    var startAddress = location.search;
    // the place of the copy in this browser: the id of the message, or "new" and "copy-12" until it has one
    var place = places + (id !== null ? id : from !== null ? "copy-" + from : "new");
    var isReady = false;
    var isLeaving = false;
    // names a new message: the same one sent twice is only one
    var key = newName();
    // the revision of the server this page started from, and the ones sent from here which may have arrived without an answer
    var base = null;
    var sent = [];
    // the published version, null for a draft
    var published = null;
    // where "discard" goes back to for a draft
    var original = null;
    // the version of the server when somebody else has changed the message: from then on nothing is saved there until a choice
    var other = null;
    var isGone = false;
    var refused = null;
    var expired = null;
    var sending = null;
    var timer = 0;
    var since = 0;
    var pausedUntil = 0;

    function hasText(now) {
        return Object.keys(now["texts"]).length > 0;
    }

    function keepCopy(isSent) {
        writeCopy(place, {tab: tab, time: Date.now(), key: key, base: base, sent: sent, "is-sent": !!isSent, message: content()});
    }

    function isCopied() {
        var copy = readCopy(place);
        return copy !== null && copy["tab"] === tab && JSON.stringify(copy["message"]) === JSON.stringify(content());
    }

    /** The one of another tab stays. */
    function dropCopy() {
        var copy = readCopy(place);
        if (copy && copy["tab"] === tab) removeCopy(place);
    }

    /** After every change, and after every answer. */
    function changed() {
        if (!isReady || isLeaving) return;
        var now = JSON.stringify(content());
        showDiscard();
        if (now === saved) {
            clearTimeout(timer);
            since = 0;
            if (!sending) {
                dropCopy();
                if (byId("message-state").dataset.where === "here") showState("");
            }
            return;
        }
        var copy = readCopy(place);
        if (!copy || copy["tab"] !== tab || JSON.stringify(copy["message"]) !== now) keepCopy(false);
        since = since || Date.now();
        plan(Math.min(Date.now() + AUTOSAVE_AFTER, since + AUTOSAVE_WITHIN));
    }

    function plan(when) {
        clearTimeout(timer);
        timer = setTimeout(autosave, Math.max(0, Math.max(when, pausedUntil) - Date.now()));
    }

    function clock() {
        return new Intl.DateTimeFormat(pageLanguage(), {timeStyle: "short"}).format(new Date());
    }

    /** One line near the buttons. It changes only when there is something new to say, so it isn't read out at every save. */
    function showState(text, more) {
        var element = byId("message-state");
        element.dataset.where = "server";
        if (element.dataset.text === text) return;
        element.dataset.text = text;
        element.replaceChildren.apply(element, [text].concat(more || []));
    }

    /** It isn't on the server: is it at least here? */
    function showLocal(field, more) {
        showState(!isCopied() ? messageWord("auto_none") : field ? messageWord("auto_refused", {field: field}) : messageWord("auto_local"), more);
        byId("message-state").dataset.where = "here";
    }

    function autosave(isClosing) {
        clearTimeout(timer);
        var now = content();
        var text = JSON.stringify(now);
        if (!isReady || isLeaving || isSending || sending || text === saved) return;
        if (other || isGone) return;
        var session = getSession();
        if (!hasText(now) || text === refused || !session || session["token"] === expired) {
            if (!session || session["token"] === expired) showExpired(); else if (!hasText(now)) showLocal();
            return;
        }
        if (Date.now() < pausedUntil) {
            plan(pausedUntil);
            return;
        }
        var body = {auto: true, status: "draft", message: now, revision: newName(), base: base, key: key};
        if (id !== null) body["id"] = id;
        sent.push(body["revision"]);
        since = 0;
        keepCopy(true);
        // only when it takes long, or it would blink every few seconds
        var slow = setTimeout(function () {
            showState(messageWord("auto_saving"));
        }, 700);
        sending = notefoxAuthenticatedApi("/admin/messages/save", body, {isQuiet: true, keepalive: isClosing === true, timeout: AUTOSAVE_TIMEOUT}).then(function (data) {
            saved = text;
            arrived(data["message"]);
            clearTimeout(slow);
            showState(published === saved ? "" : messageWord(state === "draft" ? "auto_saved" : "auto_pending", {time: clock()}));
            sending = null;
            changed();
        }, function (error) {
            clearTimeout(slow);
            sending = null;
            notSaved(error, text, session);
        });
    }

    /** The server has a version of this message which comes from here. */
    function arrived(answer) {
        var name = places + answer["id"];
        id = answer["id"];
        base = answer["revision"];
        state = answer["state"];
        published = state === "draft" ? null : JSON.stringify(contentOf(answer));
        sent = [];
        refused = null;
        if (place !== name) {
            dropCopy();
            place = name;
            address.delete("copy");
            address.set("edit", id);
            history.replaceState(null, "", location.pathname + "?" + address.toString());
        }
        if (JSON.stringify(content()) !== saved) keepCopy(false);
    }

    /** True when the version of a conflict is one sent from here, whose answer got lost: it goes on from there. */
    function isFromHere(answer) {
        if (sent.indexOf(answer["revision"]) === -1) return false;
        arrived(answer);
        return true;
    }

    function notSaved(error, text, session) {
        var data = error.data || {};
        if (error.code === 409 && data["message"]) {
            if (isFromHere(data["message"])) plan(0); else showConflict(data["message"]);
        } else if (error.code === 400 && data["field"] === "id") {
            showGone();
        } else if (error.code === 400) {
            // it stays as it is until something changes: maybe it is only half written
            refused = text;
            showLocal(fieldLabel(data));
        } else if (isSessionError(error)) {
            expired = session["token"];
            showExpired();
        } else {
            if (error.code === 429) pausedUntil = Date.now() + 2 * AUTOSAVE_AGAIN;
            showLocal();
            plan(Date.now() + AUTOSAVE_AGAIN);
        }
        if (JSON.stringify(content()) !== text) changed();
    }

    function fieldLabel(error) {
        var element = form.querySelector('[data-field="' + (error["field"] === "texts" ? "title" : error["field"]) + '"]');
        var label = element && element.closest(".form-field").querySelector("label, .form-label");
        return !label ? "" : label.textContent + (error["language"] && error["language"] !== language ? " · " + languageLabel(error["language"]) : "");
    }

    function showExpired() {
        showLocal(null, [newElement("span", {}, appText("err.session")), newElement("a", {
            "href": "/my/login/", "click": function () {
                clearSession();
                rememberPage();
            }
        }, appText("account.log_in"))]);
    }

    function showGone() {
        id = null;
        base = null;
        sent = [];
        key = newName();
        state = "draft";
        published = null;
        isGone = true;
        show();
        showState(messageWord("gone"));
    }

    /* A line with its choices, without the red of the errors: at the top when the page opens, near the buttons afterwards. */

    function showNotice(elementId, text, buttons) {
        var element = byId(elementId);
        element.replaceChildren(appIcon("info", 20), newElement("div", {}, [newElement("p", {}, text), newElement("div", {"class": "message-choices"}, buttons.map(function (item) {
            return newElement("button", {"type": "button", "class": "btn btn--white btn--small", "click": item[1]}, item[0]);
        }))]));
        element.classList.remove("hidden2");
    }

    function hideNotices() {
        ["message-found", "message-conflict"].forEach(function (name) {
            byId(name).replaceChildren();
            byId(name).classList.add("hidden2");
        });
    }

    function showConflict(answer, elementId) {
        other = answer;
        clearTimeout(timer);
        keepCopy(false);
        showLocal();
        hideNotices();
        showNotice(elementId || "message-conflict", messageWord("conflict"), [[messageWord("conflict_other"), function () {
            askDiscard(null).then(function (isSure) {
                if (!isSure) return;
                isLeaving = true;
                dropCopy();
                address.delete("copy");
                address.set("edit", answer["id"]);
                history.replaceState(null, "", location.pathname + "?" + address.toString());
                location.reload();
            });
        }], [messageWord("conflict_mine"), function () {
            other = null;
            hideNotices();
            arrived(answer);
            saved = JSON.stringify(contentOf(answer["pending"] || answer));
            show();
            autosave();
            byId("message-draft").focus();
        }]]);
        showDiscard();
    }

    /** The choice has to be made before anything else. */
    function askConflict() {
        var button = form.closest("#admin-content").querySelector(".message-choices button");
        button.focus();
        button.scrollIntoView({block: "center"});
    }

    function askDiscard(text) {
        return askDialog({
            title: messageWord("discard_ask"), text: text || messageWord("delete_text"),
            buttons: [{name: "yes", label: messageWord("discard"), kind: "danger"}]
        }).then(function (answer) {
            return answer === "yes";
        });
    }

    /** The button near the others, when there is something to go back to and the line at the top doesn't say it already. */
    function showDiscard() {
        var isThere = !other && !isGone && published !== null && JSON.stringify(content()) !== published;
        byId("message-discard").classList.toggle("hidden2", !isThere || !byId("message-found").classList.contains("hidden2"));
    }

    function discard() {
        askDiscard(published !== null ? messageWord("discard_live") : null).then(function (isSure) {
            if (!isSure) return;
            isSending = true;
            return Promise.resolve(sending).then(function () {
                if (other) {
                    isSending = false;
                    return;
                }
                if (published !== null) {
                    return notefoxAuthenticatedApi("/admin/messages/discard", {id: id}).then(function (data) {
                        restart(data["message"], data["message"]);
                    });
                }
                if (startAddress !== location.search && id !== null) {
                    // it began here as a new one
                    return notefoxAuthenticatedApi("/admin/messages/delete", {id: id}).then(function () {
                        isLeaving = true;
                        dropCopy();
                        location.replace(MESSAGES_PAGE + startAddress);
                    });
                }
                // the draft as it was when the page opened: it is saved like any other change
                isSending = false;
                restart(null, original);
            }).catch(function (error) {
                isSending = false;
                showAdminError("messages-message", error);
                byId("messages-message").scrollIntoView({block: "center"});
            });
        });
    }

    /** Fills the fields again. answer: what the server has now, when it has just said it. */
    function restart(answer, values) {
        isSending = false;
        isReady = false;
        hideNotices();
        if (answer) {
            arrived(answer);
            saved = JSON.stringify(contentOf(answer));
            dropCopy();
        }
        fill(values);
        isReady = true;
        showState("");
        changed();
        byId("message-title").focus();
    }

    byId("message-discard").addEventListener("click", discard);
    document.addEventListener("visibilitychange", function () {
        autosave(document.visibilityState === "hidden");
    });
    window.addEventListener("pagehide", function () {
        autosave(true);
    });
    window.addEventListener("pageshow", function (event) {
        // back from the history after publishing: what the page knows is old
        if (event.persisted && isLeaving) location.reload();
    });
    window.addEventListener("online", function () {
        autosave();
    });
    window.addEventListener("beforeunload", function (event) {
        if (isReady && !isLeaving && JSON.stringify(content()) !== saved && !isCopied()) {
            event.preventDefault();
        }
    });

    /* ── Saving ── */

    function save(status, button) {
        if (isSending) return;
        if (other) return askConflict();
        hideFormMessage("messages-message");
        clearErrors();

        function request(isAgain) {
            var now = content();
            var body = {status: status, message: Object.assign({}, now), revision: newName(), base: base, key: key};
            // the server takes an empty version as wrong, which is right when a limit has been chosen
            ["version-min", "version-max"].forEach(function (name) {
                var isAsked = name === "version-min" ? versions !== "any" && versions !== "to" : versions === "to" || versions === "between";
                if (isAsked && now[name] === null) body["message"][name] = "";
            });
            if (id !== null) body["id"] = id;
            sent.push(body["revision"]);
            if (JSON.stringify(now) !== saved) keepCopy(true);
            return notefoxAuthenticatedApi("/admin/messages/save", body).catch(function (error) {
                if (error.code === 409 && error.data && error.data["message"] && !isAgain && isFromHere(error.data["message"])) return request(true);
                throw error;
            });
        }

        function send() {
            isSending = true;
            var wasGone = isGone;
            clearTimeout(timer);
            button.setAttribute("aria-disabled", "true");
            form.firstElementChild.inert = true;

            function free() {
                isSending = false;
                button.removeAttribute("aria-disabled");
                form.firstElementChild.inert = false;
            }

            // the one which is saving by itself arrives first, so it can't undo this one
            return Promise.resolve(sending).then(function () {
                clearTimeout(timer);
                if (other || isGone && !wasGone) {
                    free();
                    return other ? askConflict() : null;
                }
                return request(false).then(function (data) {
                    isLeaving = true;
                    dropCopy();
                    location.href = MESSAGES_PAGE + "?saved=" + encodeURIComponent(data["message"]["state"]);
                });
            }).catch(function (error) {
                free();
                if (error.code === 409 && error.data && error.data["message"]) {
                    showConflict(error.data["message"]);
                    askConflict();
                } else if (error.code === 400 && error.data && error.data["field"] === "id") {
                    showGone();
                } else if (error.code === 400 && error.data && error.data["field"]) {
                    showFieldError(error.data);
                } else {
                    showAdminError("messages-message", error);
                    byId("messages-message").scrollIntoView({block: "center"});
                }
                changed();
            });
        }

        var isShown = state === "active" || state === "scheduled";
        if (status === "draft" ? !isShown : isShown) {
            return send();
        }
        return askDialog(status === "draft" ? {
            title: messageWord("draft_ask", {title: messageTitle(content())}), text: messageWord("draft_text"),
            buttons: [{name: "yes", label: messageWord("to_draft")}]
        } : {
            title: messageWord("show_ask", {title: messageTitle(content())}), text: messageWord("show_text"),
            content: newElement("ul", {}, messageLimits(content()).concat(messageDates(content())).map(function (line) {
                return newElement("li", {}, line);
            })),
            buttons: [{name: "yes", label: byId("message-schedule").textContent}]
        }).then(function (answer) {
            return answer === "yes" ? send() : null;
        });
    }

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        save("scheduled", byId("message-schedule"));
    });
    byId("message-draft").addEventListener("click", function () {
        save("draft", byId("message-draft"));
    });

    ["title", "text", "button"].forEach(function (name) {
        byId("message-" + name).addEventListener("input", function (event) {
            current()[name] = event.target.value;
            showResult();
        });
    });
    ["url", "version-min", "version-max"].forEach(function (name) {
        byId("message-" + name).addEventListener("input", function (event) {
            message[name] = event.target.value.trim() || null;
            showResult();
        });
    });
    ["start", "end"].forEach(function (name) {
        byId("message-" + name).addEventListener("input", function (event) {
            message[name] = fromDay(event.target.value, name === "end");
            showResult();
        });
    });

    /* ── Beginning ── */

    /** Writes a message in the page: values as the server sends them, or as contentOf() makes them. */
    function fill(values) {
        message = JSON.parse(JSON.stringify(contentOf(values)));
        textLanguages = Object.keys(message["texts"]);
        var mine = MESSAGE_LANGUAGES.indexOf(pageLanguage()) !== -1 ? pageLanguage() : pageLanguage().split("-")[0];
        (textLanguages.length > 0 || id !== null ? ["en"] : [mine, "en"]).forEach(function (code) {
            if (textLanguages.indexOf(code) === -1 && MESSAGE_LANGUAGES.indexOf(code) !== -1) textLanguages.push(code);
        });
        language = textLanguages.indexOf(mine) !== -1 ? mine : textLanguages[0];
        var min = message["version-min"];
        var max = message["version-max"];
        versions = !min && !max ? "any" : min === max ? "only" : min && max ? "between" : min ? "from" : "to";
        showFields();
        show();
    }

    /** found: the message to change, or the one to copy. copy: what this browser has of it. */
    function begin(found, copy) {
        var isGoneNow = id !== null && !found;
        var values = found && id !== null && found["pending"] || found || EMPTY;
        if (id !== null && found) {
            state = found["state"];
            base = found["revision"];
            published = state === "draft" ? null : JSON.stringify(contentOf(found));
        }
        original = contentOf(values);
        saved = JSON.stringify(original);
        byId("messages-skeleton").classList.add("hidden2");
        form.classList.remove("hidden2");

        var mine = null;
        try {
            mine = copy ? contentOf(copy["message"]) : null;
        } catch (e) {
            // not something this page has written
        }
        var isArrived = mine && !isGoneNow && (JSON.stringify(mine) === saved
            || base !== null && copy["is-sent"] && copy["sent"][copy["sent"].length - 1] === base);
        if (!mine || isArrived) {
            if (copy) removeCopy(place);
            fill(values);
            isReady = true;
            if (values !== found && values !== EMPTY) {
                showNotice("message-found", messageWord("pending_open", {date: moment(values["saved"])}), [[messageWord("discard"), discard]]);
            }
            return showDiscard();
        }

        // what was written here and never arrived
        key = copy["key"] || key;
        sent = copy["sent"];
        fill(mine);
        isReady = true;
        if (isGoneNow) {
            keepCopy(false);
            return showGone();
        }
        if (id !== null && copy["base"] !== base && sent.indexOf(base) === -1) {
            // it goes on being the copy of an old version until the choice is made
            base = copy["base"];
            return showConflict(found, "message-found");
        }
        showNotice("message-found", messageWord("recovered", {date: moment(copy["time"])}), [[messageWord("discard"), discard]]);
        changed();
    }

    function moment(value) {
        return new Intl.DateTimeFormat(pageLanguage(), {dateStyle: "medium", timeStyle: "short"}).format(new Date(value));
    }

    notefoxAuthenticatedApi("/admin/messages", {}).then(function (data) {
        var messages = data["messages"] || [];
        var copy = readCopy(place);
        var found = messages.filter(function (item) {
            // a new message which has arrived without this browser knowing it goes on from there
            return id === null && copy && copy["key"] ? item["key"] === copy["key"] : item["id"] === from;
        })[0];
        if (id === null && copy && found && found["key"] === copy["key"]) {
            removeCopy(place);
            id = found["id"];
            place = places + id;
            address.delete("copy");
            address.set("edit", id);
            startAddress = "?" + address.toString();
            writeCopy(place, copy);
            history.replaceState(null, "", location.pathname + startAddress);
        } else if (id === null && from !== null && !found) {
            found = messages.filter(function (item) {
                return item["id"] === from;
            })[0];
        }
        if (!data["available"] || from !== null && !found && !copy) {
            byId("messages-skeleton").classList.add("hidden2");
            showFormMessage("messages-message", data["available"] ? messageWord("gone")
                : unavailableText(data) + " " + messageWord("no_table_hint", {file: "api/v2/install/messages.sql"}), true);
            return;
        }
        begin(found, copy);
    }).catch(function (error) {
        byId("messages-skeleton").classList.add("hidden2");
        showAdminError("messages-message", error);
    });
}
