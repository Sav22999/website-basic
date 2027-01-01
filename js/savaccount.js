/**
 * Notefox Account ("my/*" pages) - "Continue with SavAccount".
 *
 * Needs js/account.js.
 *
 * The sign-in belongs to the tab that started it: the secret of the flow stays
 * in its sessionStorage, so a callback URL opened anywhere else is worthless.
 */

var NOTEFOX_SAVACCOUNT_KEY = "notefox-savaccount";
var NOTEFOX_SAVACCOUNT_BUTTON = "https://www.savaccount.eu/button/v1/savaccount.js";

function savaccountText(key, values) {
    return appText("savaccount." + key, values);
}

function savaccountErrorMessage(error) {
    var keys = {440: "unavailable", 441: "failed", 442: "expired", 443: "in_use", 445: "email_mismatch"};
    if (error && keys[error.code]) {
        return savaccountText(keys[error.code]);
    }
    if (error && error.code === 410 && error.data && typeof error.data["attempts-left"] === "number") {
        return savaccountText("wrong_password", {n: error.data["attempts-left"]});
    }
    return notefoxErrorMessage(error);
}

/**
 * Starts a sign-in and leaves the page. extra: the fields of a "connect".
 * keep: stay signed in on this browser.
 */
function savaccountStart(mode, extra, keep) {
    var body = {"mode": mode, "lang": document.documentElement.lang};
    for (var key in extra || {}) {
        body[key] = extra[key];
    }
    var call = mode === "connect" ? notefoxAuthenticatedApi : notefoxApi;
    return call("/savaccount/start", body).then(function (data) {
        sessionStorage.setItem(NOTEFOX_SAVACCOUNT_KEY, JSON.stringify({
            "flow": data["flow"],
            "state": data["state"],
            "mode": mode,
            "keep": !!keep
        }));
        location.href = data["url"];
    });
}

function savaccountIsDark() {
    var theme = document.documentElement.getAttribute("data-theme");
    if (theme === "light" || theme === "dark") {
        return theme === "dark";
    }
    return window.matchMedia("(prefers-color-scheme: dark)").matches;
}

/**
 * Fills a `.savaccount-box` with the official button, only when this
 * installation has the sign-in configured. A plain button is inside the
 * element, so it works even when the script of savaccount.eu does not load.
 * isKept(): whether to stay signed in, asked when the button is pressed.
 */
function savaccountShowButton(box, onError, isKept) {
    notefoxApi("/savaccount/status", {}).then(function (data) {
        if (!data["enabled"]) {
            return;
        }

        var element = document.createElement("savaccount-button");
        var plain = document.createElement("button");
        plain.type = "button";
        plain.className = "btn btn--secondary btn--block";
        plain.textContent = savaccountText("button");
        element.setAttribute("block", "");
        element.setAttribute("shape", "rounded");
        element.setAttribute("lang", document.documentElement.lang);
        element.setAttribute("theme", savaccountIsDark() ? "dark" : "light");
        element.appendChild(plain);

        function go(event) {
            event.preventDefault();
            element.setAttribute("disabled", "");
            plain.disabled = true;
            savaccountStart("login", {}, isKept && isKept()).catch(function (error) {
                element.removeAttribute("disabled");
                plain.disabled = false;
                onError(savaccountErrorMessage(error));
            });
        }

        element.addEventListener("savaccount-start", go);
        plain.addEventListener("click", go);

        // The theme can be switched from the menu while the page is open, and
        // a page restored by the "back" button must not stay disabled.
        function paint() {
            element.setAttribute("theme", savaccountIsDark() ? "dark" : "light");
        }
        new MutationObserver(paint).observe(document.documentElement, {attributes: true, attributeFilter: ["data-theme"]});
        window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", paint);
        window.addEventListener("pageshow", function () {
            element.removeAttribute("disabled");
            plain.disabled = false;
        });

        box.querySelector(".savaccount-slot").appendChild(element);
        box.classList.remove("hidden2");

        if (window.customElements && !customElements.get("savaccount-button")) {
            var script = document.createElement("script");
            script.src = NOTEFOX_SAVACCOUNT_BUTTON;
            script.async = true;
            script.referrerPolicy = "strict-origin";
            document.head.appendChild(script);
        }
    }).catch(function () {
        // Without an answer there is simply no button: email and password work.
    });
}

/**
 * The page SavAccount comes back to (/my/savaccount/).
 */
