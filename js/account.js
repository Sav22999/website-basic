/**
 * Notefox Account ("my/*" pages) - shared client module.
 *
 * Talks exclusively to the api/v2 JSON endpoints (login-id/token auth). The
 * session stays in sessionStorage (cleared on tab close or logout), or in
 * localStorage when the user asks to stay signed in. The password is never
 * stored with it.
 *
 * The texts and the icons come from the page (page_scripts() in include/app.php).
 */

var NOTEFOX_API_BASE = "/api/v2";
var NOTEFOX_SESSION_KEY = "notefox-account-session";
var NOTEFOX_LOGIN_MESSAGE_KEY = "notefox-login-message";
var NOTEFOX_AFTER_LOGIN_KEY = "notefox-after-login";
var NOTEFOX_DRAFT_KEY = "notefox-draft:";
var NOTEFOX_SUMMARY_KEY = "notefox-notes-summary";
var NOTEFOX_FOLDERS_KEY = "notefox-folders-open";
var NOTEFOX_DEFAULT_SERVICE = "notefox";

/* ── Texts and icons ── */

/**
 * appText("my.space_used", {used: "3 MB", total: "100 MB"})
 */
function appText(key, values) {
    var parts = key.split(".");
    var section = (window.NOTEFOX_TEXT || {})[parts[0]] || {};
    var text = section[parts[1]] || key;
    for (var name in values || {}) {
        text = text.split("{" + name + "}").join(values[name]);
    }
    return text;
}

/**
 * The icon as an element: its markup comes from the server, never from a note.
 */
function appIcon(name, size) {
    var holder = document.createElement("template");
    holder.innerHTML = (window.NOTEFOX_ICONS || {})[name] || "";
    var svg = holder.content.firstElementChild;
    if (!svg) {
        return document.createElement("span");
    }
    svg.setAttribute("width", size || 20);
    svg.setAttribute("height", size || 20);
    return svg;
}

/**
 * newElement("button", {class: "btn", type: "button"}, "text" or [children])
 */
function newElement(tag, attributes, content) {
    var element = document.createElement(tag);
    for (var name in attributes || {}) {
        var value = attributes[name];
        if (value === null || value === undefined || value === false) {
            continue;
        }
        if (typeof value === "function") {
            element.addEventListener(name, value);
        } else {
            element.setAttribute(name, value === true ? "" : value);
        }
    }
    [].concat(content === undefined || content === null ? [] : content).forEach(function (child) {
        if (child) {
            element.append(child);
        }
    });
    return element;
}

/* ── API ── */

/**
 * Calls a v2 endpoint and resolves with `data` on success, or rejects with an
 * Error carrying `.code` and `.data` (the raw error payload) on failure.
 * options, for what a page does by itself: isQuiet, a session which is over doesn't leave
 * the page; keepalive, goes on when the page is closed; timeout, in milliseconds.
 */
function notefoxApi(path, body, options) {
    options = options || {};
    // The endpoints are directories (api/v2/<endpoint>/index.php): always call
    // them with the trailing slash, otherwise Apache answers with a 301 that
    // turns the POST into a GET and drops the body.
    var url = NOTEFOX_API_BASE + path;
    if (url.charAt(url.length - 1) !== "/") {
        url += "/";
    }

    function failed(code, message, data) {
        var error = new Error(message);
        error.code = code;
        error.data = data === undefined ? null : data;
        return error;
    }

    var stop = options.timeout ? new AbortController() : null;
    if (stop) {
        setTimeout(function () {
            stop.abort();
        }, options.timeout);
    }
    return fetch(url, {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify(body || {}),
        keepalive: !!options.keepalive,
        signal: stop ? stop.signal : undefined
    }).catch(function () {
        throw failed(null, "No connection.");
    }).then(function (response) {
        return response.json().catch(function () {
            throw failed(500, "Not a JSON answer.");
        });
    }).then(function (json) {
        if (json.status === "Successful") {
            return json.data;
        }
        var error = failed(json.code, json.description || "Unknown error.", json.data);
        if (isSessionError(error) && !options.isQuiet) {
            clearSession();
            if (!/^\/my\/login\/?$/.test(location.pathname)) {
                setLoginMessage(notefoxErrorMessage(error), true);
                rememberPage();
                location.href = "/my/login/";
            }
        }
        throw error;
    });
}

