document.addEventListener("DOMContentLoaded", () => {
    initMenu();
    initPickers();
    initTheme();
    initAccordions();
    initHelpSearch();
    initLanguageTabs();
    initKeyboard();
});

/**
 * The keyboard of phones and tablets covers the page without changing its height: the pages leave it free with
 * --covered (how much it hides) and --keyboard (where its top is, for what is fixed at the bottom), and the main
 * button of the form in use is brought above it together with its field.
 */
function initKeyboard() {
    const view = window.visualViewport;
    if (!view) return;
    const root = document.documentElement;
    let isOpen = false;
    let settling = 0; // until when the browser may still move the page by itself
    let timer = 0;

    function scrollerOf(element) {
        for (let e = element.parentElement; e && e !== document.body; e = e.parentElement) {
            if (/auto|scroll/.test(getComputedStyle(e).overflowY) && e.scrollHeight > e.clientHeight) return e;
        }
        return document.scrollingElement;
    }

    function showButton() {
        const field = document.activeElement;
        const form = field && field.closest("form, .dialog");
        const button = form && form.querySelector("[type='submit'], .btn-group .btn, .dialog-actions .btn--primary");
        if (!button || !field.matches("input, textarea, select")) return;
        const label = field.labels && field.labels[0] || field;
        // Chrome measures from the page behind the keyboard, Safari from what is seen: pageTop is right in both
        const top = view.pageTop - window.scrollY;
        const scroller = scrollerOf(field);
        const isPage = scroller === document.scrollingElement;
        const end = isPage ? top + view.height : Math.min(top + view.height, scroller.getBoundingClientRect().bottom);
        const start = isPage ? top : Math.max(top, scroller.getBoundingClientRect().top);
        const hidden = button.getBoundingClientRect().bottom + 12 - end;
        const free = label.getBoundingClientRect().top - 12 - start;
        if (hidden > 0 && free > 0) scroller.scrollBy({top: Math.min(hidden, free), behavior: "instant"});
    }

    // Safari moves the page after the focus, also when the keyboard is already open: the last move is ours
    function keepButton() {
        settling = Date.now() + 1200;
        requestAnimationFrame(showButton);
        settle();
    }

    function settle() {
        if (!isOpen || Date.now() > settling) return;
        clearTimeout(timer);
        timer = setTimeout(showButton, 150);
    }

    function follow() {
        // two fingers that enlarge the page are not a keyboard
        const covered = view.scale > 1.01 ? 0 : Math.round(window.innerHeight - view.height);
        const wasOpen = isOpen;
        isOpen = covered > 120;
        root.style.setProperty("--covered", (isOpen ? covered : 0) + "px");
        root.style.setProperty("--keyboard", (isOpen ? Math.max(0, Math.round(covered - view.offsetTop)) : 0) + "px");
        root.style.setProperty("--view-top", (isOpen ? Math.max(0, Math.round(view.offsetTop)) : 0) + "px");
        root.classList.toggle("has-keyboard", isOpen);
        if (isOpen && !wasOpen) keepButton(); else settle();
    }

    view.addEventListener("resize", follow);
    view.addEventListener("scroll", follow);
    window.addEventListener("resize", follow); // a tablet which is turned while the keyboard opens
    window.addEventListener("scroll", settle, {passive: true, capture: true});
    // who scrolls with a finger goes where they want
    document.addEventListener("touchmove", () => {
        settling = 0;
        clearTimeout(timer);
    }, {passive: true});
    document.addEventListener("focusin", () => {
        if (isOpen) keepButton();
    });
}

/** The menu of phones: a panel under the header. */
function initMenu() {
    const toggle = document.querySelector(".site-toggle");
    const menu = document.getElementById("site-menu");
    if (!toggle || !menu) return;

    function setOpen(open) {
        menu.classList.toggle("open", open);
        toggle.setAttribute("aria-expanded", String(open));
        document.body.classList.toggle("menu-open", open);
    }

    toggle.addEventListener("click", () => setOpen(!menu.classList.contains("open")));
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && menu.classList.contains("open")) {
            setOpen(false);
            toggle.focus();
        }
    });
    window.matchMedia("(min-width: 761px)").addEventListener("change", (e) => {
        if (e.matches) setOpen(false);
    });
}

