/**
 * Notefox Account - the pages of the administrators ("my/account/admin/*").
 * Needs js/account.js. Logs and telemetry hold texts written by anybody: they are
 * always added as text (newElement, textContent), never as markup.
 */

document.addEventListener("DOMContentLoaded", function () {
    var session = requireSession();
    if (!session) {
        return;
    }
    if (!isAdmin(session)) {
        denyAdmin();
        return;
    }
    if (document.getElementById("stats")) {
        statsPart();
    }
    if (document.getElementById("logs-list")) {
        logsPart();
    }
    if (typeof messagesPart === "function") {
        messagesPart(); // js/admin-messages.js
    }
});

function denyAdmin() {
    document.body.classList.add("admin-no");
    document.body.classList.remove("is-admin");
    document.getElementById("admin-content").classList.add("hidden2");
    document.getElementById("admin-denied").classList.remove("hidden2");
}

/** The server can say no to a session which was of an administrator when it began. */
function showAdminError(elementId, error) {
    if (error && error.code === 460) {
        denyAdmin();
        return;
    }
    if (!isSessionError(error)) {
        showFormMessage(elementId, notefoxErrorMessage(error), true);
    }
}

function adminText(key, values) {
    return appText("admin." + key, values);
}

function formatNumber(value) {
    return isNumber(value) ? new Intl.NumberFormat(pageLanguage()).format(value) : "—";
}

function isNumber(value) {
    return typeof value === "number" && isFinite(value);
}

/** The share of a total, or "" when there is no total. */
function formatShare(part, total) {
    if (!isNumber(part) || !isNumber(total) || total <= 0) {
        return "";
    }
    var share = Math.min(1, part / total);
    // a few of many are not "0%"
    return new Intl.NumberFormat(pageLanguage(), {style: "percent", maximumFractionDigits: share < 0.01 ? 1 : 0}).format(share);
}

/** Why a section or a log can't be shown. */
function unavailableText(source) {
    var texts = {"table-missing": "no_table", "date-column-missing": "no_date", "id-column-missing": "no_id"};
    var key = source && source["table"] && texts[source["reason"]];
    return key ? adminText(key, {table: source["table"]}) : adminText("not_available");
}

function logsAddress(type, filters) {
    var query = new URLSearchParams({type: type});
    for (var name in filters || {}) {
        query.set(name, filters[name]);
    }
    return "/my/account/admin/logs/?" + query.toString();
}

/* ── Statistics ── */