function isSessionError(error) {
    return !!error && (error.code === 402 || error.code === 404 || error.code === 405);
}

/**
 * Same as notefoxApi(), but automatically adds the login-id/token of the
 * stored session to the body.
 */
function notefoxAuthenticatedApi(path, body, options) {
    var session = getSession();
    if (session === null) {
        var error = new Error("No active session.");
        error.code = 402;
        error.data = null;
        return Promise.reject(error);
    }
    var payload = {};
    for (var key in body || {}) {
        if (Object.prototype.hasOwnProperty.call(body, key)) {
            payload[key] = body[key];
        }
    }
    payload["login-id"] = session["login-id"];
    payload["token"] = session["token"];
    return notefoxApi(path, payload, options);
}

/* ── Session ── */

/**
 * Runs action(storage) on the storage of the tab and on the one of the browser,
 * which may both be blocked by the browser.
 */
function eachStorage(action) {
    ["sessionStorage", "localStorage"].forEach(function (name) {
        try {
            action(window[name], name === "localStorage");
        } catch (e) {
        }
    });
}

/**
 * Persists login-id/token/username, never the password.
 * keep: true stays signed in on this browser, false only in this tab,
 * undefined does as before.
 */
function saveSession(session, keep) {
    var value = JSON.stringify({
        "login-id": session["login-id"],
        "token": session["token"],
        "username": session["username"] || null,
        "permissions": session["permissions"] || 0
    });
    if (keep === undefined) {
        keep = isSessionKept();
    }
    eachStorage(function (storage, isLocal) {
        if (isLocal === !!keep) {
            storage.setItem(NOTEFOX_SESSION_KEY, value);
        } else {
            storage.removeItem(NOTEFOX_SESSION_KEY);
        }
    });
    document.documentElement.classList.add("has-session");
}

function isSessionKept() {
    var kept = false;
    eachStorage(function (storage, isLocal) {
        if (isLocal) kept = storage.getItem(NOTEFOX_SESSION_KEY) !== null;
    });
    return kept;
}

function getSession() {
    var found = null;
    eachStorage(function (storage) {
        var session = found ? null : JSON.parse(storage.getItem(NOTEFOX_SESSION_KEY));
        if (session && session["login-id"] && session["token"]) {
            found = session;
        }
    });
    return found;
}

function clearSession() {
    eachStorage(function (storage) {
        storage.removeItem(NOTEFOX_SESSION_KEY);
        storage.removeItem(NOTEFOX_SUMMARY_KEY);
    });
    document.documentElement.classList.remove("has-session");
}

function hasSession() {
    return getSession() !== null;
}

/**
 * A message for the sign-in page.
 */
function setLoginMessage(message, isError) {
    sessionStorage.setItem(NOTEFOX_LOGIN_MESSAGE_KEY, JSON.stringify({"message": message, "error": !!isError}));
}

function consumeLoginMessage() {
    var message = null;
    try {
        message = JSON.parse(sessionStorage.getItem(NOTEFOX_LOGIN_MESSAGE_KEY));
    } catch (e) {
    }
    sessionStorage.removeItem(NOTEFOX_LOGIN_MESSAGE_KEY);
    return message;
}

/**
 * The page asked for before signing in: only one of the account pages.
 */
function rememberPage() {
    if (/^\/my\/account\//.test(location.pathname)) {
        sessionStorage.setItem(NOTEFOX_AFTER_LOGIN_KEY, location.pathname + location.search + location.hash);
    }
}