function savaccountFinish() {
    var query = new URLSearchParams(location.search);
    var pending = null;
    try {
        pending = JSON.parse(sessionStorage.getItem(NOTEFOX_SAVACCOUNT_KEY));
    } catch (e) {
        pending = null;
    }

    function show(name) {
        ["working", "elsewhere", "problem", "link", "signup"].forEach(function (step) {
            document.getElementById("savaccount-" + step).classList.toggle("hidden2", step !== name);
        });
    }

    function problem(message) {
        var account = pending && pending["mode"] === "connect" && hasSession();
        document.getElementById("savaccount-retry").href = account ? "/my/account/" : "/my/login/";
        showFormMessage("savaccount-problem-message", message, true);
        show("problem");
    }

    function signedIn(data) {
        saveSession({
            "login-id": data["login-id"],
            "token": data["token"],
            "username": data["username"],
            "permissions": data["permissions"] || 0
        }, pending["keep"]);
        openAccount(true);
    }

    // Started by the extension, by an app or in another tab: the code is not
    // touched, who started the sign-in completes it. Without its flow the code
    // is useless, so it can be handed to the app in the address.
    if (!pending || !query.get("state") || query.get("state") !== pending["state"]) {
        var app = document.getElementById("savaccount-app");
        if (app) {
            var answer = new URLSearchParams();
            ["code", "state", "iss", "error"].forEach(function (name) {
                if (query.get(name)) answer.set(name, query.get(name));
            });
            app.classList.toggle("hidden2", !query.get("state"));
            app.href = "notefox://savaccount?" + answer;
        }
        show("elsewhere");
        return;
    }
    sessionStorage.removeItem(NOTEFOX_SAVACCOUNT_KEY);
    history.replaceState(null, "", location.pathname);

    if (query.get("error") || !query.get("code")) {
        problem(savaccountText(query.get("error") === "access_denied" ? "cancelled" : "failed"));
        return;
    }

    var body = {
        "flow": pending["flow"],
        "state": pending["state"],
        "code": query.get("code"),
        "source": "web"
    };
    if (query.get("iss")) {
        body["iss"] = query.get("iss");
    }

    var call = pending["mode"] === "connect" ? notefoxAuthenticatedApi : notefoxApi;
    call("/savaccount/finish", body).then(function (data) {
        if (data["result"] === "session") {
            signedIn(data);
        } else if (data["result"] === "connected") {
            sessionStorage.setItem(NOTEFOX_SAVACCOUNT_KEY + "-done", "1");
            location.replace("/my/account/");
        } else if (data["result"] === "signup-required") {
            signup(data);
        } else {
            link(data);
        }
    }).catch(function (error) {
        if (error && error.code === 445 && pending["mode"] === "connect") {
            // Another email: the card asks the password and starts again with it
            sessionStorage.setItem(NOTEFOX_SAVACCOUNT_KEY + "-needs-password", "1");
            location.replace("/my/account/");
            return;
        }
        problem(savaccountErrorMessage(error));
    });

    function submit(formId, messageId, read) {
        var form = document.getElementById(formId);
        var button = form.querySelector("button[type=submit]");
        form.addEventListener("submit", function (event) {
            event.preventDefault();
            hideFormMessage(messageId);
            var request = read();
            if (request === null) {
                return;
            }
            button.disabled = true;
            notefoxApi(request.path, request.body).then(signedIn).catch(function (error) {
                button.disabled = false;
                if (error.code === 442 || error.code === 443 || error.code === 414) {
                    problem(savaccountErrorMessage(error));
                    return;
                }
                showFormMessage(messageId, savaccountErrorMessage(error), true);
            });
        });
    }

    function link(data) {
        var changed = data["result"] === "password-required";
        document.getElementById("savaccount-link-heading").textContent = savaccountText(changed ? "changed_heading" : "link_heading");
        document.getElementById("savaccount-link-desc").textContent = changed ? savaccountText("changed_desc") : savaccountText("link_desc", {email: data["email"]});
        document.getElementById("savaccount-link-submit").textContent = changed ? appText("account.log_in") : savaccountText("link_submit");
        document.getElementById("savaccount-link-email").value = data["email"] || "";
        submit("savaccount-link-form", "savaccount-link-message", function () {
            var password = document.getElementById("savaccount-link-password").value;
            return password === "" ? null : {
                path: "/savaccount/link",
                body: {"ticket": data["ticket"], "password": password, "source": "web"}
            };
        });
        show("link");
        document.getElementById("savaccount-link-password").focus();
    }

    function signup(data) {
        document.getElementById("savaccount-signup-desc").textContent = savaccountText("signup_desc", {email: data["email"]});
        document.getElementById("savaccount-signup-email").value = data["email"];
        document.getElementById("savaccount-signup-username").value = data["name"] || "";
        submit("savaccount-signup-form", "savaccount-signup-message", function () {
            var username = document.getElementById("savaccount-signup-username").value.trim();
            var password = document.getElementById("savaccount-signup-password").value;
            var message = null;
            if (username === "" || password === "") {
                message = "fill_all_fields";
            } else if (password.length < 8) {
                message = "password_too_short";
            } else if (password !== document.getElementById("savaccount-signup-confirm").value) {
                message = "passwords_dont_match";
            }
            if (message !== null) {
                showFormMessage("savaccount-signup-message", appText("js." + message), true);
                return null;
            }
            return {
                path: "/savaccount/signup",
                body: {"ticket": data["ticket"], "username": username, "password": password, "source": "web"}
            };
        });
        show("signup");
        document.getElementById("savaccount-signup-username").focus();
    }
}