/** Language and theme: a button and the list it opens. */
function initPickers() {
    const pickers = document.querySelectorAll(".picker");

    function close(picker) {
        picker.querySelector(".picker-menu").classList.remove("open");
        picker.querySelector(".picker-button").setAttribute("aria-expanded", "false");
    }

    pickers.forEach((picker) => {
        const button = picker.querySelector(".picker-button");
        const menu = picker.querySelector(".picker-menu");

        button.addEventListener("click", () => {
            const open = !menu.classList.contains("open");
            pickers.forEach(close);
            if (!open) return;
            menu.classList.add("open");
            button.setAttribute("aria-expanded", "true");
            const current = menu.querySelector("[aria-current], [aria-checked='true']");
            if (current) menu.scrollTop = current.offsetTop - menu.clientHeight / 2;
        });
        picker.addEventListener("keydown", (e) => {
            if (e.key !== "Escape" || !menu.classList.contains("open")) return;
            e.stopPropagation();
            close(picker);
            button.focus();
        });
    });

    document.addEventListener("click", (e) => {
        pickers.forEach((picker) => {
            if (!picker.contains(e.target)) close(picker);
        });
    });
}

function initTheme() {
    // chosen in another tab of the browser; without a key everything has been cleared
    window.addEventListener("storage", (e) => {
        if (e.key === "nf_theme" || e.key === null) applyTheme(e.key === null ? "auto" : e.newValue);
    });
    let saved = "auto";
    try {
        saved = localStorage.getItem("nf_theme") || "auto";
    } catch (e) {
    }
    const items = document.querySelectorAll("[data-theme-value]");
    if (!items.length) return;
    applyTheme(saved);
    items.forEach((item) => {
        item.addEventListener("click", () => applyTheme(item.getAttribute("data-theme-value")));
    });
}

/** The buttons taken out of the formatting bar of a note, on this browser. What is not known is ignored where it is read. */
function readHiddenFormats() {
    try {
        const saved = JSON.parse(localStorage.getItem("nf_hidden_formats"));
        return Array.isArray(saved) ? saved : [];
    } catch (e) {
        return [];
    }
}

/** "light", "dark" or "auto", for the whole website on this browser. */
function applyTheme(value) {
    const chosen = value === "light" || value === "dark";
    if (chosen) {
        document.documentElement.setAttribute("data-theme", value);
    } else {
        document.documentElement.removeAttribute("data-theme");
    }
    try {
        if (chosen) localStorage.setItem("nf_theme", value); else localStorage.removeItem("nf_theme");
    } catch (e) {
    }
    document.querySelectorAll("[data-theme-value]").forEach((item) => {
        item.setAttribute("aria-checked", String(item.getAttribute("data-theme-value") === (chosen ? value : "auto")));
    });
    document.querySelectorAll('input[name="theme"]').forEach((input) => {
        input.checked = input.value === (chosen ? value : "auto");
    });
}

function initAccordions() {
    document.querySelectorAll(".accordion-trigger").forEach((btn) => {
        btn.addEventListener("click", () => {
            const expanded = btn.getAttribute("aria-expanded") === "true";
            btn.setAttribute("aria-expanded", String(!expanded));
            const body = btn.nextElementSibling;
            if (body) {
                body.setAttribute("aria-hidden", String(expanded));
            }
        });
    });
}

function initHelpSearch() {
    var input = document.getElementById("help-search");
    var container = document.getElementById("faq-sections");
    var empty = document.getElementById("help-empty");
    if (!input || !container) return;

    var sections = container.querySelectorAll(".faq-section");

    input.addEventListener("input", function () {
        var q = input.value.trim().toLowerCase();
        var totalVisible = 0;

        sections.forEach(function (section) {
            var items = section.querySelectorAll(".link-list-item");
            var sectionVisible = 0;

            items.forEach(function (item) {
                var text = (item.getAttribute("data-search") || "") + " " + item.textContent.toLowerCase();
                var match = !q || q.split(/\s+/).every(function (w) {
                    return text.includes(w);
                });
                item.style.display = match ? "" : "none";
                if (match) sectionVisible++;
            });

            section.style.display = sectionVisible > 0 || !q ? "" : "none";
            totalVisible += sectionVisible;
        });

        if (empty) {
            empty.classList.toggle("hidden2", totalVisible > 0 || !q);
        }
    });

    // words written in the search of the help page
    var asked = new URLSearchParams(window.location.search).get("q");
    if (asked) {
        input.value = asked;
        input.dispatchEvent(new Event("input"));
    }
}

/* Pages written in Italian and in English: show one of the two */
function initLanguageTabs() {
    const tabs = document.querySelectorAll(".lang-tab");
    tabs.forEach((tab) => tab.addEventListener("click", () => {
        tabs.forEach((other) => other.setAttribute("aria-pressed", String(other === tab)));
        document.querySelectorAll(".lang-content").forEach((content) => {
            content.classList.toggle("active", content.getAttribute("data-lang") === tab.getAttribute("data-lang"));
        });
    }));
}