function openAccount(replace) {
    var page = sessionStorage.getItem(NOTEFOX_AFTER_LOGIN_KEY) || "";
    sessionStorage.removeItem(NOTEFOX_AFTER_LOGIN_KEY);
    page = /^\/my\/account\/[^\\]*$/.test(page) ? page : "/my/account/notes/";
    if (replace) location.replace(page); else location.href = page;
}

/**
 * Logs the current session out server-side (POST /logout) and always clears
 * the local session afterwards, even when the API call fails (an already
 * expired token must not leave the user stuck on a guarded page).
 */
function logoutSession(allDevices) {
    var drafts = draftPlace("");
    return notefoxAuthenticatedApi("/logout", allDevices ? {"all-devices": true} : {}).catch(function (error) {
        // "All devices" must not look done when it is not.
        if (allDevices && !isSessionError(error)) {
            throw error;
        }
    }).then(function () {
        forgetDrafts(drafts);
        clearSession();
    });
}

/* ── What has been written and isn't on the server yet ── */

/** The place in this browser of a draft of who is signed in. */
function draftPlace(name) {
    return NOTEFOX_DRAFT_KEY + encodeURIComponent((getSession() || {})["username"] || "") + ":" + name;
}

/** Signing out leaves nothing here. A session which ends by itself does: what was written is found again after signing in. */
function forgetDrafts(mine) {
    try {
        Object.keys(localStorage).forEach(function (key) {
            if (key.indexOf(mine) === 0) localStorage.removeItem(key);
        });
    } catch (e) {
    }
}

/**
 * Guard for every page under my/account/**: redirects to my/login/ when no
 * session is present and returns null, or returns the session otherwise.
 */
function requireSession() {
    var session = getSession();
    if (session === null) {
        rememberPage();
        location.replace("/my/login/");
        return null;
    }
    var account = document.getElementById("app-account");
    if (account && session["username"]) {
        account.setAttribute("aria-label", account.title + ", " + session["username"]);
        account.title = session["username"];
        document.getElementById("app-username").textContent = session["username"];
    }
    document.body.classList.toggle("is-admin", isAdmin(session));
    startFolders();
    showNotesSummary();
    return session;
}

/** Only for what the pages show: the server checks every request by itself. */
function isAdmin(session) {
    return (session["permissions"] || 0) >= 10;
}

/* ── Side column ── */

/** Closed until the user opens them; the choice is kept in this browser. */
function startFolders() {
    try {
        showFolders(localStorage.getItem(NOTEFOX_FOLDERS_KEY) === "1");
    } catch (e) {
    }
    var button = document.getElementById("app-fold");
    if (!button) {
        return;
    }
    button.addEventListener("click", function () {
        var isOpen = button.getAttribute("aria-expanded") !== "true";
        showFolders(isOpen);
        try {
            localStorage.setItem(NOTEFOX_FOLDERS_KEY, isOpen ? "1" : "0");
        } catch (e) {
        }
    });
}

function showFolders(isOpen) {
    var button = document.getElementById("app-fold");
    if (!button) {
        return;
    }
    button.setAttribute("aria-expanded", String(isOpen));
    document.getElementById("app-folders").classList.toggle("hidden2", !isOpen);
}

/**
 * Totals of the notes, written by the page of the notes and shown by the settings.
 */
function saveNotesSummary(summary) {
    try {
        sessionStorage.setItem(NOTEFOX_SUMMARY_KEY, JSON.stringify(summary));
    } catch (e) {
    }
    showNotesSummary();
}