/**
 * The SavAccount row of /my/account/.
 *
 * "Link" goes straight to SavAccount: there a SavAccount with the email of
 * the account is linked without asking anything. Only when SavAccount answers
 * with another email (445) the page asks the email and the password, and the
 * link starts again with them.
 */
function savaccountRow() {
    var row = document.getElementById("savaccount-row");
    var connect = document.getElementById("savaccount-connect");
    var unlink = document.getElementById("savaccount-unlink");
    var form = document.getElementById("savaccount-connect-form");
    var email = document.getElementById("savaccount-connect-email");
    var password = document.getElementById("savaccount-connect-password");
    var needsPassword = takeFlag("-needs-password");
    var done = takeFlag("-done");

    function takeFlag(name) {
        var value = sessionStorage.getItem(NOTEFOX_SAVACCOUNT_KEY + name) === "1";
        sessionStorage.removeItem(NOTEFOX_SAVACCOUNT_KEY + name);
        return value;
    }

    function draw(linked) {
        connect.classList.toggle("hidden2", linked || needsPassword);
        unlink.classList.toggle("hidden2", !linked);
        form.classList.toggle("hidden2", linked || !needsPassword);
    }

    notefoxAuthenticatedApi("/savaccount/status", {}).then(function (data) {
        if (!data["enabled"] && !data["linked"]) {
            return;
        }
        draw(data["linked"]);
        row.classList.remove("hidden2");
        if (done) {
            showFormMessage("account-message", savaccountText("done_linked"), false);
        }
        if (needsPassword && !data["linked"]) {
            showFormMessage("account-message", savaccountText("email_mismatch"), true);
            email.focus();
        }
    }).catch(function () {
        // The row just stays hidden.
    });

    connect.addEventListener("click", function () {
        hideFormMessage("account-message");
        whileBusy(connect, savaccountStart("connect", {}, isSessionKept())).catch(function (error) {
            showFormMessage("account-message", savaccountErrorMessage(error), true);
        });
    });

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        hideFormMessage("account-message");
        var values = {"email": email.value.trim(), "password": password.value};
        if (values["email"] === "" || values["password"] === "") {
            showFormMessage("account-message", appText("js.fill_all_fields"), true);
            return;
        }
        password.value = "";
        whileBusy(form.querySelector("button[type=submit]"), savaccountStart("connect", values, isSessionKept())).catch(function (error) {
            showFormMessage("account-message", savaccountErrorMessage(error), true);
        });
    });

    unlink.addEventListener("click", function () {
        askDialog({
            title: "SavAccount",
            text: savaccountText("unlink_confirm"),
            buttons: [{name: "unlink", label: savaccountText("unlink"), kind: "danger"}]
        }).then(function (answer) {
            if (answer !== "unlink") {
                return;
            }
            hideFormMessage("account-message");
            whileBusy(unlink, notefoxAuthenticatedApi("/savaccount/unlink", {})).then(function () {
                unlink.disabled = false;
                needsPassword = false;
                draw(false);
            }).catch(function (error) {
                showFormMessage("account-message", savaccountErrorMessage(error), true);
            });
        });
    });
}
