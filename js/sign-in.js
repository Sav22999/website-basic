/**
 * Notefox Account - sign-in, sign-up and their codes. Needs js/account.js.
 *
 * The password only has to survive the jump to the page of the code: that page
 * drops it from the tab as soon as it is read, and asks for it after a reload.
 */

var NOTEFOX_PENDING_LOGIN_KEY = "notefox-pending-login";
var NOTEFOX_PENDING_SIGNUP_KEY = "notefox-pending-signup";

document.addEventListener("DOMContentLoaded", function () {
    var pages = {
        "login-form": signInPage,
        "login-verify-form": signInCodePage,
        "signup-form": signUpPage,
        "verify-form": signUpCodePage
    };
    for (var id in pages) {
        if (document.getElementById(id)) {
            if (hasSession()) {
                openAccount(true);
                return;
            }
            pages[id]();
        }
    }
});

function fieldValue(id) {
    var input = document.getElementById(id);
    return input.type === "password" ? input.value : input.value.trim();
}

/**
 * Reads what the previous page left, and removes the password from the tab.
 */
function takePending(key) {
    var pending = null;
    try {
        pending = JSON.parse(sessionStorage.getItem(key));
    } catch (e) {
    }
    if (pending && pending["password"]) {
        var kept = Object.assign({}, pending);
        delete kept["password"];
        sessionStorage.setItem(key, JSON.stringify(kept));
    }
    return pending;
}

/**
 * "We sent a code to <strong>address</strong>"
 */
function showCodeAddress(elementId, email) {
    var parts = appText("my.code_sent").split("{email}");
    document.getElementById(elementId).replaceChildren(parts[0], newElement("strong", {}, email), parts[1] || "");
}

/**
 * The fields asked again only when the page does not have their value.
 */
function askAgain(input, value) {
    input.value = value || "";
    if (!value) {
        document.getElementById(input.id + "-field").classList.remove("hidden2");
        input.required = true;
    }
}

function signedIn(data, keep) {
    saveSession({
        "login-id": data["login-id"],
        "token": data["token"],
        "username": data["username"],
        "permissions": data["permissions"] || 0
    }, keep);
    openAccount();
}

function signInPage() {
    var message = consumeLoginMessage();
    if (message) {
        showFormMessage("login-message", message["message"], message["error"]);
    }

    var keep = document.getElementById("login-stay");
    savaccountShowButton(document.getElementById("savaccount-box"), function (text) {
        showFormMessage("login-message", text, true);
    }, function () {
        return keep.checked;
    });

    document.getElementById("login-form").addEventListener("submit", function (event) {
        event.preventDefault();
        hideFormMessage("login-message");

        var email = fieldValue("login-email");
        var password = fieldValue("login-password");
        if (email === "" || password === "") {
            showFormMessage("login-message", appText("js.fill_all_fields"), true);
            return;
        }

        whileBusy(document.getElementById("login-submit"), notefoxApi("/login", {
            "email": email,
            "password": password,
            "source": "web"
        })).then(function (data) {
            if (!data["otp-required"]) {
                signedIn(data, keep.checked);
                return;
            }
            sessionStorage.setItem(NOTEFOX_PENDING_LOGIN_KEY, JSON.stringify({
                "login-id": data["login-id"],
                "email": email,
                "password": password,
                "source": "web",
                "keep": keep.checked
            }));
            location.href = "/my/login/verify/";
        }).catch(function (error) {
            showFormError("login-message", error, document.getElementById("login-password"));
        });
    });
}

