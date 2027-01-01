/**
 * A choice in a list, drawn by Notefox instead of by the system: the same component as in the add-on and in the apps.
 * It starts from a real <select>, which stays in the page: value, "change", forms and labels work as before,
 * and without this script the page keeps the list of the system.
 * After changing the value or the options from the code: select.dispatchEvent(new Event("refresh"))
 */
function notefoxSelect(select) {
    const MARGIN = 8, GAP = 6, MAX_HEIGHT = 340, MAX_WIDTH = 420, LITTLE_ROOM = 130;
    const doc = select.ownerDocument, win = doc.defaultView;
    const id = "nf-select-" + (notefoxSelect.count = (notefoxSelect.count || 0) + 1);
    const button = doc.createElement("button"), text = doc.createElement("span");
    let panel = null, drawn = "", active = -1, typed = "", typedAt = 0, stop = null;

    const icon = (path) => {
        const svg = doc.createElementNS("http://www.w3.org/2000/svg", "svg"), line = doc.createElementNS("http://www.w3.org/2000/svg", "path");
        Object.entries({
            width: 16, height: 16, viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", "stroke-width": 2,
            "stroke-linecap": "round", "stroke-linejoin": "round", "aria-hidden": "true"
        }).forEach(([name, value]) => svg.setAttribute(name, value));
        line.setAttribute("d", path);
        svg.append(line);
        return svg;
    };

    button.type = "button";
    button.className = "nf-select " + select.className;
    button.setAttribute("role", "combobox");
    button.setAttribute("aria-haspopup", "listbox");
    button.setAttribute("aria-expanded", "false");
    button.setAttribute("aria-controls", id);
    if (select.required) button.setAttribute("aria-required", "true");
    button.append(text, icon("M6 9l6 6 6-6"));
    const label = select.getAttribute("aria-label") || (select.labels && select.labels[0] ? select.labels[0].textContent.trim() : "");
    if (select.hasAttribute("aria-labelledby")) button.setAttribute("aria-labelledby", select.getAttribute("aria-labelledby"));
    else if (label) button.setAttribute("aria-label", label);
    if (select.hasAttribute("aria-describedby")) button.setAttribute("aria-describedby", select.getAttribute("aria-describedby"));

    select.classList.add("nf-select-source");
    select.tabIndex = -1;
    select.setAttribute("aria-hidden", "true");
    select.after(button);

    const enabled = (index) => select.options[index] !== undefined && !select.options[index].disabled && !select.options[index].hidden;
    const content = () => JSON.stringify(Array.from(select.options, (option) => [option.value, option.textContent, option.disabled, option.selected]));
    const refresh = () => {
        const option = select.options[select.selectedIndex];
        text.textContent = option ? option.textContent.trim() : "";
        button.disabled = select.disabled;
        // The page can be drawn again while the person is choosing: the list stays unless it is another one
        if (panel && drawn !== content()) {
            close();
            open();
        }
    };

    function place() {
        if (!panel) return;
        if (!button.isConnected) return close();
        // What can be seen: less than the window when the keyboard of a phone is open
        const view = win.visualViewport, zoomed = view && view.scale > 1.01;
        const first = view && !zoomed ? view.pageTop - win.scrollY : 0;
        const last = first + (view && !zoomed ? view.height : win.innerHeight);
        const at = button.getBoundingClientRect(), width = doc.documentElement.clientWidth;
        // The button went out of sight while scrolling: nothing to be next to
        if (at.bottom < first || at.top > last || at.right < 0 || at.left > width) return close();
        const below = last - at.bottom - GAP - MARGIN, above = at.top - first - GAP - MARGIN;
        panel.style.width = "max-content";
        panel.style.maxHeight = "none";
        const most = Math.min(MAX_WIDTH, width - MARGIN * 2);
        panel.style.minWidth = Math.min(at.width, most) + "px";
        panel.style.maxWidth = Math.max(Math.min(at.width, width - MARGIN * 2), most) + "px";
        const wanted = Math.min(panel.offsetHeight, MAX_HEIGHT);
        const isUp = wanted > below && above > below;
        const room = isUp ? above : below;
        // With too little room on both sides it covers the button, as the lists of the system do
        const isOver = room < Math.min(wanted, LITTLE_ROOM);
        panel.style.maxHeight = Math.max(0, Math.min(wanted, isOver ? last - first - MARGIN * 2 : room)) + "px";
        const isRtl = win.getComputedStyle(button).direction === "rtl";
        const left = isRtl ? at.right - panel.offsetWidth : at.left;
        const top = isUp ? at.top - GAP - panel.offsetHeight : at.bottom + GAP;
        panel.style.left = Math.max(MARGIN, Math.min(left, width - panel.offsetWidth - MARGIN)) + "px";
        panel.style.top = Math.max(first + MARGIN, Math.min(top, last - MARGIN - panel.offsetHeight)) + "px";
    }

    function show(index, scroll = true) {
        if (!panel || !enabled(index)) return;
        active = index;
        Array.from(panel.children).forEach((item) => item.classList.toggle("nf-select--active", Number(item.dataset.index) === index));
        const item = panel.querySelector(`[data-index="${index}"]`);
        button.setAttribute("aria-activedescendant", item.id);
        // Only the panel scrolls, never the page behind it
        if (scroll) panel.scrollTop = Math.max(Math.min(panel.scrollTop, item.offsetTop - 6), item.offsetTop + item.offsetHeight + 6 - panel.clientHeight);
    }

    function choose(index) {
        if (!enabled(index)) return;
        const changed = select.selectedIndex !== index;
        select.selectedIndex = index;
        close();
        refresh();
        if (changed) {
            select.dispatchEvent(new Event("input", {bubbles: true}));
            select.dispatchEvent(new Event("change", {bubbles: true}));
        }
    }

    function open() {
        if (panel || button.disabled) return;
        // On a phone this also closes the keyboard
        button.focus({preventScroll: true});
        panel = doc.createElement("div");
        panel.id = id;
        panel.className = "nf-select-panel";
        panel.setAttribute("role", "listbox");
        if (label) panel.setAttribute("aria-label", label);
        else if (select.hasAttribute("aria-labelledby")) panel.setAttribute("aria-labelledby", select.getAttribute("aria-labelledby"));
        drawn = content();
        Array.from(select.options).forEach((option, index) => {
            if (option.hidden) return;
            const item = doc.createElement("div"), name = doc.createElement("span");
            item.id = id + "-" + index;
            item.dataset.index = String(index);
            item.setAttribute("role", "option");
            item.setAttribute("aria-selected", String(index === select.selectedIndex));
            if (option.disabled) item.setAttribute("aria-disabled", "true");
            if (option.lang) item.lang = option.lang;
            name.textContent = option.textContent.trim();
            item.append(name, icon("M5 12.5l4.5 4.5L19 7"));
            panel.append(item);
        });
        // Inside a dialog, or a panel which closes when something out of it is pressed, it belongs to them
        (button.closest("dialog, [role='dialog']") || doc.body).append(panel);
        button.setAttribute("aria-expanded", "true");
        stop = new AbortController();
        const {signal} = stop;
        // The button keeps the focus: only "mousedown" does it in every browser, "pointerdown" isn't enough in Firefox
        panel.addEventListener("mousedown", (event) => event.preventDefault());
        panel.addEventListener("click", (event) => {
            const item = event.target.closest("[role='option']");
            if (item) choose(Number(item.dataset.index));
        });
        panel.addEventListener("pointermove", (event) => {
            const item = event.target.closest("[role='option']");
            if (item) show(Number(item.dataset.index), false);
        });
        win.addEventListener("resize", place, {signal});
        if (win.visualViewport) ["resize", "scroll"].forEach((name) => win.visualViewport.addEventListener(name, place, {signal}));
        doc.addEventListener("scroll", (event) => {
            if (event.target !== panel) place();
        }, {signal, capture: true, passive: true});
        doc.addEventListener("pointerdown", (event) => {
            if (!panel.contains(event.target) && !button.contains(event.target)) close();
        }, {signal, capture: true});
        place();
        show(select.selectedIndex);
    }

    function close() {
        if (!panel) return;
        stop.abort();
        panel.remove();
        panel = null;
        active = -1;
        button.setAttribute("aria-expanded", "false");
        button.removeAttribute("aria-activedescendant");
    }

    const step = (from, by) => {
        let index = from + by;
        while (index >= 0 && index < select.options.length && !enabled(index)) index += by;
        return enabled(index) ? index : from;
    };
    const edge = (isLast) => step(isLast ? select.options.length : -1, isLast ? -1 : 1);

    // Safari doesn't give the focus to a button which is pressed, and takes it away from the one which has it: the keys need it here
    button.addEventListener("mousedown", (event) => {
        event.preventDefault();
        button.focus({preventScroll: true});
    });
    button.addEventListener("click", () => panel ? close() : open());
    button.addEventListener("blur", close);
    button.addEventListener("keydown", (event) => {
        const {key} = event;
        const isLetter = key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey
            && (key !== " " || (typed !== "" && Date.now() - typedAt < 700));
        if (!panel) {
            if (["ArrowDown", "ArrowUp", "Enter", " "].includes(key) && !isLetter) {
                event.preventDefault();
                open();
                return;
            }
        } else {
            const page = Math.max(1, Math.floor(panel.clientHeight / 36) - 1);
            const move = {
                ArrowDown: () => step(active, 1), ArrowUp: () => step(active, -1), Home: () => edge(false), End: () => edge(true),
                PageDown: () => step(Math.min(active + page, select.options.length) - 1, 1), PageUp: () => step(Math.max(active - page, -1) + 1, -1)
            }[key];
            if (move) {
                event.preventDefault();
                show(move());
                return;
            }
            if (key === "Escape") {
                event.preventDefault();
                event.stopPropagation();
                close();
                return;
            }
            if (key === "Enter" || (key === " " && !isLetter)) {
                event.preventDefault();
                choose(active);
                return;
            }
            if (key === "Tab") {
                choose(active);
                return;
            }
        }
        if (!isLetter) return;
        // A letter opens the list on that choice and does not take it: the language, for one, would change at once
        event.preventDefault();
        open();
        typed = (Date.now() - typedAt < 700 ? typed : "") + key.toLocaleLowerCase();
        typedAt = Date.now();
        const from = Math.max(active, 0), count = select.options.length;
        for (let turn = typed.length === 1 && active >= 0 ? 1 : 0; turn <= count; turn++) {
            const index = (from + turn) % count;
            if (enabled(index) && select.options[index].textContent.trim().toLocaleLowerCase().startsWith(typed)) {
                show(index);
                break;
            }
        }
    });
    // A form with an empty required field: the message belongs to the button which the person sees
    select.addEventListener("invalid", (event) => {
        event.preventDefault();
        button.setAttribute("aria-invalid", "true");
        button.focus();
    });
    select.addEventListener("change", () => {
        button.removeAttribute("aria-invalid");
        refresh();
    });
    select.addEventListener("refresh", refresh);
    if (select.labels) Array.from(select.labels).forEach((item) => item.addEventListener("click", (event) => {
        if (button.contains(event.target)) return;
        event.preventDefault();
        button.focus();
    }));
    if (select.form) select.form.addEventListener("reset", () => win.setTimeout(refresh));
    // Going back to a page, the browser fills in the forms again without telling
    win.addEventListener("pageshow", refresh);
    refresh();
}

document.querySelectorAll("select").forEach(notefoxSelect);
