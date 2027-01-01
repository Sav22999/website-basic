/**
 * Notefox Account - the settings ("my/account/*" without the notes).
 * Needs js/account.js, and js/savaccount.js in the page of the account.
 */

var NOTEFOX_PENDING_DELETE_KEY = "notefox-pending-delete";

document.addEventListener("DOMContentLoaded", function () {
    var session = requireSession();
    if (!session) {
        return;
    }
    var parts = {
        "savaccount-row": accountPart,
        "otp-form": twoFactorPart,
        "password-form": passwordPart,
        "sessions-list": devicesPart,
        "history-list": dataPart,
        "theme-choice": appearancePart,
        "delete-form": deletePart,
        "delete-verify-form": deleteCodePart,
        "export-notes": exportPart
    };
    for (var id in parts) {
        if (document.getElementById(id)) {
            parts[id](session);
        }
    }
});

function byId(id) {
    return document.getElementById(id);
}

function show(id, visible) {
    byId(id).classList.toggle("hidden2", !visible);
}

/* ── Account ── */

function accountPart(session) {
    byId("account-username").textContent = session["username"] || "";
    savaccountRow();

    var copy = byId("copy-login-id");
    var label = copy.textContent;
    copy.addEventListener("click", function () {
        navigator.clipboard.writeText(session["login-id"]).then(function () {
            copy.textContent = appText("account.notes_copied");
            setTimeout(function () {
                copy.textContent = label;
            }, 2000);
        }).catch(function () {
            showFormMessage("account-message", session["login-id"], false);
        });
    });

    byId("logout-button").addEventListener("click", function () {
        whileBusy(byId("logout-button"), logoutSession()).then(signedOut);
    });

    byId("logout-all-button").addEventListener("click", function () {
        askDialog({
            title: appText("my.disconnect_all_ask"),
            text: appText("my.from_all_desc"),
            buttons: [{name: "all", label: appText("my.disconnect_all")}]
        }).then(function (answer) {
            if (answer !== "all") {
                return;
            }
            whileBusy(byId("logout-all-button"), logoutSession(true)).then(signedOut).catch(function (error) {
                showFormMessage("account-message", notefoxErrorMessage(error), true);
            });
        });
    });
}

function signedOut() {
    setLoginMessage(appText("my.signed_out"), false);
    location.href = "/my/login/";
}

/* ── Security: two-step verification ── */

function twoFactorPart() {
    var toggle = byId("otp-toggle");
    var form = byId("otp-form");
    var submit = byId("otp-submit");
    var password = byId("otp-password");
    var code = byId("otp-code");
    var enabled = false;
    // "enable", "disable", or "disable-verify" when a code has already been emailed
    var action = null;

    function state(value) {
        enabled = value;
        toggle.setAttribute("aria-checked", String(enabled));
        toggle.disabled = false;
    }

    function step(name) {
        action = name;
        form.classList.toggle("hidden2", !name);
        if (!name) {
            form.reset();
            return;
        }
        var verify = name === "disable-verify";
        byId("otp-heading").textContent = appText(name === "enable" ? "my.otp_turn_on" : "my.otp_turn_off");
        byId("otp-hint").textContent = appText({
            "enable": "js.otp_hint_enable", "disable": "js.otp_hint_disable", "disable-verify": "js.otp_hint_disable_code"
        }[name]);
        submit.textContent = appText(name === "enable" ? "js.turn_on" : verify ? "js.turn_off" : "my.send_code");
        show("otp-credentials", !verify);
        show("otp-code-field", verify);
        (verify ? code : byId("otp-email")).focus();
    }

    notefoxAuthenticatedApi("/otp/status", {}).then(function (data) {
        state(!!data["otp-enabled"]);
    }).catch(function (error) {
        showFormMessage("otp-message", notefoxErrorMessage(error), true);
    });

    toggle.addEventListener("click", function () {
        hideFormMessage("otp-message");
        step(action ? null : enabled ? "disable" : "enable");
    });
    byId("otp-cancel").addEventListener("click", function () {
        hideFormMessage("otp-message");
        step(null);
        toggle.focus();
    });

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        hideFormMessage("otp-message");
        var body = {"email": byId("otp-email").value.trim(), "password": password.value};
        if (body["email"] === "" || body["password"] === "") {
            showFormMessage("otp-message", appText("js.fill_all_fields"), true);
            return;
        }
        if (action === "disable-verify") {
            body["verification-code"] = code.value.trim();
            if (body["verification-code"] === "") {
                showFormMessage("otp-message", appText("js.enter_verification_code"), true);
                return;
            }
        }
        whileBusy(submit, notefoxAuthenticatedApi("/otp/" + action.replace("-", "/"), body)).then(function () {
            submit.disabled = false;
            if (action === "disable") {
                step("disable-verify");
                return;
            }
            state(action === "enable");
            showFormMessage("otp-message", appText(enabled ? "js.otp_enabled" : "js.otp_disabled"), false);
            step(null);
        }).catch(function (error) {
            showFormError("otp-message", error, action === "disable-verify" ? null : password);
        });
    });
}