function signInCodePage() {
    var pending = takePending(NOTEFOX_PENDING_LOGIN_KEY);
    if (!pending || !pending["login-id"]) {
        location.replace("/my/login/");
        return;
    }

    var email = document.getElementById("login-verify-email");
    var password = document.getElementById("login-verify-password");
    askAgain(email, pending["email"]);
    askAgain(password, pending["password"]);
    if (pending["email"]) {
        showCodeAddress("login-verify-desc", pending["email"]);
    }

    function body(more) {
        return Object.assign({
            "login-id": pending["login-id"],
            "email": fieldValue(email.id),
            "password": password.value,
            "source": pending["source"] || "web"
        }, more);
    }

    document.getElementById("login-verify-form").addEventListener("submit", function (event) {
        event.preventDefault();
        hideFormMessage("login-verify-message");

        var request = body({"verification-code": fieldValue("login-verify-code")});
        if (request["email"] === "" || request["password"] === "" || request["verification-code"] === "") {
            showFormMessage("login-verify-message", appText("js.fill_all_fields"), true);
            return;
        }

        whileBusy(document.getElementById("login-verify-submit"), notefoxApi("/login/verify", request)).then(function (data) {
            sessionStorage.removeItem(NOTEFOX_PENDING_LOGIN_KEY);
            signedIn(data, pending["keep"]);
        }).catch(function (error) {
            showFormError("login-verify-message", error, password);
        });
    });

    sendAgain("login-resend-code", "login-verify-message", password, "/login/verify/get-new-code", body, "js.new_code_sent");
}

/**
 * The button for a new code.
 */
function sendAgain(buttonId, messageId, password, path, body, doneText) {
    var button = document.getElementById(buttonId);
    button.addEventListener("click", function () {
        hideFormMessage(messageId);
        var request = body();
        if (request["email"] === "" || request["password"] === "") {
            showFormMessage(messageId, appText("js.enter_email_password_new_code"), true);
            return;
        }
        whileBusy(button, notefoxApi(path, request)).then(function () {
            button.disabled = false;
            showFormMessage(messageId, appText(doneText), false);
        }).catch(function (error) {
            showFormError(messageId, error, password);
        });
    });
}

function signUpPage() {
    savaccountShowButton(document.getElementById("savaccount-box"), function (text) {
        showFormMessage("signup-message", text, true);
    });

    document.getElementById("signup-form").addEventListener("submit", function (event) {
        event.preventDefault();
        hideFormMessage("signup-message");

        var username = fieldValue("signup-username");
        var email = fieldValue("signup-email");
        var password = fieldValue("signup-password");
        if (username === "" || email === "" || password === "") {
            showFormMessage("signup-message", appText("js.fill_all_fields"), true);
            return;
        }
        if (password !== fieldValue("signup-password-confirm")) {
            showFormMessage("signup-message", appText("js.passwords_dont_match"), true);
            return;
        }

        whileBusy(document.getElementById("signup-submit"), notefoxApi("/signup", {
            "username": username,
            "email": email,
            "password": password
        })).then(function () {
            sessionStorage.setItem(NOTEFOX_PENDING_SIGNUP_KEY, JSON.stringify({"email": email, "password": password}));
            location.href = "/my/signup/verify/";
        }).catch(function (error) {
            showFormMessage("signup-message", notefoxErrorMessage(error), true);
        });
    });
}

function signUpCodePage() {
    var pending = takePending(NOTEFOX_PENDING_SIGNUP_KEY);
    if (!pending || !pending["email"]) {
        location.replace("/my/signup/");
        return;
    }

    var password = document.getElementById("verify-password");
    askAgain(password, pending["password"]);
    showCodeAddress("verify-desc", pending["email"]);

    function body(more) {
        return Object.assign({"email": pending["email"], "password": password.value}, more);
    }

    document.getElementById("verify-form").addEventListener("submit", function (event) {
        event.preventDefault();
        hideFormMessage("verify-message");

        var request = body({"verification-code": fieldValue("verify-code")});
        if (request["password"] === "" || request["verification-code"] === "") {
            showFormMessage("verify-message", appText("js.fill_all_fields"), true);
            return;
        }

        whileBusy(document.getElementById("verify-submit"), notefoxApi("/signup/verify", request)).then(function () {
            sessionStorage.removeItem(NOTEFOX_PENDING_SIGNUP_KEY);
            setLoginMessage(appText("js.account_verified"), false);
            location.href = "/my/login/";
        }).catch(function (error) {
            showFormError("verify-message", error, password);
        });
    });

    sendAgain("resend-code", "verify-message", password, "/signup/verify/get-new-code", body, "js.new_code_sent_if_exists");
}