function statsPart() {
    var refresh = document.getElementById("stats-refresh");
    var stats = document.getElementById("stats");

    // tile: {label, value, of: [total, key of the text], hint, icon}
    function tile(item) {
        var isKnown = isNumber(item.value);
        var share = item.of ? formatShare(item.value, item.of[0]) : "";
        return newElement("li", {"class": "admin-tile"}, [
            item.icon ? appIcon(item.icon, 24) : null,
            newElement("strong", {}, formatNumber(item.value)),
            newElement("span", {}, item.label),
            share ? bar(item.value / item.of[0]) : null,
            share ? newElement("small", {}, adminText(item.of[1], {percent: share})) : null,
            isKnown ? null : newElement("small", {}, adminText("not_available")),
            isKnown && item.hint ? newElement("p", {}, item.hint) : null
        ]);
    }

    function bar(share) {
        var fill = newElement("i");
        // what is there but is very little can still be seen
        fill.style.width = (share > 0 ? Math.max(1, Math.min(100, share * 100)) : 0) + "%";
        return newElement("span", {"class": "admin-bar", "aria-hidden": "true"}, fill);
    }

    function tiles(items) {
        return newElement("ul", {"class": "admin-tiles"}, items.map(tile));
    }

    // list: {title, items: [{label, count}], address(label), name(label)}
    function topList(list) {
        var most = 0;
        var total = 0;
        list.items.forEach(function (item) {
            most = Math.max(most, item["count"]);
            total += item["count"];
        });
        return newElement("div", {"class": "admin-top"}, [
            newElement("h3", {}, list.title),
            total === 0 ? newElement("p", {}, adminText("list_empty")) : newElement("ol", {}, list.items.map(function (item) {
                var isUnknown = item["label"] === "unknown";
                var name = isUnknown ? appText("js.unknown") : list.name ? list.name(item["label"]) : item["label"];
                var content = [
                    newElement("span", {"dir": "auto"}, name),
                    newElement("span", {}, [newElement("strong", {}, formatNumber(item["count"])), " · " + formatShare(item["count"], total)]),
                    bar(item["count"] / most)
                ];
                return newElement("li", {}, list.address && !isUnknown
                    ? newElement("a", {"href": list.address(item["label"])}, content) : newElement("div", {}, content));
            }))
        ]);
    }

    // section: {title, text, link: [label, address], tiles, lists}
    function section(options) {
        var lists = (options.lists || []).filter(function (list) {
            return Array.isArray(list.items);
        });
        return newElement("section", {"class": "settings-group"}, [
            newElement("div", {"class": "admin-head"}, [
                newElement("h2", {}, options.title),
                options.link ? newElement("a", {"class": "btn btn--secondary btn--small", "href": options.link[1]}, options.link[0]) : null
            ]),
            options.text ? newElement("p", {}, options.text) : null,
            options.content || null,
            options.tiles ? tiles(options.tiles) : null,
            lists.length > 0 ? newElement("div", {"class": "admin-tops"}, lists.map(topList)) : null
        ]);
    }

    // row: {icon, state, name, text, value, link: [label, address]}
    function attentionRow(row) {
        return newElement("li", {"class": row.state ? "is-" + row.state : null}, [
            appIcon(row.icon, 20),
            newElement("div", {"class": "row-text"}, [newElement("strong", {}, row.name), row.text ? newElement("span", {}, row.text) : null]),
            newElement("strong", {"class": "admin-number"}, formatNumber(row.value)),
            row.link ? newElement("a", {"class": "btn btn--secondary btn--small", "href": row.link[1]}, row.link[0]) : null
        ]);
    }

    function attention(accounts, errors) {
        var hasErrors = errors && errors["available"];
        var count = hasErrors ? errors["errors-7d"] : null;
        var first = hasErrors && (errors["contexts"] || [])[0];
        var share = formatShare(accounts["unverified"], accounts["total"]);
        return section({
            title: adminText("attention"),
            content: newElement("ul", {"class": "rows admin-attention"}, [
                attentionRow({
                    icon: count === 0 ? "check" : "warning",
                    state: count === 0 ? "good" : count > 0 ? "bad" : null,
                    name: adminText("errors_7d"),
                    text: !hasErrors ? unavailableText(errors) : count === 0 ? adminText("errors_none")
                        : first ? adminText("errors_top", {name: first["label"] === "unknown" ? appText("js.unknown") : first["label"], count: formatNumber(first["count"])}) : "",
                    value: count,
                    link: count > 0 ? [adminText("open_logs"), logsAddress("errors", {days: 7})] : null
                }),
                attentionRow({
                    icon: "user",
                    name: adminText("unverified"),
                    text: adminText("unverified_desc") + (share && accounts["unverified"] > 0 ? " " + adminText("of_registered", {percent: share}) + "." : ""),
                    value: accounts["unverified"]
                })
            ])
        });
    }

    function languageName(code) {
        try {
            return firstUpper(new Intl.DisplayNames(pageLanguage(), {type: "language"}).of(code));
        } catch (e) {
            return code;
        }
    }

    function show(data) {
        var accounts = data["accounts"] || {};
        var sessions = data["sessions"] || {};
        var sync = data["sync"] || {};
        var telemetry = data["telemetry"] || {};
        var errors = data["error-logs"];
        var registered = [accounts["total"], "of_registered"];
        var verified = [accounts["verified"], "of_verified"];
        var withData = [sync["accounts-with-data"], "of_with_data"];

        var lastEvent = telemetry["last-event"] ? formatDate(telemetry["last-event"], true) || telemetry["last-event"] : adminText("never").toLowerCase();

        function logsLink(type, filter, days) {
            return function (label) {
                var filters = {days: days};
                filters[filter] = label;
                return logsAddress(type, filters);
            };
        }

        stats.replaceChildren(
            attention(accounts, errors),
            section({
                title: adminText("overview"),
                tiles: [
                    {icon: "user", label: adminText("accounts_total"), value: accounts["total"]},
                    {icon: "clock", label: adminText("active_30d"), value: sessions["users-logged-in-30d"], of: verified},
                    {icon: "sync", label: adminText("sync_7d"), value: sync["synced-7d"], of: verified},
                    {icon: "laptop", label: adminText("installs_30d"), value: telemetry["installations-30d"]}
                ]
            }),
            !errors ? "" : section({
                title: adminText("errors"),
                text: errors["available"] ? adminText("errors_desc") : unavailableText(errors),
                link: errors["available"] ? [adminText("open_logs"), logsAddress("errors")] : null,
                tiles: errors["available"] ? [
                    {label: adminText("last_7d"), value: errors["errors-7d"]},
                    {label: adminText("last_30d"), value: errors["errors-30d"]},
                    {label: adminText("in_all"), value: errors["errors-total"]}
                ] : null,
                lists: [
                    {title: adminText("list_contexts"), items: errors["contexts"], address: logsLink("errors", "group", 7)},
                    {title: adminText("list_versions"), items: errors["versions"], address: logsLink("errors", "version", 7)}
                ]
            }),
            section({
                title: adminText("accounts"),
                tiles: [
                    {label: adminText("verified"), value: accounts["verified"], of: registered},
                    {label: adminText("two_step"), value: accounts["otp-enabled"], of: verified},
                    {label: adminText("new_7d"), value: accounts["new-7d"]},
                    {label: adminText("new_30d"), value: accounts["new-30d"]},
                    {label: adminText("history_on"), value: accounts["history-enabled"]},
                    {label: adminText("pro"), value: accounts["pro-features"]},
                    {label: adminText("admins"), value: accounts["admins"]}
                ]
            }),
            section({
                title: adminText("sessions"),
                text: adminText("sessions_desc"),
                tiles: [
                    {label: adminText("sessions_active"), value: sessions["active"]},
                    {label: adminText("sessions_users"), value: sessions["users-with-active-session"], of: verified},
                    {label: adminText("active_30d"), value: sessions["users-logged-in-30d"], of: verified}
                ]
            }),
            section({
                title: adminText("sync"),
                text: data["sync"] ? adminText("sync_desc") : adminText("not_available"),
                tiles: !data["sync"] ? null : [
                    {label: adminText("sync_accounts"), value: sync["accounts-with-data"], of: verified},
                    {label: adminText("sync_24h"), value: sync["synced-24h"], of: withData},
                    {label: adminText("sync_7d"), value: sync["synced-7d"], of: withData},
                    {label: adminText("sync_30d"), value: sync["synced-30d"], of: withData},
                    {label: adminText("sync_average"), value: sync["average-revisions"]},
                    {label: adminText("sync_without"), value: sync["verified-without-v2-data"], of: verified, hint: adminText("sync_without_desc")}
                ]
            }),
            !data["telemetry"] ? "" : section({
                title: adminText("telemetry"),
                text: telemetry["available"] ? adminText("telemetry_desc") + " " + adminText("last_event") + ": " + lastEvent + "." : unavailableText(telemetry),
                link: telemetry["available"] ? [adminText("open_events"), logsAddress("telemetry")] : null,
                tiles: !telemetry["available"] ? null : [
                    {label: adminText("events_30d"), value: telemetry["events-30d"], of: [telemetry["events-total"], "of_total"]},
                    {label: adminText("events_total"), value: telemetry["events-total"]},
                    {label: adminText("installs_30d"), value: telemetry["installations-30d"], of: [telemetry["installations-total"], "of_total"]},
                    {label: adminText("installs_total"), value: telemetry["installations-total"]}
                ],
                lists: [
                    {title: adminText("list_actions"), items: telemetry["actions"], address: logsLink("telemetry", "group", 30)},
                    {title: adminText("list_versions"), items: telemetry["versions"], address: logsLink("telemetry", "version", 30)},
                    {title: adminText("list_browsers"), items: telemetry["browsers"]},
                    {title: adminText("list_systems"), items: telemetry["os"]},
                    {title: adminText("list_languages"), items: telemetry["languages"], name: languageName}
                ]
            })
        );
        document.getElementById("stats-updated").textContent = adminText("updated", {
            time: new Intl.DateTimeFormat(pageLanguage(), {hour: "2-digit", minute: "2-digit"}).format(new Date())
        });
    }

    function load() {
        // "disabled" would take the focus away from who uses the keyboard
        if (refresh.getAttribute("aria-disabled") === "true") {
            return;
        }
        refresh.disabled = false;
        refresh.setAttribute("aria-disabled", "true");
        hideFormMessage("stats-message");
        notefoxAuthenticatedApi("/admin/stats", {}).then(show).catch(function (error) {
            showAdminError("stats-message", error);
        }).then(function () {
            document.getElementById("stats-skeleton").classList.add("hidden2");
            refresh.removeAttribute("aria-disabled");
        });
    }

    refresh.addEventListener("click", load);
    load();
}