/* ── Security: password ── */

function passwordPart(session) {
    var submit = byId("password-submit");
    var current = byId("password-current");
    var codeRequested = false;

    function body(more) {
        return Object.assign({"email": byId("password-email").value.trim(), "password": current.value}, more);
    }

    byId("password-form").addEventListener("submit", function (event) {
        event.preventDefault();
        hideFormMessage("password-message");
        var newPassword = byId("password-new").value;
        var request = body({"new-password": newPassword});

        if (!codeRequested) {
            var problem = request["email"] === "" || request["password"] === "" || newPassword === "" ? "js.fill_all_fields"
                : newPassword !== byId("password-new-confirm").value ? "js.passwords_dont_match"
                    : newPassword.length < 8 ? "js.password_too_short" : null;
            if (problem) {
                showFormMessage("password-message", appText(problem), true);
                return;
            }
            whileBusy(submit, notefoxAuthenticatedApi("/password/edit", request)).then(function () {
                submit.disabled = false;
                codeRequested = true;
                show("password-fields", false);
                show("password-code-field", true);
                show("password-resend-code", true);
                submit.textContent = appText("account.password_update");
                showFormMessage("password-message", appText("js.verification_code_sent"), false);
                byId("password-code").focus();
            }).catch(function (error) {
                showFormError("password-message", error, current);
            });
            return;
        }

        request["verification-code"] = byId("password-code").value.trim();
        if (request["verification-code"] === "") {
            showFormMessage("password-message", appText("js.enter_verification_code"), true);
            return;
        }
        whileBusy(submit, notefoxAuthenticatedApi("/password/edit/verify", request)).then(function (data) {
            saveSession({
                "login-id": data["login-id"],
                "token": data["token"],
                "username": session["username"],
                "permissions": session["permissions"]
            });
            byId("password-form").classList.add("hidden2");
            byId("password-form").reset();
            showFormMessage("password-message", appText("js.password_updated"), false);
        }).catch(function (error) {
            showFormError("password-message", error);
        });
    });

    byId("password-resend-code").addEventListener("click", function () {
        hideFormMessage("password-message");
        whileBusy(byId("password-resend-code"), notefoxAuthenticatedApi("/password/edit/get-new-code", body())).then(function () {
            byId("password-resend-code").disabled = false;
            showFormMessage("password-message", appText("js.new_code_sent"), false);
        }).catch(function (error) {
            showFormError("password-message", error);
        });
    });
}

/* ── Connected devices ── */