function showNotesSummary() {
    var summary = null;
    try {
        summary = JSON.parse(sessionStorage.getItem(NOTEFOX_SUMMARY_KEY));
    } catch (e) {
    }
    var sync = document.getElementById("app-sync");
    if (sync) {
        sync.classList.toggle("hidden2", !summary);
    }
    if (!summary) {
        return;
    }
    ["notes", "sites"].forEach(function (name) {
        document.querySelectorAll('[data-count="' + name + '"]').forEach(function (element) {
            element.textContent = summary[name];
        });
    });
    var time = document.getElementById("app-sync-time");
    if (time) {
        time.textContent = timeAgo(summary["at"]);
    }
    var folders = document.getElementById("app-folders");
    if (folders) {
        var current = location.hash;
        var fold = document.getElementById("app-fold");
        if (fold) {
            fold.classList.toggle("hidden2", !(summary["folders"] || []).length);
        }
        folders.replaceChildren.apply(folders, (summary["folders"] || []).map(function (folder) {
            var hash = "#folder/" + encodeURIComponent(folder["name"]);
            return newElement("a", {
                "class": "app-link app-link--folder",
                "href": "/my/account/notes/" + hash,
                "aria-current": current === hash ? "page" : null
            }, [newElement("span", {}, folder["name"]), newElement("small", {}, String(folder["count"]))]);
        }));
    }
}

/* ── Dates and sizes ── */

function pageLanguage() {
    return document.documentElement.lang || "en";
}

/**
 * Accepts a Date, a number, or the "YYYY-MM-DD HH:MM:SS" of the API and of the notes.
 */
function toDate(value) {
    if (value === null || value === undefined || value === "") {
        return null;
    }
    var date = value instanceof Date ? value : new Date(typeof value === "string" ? value.replace(" ", "T") : value);
    return isNaN(date.getTime()) ? null : date;
}

function firstUpper(text) {
    return text.charAt(0).toLocaleUpperCase(pageLanguage()) + text.slice(1);
}

/**
 * "Today, 21:14", "Yesterday, 08:30", "28 Dec, 13:20", "2 Nov 2025, 19:05"
 * inside: true after other words ("today, 21:14")
 */
function formatDate(value, inside) {
    var date = toDate(value);
    if (date === null) {
        return "";
    }
    var now = new Date();
    var day = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    var days = Math.round((day - today) / 86400000);
    var time = new Intl.DateTimeFormat(pageLanguage(), {hour: "2-digit", minute: "2-digit"}).format(date);
    if (days === 0 || days === -1) {
        var name = new Intl.RelativeTimeFormat(pageLanguage(), {numeric: "auto"}).format(days, "day");
        return (inside ? name : firstUpper(name)) + ", " + time;
    }
    var options = {day: "numeric", month: "short"};
    if (date.getFullYear() !== now.getFullYear()) {
        options.year = "numeric";
    }
    return new Intl.DateTimeFormat(pageLanguage(), options).format(date) + ", " + time;
}

function timeAgo(value) {
    var date = toDate(value);
    if (date === null) {
        return "";
    }
    var minutes = Math.round((date - Date.now()) / 60000);
    var format = new Intl.RelativeTimeFormat(pageLanguage(), {numeric: "auto"});
    if (minutes > -1) return format.format(0, "second");
    if (minutes > -60) return format.format(minutes, "minute");
    if (minutes > -1440) return format.format(Math.round(minutes / 60), "hour");
    return format.format(Math.round(minutes / 1440), "day");
}

function formatSize(bytes) {
    var megabytes = bytes / 1048576;
    return new Intl.NumberFormat(pageLanguage(), {
        style: "unit", unit: "megabyte", maximumFractionDigits: megabytes > 0 && megabytes < 10 ? 1 : 0
    }).format(megabytes);
}

/* ── Messages and dialogs ── */

/**
 * Generic error/success message. hint: a second line, less important.
 */
function showFormMessage(elementId, message, isError, hint) {
    var element = document.getElementById(elementId);
    if (!element) {
        return;
    }
    element.classList.remove("hidden2", "form-message--error", "form-message--success");
    element.classList.add(isError ? "form-message--error" : "form-message--success");
    element.replaceChildren(
        appIcon(isError ? "warning" : "check", 20),
        newElement("div", {}, [newElement("strong", {}, message), hint ? newElement("span", {}, hint) : null])
    );
}

