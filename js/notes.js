/**
 * Page of the notes (my/account/notes/): list, websites, folders and editor.
 *
 * The snapshot of the account stays in memory. Every change is made on a copy
 * of it, sent with the revision it comes from: when a device has saved in the
 * meantime (409) the change is made again on the new snapshot, so nothing is
 * overwritten.
 *
 * Needs js/account.js, js/note-editor.js, js/notes-sync.js and js/note-search.js.
 */
(function () {
    "use strict";

    if (requireSession() === null) return;

    var Editor = window.NotefoxEditor;
    var Sync = window.NotefoxSync;
    var Search = window.NotefoxSearch;

    var ACTIVE = "websites";
    var ARCHIVE = "websites-archive";
    var GLOBAL = "**global";
    var SAVE_PAUSE = 3000; // after the last change
    var SAVE_EVERY = 30000; // while writing: each save is a version in the history
    var CHECK_EVERY = 10000;
    var CARDS = 60; // drawn at once
    var SORT_KEY = "notefox-notes-sort";

    // the value saved in "tag-colour" is the CSS name
    var COLORS = ["red", "orange", "yellow", "green", "blue", "purple", "pink", "brown", "gray", "black", "white", "aquamarine", "turquoise",
        "coral", "cyan", "darkgreen", "violet", "lime", "fuchsia", "indigo", "lavender", "teal", "navy", "olive", "plum", "salmon", "snow"];
    var KINDS = {
        global: {icon: "all-notes", label: "account.notes_global", about: "note.to_global"},
        domain: {icon: "website", label: "account.notes_domain", about: "note.to_domain"},
        page: {icon: "page", label: "account.notes_page", about: "note.to_page"},
        subdomain: {icon: "page", label: "account.notes_subdomain", about: "note.to_domain"}
    };
    // the fields written here, with the value they have when they are missing
    var FIELDS = {"title": "", "notes": "", "tag-colour": "none", "tag-folder": "", "tags-text": []};

    var snapshot = null;
    var revision = null; // null: nothing read yet
    var items = {}; // notes of the two stores, as the page shows them
    var view = {name: "notes", value: ""};
    var filters = {type: "all", colors: [], tags: [], folder: null};
    var terms = []; // what is searched, each one with its rule: see js/note-search.js
    var sorts = {notes: "newest", places: "name_az"};
    var open = null; // the note in the editor
    var draft = null; // a new note, not saved yet
    var waiting = new Set(); // notes with something to save
    var shown = CARDS;
    var listScroll = 0;
    var texts = new Map(); // HTML of a note -> its text

    function byId(id) {
        return document.getElementById(id);
    }

    var main = byId("main");
    var list = byId("list");
    var search = byId("search");
    var editor = new Editor.NoteEditor(byId("note-text"), {
        onChange: function (html) {
            setField("notes", html);
        },
        onLinkRequest: function () {
            openLinkMenu(formatButton("link"));
        },
        onOpenLink: function (address) {
            window.open(address, "_blank", "noopener");
        }
    });

    function copyOf(value) {
        return JSON.parse(JSON.stringify(value));
    }

    function isPhone() {
        return window.matchMedia("(max-width: 760px)").matches;
    }

    /* ── Notes ── */

    /** The same value of a field, also when it is missing on one side. */
    function isSame(a, b, name) {
        function known(value) {
            return JSON.stringify(value === undefined || value === null || value === "" ? FIELDS[name] : value);
        }

        return known(a) === known(b);
    }

    function textOf(html) {
        if (!html) return "";
        if (!texts.has(html)) {
            if (texts.size > 5000) texts.clear();
            texts.set(html, Editor.noteHtmlToText(html));
        }
        return texts.get(html);
    }

    function readStore(store) {
        var found = [];
        var entries = snapshot && snapshot[store] || {};
        Object.keys(entries).forEach(function (url) {
            if (!entries[url] || typeof entries[url] !== "object") return;
            var notes = Sync.migratedNotes(entries[url]);
            var ids = Sync.getNoteIds(url, notes);
            notes.forEach(function (note, index) {
                if (note) found.push(readNote(note, ids[index], store, url, Editor.getNoteKind(url, entries[url])));
            });
        });
        return found.filter(function (item) {
            return item.html || item.title || item.shots.length > 0;
        });
    }

    function readNote(note, id, store, url, kind) {
        return {
            id: id, store: store, url: url, kind: kind, note: note,
            site: url === GLOBAL ? GLOBAL : Editor.getSiteName(url),
            html: note["notes"] || "",
            title: String(note["title"] || ""),
            color: COLORS.indexOf(note["tag-colour"]) === -1 ? null : note["tag-colour"],
            folder: String(note["tag-folder"] || ""),
            tags: (Array.isArray(note["tags-text"]) ? note["tags-text"] : []).filter(function (tag) {
                return typeof tag === "string" && tag.trim() !== "";
            }),
            updated: note["last-update"] || "",
            shots: Sync.getNoteAttachments(note),
            page: typeof note["content"] === "string" ? note["content"] : "" // the text of the page, when it was saved with the note
        };
    }

    function readItems() {
        items = {};
        items[ACTIVE] = readStore(ACTIVE);
        items[ARCHIVE] = readStore(ARCHIVE);
    }

    function findItem(id) {
        return items[ACTIVE].concat(items[ARCHIVE]).find(function (item) {
            return item.id === id;
        }) || null;
    }

    /** The open note as it is written now, saved or not. */
    function present(note) {
        return readNote(Object.assign({}, note.base, note.edits), note.id, note.store, note.url, note.kind);
    }

    function siteLabel(site) {
        return site === GLOBAL ? appText("account.notes_global_notes") : site;
    }

    function addressOf(item) {
        return item.url === GLOBAL ? "" : Editor.getDisplayAddress(item.url.replace(/\/\*$/, ""));
    }

    function colorName(color) {
        return appText("color." + color);
    }

    function swatch(color) {
        return newElement("span", {"class": "swatch", "style": color ? "background:" + color : null});
    }

    function countBy(notes, name) {
        var counts = new Map();
        notes.forEach(function (item) {
            [].concat(item[name] || []).forEach(function (value) {
                counts.set(value, (counts.get(value) || 0) + 1);
            });
        });
        return counts;
    }

    function byName(a, b) {
        return a.localeCompare(b, pageLanguage(), {sensitivity: "base", numeric: true});
    }

    /** Folders or tags: the ones of the account and the ones written in the notes. */
    function labels(kind) {
        var names = new Set(Sync.getRegistryLabels(snapshot)[kind === "folder" ? "folders" : "tags"]);
        items[ACTIVE].concat(items[ARCHIVE]).forEach(function (item) {
            [].concat(item[kind] || []).forEach(function (name) {
                names.add(name);
            });
        });
        return Array.from(names).sort(byName);
    }

    /* ── Talking with the server ── */

    var queue = Promise.resolve();

    /** One request at a time: each one starts from the result of the one before. */
    function enqueue(action) {
        var job = queue.then(action);
        queue = job.catch(function () {
        });
        return job;
    }

    function accept(newSnapshot, newRevision) {
        snapshot = newSnapshot;
        revision = Number(newRevision) || 0;
        readItems();
        refreshOpen();
        showSync("my.synced");
        saveSummary();
    }

    function saveSummary() {
        var folders = countBy(items[ACTIVE], "folder");
        saveNotesSummary({
            notes: items[ACTIVE].length,
            sites: countBy(items[ACTIVE], "site").size,
            folders: labels("folder").map(function (name) {
                return {name: name, count: folders.get(name) || 0};
            }),
            at: Date.now()
        });
        markNavigation();
    }

    function showSync(key, isWrong) {
        byId("app-sync-state").textContent = appText(key);
        [byId("app-sync"), byId("notes-sync")].forEach(function (button) {
            button.classList.remove("hidden2");
            button.classList.toggle("is-busy", key === "my.syncing");
            button.classList.toggle("is-wrong", !!isWrong);
        });
    }

    function parseSnapshot(data) {
        var value = typeof data === "string" ? JSON.parse(data) : data;
        return value && typeof value === "object" && !Array.isArray(value) ? value : null;
    }

    /**
     * Takes the snapshot of an answer. No data with a revision means that the server could not
     * read it, not that there are no notes: nothing changes here, so nothing is sent over them.
     */
    function acceptAnswer(answer) {
        var current = parseSnapshot(answer["data"]);
        if (current === null && Number(answer["revision"]) !== 0) {
            throw Object.assign(new Error("The notes on the server cannot be read"), {code: 430});
        }
        accept(current, answer["revision"]);
    }

    function readAll() {
        return enqueue(function () {
            return notefoxAuthenticatedApi("/data/get", {"service": NOTEFOX_DEFAULT_SERVICE}).then(acceptAnswer, function (error) {
                if (error.code !== 201) throw error;
                accept(null, 0); // nothing saved yet with this account
            });
        });
    }

    function send(action, attempt) {
        // without a revision the server would accept anything, also over notes never read here
        if (revision === null) return Promise.reject(new Error("The notes have not been read yet"));
        var next = snapshot ? copyOf(snapshot) : {};
        if (!next[ACTIVE]) next[ACTIVE] = {};
        action(next);
        next["last-update"] = Sync.nowDateString();
        return notefoxAuthenticatedApi("/data/insert", {
            "service": NOTEFOX_DEFAULT_SERVICE,
            "updated-locally": next["last-update"],
            "data": JSON.stringify(next),
            "base-revision": revision
        }).then(function (answer) {
            accept(next, answer["revision"]);
        }, function (error) {
            if (error.code !== 409 || !error.data || attempt >= 3) throw error;
            acceptAnswer(error.data);
            return send(action, attempt + 1);
        });
    }

    /** Changes the snapshot with action(snapshot), which may be called again on a newer one. */
    function change(action) {
        return enqueue(function () {
            showSync("my.syncing");
            return send(action, 1).catch(function (error) {
                showSync("note.not_saved", true);
                throw error;
            });
        }).then(render);
    }

    function changeAndTell(action) {
        hideFormMessage("notes-message");
        return change(action).catch(function (error) {
            showFormMessage("notes-message", appText("account.notes_save_error"), true, notefoxErrorMessage(error));
            throw error;
        });
    }

    var checking = false;

    /** Reads the notes again only when their revision has changed. */
    function check() {
        if (checking || revision === null) return Promise.resolve();
        checking = true;
        return notefoxAuthenticatedApi("/data/get/last-update", {"service": NOTEFOX_DEFAULT_SERVICE}).then(function (answer) {
            return Number(answer["revision"]);
        }, function (error) {
            if (error.code !== 201) throw error;
            return 0;
        }).then(function (latest) {
            return latest === revision ? saveSummary() : readAll().then(render);
        }).then(function () {
            if (waiting.size === 0) showSync("my.synced");
        }, function (error) {
            showSync(error.code === 430 ? "err.key" : "err.connection", true);
        }).then(function () {
            checking = false;
        });
    }

    function syncNow() {
        showSync("my.syncing");
        return saveAll().then(check);
    }

    /* ── Saving the note being written ── */

    function hasEdits(note) {
        return Object.keys(note.edits).length > 0;
    }

    /** Neither title nor text nor images: as in the extension, such a note does not exist. */
    function isEmptied(note) {
        var item = present(note);
        return item.title.trim() === "" && item.shots.length === 0 && textOf(item.html) === "" && !/<img/i.test(item.html);
    }

    function setField(name, value, isDone) {
        if (!open) return;
        if (isSame(open.base[name], value, name)) delete open.edits[name];
        else open.edits[name] = value;
        planSave(open, isDone);
        showState();
        refreshCard();
    }

    /**
     * Saves after a pause, and not too often while someone is writing.
     * isDone: a choice which is already complete, as a colour.
     */
    function planSave(note, isDone) {
        if (!hasEdits(note)) {
            clearTimeout(note.timer);
            note.timer = null;
            note.changedAt = null;
            waiting.delete(note);
            return;
        }
        var now = Date.now();
        waiting.add(note);
        if (!note.changedAt) note.changedAt = now;
        if (note.timer && now - note.changedAt > SAVE_EVERY) return;
        clearTimeout(note.timer);
        note.timer = setTimeout(function () {
            saveNote(note);
        }, isDone ? SAVE_PAUSE : Math.max(SAVE_PAUSE, (note.savedAt || 0) + SAVE_EVERY - now));
    }

    function saveNote(note) {
        clearTimeout(note.timer);
        note.timer = null;
        if (note.sending) {
            return note.sending.then(function () {
                return note.failed ? undefined : saveNote(note);
            });
        }
        // an emptied note is deleted only when it is left
        if (!hasEdits(note) || isEmptied(note)) return Promise.resolve();

        var edits = Object.assign({}, note.edits);
        var place = null;
        note.failed = false;
        note.sending = change(function (next) {
            place = writeNote(next, note, edits);
        }).then(function () {
            note.sending = null;
            note.savedAt = Date.now();
            note.changedAt = null;
            if (draft === note) draft = null;
            var wasOpen = open === note;
            var oldId = note.id;
            Object.assign(note, place, {draft: false, base: copyOf(Sync.getNote(snapshot, place.store, place.url, place.id) || note.base)});
            Object.keys(edits).forEach(function (name) {
                if (isSame(note.edits[name], edits[name], name)) delete note.edits[name];
            });
            planSave(note);
            if (wasOpen && oldId !== note.id && location.hash === noteHash(oldId)) {
                history.replaceState(null, "", noteHash(note.id));
            }
            if (place.isCopy) {
                showFormMessage(wasOpen ? "note-message" : "notes-message", appText("note.copied_apart"), true);
            } else if (wasOpen) {
                hideFormMessage("note-message");
            }
            render();
        }, function (error) {
            note.sending = null;
            note.failed = true;
            note.timer = setTimeout(function () {
                saveNote(note);
            }, SAVE_EVERY);
            showFormMessage(open === note ? "note-message" : "notes-message", appText("account.notes_save_error"), true, notefoxErrorMessage(error));
            showState();
        });
        showState();
        return note.sending;
    }

    function saveAll() {
        editor.flush();
        return Promise.all(Array.from(waiting).map(saveNote));
    }

    /** The note may have been moved, archived or given another address by a device. */
    function findPlace(data, note) {
        if (Sync.findNote(data, note.store, note.url, note.id) >= 0) return {store: note.store, url: note.url, id: note.id};
        var place = null;
        [ACTIVE, ARCHIVE].forEach(function (store) {
            Object.keys(data && data[store] || {}).forEach(function (url) {
                if (!place && Sync.findNote(data, store, url, note.id) >= 0) place = {store: store, url: url, id: note.id};
            });
        });
        return place;
    }

    /** Writes the changes in the snapshot and returns where the note is. */
    function writeNote(next, note, edits) {
        Sync.addLabels(next, edits["tag-folder"], edits["tags-text"]);
        var place = note.draft ? null : findPlace(next, note);
        var theirs = place && Sync.getNote(next, place.store, place.url, place.id);
        // the text changed on both sides: neither is lost
        var isConflict = theirs && "notes" in edits && !isSame(theirs["notes"], note.base["notes"], "notes") && !isSame(theirs["notes"], edits["notes"], "notes");
        if (theirs && !isConflict) {
            var index = Sync.findNote(next, place.store, place.url, place.id);
            Sync.editNote(next, place.store, place.url, place.id, edits);
            // a note in the old format has an id made from its text
            place.id = Sync.getNoteIdAt(place.url, next[place.store][place.url], index) || place.id;
            return place;
        }
        var mine = Object.assign({}, note.base, edits, {"note-id": note.draft ? note.id : Editor.createId(), "last-update": Sync.noteDateString(next[note.store] && next[note.store][note.url])});
        if (!note.draft) {
            delete mine["attachments"]; // they belong to the first note
            delete mine["move-count"];
        }
        Sync.addNote(next, note.store, note.url, mine, note.type);
        return {store: note.store, url: note.url, id: mine["note-id"], isCopy: !note.draft};
    }

    /** After a synchronisation: the open note follows its changes, unless it is being written. */
    function refreshOpen() {
        // the editor gives its text only after a pause: who writes without stopping would lose it
        if (open) editor.flush();
        if (!open || open.draft || open.sending || hasEdits(open)) return;
        var place = findPlace(snapshot, open);
        if (!place) {
            open = null;
            showFormMessage("notes-message", appText("note.gone"), true);
            leaveHash();
            return;
        }
        var fresh = copyOf(Sync.getNote(snapshot, place.store, place.url, place.id));
        var isMoved = place.store !== open.store || place.url !== open.url;
        if (!isMoved && JSON.stringify(fresh) === JSON.stringify(open.base)) return;
        Object.assign(open, place, {base: fresh, kind: Editor.getNoteKind(place.url, snapshot[place.store][place.url])});
        fillNote(false);
    }

    /* ── Address of the page ── */

    function noteHash(id) {
        return "#note/" + encodeURIComponent(id);
    }

    function viewHash() {
        return view.name === "notes" ? "" : "#" + view.name + (view.value ? "/" + encodeURIComponent(view.value) : "");
    }

    function pageAddress(hash) {
        return location.pathname + location.search + hash;
    }

    function goTo(hash) {
        if (location.hash === hash) return;
        history.pushState(null, "", pageAddress(hash));
        readHash();
    }

    function leaveHash() {
        history.replaceState(null, "", pageAddress(viewHash()));
    }

    function readHash() {
        closeMenu();
        var parts = location.hash.slice(1).split("/");
        var name = parts.shift();
        var value = "";
        try {
            value = decodeURIComponent(parts.join("/"));
        } catch (e) {
        }
        if (name === "new") {
            leaveHash();
            render();
            askNewNote();
            return;
        }
        if (name === "note") {
            openNote(value);
        } else {
            leaveNote();
            var old = viewHash();
            view = ["archive", "folder", "folders", "sites", "site"].indexOf(name) === -1 ? {name: "notes", value: ""} : {name: name, value: value};
            if (viewHash() !== old) {
                shown = CARDS;
                if (!(view.name === "site" && old === "#sites" || old.indexOf("#site/") === 0 && view.name === "sites")) {
                    search.value = "";
                    terms = [];
                }
                if (!isPhone()) list.scrollTop = view.name === "site" || old.indexOf("#site/") === 0 ? list.scrollTop : 0;
            }
        }
        render();
    }

    function openNote(id) {
        if (open && open.id === id) return;
        leaveNote();
        var note = draft && draft.id === id ? draft : Array.from(waiting).find(function (other) {
            return other.id === id;
        });
        if (!note) {
            var item = findItem(id);
            if (!item) {
                leaveHash();
                return;
            }
            note = {id: id, store: item.store, url: item.url, kind: item.kind, base: copyOf(item.note), edits: {}, draft: false};
        }
        listScroll = window.scrollY;
        open = note;
        hideFormMessage("notes-message");
        hideFormMessage("note-message");
        fillNote(true);
        byId("note").querySelector(".note-body").scrollTop = 0;
    }

    function leaveNote() {
        if (!open) return;
        editor.flush();
        var note = open;
        open = null;
        if (isEmptied(note)) {
            clearTimeout(note.timer);
            waiting.delete(note);
            if (draft === note) draft = null;
            if (!note.draft && hasEdits(note)) deleteNote(note);
        } else if (hasEdits(note) || note.draft) {
            saveNote(note);
        }
    }

    /* ── List ── */

    function isNotesView() {
        return view.name === "notes" || view.name === "archive" || view.name === "folder";
    }

    /** Everything which is searched: the terms, and the text which is being written. */
    function searched() {
        var written = Search.readTerm(search.value);
        return !isNotesView() ? [] : written ? terms.concat(written) : terms;
    }

    /** Where the words are looked for: the pages can be long, so only when somebody searches. */
    function textsOf(item) {
        if (item.texts === undefined) {
            item.texts = {
                note: Search.fold([item.title, textOf(item.html), item.url, item.folder, item.tags.join(" "), formatDate(item.updated)].join("\n")),
                page: Search.fold(item.page)
            };
        }
        return item.texts;
    }

    function hasFilters(item) {
        var kind = item.kind === "subdomain" ? "page" : item.kind;
        return (filters.type === "all" || filters.type === kind)
            && (filters.colors.length === 0 || filters.colors.indexOf(item.color) !== -1)
            && (filters.folder === null || filters.folder === item.folder)
            && filters.tags.every(function (tag) {
                return item.tags.some(function (other) {
                    return other.toLowerCase() === tag.toLowerCase();
                });
            });
    }

    function sorter(mode) {
        return {
            newest: function (a, b) {
                return b.updated.localeCompare(a.updated);
            },
            oldest: function (a, b) {
                return a.updated.localeCompare(b.updated);
            },
            name_az: function (a, b) {
                return byName(a.title, b.title);
            },
            name_za: function (a, b) {
                return byName(b.title, a.title);
            },
            url: function (a, b) {
                return byName(addressOf(a), addressOf(b));
            }
        }[mode];
    }

    function viewItems() {
        return items[view.name === "archive" ? ARCHIVE : ACTIVE].filter(function (item) {
            return view.name !== "folder" || item.folder === view.value;
        });
    }

    function chosenItems() {
        var wanted = searched();
        return viewItems().filter(function (item) {
            return hasFilters(item) && (wanted.length === 0 || Search.matches(textsOf(item), wanted));
        }).sort(sorter(sorts.notes));
    }

    /** The websites, or the folders, with how many notes they have. */
    function places() {
        var wanted = Search.wordsOf(search.value);
        var groups = new Map();
        if (view.name === "folders") {
            labels("folder").forEach(function (name) {
                groups.set(name, {value: name, title: name, count: 0, updated: ""});
            });
        }
        items[ACTIVE].forEach(function (item) {
            var value = view.name === "folders" ? item.folder : item.site;
            if (!value) return;
            var group = groups.get(value) || {value: value, title: siteLabel(value), count: 0, updated: ""};
            group.count++;
            if (item.updated > group.updated) group.updated = item.updated;
            groups.set(value, group);
        });
        return Array.from(groups.values()).filter(function (group) {
            return wanted.every(function (word) {
                return Search.fold(group.title).indexOf(word) !== -1;
            });
        }).sort(function (a, b) {
            return (b.value === GLOBAL) - (a.value === GLOBAL) || sorter(sorts.places)(a, b);
        });
    }

    function noteCard(item) {
        var kind = KINDS[item.kind];
        var text = textOf(item.html).slice(0, 220);
        var address = addressOf(item);
        var wanted = searched();
        var words = Search.wordsToMark(wanted, "page");
        var phrase = wanted.length > 0 ? Search.findPhrase(textsOf(item), item.page, wanted) : null;
        return newElement("a", {
            "class": "note-item" + (item.title ? "" : " note-item--untitled"),
            "href": noteHash(item.id),
            "data-id": item.id,
            "aria-current": open && open.id === item.id ? "true" : null
        }, [
            newElement("span", {"class": "note-strip" + (item.color ? "" : " note-strip--none"), "style": item.color ? "background:" + item.color : null}),
            item.title || !text ? newElement("strong", {}, item.title ? marked(item.title, words) : appText("note.untitled")) : null,
            text ? newElement("span", {"class": "note-item-text"}, marked(text, words)) : null,
            phrase === null ? null : newElement("span", {"class": "note-item-page"}, fill("search.saved_page", {text: marked(phrase, Search.wordsToMark(wanted, "note"))})),
            newElement("span", {"class": "note-item-where"}, [
                appIcon(kind.icon, 14),
                newElement("span", {}, [appText(kind.label) + (address ? " · " : ""), address ? newElement("bdi", {"dir": "ltr"}, marked(address, words)) : null])
            ]),
            newElement("span", {"class": "note-item-foot"}, [
                newElement("span", {"class": "note-item-tags"}, item.tags.slice(0, 4).map(function (tag) {
                    return newElement("span", {"class": "tag"}, marked(tag, words));
                })),
                item.shots.length > 0 ? appIcon("camera", 14) : null,
                newElement("time", {}, formatDate(item.updated, true))
            ])
        ]);
    }

    /** A text with some of its words marked. */
    function marked(text, words) {
        var last = 0;
        return Search.findWords(text, words).reduce(function (parts, range) {
            parts.push(text.slice(last, range[0]), newElement("mark", {}, text.slice(range[0], range[1])));
            last = range[1];
            return parts;
        }, []).concat(text.slice(last));
    }

    /** A text of the page with something drawn in place of its {names}: the sentence is never cut in pieces to translate. */
    function fill(key, parts) {
        return appText(key).split(/(\{[a-z]+\})/).reduce(function (content, part) {
            var name = part.slice(1, -1);
            return content.concat(part.charAt(0) === "{" && parts[name] !== undefined ? parts[name] : part);
        }, []);
    }

    function placeCard(place) {
        var isFolder = view.name === "folders";
        var icon = isFolder ? "folder" : place.value === GLOBAL ? "all-notes" : "website";
        return newElement("a", {
            "class": "place-item",
            "href": (isFolder ? "#folder/" : "#site/") + encodeURIComponent(place.value),
            "aria-current": view.name === "site" && view.value === place.value ? "true" : null
        }, [appIcon(icon, 20), newElement("strong", {}, place.title), newElement("small", {}, String(place.count))]);
    }

    function render() {
        if (revision === null) return;
        var isNotes = isNotesView();
        var isEmpty = items[ACTIVE].length === 0 && items[ARCHIVE].length === 0;
        var isSites = view.name === "sites" || view.name === "site";
        main.dataset.view = isNotes ? "notes" : "places";
        main.dataset.pane = open ? "note" : view.name === "site" ? "site" : isEmpty && !isFiltered() ? "welcome" : "";
        if (byId("news")) byId("news").classList.toggle("hidden2", view.name !== "notes");
        document.body.classList.toggle("has-pane", main.dataset.pane === "note" || main.dataset.pane === "site");

        byId("list-title").textContent = view.name === "folder" ? view.value
            : appText({archive: "account.notes_view_archive", folders: "my.folders"}[view.name] || (isSites ? "my.sites" : "my.all_notes"));
        byId("list-back").classList.toggle("hidden2", view.name !== "folder" && view.name !== "archive");
        byId("list-back").href = view.name === "folder" ? "#folders" : pageAddress("");
        byId("list-back").setAttribute("aria-label", appText(view.name === "folder" ? "my.folders" : "my.all_notes"));
        search.setAttribute("aria-label", appText(isSites ? "note.search_sites" : "note.search"));
        renderSearch();

        showSorts(isNotes);
        renderList(isNotes);
        renderFilterButton();
        renderPane();
        markNavigation();
    }

    function isFiltered() {
        return search.value.trim() !== "" || terms.length > 0 || filters.type !== "all" || filterCount() > 0;
    }

    function renderList(isNotes) {
        var found = isNotes ? chosenItems() : places();
        var cards = found.slice(0, shown).map(isNotes ? noteCard : placeCard);
        var scroll = list.scrollTop;
        var focused = list.contains(document.activeElement) ? document.activeElement.getAttribute("href") : null;
        list.removeAttribute("aria-busy");
        if (found.length === 0) {
            var key = isNotes && viewItems().length > 0 || search.value.trim() !== "" || terms.length > 0 ? "account.notes_no_results"
                : view.name === "archive" ? "note.empty_archive" : view.name === "folders" ? "note.empty_folders" : "account.notes_empty";
            cards = [newElement("p", {"class": "notes-none"}, appText(key))];
        }
        if (found.length > shown) {
            cards.push(newElement("button", {
                "type": "button", "class": "btn btn--white btn--small notes-more", "click": function () {
                    shown += CARDS;
                    renderList(isNotes);
                }
            }, appText("account.notes_show_more")));
        }
        list.replaceChildren.apply(list, cards);
        list.scrollTop = scroll;
        if (focused) {
            var again = Array.from(list.querySelectorAll("a")).find(function (link) {
                return link.getAttribute("href") === focused;
            });
            if (again) again.focus({preventScroll: true});
        }

        var isSearch = searched().length > 0;
        byId("list-count").replaceChildren.apply(byId("list-count"), isSearch ? summary(found.length)
            : [newElement("strong", {}, appText(isNotes ? "note.count" : view.name === "folders" ? "note.count_folders" : "note.count_sites", {count: formatNumber(found.length)}))]);
        byId("list-count").closest(".notes-line").classList.toggle("is-search", isSearch);
        var archive = byId("archive-link");
        archive.classList.toggle("hidden2", view.name !== "notes" || items[ARCHIVE].length === 0);
        archive.textContent = appText("account.notes_view_archive") + " (" + formatNumber(items[ARCHIVE].length) + ")";
        return found.length;
    }

    function formatNumber(value) {
        return new Intl.NumberFormat(pageLanguage()).format(value);
    }

    /** While the note is written only its card changes. */
    function refreshCard() {
        var card = open && Array.from(list.querySelectorAll("[data-id]")).find(function (element) {
            return element.dataset.id === open.id;
        });
        if (card) card.replaceWith(noteCard(present(open)));
    }

    function showSorts(isNotes) {
        var select = byId("sort");
        var url = select.querySelector('[value="url"]');
        if (!isNotes && url) url.remove();
        if (isNotes && !url) select.append(newElement("option", {"value": "url"}, appText("account.notes_sort_url")));
        select.value = isNotes ? sorts.notes : sorts.places;
        select.dispatchEvent(new Event("refresh"));
    }

    var openFolder = "";

    function markNavigation() {
        // the current folder is seen in the side column, which stays as the user left it afterwards
        var folder = view.name === "folder" ? view.value : "";
        if (folder && folder !== openFolder) showFolders(true);
        openFolder = folder;
        var current = {sites: "sites", site: "sites", folders: "folders", folder: "folders"}[view.name] || "notes";
        document.querySelectorAll("[data-nav]").forEach(function (link) {
            var isFolderOpen = view.name === "folder" && link.closest(".app-side");
            if (link.dataset.nav === current && !isFolderOpen) link.setAttribute("aria-current", "page");
            else link.removeAttribute("aria-current");
        });
        document.querySelectorAll("#app-folders a").forEach(function (link) {
            if (view.name === "folder" && link.hash === viewHash()) link.setAttribute("aria-current", "page");
            else link.removeAttribute("aria-current");
        });
    }

    /* ── Right side ── */

    function renderPane() {
        var pane = main.dataset.pane;
        byId("note").classList.toggle("hidden2", pane !== "note");
        byId("site").classList.toggle("hidden2", pane !== "site");
        byId("welcome").classList.toggle("hidden2", pane !== "welcome");
        byId("pick").classList.toggle("hidden2", pane !== "");
        byId("pick-text").textContent = view.name === "folders" ? "" : appText(view.name === "sites" ? "note.pick_site" : "note.pick");
        if (pane === "site") renderSite();
        if (pane === "note") {
            showNoteFacts();
            fitTitle();
        }
    }

    function renderSite() {
        var site = view.value;
        var isGlobal = site === GLOBAL;
        var notes = items[ACTIVE].filter(function (item) {
            return item.site === site;
        }).sort(sorter("newest"));
        if (notes.length === 0) {
            view = {name: "sites", value: ""};
            leaveHash();
            render();
            return;
        }
        var origin = isGlobal ? "" : Editor.getDomainKey(notes[0].url);

        function section(kind, cards, button, address) {
            return newElement("section", {"class": "site-part"}, [
                newElement("div", {"class": "site-part-head"}, [
                    appIcon(KINDS[kind].icon, 20),
                    newElement("h3", {}, appText(kind === "page" ? "note.pages" : KINDS[kind].label)),
                    newElement("span", {}, appText(KINDS[kind].about)),
                    newElement("button", {
                        "type": "button", "class": "btn btn--secondary btn--small", "click": function () {
                            askNewNote(kind, address);
                        }
                    }, [appIcon("plus", 16), button])
                ]),
                newElement("div", {}, cards)
            ]);
        }

        function cards(found) {
            return newElement("div", {"class": "site-notes"}, found.map(noteCard));
        }

        var parts;
        if (isGlobal) {
            parts = [section("global", [cards(notes)], appText("my.new_note"), "")];
        } else {
            var paths = new Map();
            notes.filter(function (item) {
                return item.kind !== "domain";
            }).forEach(function (item) {
                paths.set(item.url, (paths.get(item.url) || []).concat([item]));
            });
            var domains = notes.filter(function (item) {
                return item.kind === "domain";
            });
            parts = [
                section("domain", domains.length > 0 ? [cards(domains)] : [], appText("note.on_domain"), origin),
                section("page", Array.from(paths.keys()).sort(byName).map(function (url) {
                    var address = url.replace(/\/\*$/, "/");
                    return newElement("div", {"class": "site-page"}, [
                        newElement("a", {"class": "site-path", "href": safeAddress(address), "target": "_blank", "rel": "noopener"}, [
                            appIcon("page", 14), newElement("bdi", {"dir": "ltr"}, readable(address.slice(Editor.getDomainKey(address).length)) || "/")
                        ]),
                        cards(paths.get(url))
                    ]);
                }), appText("note.on_page"), origin + "/")
            ];
        }
        byId("site").replaceChildren.apply(byId("site"), [
            newElement("div", {"class": "site-head"}, [
                newElement("a", {"class": "app-back", "href": "#sites"}, [appIcon("left", 20), newElement("span", {}, appText("my.sites"))]),
                newElement("div", {}, [
                    newElement("h2", {}, siteLabel(site)),
                    newElement("p", {}, appText("note.count", {count: formatNumber(notes.length)}) + " · " + formatDate(notes[0].updated, true))
                ]),
                isGlobal || !safeAddress(origin) ? null : newElement("a", {"class": "btn btn--secondary", "href": safeAddress(origin), "target": "_blank", "rel": "noopener"}, [
                    appIcon("external-link", 18), appText("note.open_site")
                ])
            ])
        ].concat(parts));
    }

    /** Only an address of the web becomes a link. */
    function safeAddress(url) {
        return Editor.isWebAddress(url) ? url : null;
    }

    function readable(address) {
        try {
            return decodeURI(address);
        } catch (e) {
            return address;
        }
    }

    /* ── Editor ── */

    var titleField = byId("note-title");

    function fillNote(isNew) {
        var item = present(open);
        if (titleField.value !== item.title) titleField.value = item.title;
        if (isNew) editor.setHtml(item.html); else editor.updateHtml(item.html);
        renderShots(item);
        showNoteFacts();
        fitTitle();
    }

    function fitTitle() {
        titleField.style.height = "auto";
        titleField.style.height = titleField.scrollHeight + "px";
    }

    function showNoteFacts() {
        if (!open) return;
        var item = present(open);
        var kind = KINDS[item.kind];
        var address = addressOf(item);
        var link = safeAddress(item.url.replace(/\/\*$/, "/"));
        byId("note-where").replaceChildren(
            appIcon(kind.icon, 18),
            newElement("strong", {}, appText(kind.label)),
            address ? newElement(link ? "a" : "span", {"href": link, "target": link ? "_blank" : null, "rel": "noopener", "title": readable(address)}, [
                newElement("bdi", {"dir": "ltr"}, readable(address)), link ? appIcon("external-link", 16) : null
            ]) : ""
        );

        var back = byId("note-back");
        var isSite = view.name === "site";
        back.classList.toggle("note-back--site", isSite);
        back.querySelector("span").textContent = isSite ? siteLabel(view.value) : byId("list-title").textContent;
        back.href = viewHash() || pageAddress("");

        var isArchived = open.store === ARCHIVE;
        var archive = byId("note-archive");
        archive.title = appText(isArchived ? "account.notes_unarchive" : "account.notes_archive");
        archive.setAttribute("aria-label", archive.title);
        archive.setAttribute("aria-pressed", String(isArchived));

        byId("note-chips").replaceChildren.apply(byId("note-chips"), [
            chip([swatch(item.color), item.color ? colorName(item.color) : appText("account.notes_filter_color")], openColorMenu, "color"),
            chip([appIcon("folder", 16), item.folder || appText("account.notes_label_folder")], openFolderMenu, "folder")
        ].concat(item.tags.map(function (tag) {
            return chip([appIcon("tag", 16), tag], openTagMenu, "tag");
        }), [chip([appIcon("plus", 16), appText("note.tag")], openTagMenu, "add")]));
        showState();
    }

    function chip(content, action, name) {
        return newElement("button", {
            "type": "button", "class": "chip" + (name === "add" ? " chip--add" : ""), "aria-haspopup": "dialog", "data-chip": name,
            "click": function (event) {
                action(event.currentTarget);
            }
        }, content);
    }

    function showState() {
        if (!open) return;
        var box = byId("note-state");
        var note = open;
        var isDirty = hasEdits(note) && !isEmptied(note);

        function button(key) {
            return newElement("button", {
                "type": "button", "click": function () {
                    editor.flush();
                    saveNote(note);
                }
            }, appText(key));
        }

        var name = note.sending ? "saving" : note.failed && isDirty ? "failed" : isDirty ? "dirty" : note.draft || hasEdits(note) ? "empty" : "saved";
        if (name !== "saved" && box.dataset.state === name) return;
        box.dataset.state = name;
        box.replaceChildren.apply(box, {
            saving: [appIcon("sync", 16), appText("account.notes_saving")],
            failed: [appIcon("warning", 16), appText("note.not_saved"), button("note.retry")],
            dirty: [appText("note.unsaved"), button("account.notes_save")],
            empty: [],
            saved: [appIcon("check", 16), appText("note.saved", {date: formatDate(note.base["last-update"], true)})]
        }[name].map(function (part) {
            return typeof part === "string" ? newElement("span", {}, part) : part;
        }));
    }

    titleField.addEventListener("input", function () {
        fitTitle();
        setField("title", titleField.value.replace(/\s*\n\s*/g, " "));
    });
    titleField.addEventListener("keydown", function (event) {
        if (event.key === "Enter" && !event.isComposing) {
            event.preventDefault();
            editor.focus();
        }
    });

    /* ── Menus ── */

    var menu = null;

    /**
     * A small window next to the button which opens it.
     * keepsFocus: the caret stays in the text (format bar), unless the button was pressed from the keyboard.
     */
    function openMenu(button, title, content, keepsFocus) {
        var wasOpen = menu && menu.button === button;
        closeMenu();
        if (wasOpen) return null;
        var element = newElement("div", {"class": "popover", "role": "dialog", "aria-label": title}, [newElement("strong", {"class": "popover-title"}, title)].concat(content));
        menu = {button: button, element: element};
        button.setAttribute("aria-expanded", "true");
        document.body.append(element);
        placeMenu();
        if (!keepsFocus) {
            var first = element.querySelector("input, [aria-pressed='true'], button, select");
            if (first) first.focus({preventScroll: true});
        }
        return element;
    }

    function placeMenu() {
        if (!menu) return;
        // the chips are drawn again while their menu is open
        if (!menu.button.isConnected && menu.button.dataset.chip) {
            menu.button = document.querySelector('[data-chip="' + menu.button.dataset.chip + '"]') || menu.button;
        }
        var element = menu.element;
        var box = menu.button.getBoundingClientRect();
        var view = window.visualViewport;
        var width = view ? view.width : window.innerWidth;
        var height = view ? view.height : window.innerHeight;
        var size = element.getBoundingClientRect();
        var isRtl = document.documentElement.dir === "rtl";
        // the filters stay over the list
        var isEnd = menu.button.id === "filter" ? !isRtl : isRtl;
        var left = isEnd ? box.right - size.width : box.left;
        var below = height - box.bottom - 16;
        var isBelow = below >= size.height || below >= box.top;
        element.style.maxHeight = Math.max(160, isBelow ? below : box.top - 16) + "px";
        size = element.getBoundingClientRect();
        element.style.left = Math.max(10, Math.min(left, width - size.width - 10)) + "px";
        element.style.top = Math.max(8, isBelow ? box.bottom + 8 : box.top - size.height - 8) + "px";
    }

    function closeMenu(returnsFocus) {
        if (!menu) return;
        var closed = menu;
        menu = null;
        closed.button.setAttribute("aria-expanded", "false");
        var hadFocus = closed.element.contains(document.activeElement);
        closed.element.remove();
        if (returnsFocus && hadFocus && closed.button.isConnected) closed.button.focus();
    }

    document.addEventListener("pointerdown", function (event) {
        if (menu && !menu.element.contains(event.target) && !menu.button.contains(event.target)) closeMenu();
    });
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && menu) {
            event.preventDefault();
            closeMenu(true);
        }
        if ((event.ctrlKey || event.metaKey) && !event.altKey && !event.shiftKey && event.key.toLowerCase() === "s") {
            event.preventDefault();
            saveAll();
        }
    });
    window.addEventListener("resize", function () {
        placeMenu();
        if (open) fitTitle();
    });
    // the handwriting font can arrive after the note is shown, and make the title longer
    if (document.fonts && document.fonts.addEventListener) document.fonts.addEventListener("loadingdone", function () {
        if (open) fitTitle();
    });

    function option(content, isChosen, action) {
        return newElement("button", {
            "type": "button", "class": "option", "aria-pressed": String(!!isChosen), "click": action
        }, content);
    }

    function openColorMenu(button) {
        function pick(color) {
            return function () {
                setField("tag-colour", color || "none", true);
                closeMenu(true);
                showNoteFacts();
                byId("note-chips").querySelector('[data-chip="color"]').focus();
            };
        }

        var current = present(open).color;
        openMenu(button, appText("account.notes_filter_color"), newElement("div", {"class": "options options--colors"}, [null].concat(COLORS).map(function (color) {
            return option([swatch(color), newElement("span", {}, color ? colorName(color) : appText("note.no_color"))], current === color, pick(color));
        })));
    }

    /** A field to write a new name, under the names which exist. */
    function newLabel(label, action) {
        var field = newElement("input", {"class": "form-input", "type": "text", "maxlength": "100", "placeholder": label, "aria-label": label, "autocomplete": "off"});
        return newElement("form", {
            "class": "new-label", "submit": function (event) {
                event.preventDefault();
                var name = field.value.trim();
                if (name) {
                    field.value = "";
                    action(name);
                }
            }
        }, [field, newElement("button", {"type": "submit", "class": "btn btn--secondary btn--small"}, appText("note.add"))]);
    }

    function openFolderMenu(button) {
        function pick(name) {
            setField("tag-folder", name, true);
            closeMenu();
            showNoteFacts();
            byId("note-chips").querySelector('[data-chip="folder"]').focus();
        }

        var current = present(open).folder;
        openMenu(button, appText("account.notes_label_folder"), [
            newElement("div", {"class": "options"}, [""].concat(labels("folder")).map(function (name) {
                return option([appIcon("folder", 18), newElement("span", {}, name || appText("note.no_folder"))], current === name, function () {
                    pick(name);
                });
            })),
            newLabel(appText("note.new_folder"), pick)
        ]);
    }

    function openTagMenu(button) {
        var choices = newElement("div", {"class": "chips"});

        function draw() {
            var used = present(open).tags;
            var names = Array.from(new Set(used.concat(labels("tags")))).sort(byName);
            choices.replaceChildren.apply(choices, names.map(function (name) {
                var isUsed = used.indexOf(name) !== -1;
                return newElement("button", {
                    "type": "button", "class": "chip", "aria-pressed": String(isUsed), "click": function () {
                        toggle(name, isUsed);
                    }
                }, [appIcon("tag", 16), name]);
            }));
            choices.classList.toggle("hidden2", names.length === 0);
        }

        function toggle(name, isUsed) {
            var tags = present(open).tags.filter(function (tag) {
                return tag !== name;
            });
            setField("tags-text", isUsed ? tags : tags.concat([name]), true);
            showNoteFacts();
            draw();
            placeMenu();
            var again = Array.from(choices.children).find(function (element) {
                return element.textContent === name;
            });
            if (again && document.activeElement === document.body) again.focus();
        }

        draw();
        openMenu(button, appText("note.tags"), [choices, newLabel(appText("note.new_tag"), function (name) {
            // as in the extension, a tag is written in lower case
            toggle(name.toLowerCase(), false);
        })]);
    }

    /* ── Format bar ── */

    var bar = byId("format-bar");

    /** Where a menu opens when it is asked with the keyboard */
    function formatButton(name) {
        // on the phone the link is among the other formats, and both may be taken out in the settings
        return ['[data-format="' + name + '"]', '[data-format="more"]', "button"].map(function (selector) {
            return Array.from(bar.querySelectorAll(selector)).find(function (button) {
                return button.offsetParent;
            });
        }).find(Boolean) || byId("note-title");
    }

    var hiddenFormats = [];

    function isInBar(name) {
        var button = bar.querySelector('[data-format="' + name + '"]');
        if (!button) return false;
        // what is wide is only among the other formats when there is no room
        var wide = button.closest("[data-wide]");
        return !wide || getComputedStyle(wide).display !== "none";
    }

    /** What the menu "More formats" has now */
    function moreFormats() {
        return ["numbers", "link", "heading", "code", "clear"].filter(function (name) {
            return hiddenFormats.indexOf(name) === -1 && !isInBar(name);
        });
    }

    /** Takes out the buttons which are not wanted in the settings, and what is left empty */
    function showFormats() {
        hiddenFormats = readHiddenFormats();
        var groups = {history: ["undo", "redo"], styles: ["bold", "italic", "underline", "strike"]};
        var names = [].concat.apply([], hiddenFormats.map(function (name) {
            return groups[name] || [name];
        }));
        document.querySelectorAll("[data-format]").forEach(function (button) {
            button.classList.toggle("hidden2", names.indexOf(button.dataset.format) !== -1);
        });
        Array.from(bar.children).forEach(function (group) {
            group.classList.toggle("hidden2", !group.querySelector("button:not(.hidden2)"));
        });
        bar.querySelector('[data-format="more"]').parentElement.classList.toggle("hidden2", moreFormats().length === 0);
        bar.classList.toggle("hidden2", !bar.querySelector(":scope > :not(.hidden2)"));
    }

    showFormats();
    window.addEventListener("resize", showFormats);
    window.addEventListener("storage", showFormats);
    window.addEventListener("pageshow", showFormats);

    function keepSelection(element) {
        element.addEventListener("mousedown", function (event) {
            if (event.target.closest("button")) event.preventDefault();
        });
        return element;
    }

    var formats = {
        undo: function () {
            editor.undo();
        },
        redo: function () {
            editor.redo();
        },
        bullets: function () {
            editor.toggleList("bullets");
        },
        numbers: function () {
            editor.toggleList("numbers");
        },
        heading: function () {
            editor.toggleHeading();
        },
        code: function () {
            editor.toggleCode();
        },
        clear: function () {
            editor.clearFormatting();
        },
        link: function (button) {
            openLinkMenu(button);
        },
        color: openInkMenu,
        more: openMoreMenu
    };

    function useFormat(event) {
        var button = event.target.closest("[data-format]");
        if (!button || !open) return;
        var name = button.dataset.format;
        if (formats[name]) formats[name](button, event.detail === 0);
        else editor.toggle(name);
    }

    keepSelection(bar).addEventListener("click", useFormat);
    keepSelection(document.querySelector(".note-tools")).addEventListener("click", useFormat);

    function openInkMenu(button, isKeyboard) {
        var element = openMenu(button, appText("format.color"), newElement("div", {"class": "options options--ink"}, [null].concat(Editor.TEXT_COLORS).map(function (color) {
            var name = color ? colorName(color) : appText(isDark() ? "format.light" : "format.dark");
            return option([newElement("b", {"class": "ink", "data-text-color": color}, "A"), newElement("span", {}, name)], editor.state.color === color, function () {
                closeMenu();
                editor.setColor(color);
            });
        })), !isKeyboard);
        if (element) keepSelection(element);
    }

    function isDark() {
        var theme = document.documentElement.dataset.theme;
        return theme ? theme === "dark" : window.matchMedia("(prefers-color-scheme: dark)").matches;
    }

    function openMoreMenu(button, isKeyboard) {
        var choices = [
            ["numbers", "numbered-list", "account.notes_ol", editor.state.numbers],
            ["link", "link", "format.link", editor.state.link],
            ["heading", "heading", "format.heading", editor.state.heading],
            ["code", "code", "format.code", editor.state.code],
            ["clear", "clear-format", "account.notes_clear_format", false]
        ].filter(function (choice) {
            return moreFormats().indexOf(choice[0]) !== -1;
        });
        var element = openMenu(button, appText("format.more"), newElement("div", {"class": "options"}, choices.map(function (choice) {
            return option([appIcon(choice[1], 18), newElement("span", {}, appText(choice[2]))], choice[3], function () {
                closeMenu();
                formats[choice[0]](button);
            });
        })), !isKeyboard);
        if (element) keepSelection(element);
    }

    function openLinkMenu(button) {
        var link = editor.readLink();
        var address = newElement("input", {"class": "form-input", "id": "link-address", "type": "text", "inputmode": "url", "autocapitalize": "none", "spellcheck": "false", "placeholder": "https://"});
        var text = newElement("input", {"class": "form-input", "id": "link-text", "type": "text"});
        var wrong = newElement("p", {"class": "field-error hidden2", "id": "link-error", "role": "alert"}, appText("format.link_error"));
        address.value = link.url;
        text.value = link.text;

        openMenu(button, appText(link.exists ? "format.link_edit" : "format.link_add"), newElement("form", {
            "class": "link-form", "submit": function (event) {
                event.preventDefault();
                if (/\s/.test(address.value.trim()) || !Editor.normalizeLink(address.value)) {
                    wrong.classList.remove("hidden2");
                    address.setAttribute("aria-invalid", "true");
                    address.setAttribute("aria-describedby", "link-error");
                    address.focus();
                    return;
                }
                closeMenu();
                editor.setLink(address.value, text.value);
            }
        }, [
            newElement("label", {"class": "form-label", "for": "link-address"}, appText("note.address")), address, wrong,
            newElement("label", {"class": "form-label", "for": "link-text"}, appText("format.link_text")), text,
            newElement("div", {"class": "btn-group"}, [
                newElement("button", {"type": "submit", "class": "btn btn--small"}, appText(link.exists ? "account.notes_save" : "format.link_insert")),
                link.exists ? newElement("button", {
                    "type": "button", "class": "btn btn--plain btn--small", "click": function () {
                        closeMenu();
                        editor.removeLink();
                    }
                }, appText("format.link_remove")) : null
            ])
        ]));
    }

    document.addEventListener("note-editor-state", function (event) {
        var state = event.detail;
        bar.querySelectorAll("[aria-pressed]").forEach(function (button) {
            button.setAttribute("aria-pressed", String(!!state[button.dataset.format]));
        });
        document.querySelectorAll('[data-format="undo"]').forEach(function (button) {
            button.disabled = !state.canUndo;
        });
        document.querySelectorAll('[data-format="redo"]').forEach(function (button) {
            button.disabled = !state.canRedo;
        });
        bar.querySelector(".ink-icon i").style.background = state.color ? "var(--ink-" + state.color + ")" : "";
        byId("note-text").classList.toggle("is-empty", editor.isEmpty);
    });

    /* ── Filters ── */

    function filterCount() {
        return filters.colors.length + filters.tags.length + (filters.folder === null ? 0 : 1);
    }

    function renderFilterButton() {
        var count = filterCount();
        byId("filter").classList.toggle("is-on", count > 0);
        byId("filter-count").textContent = count > 0 ? count : "";
    }

    function openFilters(button) {
        var notes = viewItems();
        var show = newElement("button", {
            "type": "button", "class": "btn", "click": function () {
                closeMenu(true);
            }
        });
        var clear = newElement("button", {
            "type": "button", "class": "btn btn--secondary", "click": function () {
                filters.colors = [];
                filters.tags = [];
                filters.folder = null;
                closeMenu(true);
                render();
            }
        }, appText("account.notes_clear_filters"));

        function update() {
            shown = CARDS;
            var count = renderList(true);
            renderFilterButton();
            show.textContent = appText("note.show", {count: formatNumber(count)});
            clear.disabled = filterCount() === 0;
        }

        function toggles(name, values, draw) {
            return newElement("div", {"class": "chips"}, values.map(function (value) {
                return newElement("button", {
                    "type": "button", "class": "chip", "aria-pressed": String(filters[name].indexOf(value) !== -1), "click": function (event) {
                        var position = filters[name].indexOf(value);
                        if (position === -1) filters[name].push(value); else filters[name].splice(position, 1);
                        event.currentTarget.setAttribute("aria-pressed", String(position === -1));
                        update();
                    }
                }, draw(value));
            }));
        }

        function used(name, values) {
            var counts = countBy(notes, name);
            return values.filter(function (value) {
                return counts.has(value) || filters[name === "color" ? "colors" : "tags"].indexOf(value) !== -1;
            });
        }

        var colors = used("color", COLORS);
        var tags = used("tags", labels("tags"));
        var folder = newElement("select", {
            "class": "form-input", "aria-label": appText("account.notes_label_folder"), "change": function () {
                filters.folder = folder.value === "all" ? null : folder.value.slice(1);
                update();
            }
        }, [newElement("option", {"value": "all"}, appText("note.all")), newElement("option", {"value": "="}, appText("note.no_folder"))].concat(labels("folder").map(function (name) {
            return newElement("option", {"value": "=" + name}, name);
        })));
        folder.value = filters.folder === null ? "all" : "=" + filters.folder;
        var folders = newElement("div", {}, folder);
        notefoxSelect(folder);

        function group(key, content) {
            return newElement("div", {"class": "filter-group", "role": "group", "aria-label": appText(key)}, [newElement("strong", {}, appText(key)), content]);
        }

        openMenu(button, appText("account.notes_filters"), newElement("div", {"class": "filters"}, [
            colors.length > 0 ? group("account.notes_filter_color", toggles("colors", colors, function (color) {
                return [swatch(color), colorName(color)];
            })) : null,
            tags.length > 0 ? group("note.tags", toggles("tags", tags, function (tag) {
                return tag;
            })) : null,
            view.name === "folder" ? null : group("account.notes_label_folder", folders),
            newElement("div", {"class": "filter-actions"}, [clear, show])
        ]));
        update();
    }

    /* ── New note, move, archive, delete ── */

    /**
     * Asks where a note appears. Resolves with {url, kind, type}, or null.
     */
    function askPlace(options) {
        var kinds = ["global", "domain", "page"];
        var kind = kinds.indexOf(options.kind) === -1 ? "page" : options.kind;
        var field = newElement("input", {
            "class": "form-input", "id": "place-address", "type": "text", "inputmode": "url", "autocapitalize": "none", "autocomplete": "off", "spellcheck": "false",
            "placeholder": "https://", "aria-describedby": "place-hint place-error"
        });
        var wrong = newElement("p", {"class": "field-error hidden2", "id": "place-error", "role": "alert"}, appText("note.address_error"));
        var addressBox = newElement("div", {"class": "form-field"}, [
            newElement("label", {"class": "form-label", "for": "place-address"}, appText("note.address")), field, wrong,
            newElement("p", {"class": "field-hint", "id": "place-hint"}, appText("note.address_hint"))
        ]);
        var place = null;
        field.value = options.address || "";

        function showKind(name) {
            kind = name;
            addressBox.classList.toggle("hidden2", kind === "global");
        }

        var content = newElement("div", {"class": "place-form"}, [
            newElement("div", {"class": "choices", "role": "radiogroup", "aria-label": appText("note.where")}, kinds.map(function (name) {
                var radio = newElement("input", {
                    "type": "radio", "name": "place-kind", "value": name, "change": function () {
                        showKind(name);
                    }
                });
                radio.checked = name === kind;
                radio.autofocus = radio.checked; // Safari would focus the first one
                return newElement("label", {"class": "choice"}, [radio, appIcon(KINDS[name].icon, 20), newElement("span", {}, [
                    newElement("strong", {}, appText(KINDS[name].label)), newElement("small", {}, appText(KINDS[name].about))
                ])]);
            })),
            addressBox
        ]);
        showKind(kind);

        function readPlace() {
            if (kind === "global") return {url: GLOBAL, kind: kind, type: 0};
            var written = field.value.trim();
            if (/\s/.test(written)) return null;
            // the address of the note itself is not touched, also when it is unusual
            if (written === options.address && kind === options.kind) return {url: options.url, kind: kind, type: kind === "domain" ? 1 : 2};
            try {
                var address = new URL(Editor.normalizeLink(written)).href;
                if (!Editor.isWebAddress(address) || !/^https?:\/\/([^\/]*\.[^\/]+|localhost|\[)/i.test(address)) return null;
                return kind === "domain" ? {url: Editor.getDomainKey(address), kind: kind, type: 1}
                    : {url: Editor.getPageKey(address, snapshot && snapshot["settings"] || {}), kind: kind, type: 2};
            } catch (e) {
                return null;
            }
        }

        /**
         * The notes are still on their way: before them nothing can be opened, and their settings are part of the address.
         * The dialog stays, so nobody writes into a note which is not there yet.
         */
        function waitForNotes() {
            var dialog = content.closest("dialog");
            var button = dialog.querySelector(".btn--primary");
            button.disabled = field.readOnly = true; // the title typed too early does not end up in the address
            button.textContent = appText("my.syncing");
            reading.then(function (isRead) {
                if (!dialog.isConnected) return;
                button.disabled = false;
                // otherwise the page behind says why, with the button to try again
                if (isRead) button.click(); else dialog.close();
            });
        }

        field.addEventListener("keydown", function (event) {
            if (event.key !== "Enter" || event.isComposing) return;
            event.preventDefault(); // or the new line would end up in the title, which takes the focus
            field.closest("dialog").querySelector(".btn--primary").click();
        });

        return askDialog({
            title: options.title,
            content: content,
            buttons: [{name: "done", label: options.button}],
            check: function () {
                place = readPlace();
                wrong.classList.toggle("hidden2", place !== null);
                if (place === null) {
                    field.setAttribute("aria-invalid", "true");
                    field.focus();
                }
                if (place !== null && revision === null) {
                    waitForNotes();
                    return false;
                }
                return place !== null;
            }
        }).then(function (answer) {
            return answer ? place : null;
        });
    }

    function askNewNote(kind, address) {
        closeMenu();
        askPlace({title: appText("my.new_note"), button: appText("note.create"), kind: kind || "page", address: address || ""}).then(function (place) {
            if (place === null) return;
            leaveNote();
            draft = {
                id: Editor.createId(), store: ACTIVE, url: place.url, kind: place.kind, type: place.type, draft: true, edits: {},
                base: {
                    "title": "", "notes": "", "tag-colour": "none", "tag-folder": view.name === "folder" ? view.value : "", "tags-text": [],
                    "sticky": false, "minimized": false
                }
            };
            if (view.name === "archive") view = {name: "notes", value: ""};
            goTo(noteHash(draft.id));
            titleField.focus();
        });
    }

    /** Saves what is still to be saved, then works on the note where it is. */
    function withNote(note, action) {
        editor.flush();
        return saveNote(note).then(function () {
            if (note.failed) return;
            return changeAndTell(function (next) {
                var place = findPlace(next, note);
                if (place) action(next, place, Sync.findNote(next, place.store, place.url, place.id));
            });
        });
    }

    function closeNote(note) {
        if (open !== note) return;
        open = null;
        clearTimeout(note.timer);
        waiting.delete(note);
        if (draft === note) draft = null;
        leaveHash();
        render();
    }

    byId("note-move").addEventListener("click", function () {
        var note = open;
        var isGlobal = note.url === GLOBAL;
        askPlace({
            title: appText("note.move_title"), button: appText("note.move"),
            kind: note.kind === "subdomain" ? "page" : note.kind, address: isGlobal ? "" : note.url, url: note.url
        }).then(function (place) {
            if (place === null || place.url === note.url) return;
            if (note.draft) {
                Object.assign(note, place);
                showNoteFacts();
                return;
            }
            withNote(note, function (next, from) {
                Sync.changeNoteUrl(next, from.store, from.url, from.id, place.url, place.type);
            }).catch(function () {
            });
        });
    });

    function archiveNote(note) {
        if (note.draft && isEmptied(note)) return;
        withNote(note, function (next, place, index) {
            Sync.moveNote(next, place.store, place.store === ACTIVE ? ARCHIVE : ACTIVE, place.url, index);
        }).then(function () {
            if (!note.failed) closeNote(note);
        }, function () {
        });
    }

    function deleteNote(note) {
        var removed = null;
        return changeAndTell(function (next) {
            var place = findPlace(next, note);
            removed = place && Sync.deleteNote(next, place.store, place.url, Sync.findNote(next, place.store, place.url, place.id));
        }).then(function () {
            deleteShots(Sync.getNoteAttachments(removed).map(function (shot) {
                return shot.id;
            }));
        }, function () {
        });
    }

    byId("note-archive").addEventListener("click", function () {
        archiveNote(open);
    });

    byId("note-delete").addEventListener("click", function () {
        var note = open;
        if (note.draft && isEmptied(note)) {
            closeNote(note);
            return;
        }
        var buttons = [{name: "delete", label: appText("account.notes_delete"), kind: "danger"}];
        if (note.store === ACTIVE) buttons.push({name: "archive", label: appText("account.notes_archive"), kind: "plain", first: true});
        askDialog({
            title: appText("note.delete_ask", {title: present(note).title || appText("note.untitled")}),
            text: appText("note.delete_desc"), buttons: buttons
        }).then(function (answer) {
            if (answer === "archive") archiveNote(note);
            if (answer !== "delete") return;
            clearTimeout(note.timer);
            // a save on its way ends before the note is deleted
            Promise.resolve(note.sending).then(function () {
                if (note.draft) return;
                note.edits = {};
                return deleteNote(note);
            }).then(function () {
                closeNote(note);
            });
        });
    });

    byId("note-copy").addEventListener("click", function (event) {
        var button = event.currentTarget;
        var item = present(open);
        navigator.clipboard.writeText([item.title, textOf(item.html)].filter(Boolean).join("\n\n")).then(function () {
            var icon = button.firstElementChild;
            button.replaceChildren(appIcon("check", 20));
            button.setAttribute("aria-label", appText("account.notes_copied"));
            setTimeout(function () {
                button.replaceChildren(icon);
                button.setAttribute("aria-label", appText("account.notes_copy"));
            }, 1800);
        }, function () {
        });
    });

    /* ── Screenshots ── */

    var images = {};

    /** The image from the server, or null when only the device which made it has it. */
    function loadImage(id) {
        if (!images[id]) {
            images[id] = notefoxAuthenticatedApi("/attachments/get", {"service": NOTEFOX_DEFAULT_SERVICE, "id": id}).then(function (answer) {
                return answer && /^data:image\/(webp|jpeg|png);base64,/.test(answer["data"]) ? answer["data"] : null;
            }).catch(function () {
                return null;
            });
        }
        return images[id];
    }

    function deleteShots(ids) {
        if (ids.length === 0) return;
        // when it fails, the devices delete the images no note refers to anymore
        notefoxAuthenticatedApi("/attachments/delete", {"service": NOTEFOX_DEFAULT_SERVICE, "ids": ids}).catch(function () {
        });
    }

    function shotKind(shot) {
        return appText({area: "account.notes_screenshot_kind_area", element: "account.notes_screenshot_kind_element"}[shot["kind"]] || "account.notes_screenshot_kind_visible");
    }

    function renderShots(item) {
        var box = byId("note-shots");
        box.replaceChildren.apply(box, item.shots.map(function (shot) {
            var image = newElement("img", {"alt": ""});
            var button = newElement("button", {
                "type": "button", "class": "shot", "aria-label": appText("account.notes_screenshots") + ": " + shotKind(shot), "click": function () {
                    openShot(shot);
                }
            }, [image, shot["anchor"] ? newElement("span", {"class": "shot-link", "title": appText("account.notes_screenshot_linked")}, appIcon("link", 14)) : null]);
            loadImage(shot["id"]).then(function (data) {
                if (data) image.src = data;
                else {
                    image.replaceWith(appIcon("camera", 24));
                    button.classList.add("shot--missing");
                    button.title = appText("account.notes_screenshot_unavailable");
                }
            });
            return button;
        }));
    }

    function openShot(shot) {
        var note = open;
        var page = safeAddress(String(shot["page"] || ""));
        var image = newElement("img", {"class": "shot-large hidden2", "alt": shotKind(shot)});
        var missing = newElement("p", {"class": "hidden2"}, appText("account.notes_screenshot_unavailable"));
        loadImage(shot["id"]).then(function (data) {
            if (data) image.src = data;
            (data ? image : missing).classList.remove("hidden2");
        });
        askDialog({
            title: shotKind(shot),
            text: [formatDate(shot["created"]), shot["anchor"] ? appText("account.notes_screenshot_linked") : ""].filter(Boolean).join(" · "),
            content: newElement("div", {"class": "shot-view"}, [
                image, missing,
                page ? newElement("a", {"href": page, "target": "_blank", "rel": "noopener"}, appText("account.notes_screenshot_open_page")) : null
            ]),
            buttons: [{name: "delete", label: appText("account.notes_screenshot_delete"), kind: "danger-soft"}]
        }).then(function (answer) {
            if (answer !== "delete") return;
            return askDialog({
                title: appText("account.notes_screenshot_delete"), text: appText("account.notes_screenshot_delete_confirm"),
                buttons: [{name: "delete", label: appText("account.notes_delete"), kind: "danger"}]
            }).then(function (sure) {
                if (sure !== "delete") return;
                return withNote(note, function (next) {
                    Sync.removeAttachment(next, shot["id"]);
                }).then(function () {
                    deleteShots([shot["id"]]);
                    if (open === note) renderShots(present(note));
                });
            });
        }).catch(function () {
        });
    }

    /* ── Terms of the search ── */

    var MODES = ["any", "must", "not"];
    // with a finger the terms are under the field, larger, and what takes them away is with their rule
    var touch = window.matchMedia("(max-width: 760px), (pointer: coarse)");

    function hasPages() {
        return items[ACTIVE].concat(items[ARCHIVE]).some(function (item) {
            return item.page.trim() !== "";
        });
    }

    /** "{text}", "{text} in the page", "without {text}"… */
    function termText(term, isListed) {
        var key = term.mode === "not" && !isListed ? "search.not_" + term.where : "search." + term.where;
        return term.where === "all" && (term.mode !== "not" || isListed) ? [termName(term)] : fill(key, {text: termName(term)});
    }

    function termName(term) {
        return newElement("bdi", {}, term.text);
    }

    /** How many notes and with what: "2 notes with vue or react, always with remote, without senior". */
    function summary(count) {
        var lists = {notes: newElement("strong", {}, appText("search.notes_" + new Intl.PluralRules(pageLanguage()).select(count), {count: formatNumber(count)}))};
        var names = MODES.filter(function (mode) {
            var found = searched().filter(function (term) {
                return term.mode === mode;
            });
            if (found.length === 0) return false;
            // the texts are put in place of their number, so a comma in a text is not one of the list
            lists[mode] = new Intl.ListFormat(pageLanguage(), {type: mode === "must" ? "conjunction" : "disjunction"}).formatToParts(found.map(function (term, index) {
                return String(index);
            })).reduce(function (parts, part) {
                return parts.concat(part.type === "element" ? termText(found[part.value], true) : part.value);
            }, []);
            return true;
        });
        return fill("search.found_" + names.join("_"), lists);
    }

    /** The colour is never the only sign: "must" has a check mark, "not" and the place are written. */
    function drawTerm(term) {
        if (!term.element) {
            var rule = newElement("button", {
                "type": "button", "class": "term-rule", "aria-haspopup": "dialog", "aria-expanded": "false", "click": function () {
                    openRule(term, rule);
                }
            });
            var name = appText("search.remove_term", {text: term.text});
            term.element = newElement("span", {}, [rule, newElement("button", {
                "type": "button", "class": "term-remove", "aria-label": name, "title": name, "click": function () {
                    removeTerm(term);
                }
            }, appIcon("close", 12))]);
        }
        term.element.className = "term term--" + term.mode;
        var content = newElement("span", {"class": "term-text", "title": term.text}, termText(term));
        term.element.firstChild.replaceChildren(term.mode === "must" ? appIcon("check", 15) : "", content,
            term.mode === "not" ? "" : newElement("span", {"class": "sr-only"}, ", " + appText("search." + term.mode)));
        return term.element;
    }

    function renderSearch() {
        var isNotes = isNotesView();
        var place = touch.matches ? byId("search-below") : search.parentElement;
        var drawn = isNotes ? terms.map(drawTerm) : [];
        document.querySelectorAll(".term").forEach(function (element) {
            if (drawn.indexOf(element) === -1) element.remove();
        });
        // the ones which are already there are not moved: their panel can be open
        drawn.forEach(function (element) {
            if (element.parentElement !== place) place.insertBefore(element, place === search.parentElement ? search : null);
        });
        byId("search-field").classList.toggle("has-terms", drawn.length > 0 && !touch.matches);
        byId("search-field").classList.toggle("is-writing", search.value !== "");
        byId("search-below").classList.toggle("hidden2", drawn.length === 0 || !touch.matches);
        byId("search-hint").classList.toggle("hidden2", !isNotes || search.value.trim() === "");
        byId("search-clear").classList.toggle("hidden2", search.value === "" && drawn.length === 0);
        search.placeholder = appText(drawn.length > 0 ? "search.add" : isNotes ? "note.search" : "note.search_sites");
    }

    function searchAgain() {
        clearTimeout(searching);
        shown = CARDS;
        render();
    }

    /** The text becomes a term. A term which is already there takes the new rule. */
    function addTerm() {
        var added = Search.readTerm(search.value);
        search.value = "";
        if (added) {
            var old = terms.find(function (term) {
                return Search.isSameTerm(term, added);
            });
            if (old) old.mode = added.mode; else terms.push(added);
        }
        searchAgain();
        showField();
    }

    /** With many terms the field scrolls: the place to write stays in sight. */
    function showField() {
        search.parentElement.scrollTop = search.parentElement.scrollHeight;
    }

    function removeTerm(term) {
        // a finger must not open the keyboard, which nobody has asked for
        if (!touch.matches) search.focus();
        terms = terms.filter(function (other) {
            return other !== term;
        });
        closeMenu();
        searchAgain();
    }

    /** The rule of a term: in a panel next to it, or in a sheet at the bottom of a phone. */
    function openRule(term, button) {
        var title = appText("search.rule", {text: term.text});
        var pages = hasPages();

        function choice(name, value, content, attributes) {
            return newElement("button", Object.assign({
                "type": "button", "data-value": value, "aria-pressed": String(term[name] === value), "click": function (event) {
                    term[name] = value;
                    event.currentTarget.parentElement.querySelectorAll("button").forEach(function (other) {
                        other.setAttribute("aria-pressed", String(other.dataset.value === value));
                    });
                    searchAgain();
                    placeMenu();
                }
            }, attributes), content);
        }

        var close = null;
        var content = [
            newElement("div", {"class": "rule-modes", "role": "group", "aria-label": title}, MODES.map(function (mode) {
                return choice("mode", mode, [newElement("strong", {}, appText("search." + mode)), newElement("span", {}, appText("search." + mode + "_text"))]);
            })),
            newElement("strong", {"class": "rule-label"}, appText("search.where")),
            newElement("div", {"class": "segments", "role": "group", "aria-label": appText("search.where")}, ["all", "note", "page"].map(function (where) {
                // where it already looks can always be read, also when the last saved page is gone
                var isOff = where === "page" && !pages && term.where !== "page";
                return choice("where", where, appText("search.in_" + where), {"disabled": isOff ? "" : null, "aria-describedby": where === "page" && !pages ? "rule-no-pages" : null});
            })),
            pages ? null : newElement("p", {"class": "rule-note", "id": "rule-no-pages"}, appText("search.no_pages")),
            touch.matches ? newElement("div", {"class": "rule-actions"}, [
                newElement("button", {
                    "type": "button", "class": "btn btn--secondary", "click": function () {
                        close();
                        removeTerm(term);
                    }
                }, appText("search.remove")),
                newElement("button", {
                    "type": "button", "class": "btn", "click": function () {
                        close();
                    }
                }, appText("search.done"))
            ]) : null
        ];
        if (!isPhone()) {
            close = function () {
                closeMenu(true);
            };
            openMenu(button, title, newElement("div", {"class": "rule"}, content));
            return;
        }
        var sheet = newElement("dialog", {"class": "dialog dialog--sheet", "aria-labelledby": "rule-title"}, [newElement("h2", {"id": "rule-title"}, title), newElement("div", {"class": "rule"}, content)]);
        close = function () {
            sheet.close();
        };
        sheet.addEventListener("click", function (event) {
            if (event.target === sheet) sheet.close();
        });
        sheet.addEventListener("close", function () {
            sheet.remove();
            button.setAttribute("aria-expanded", "false");
        });
        document.body.append(sheet);
        button.setAttribute("aria-expanded", "true");
        sheet.showModal();
        sheet.querySelector("[aria-pressed='true']").focus({preventScroll: true});
    }

    /* ── Controls of the list ── */

    var searching = null;
    search.addEventListener("input", function () {
        clearTimeout(searching);
        searching = setTimeout(searchAgain, 150);
        renderSearch();
        showField();
    });
    search.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !menu && search.value !== "") {
            event.preventDefault();
            search.value = "";
            searchAgain();
        }
        // an Enter which confirms a word written with an input method: in Safari the composition is already over, it only has the code 229
        if (!isNotesView() || event.isComposing || event.keyCode === 229) return;
        if (event.key === "Enter") {
            event.preventDefault();
            addTerm();
        } else if (event.key === "Backspace" && search.value === "" && terms.length > 0 && !event.repeat) {
            // holding the key empties the text and stops there
            removeTerm(terms[terms.length - 1]);
        }
    });
    byId("search-field").addEventListener("click", function (event) {
        if (!event.target.closest("button, input")) search.focus();
    });
    byId("search-clear").addEventListener("click", function () {
        search.value = "";
        terms = [];
        closeMenu();
        search.focus();
        searchAgain();
    });
    touch.addEventListener("change", renderSearch);

    byId("types").addEventListener("click", function (event) {
        var button = event.target.closest("button");
        if (!button) return;
        filters.type = button.dataset.type;
        byId("types").querySelectorAll("button").forEach(function (other) {
            other.setAttribute("aria-pressed", String(other === button));
        });
        shown = CARDS;
        render();
    });

    byId("sort").addEventListener("change", function (event) {
        sorts[isNotesView() ? "notes" : "places"] = event.target.value;
        try {
            localStorage.setItem(SORT_KEY, JSON.stringify(sorts));
        } catch (e) {
        }
        render();
    });

    byId("filter").addEventListener("click", function (event) {
        openFilters(event.currentTarget);
    });

    ["app-sync", "notes-sync"].forEach(function (id) {
        byId(id).addEventListener("click", function (event) {
            event.preventDefault();
            syncNow();
        });
    });

    // the links to this page without a hash would load it again
    document.addEventListener("click", function (event) {
        var link = event.target.closest && event.target.closest("a[href]");
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || link.target) return;
        if (link.pathname !== location.pathname || link.origin !== location.origin || link.search && link.search !== location.search) return;
        event.preventDefault();
        var isBack = link.classList.contains("app-back");
        goTo(link.hash);
        if (isPhone()) window.scrollTo({top: isBack ? listScroll : 0, behavior: "instant"});
    });
    window.addEventListener("popstate", readHash);

    document.addEventListener("visibilitychange", function () {
        if (document.hidden) saveAll(); else check();
    });
    window.addEventListener("beforeunload", function (event) {
        editor.flush();
        var hasWork = Array.from(waiting).some(function (note) {
            return note.sending || !isEmptied(note);
        });
        if (!hasWork) return;
        saveAll();
        event.preventDefault();
        event.returnValue = "";
    });

    /** Where the caret is on the screen: an empty line has no rectangles, its element does. */
    function caretBox() {
        var selection = getSelection();
        if (!selection.rangeCount) return null;
        var range = selection.getRangeAt(0).cloneRange();
        range.collapse(false);
        var boxes = range.getClientRects();
        if (boxes.length) return boxes[boxes.length - 1];
        var node = range.endContainer;
        if (node.nodeType === 1 && node.childNodes.length) node = node.childNodes[Math.min(range.endOffset, node.childNodes.length - 1)];
        return (node.getBoundingClientRect ? node : node.parentElement).getBoundingClientRect();
    }

    // the format bar is above the keyboard (see script.js), and the line being written stays above the bar
    function followCaret() {
        if (!document.documentElement.classList.contains("has-keyboard") || document.activeElement !== byId("note-text")) return;
        var box = caretBox();
        var hidden = box ? box.bottom + 10 - byId("format-bar").getBoundingClientRect().top : 0;
        if (hidden > 0) (isPhone() ? window : document.querySelector(".note-body")).scrollBy({top: hidden, behavior: "instant"});
    }

    document.addEventListener("selectionchange", function () {
        requestAnimationFrame(followCaret);
    });
    if (window.visualViewport) visualViewport.addEventListener("resize", function () {
        requestAnimationFrame(followCaret);
    });

    /* ── Start ── */

    try {
        Object.assign(sorts, JSON.parse(localStorage.getItem(SORT_KEY)));
    } catch (e) {
    }
    if (!sorter(sorts.notes)) sorts.notes = "newest";
    if (!sorter(sorts.places) || sorts.places === "url") sorts.places = "name_az";

    var reading; // resolves with true when the notes have been read, with false when they cannot be

    function start() {
        hideFormMessage("notes-message");
        reading = notefoxAuthenticatedApi("/data/services", {}).then(function (answer) {
            if (!answer["pro-features"]) {
                list.replaceChildren(newElement("p", {"class": "notes-none"}, [
                    appText("account.notes_pro_required"), newElement("br"),
                    newElement("a", {"href": "/help/pro-features/"}, appText("account.notes_pro_learn_more"))
                ]));
                return false;
            }
            return readAll().then(function () {
                readHash();
                setInterval(function () {
                    if (!document.hidden) check();
                }, CHECK_EVERY);
                return true;
            });
        }).catch(function (error) {
            showFormMessage("notes-message", notefoxErrorMessage(error), true);
            list.replaceChildren(newElement("button", {
                "type": "button", "class": "btn btn--white btn--small", "click": start
            }, appText("note.retry")));
            return false;
        });
    }

    start();
})();