function devicesPart() {
    var list = byId("sessions-list");
    var others = [];

    function revoke(entry) {
        return notefoxAuthenticatedApi("/sessions/revoke", {"target": entry["login-id"]});
    }

    function row(entry) {
        var details = formatDate(entry["verified"]) + (entry["ip-address"] ? " · IP " + entry["ip-address"] : "");
        var end;
        if (entry["current"]) {
            end = newElement("span", {"class": "row-now"}, appText("my.in_use"));
        } else {
            end = newElement("button", {
                "type": "button", "class": "btn btn--secondary btn--small", "aria-label": appText("my.disconnect") + ": " + details,
                "click": function () {
                    askDialog({
                        title: appText("my.disconnect_ask"),
                        text: details + ". " + appText("my.disconnect_desc"),
                        buttons: [{name: "revoke", label: appText("my.disconnect")}]
                    }).then(function (answer) {
                        if (answer === "revoke") run(whileBusy(end, revoke(entry)));
                    });
                }
            }, appText("my.disconnect"));
        }
        return newElement("li", {}, [
            appIcon("laptop", 20),
            newElement("div", {"class": "row-text"}, [
                newElement("strong", {}, appText(entry["current"] ? "my.this_browser" : "my.other_access")),
                newElement("span", {}, details)
            ]),
            end
        ]);
    }

    function draw(entries) {
        entries.sort(function (a, b) {
            return (b["current"] ? 1 : 0) - (a["current"] ? 1 : 0);
        });
        others = entries.filter(function (entry) {
            return !entry["current"];
        });
        list.replaceChildren.apply(list, entries.map(row));
        show("sessions-others", others.length > 1);
    }

    function load() {
        return notefoxAuthenticatedApi("/sessions", {}).then(function (data) {
            draw(data["sessions"] || []);
        });
    }

    function run(work) {
        hideFormMessage("sessions-message");
        return work.then(load).then(function () {
            showFormMessage("sessions-message", appText("my.disconnected"), false);
        }).catch(function (error) {
            load().catch(function () {
            });
            showFormMessage("sessions-message", notefoxErrorMessage(error), true);
        });
    }

    load().catch(function (error) {
        list.replaceChildren();
        showFormMessage("sessions-message", notefoxErrorMessage(error), true);
    });

    var all = byId("revoke-others");
    all.addEventListener("click", function () {
        askDialog({
            title: appText("my.disconnect_others") + "?",
            text: appText("my.disconnect_desc"),
            buttons: [{name: "revoke", label: appText("my.disconnect_others")}]
        }).then(function (answer) {
            if (answer !== "revoke") {
                return;
            }
            run(whileBusy(all, others.reduce(function (before, entry) {
                return before.then(function () {
                    return revoke(entry);
                });
            }, Promise.resolve()))).then(function () {
                all.disabled = false;
            });
        });
    });
}

/* ── Data and sync ── */

function exportPart() {
    var button = byId("export-notes");
    var messageId = byId("data-message") ? "data-message" : "delete-message";
    button.addEventListener("click", function () {
        hideFormMessage(messageId);
        whileBusy(button, notefoxAuthenticatedApi("/data/get", {"service": NOTEFOX_DEFAULT_SERVICE})).then(function (data) {
            button.disabled = false;
            if (!data || !data["data"]) {
                showFormMessage(messageId, appText("js.no_synced_version"), true);
                return;
            }
            downloadNotesJson("notefox-notes", data["data"]);
        }).catch(function (error) {
            showFormMessage(messageId, notefoxErrorMessage(error), true);
        });
    });
}

function dataPart() {
    notefoxAuthenticatedApi("/attachments/usage", {"service": NOTEFOX_DEFAULT_SERVICE}).then(function (data) {
        byId("space-text").textContent = appText("my.space_used", {used: formatSize(data["used"]), total: formatSize(data["quota"])});
        byId("space-bar").value = data["used"] / data["quota"] * 100;
        show("space-row", true);
    }).catch(function () {
        // Without the screenshots on this server there is nothing to show.
    });

    // Only the accounts that have the history see it.
    notefoxAuthenticatedApi("/data/get/history", {"service": NOTEFOX_DEFAULT_SERVICE}).then(function (data) {
        var entries = data["entries"] || [];
        byId("history-list").replaceChildren.apply(byId("history-list"), entries.map(historyRow));
        show("history-group", entries.length > 0);
    }).catch(function (error) {
        if (error.code !== 432 && error.code !== 433 && !isSessionError(error)) {
            showFormMessage("data-message", notefoxErrorMessage(error), true);
        }
    });

    function historyRow(entry, index) {
        var date = formatDate(entry["inserted-date"]);
        var button = newElement("button", {
            "type": "button", "class": "btn btn--secondary btn--small", "aria-label": appText("common.download") + ": " + date,
            "click": function () {
                hideFormMessage("data-message");
                whileBusy(button, notefoxAuthenticatedApi("/data/get/history/download", {
                    "service": NOTEFOX_DEFAULT_SERVICE,
                    "id": entry["id"]
                })).then(function (data) {
                    button.disabled = false;
                    downloadNotesJson("notefox-notes-" + String(entry["inserted-date"]).replace(/[^0-9]/g, "-"), data["data"]);
                }).catch(function (error) {
                    showFormMessage("data-message", notefoxErrorMessage(error), true);
                });
            }
        }, appText("common.download"));
        return newElement("li", {}, [
            appIcon("clock", 20),
            newElement("div", {"class": "row-text"}, [
                newElement("strong", {}, date),
                index === 0 ? newElement("span", {}, appText("my.version_now")) : null
            ]),
            button
        ]);
    }
}