function hideFormMessage(elementId) {
    var element = document.getElementById(elementId);
    if (!element) {
        return;
    }
    element.replaceChildren();
    element.classList.add("hidden2");
}

/**
 * The error of a request in a form: with wrong credentials the password field
 * is marked too, until it is written again.
 */
function showFormError(elementId, error, passwordInput) {
    var wrong = !!error && (error.code === 410 || error.code === 403);
    showFormMessage(elementId, notefoxErrorMessage(error), true, wrong ? appText("my.caps_hint") : null);
    if (wrong && passwordInput) {
        passwordInput.setAttribute("aria-invalid", "true");
        passwordInput.addEventListener("input", function () {
            passwordInput.removeAttribute("aria-invalid");
        }, {once: true});
        passwordInput.focus();
    }
}

/**
 * Readable message for an API error, in the language of the page.
 */
function notefoxErrorMessage(error) {
    var texts = {
        400: "err.fields", 401: "err.server", 402: "err.session", 403: "err.credentials", 404: "err.session",
        405: "err.session", 409: "err.not_allowed", 410: "err.credentials", 411: "err.not_active", 412: "err.code_expired",
        413: "err.code_wrong", 414: "err.already", 415: "err.code_missing", 419: "err.not_active", 420: "err.code_blocked",
        429: "err.too_many", 430: "err.key", 431: "err.otp_same", 432: "js.history_not_available", 433: "js.history_not_enabled",
        434: "err.old_version", 452: "err.code_sent", 500: "err.server", 503: "err.server"
    };
    if (error && error.code === null) {
        return appText("err.connection");
    }
    return appText(error && texts[error.code] || "err.server");
}

/**
 * Asks before doing something. Resolves with the name of the chosen button, or
 * null when the dialog is closed.
 * options: {title, text, buttons: [{name, label, kind: "primary"|"danger"|"plain"}]}
 * content: more elements under the text. check(name): false keeps the dialog open.
 */
function askDialog(options) {
    return new Promise(function (resolve) {
        var dialog = newElement("dialog", {"class": "dialog", "aria-labelledby": "dialog-title"});
        var answer = null;

        function button(item) {
            return newElement("button", {
                "type": "button",
                "class": "btn btn--" + (item.kind || "primary") + (item.first ? " dialog-first" : ""),
                "click": function () {
                    if (item.name && options.check && options.check(item.name) === false) return;
                    answer = item.name;
                    dialog.close();
                }
            }, item.label);
        }

        dialog.append(
            newElement("h2", {"id": "dialog-title"}, options.title),
            options.text ? newElement("p", {}, options.text) : "",
            options.content || "",
            newElement("div", {"class": "dialog-actions"}, [{name: null, label: appText("common.cancel"), kind: "secondary"}].concat(options.buttons).map(button))
        );
        dialog.addEventListener("click", function (event) {
            if (event.target === dialog) dialog.close();
        });
        dialog.addEventListener("close", function () {
            dialog.remove();
            resolve(answer);
        });
        document.body.append(dialog);
        dialog.showModal();
    });
}

/**
 * Triggers a client-side JSON file download of a plaintext notes payload.
 */
function downloadNotesJson(filenamePrefix, plainData) {
    var content = plainData;
    try {
        content = JSON.stringify(JSON.parse(plainData), null, 2);
    } catch (e) {
        // Not valid JSON: download the raw string as-is.
    }
    var url = URL.createObjectURL(new Blob([content], {type: "application/json"}));
    var link = newElement("a", {"href": url, "download": filenamePrefix + ".json"});
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(function () {
        URL.revokeObjectURL(url);
    }, 1000);
}

/**
 * Disables the button while the request runs, and gives it back when it fails
 * or when the page comes back from the history.
 */
function whileBusy(button, promise) {
    button.disabled = true;
    var free = function () {
        button.disabled = false;
    };
    window.addEventListener("pageshow", free, {once: true});
    return promise.catch(function (error) {
        free();
        throw error;
    });
}