/* ── Logs ── */

function logsPart() {
    var TYPES = {
        errors: {search: "search_errors", group: "context", noGroup: "no_context", empty: "empty_errors"},
        telemetry: {search: "search_telemetry", group: "action", noGroup: "no_action", empty: "empty_telemetry"}
    };
    var list = document.getElementById("logs-list");
    var search = document.getElementById("logs-search");
    var days = document.getElementById("logs-days");
    var more = document.getElementById("logs-more");
    var filters = document.getElementById("logs-filters");
    var count = document.getElementById("logs-count");
    var types = document.querySelectorAll("#logs-types button");
    var before = null;
    var request = 0;

    // the address keeps what is shown, so it can be saved
    var address = new URLSearchParams(location.search);
    var state = {
        type: Object.prototype.hasOwnProperty.call(TYPES, address.get("type")) ? address.get("type") : "errors",
        q: (address.get("q") || "").slice(0, 100),
        days: ["1", "7", "30"].indexOf(address.get("days")) !== -1 ? address.get("days") : "0",
        group: address.get("group") || "",
        version: address.get("version") || ""
    };

    function saveAddress() {
        for (var name in state) {
            if (state[name] && state[name] !== "0") {
                address.set(name, state[name]);
            } else {
                address.delete(name);
            }
        }
        history.replaceState(null, "", location.pathname + "?" + address.toString());
    }

    function setVisible(id, isVisible) {
        document.getElementById(id).classList.toggle("hidden2", !isVisible);
    }

    function showControls() {
        var type = TYPES[state.type];
        types.forEach(function (button) {
            button.setAttribute("aria-pressed", String(button.getAttribute("data-type") === state.type));
        });
        search.placeholder = adminText(type.search);
        search.setAttribute("aria-label", adminText(type.search));
        if (search.value.trim() !== state.q) {
            search.value = state.q;
        }
        days.value = state.days;
        days.dispatchEvent(new Event("refresh"));
        filters.replaceChildren.apply(filters, [["group", type.group], ["version", "version"]].filter(function (filter) {
            return state[filter[0]];
        }).map(function (filter) {
            var name = adminText(filter[1]) + ": " + state[filter[0]];
            return newElement("button", {
                "type": "button", "class": "chip", "aria-pressed": "true",
                "aria-label": adminText("remove_filter", {name: name}), "title": adminText("remove_filter", {name: name}),
                "click": function () {
                    state[filter[0]] = "";
                    reload();
                    focusControls();
                }
            }, [newElement("span", {}, [adminText(filter[1]) + ": ", newElement("bdi", {}, state[filter[0]])]), appIcon("close", 14)]);
        }));
    }

    /** What was pressed is gone. Not to the search field: on a phone it would open the keyboard. */
    function focusControls() {
        (filters.lastElementChild || document.querySelector('#logs-types [aria-pressed="true"]')).focus();
    }

    function fullDate(value) {
        var date = toDate(value);
        return date === null ? value
            : new Intl.DateTimeFormat(pageLanguage(), {dateStyle: "medium", timeStyle: "medium"}).format(date);
    }

    function detail(name, value) {
        return value === null || value === undefined || value === "" ? null
            : newElement("div", {}, [newElement("dt", {}, name), newElement("dd", {"dir": "auto"}, String(value))]);
    }

    function code(name, text) {
        if (!text) {
            return null;
        }
        text = String(text);
        var label = adminText("copy");
        var block = newElement("pre", {"dir": "ltr", "tabindex": "0", "role": "region", "aria-label": name}, text);
        var copy = newElement("button", {
            "type": "button", "class": "btn btn--secondary btn--small", "aria-label": label + ": " + name, "click": function () {
                navigator.clipboard.writeText(text).then(function () {
                    copy.lastChild.textContent = adminText("copied");
                    setTimeout(function () {
                        copy.lastChild.textContent = label;
                    }, 2000);
                }).catch(function () {
                    // not allowed to copy: the text is selected, ready for the keyboard
                    getSelection().selectAllChildren(block);
                    block.focus();
                });
            }
        }, [appIcon("copy", 16), newElement("span", {"aria-live": "polite"}, label)]);
        return newElement("div", {"class": "admin-code"}, [newElement("div", {"class": "admin-head"}, [newElement("strong", {}, name), copy]), block]);
    }

    function onlyButton(filter, value, name) {
        return !value || state[filter] === value ? null : newElement("button", {
            "type": "button", "class": "chip", "aria-label": adminText("only") + ": " + name, "click": function () {
                state[filter] = value;
                reload();
                focusControls();
            }
        }, [appIcon("filter", 14), newElement("bdi", {}, name)]);
    }

    function entry(item) {
        var isError = state.type === "errors";
        var group = isError ? item["context"] : item["action"];
        var version = item["notefox-version"];
        var summary = isError ? item["error"] : item["context"] || item["other"];
        var browser = [item["browser"], item["browser-version"]].filter(Boolean).join(" ");
        var facts = [version ? adminText("version") + " " + version : "", browser, item["os"], item["language"], item["url-host"],
            item["installation"] ? "#" + item["installation"] : ""].filter(Boolean);
        var id = "log-" + item["id"];
        var only = [onlyButton("group", group, group), onlyButton("version", version, adminText("version") + " " + version)].filter(Boolean);
        var body = null;

        // drawn when it is opened: a page can hold hundreds of long texts
        function draw() {
            return newElement("div", {"class": "admin-log-body", "id": id}, [
                newElement("dl", {}, [
                    detail("ID", item["id"]),
                    detail(adminText("received"), fullDate(isError ? item["inserted-date"] : item["server-datetime"])),
                    detail(adminText("happened"), fullDate(isError ? item["local-date"] : item["client-datetime"])),
                    typeof item["notefox-account"] === "boolean" ? detail(adminText("with_account"), adminText(item["notefox-account"] ? "yes" : "no")) : null,
                    detail(adminText("site"), item["url-host"]),
                    detail(adminText("installation"), item["installation"])
                ]),
                isError ? code(adminText("error"), item["error"]) : null,
                isError ? null : code(adminText("context"), item["context"]),
                isError ? null : code(adminText("details"), item["other"]),
                only.length > 0 ? newElement("div", {"class": "chips"}, [newElement("strong", {}, adminText("only"))].concat(only)) : null
            ]);
        }

        var button = newElement("button", {
            "type": "button", "aria-expanded": "false", "aria-controls": id, "click": function () {
                var isOpen = button.getAttribute("aria-expanded") !== "true";
                button.setAttribute("aria-expanded", String(isOpen));
                if (body === null) {
                    body = draw();
                    button.after(body);
                }
                body.classList.toggle("hidden2", !isOpen);
            }
        }, [
            newElement("span", {"class": "admin-log-top"}, [
                newElement("strong", {"dir": "auto"}, [
                    group || adminText(TYPES[state.type].noGroup),
                    item["count"] > 1 ? " " : null,
                    item["count"] > 1 ? newElement("bdi", {"class": "tag"}, "×" + item["count"]) : null
                ]),
                newElement("time", {}, formatDate(item["date"]) || item["date"])
            ]),
            summary ? newElement("span", {"class": "admin-log-line", "dir": "auto"}, String(summary).trim().split("\n")[0].slice(0, 300)) : null,
            facts.length > 0 ? newElement("small", {}, facts.map(function (fact, index) {
                return newElement("bdi", {}, (index > 0 ? "· " : "") + fact);
            })) : null,
            appIcon("down", 18)
        ]);
        return newElement("li", {}, button);
    }

    function load(isMore) {
        var turn = ++request;
        hideFormMessage("logs-message");
        more.setAttribute("aria-disabled", "true");
        if (!isMore) {
            before = null;
            list.replaceChildren();
            count.textContent = "";
            setVisible("logs-clear", false);
            setVisible("logs-more", false);
            setVisible("logs-skeleton", true);
        }
        var body = {type: state.type, limit: 25, days: Number(state.days)};
        if (before) body["before-id"] = before;
        if (state.q) body["q"] = state.q;
        if (state.group) body["group"] = state.group;
        if (state.version) body["version"] = state.version;

        notefoxAuthenticatedApi("/admin/logs", body).then(function (data) {
            if (turn !== request) {
                return;
            }
            setVisible("logs-skeleton", false);
            more.removeAttribute("aria-disabled");
            if (!data["available"]) {
                showEmpty(unavailableText(data), false);
                return;
            }
            var entries = (data["items"] || []).map(entry);
            list.append.apply(list, entries);
            before = data["next-before-id"];
            if (isMore && !data["has-more"] && entries[0]) {
                // the button goes away with the focus: it moves to the first new entry
                entries[0].firstChild.focus();
            }
            setVisible("logs-more", !!data["has-more"]);
            count.textContent = list.children.length > 0 ? adminText("shown", {count: formatNumber(list.children.length)}) : "";
            if (list.children.length === 0) {
                showEmpty(adminText(TYPES[state.type].empty), !!(state.q || state.group || state.version || state.days !== "0"));
            }
        }).catch(function (error) {
            if (turn !== request) {
                return;
            }
            setVisible("logs-skeleton", false);
            more.removeAttribute("aria-disabled");
            showAdminError("logs-message", error);
        });
    }

    function showEmpty(text, canClear) {
        count.textContent = text;
        setVisible("logs-clear", canClear);
    }

    function reload() {
        saveAddress();
        showControls();
        load(false);
    }

    types.forEach(function (button) {
        button.addEventListener("click", function () {
            var type = button.getAttribute("data-type");
            if (type !== state.type) {
                state.type = type;
                state.group = "";
                reload();
            }
        });
    });

    var timer = null;
    search.addEventListener("input", function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            if (search.value.trim() !== state.q) {
                state.q = search.value.trim();
                reload();
            }
        }, 350);
    });

    days.addEventListener("change", function () {
        state.days = days.value;
        reload();
    });

    more.addEventListener("click", function () {
        if (more.getAttribute("aria-disabled") !== "true") {
            load(true);
        }
    });

    document.getElementById("logs-clear").addEventListener("click", function () {
        state.q = state.group = state.version = "";
        state.days = "0";
        search.value = "";
        reload();
        focusControls();
    });

    reload();
}