/* ── Appearance ── */

function appearancePart() {
    var saved = null;
    try {
        saved = localStorage.getItem("nf_theme");
    } catch (e) {
    }
    applyTheme(saved);
    byId("theme-choice").addEventListener("change", function (event) {
        applyTheme(event.target.value);
    });
    byId("language-choice").addEventListener("change", function () {
        location.href = "?lang=" + encodeURIComponent(this.value);
    });

    var formats = Array.from(byId("format-choice").querySelectorAll("input"));
    var hidden = readHiddenFormats();
    formats.forEach(function (input) {
        input.checked = hidden.indexOf(input.value) === -1;
    });
    byId("format-choice").addEventListener("change", function () {
        var taken = formats.filter(function (input) {
            return !input.checked;
        }).map(function (input) {
            return input.value;
        });
        try {
            if (taken.length) localStorage.setItem("nf_hidden_formats", JSON.stringify(taken));
            else localStorage.removeItem("nf_hidden_formats");
        } catch (e) {
        }
    });
}

/* ── Deletion ── */

function deletePart() {
    var password = byId("delete-password");
    byId("delete-form").addEventListener("submit", function (event) {
        event.preventDefault();
        hideFormMessage("delete-message");
        var body = {"email": byId("delete-email").value.trim(), "password": password.value};
        if (body["email"] === "" || body["password"] === "") {
            showFormMessage("delete-message", appText("js.fill_all_fields"), true);
            return;
        }
        whileBusy(byId("delete-submit"), notefoxApi("/delete", body)).then(function () {
            sessionStorage.setItem(NOTEFOX_PENDING_DELETE_KEY, JSON.stringify(body));
            location.href = "/my/account/delete/verify/";
        }).catch(function (error) {
            showFormError("delete-message", error, password);
        });
    });
}

function deleteCodePart() {
    // The password only has to survive the jump from the previous page: drop
    // it from the tab as soon as it is read. After a reload the form asks for it.
    var pending = null;
    try {
        pending = JSON.parse(sessionStorage.getItem(NOTEFOX_PENDING_DELETE_KEY));
    } catch (e) {
    }
    pending = pending || {};
    if (pending["password"]) {
        sessionStorage.setItem(NOTEFOX_PENDING_DELETE_KEY, JSON.stringify({"email": pending["email"]}));
    }

    var email = byId("delete-verify-email");
    var password = byId("delete-verify-password");
    [[email, pending["email"]], [password, pending["password"]]].forEach(function (pair) {
        pair[0].value = pair[1] || "";
        pair[0].required = !pair[1];
        show(pair[0].id + "-field", !pair[1]);
    });

    function body(more) {
        return Object.assign({"email": email.value.trim(), "password": password.value}, more);
    }

    byId("delete-verify-form").addEventListener("submit", function (event) {
        event.preventDefault();
        hideFormMessage("delete-verify-message");
        var request = body({"deleting-code": byId("delete-verify-code").value.trim()});
        if (request["email"] === "" || request["password"] === "" || request["deleting-code"] === "") {
            showFormMessage("delete-verify-message", appText("js.fill_all_fields"), true);
            return;
        }
        whileBusy(byId("delete-verify-submit"), notefoxApi("/delete/verify", request)).then(function () {
            sessionStorage.removeItem(NOTEFOX_PENDING_DELETE_KEY);
            forgetDrafts(draftPlace(""));
            clearSession();
            setLoginMessage(appText("my.deleted"), false);
            location.href = "/my/login/";
        }).catch(function (error) {
            showFormError("delete-verify-message", error, password);
        });
    });

    var again = byId("delete-resend-code");
    again.addEventListener("click", function () {
        hideFormMessage("delete-verify-message");
        var request = body();
        if (request["email"] === "" || request["password"] === "") {
            showFormMessage("delete-verify-message", appText("js.enter_email_password_new_code"), true);
            return;
        }
        whileBusy(again, notefoxApi("/delete/verify/get-new-code", request)).then(function () {
            again.disabled = false;
            showFormMessage("delete-verify-message", appText("js.new_code_sent"), false);
        }).catch(function (error) {
            showFormError("delete-verify-message", error, password);
        });
    });
}
