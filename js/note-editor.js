/**
 * Editor and cleaning of the notes, shared with the Notefox apps.
 * Generated from notefox-app (packages/ui/src/editor, packages/core/src): change them there, not here.
 */
var NotefoxEditor = (function(exports) {

Object.defineProperty(exports, Symbol.toStringTag, { value: 'Module' });
// bundle/vue.js
/** The page is told every time the state of the editor changes (in the apps this is done by Vue). */
	function shallowReactive(state) {
		let waiting = false;
		return new Proxy(state, { set(target, name, value) {
			if (target[name] !== value) {
				target[name] = value;
				if (!waiting) {
					waiting = true;
					queueMicrotask(() => {
						waiting = false;
						document.dispatchEvent(new CustomEvent("note-editor-state", { detail: target }));
					});
				}
			}
			return true;
		} });
	}

// ../../../../../../..packages/core/src/note-html.ts
/** Cleaning of the HTML of a note. Every note is cleaned before it is shown and before it is saved. */
	/** Names saved in the note. The shade depends on the theme: see --ink-* in @notefox/ui. */
	const TEXT_COLORS = [
		"red",
		"orange",
		"green",
		"blue",
		"purple"
	];
	const TEXT_COLOR_ATTRIBUTE = "data-text-color";
	/** Same tags as sanitize() of the add-on (js/definitions.js) */
	const ALLOWED_TAGS = /* @__PURE__ */ new Set([
		"b",
		"i",
		"u",
		"a",
		"strike",
		"code",
		"span",
		"div",
		"img",
		"br",
		"h1",
		"h2",
		"h3",
		"h4",
		"h5",
		"h6",
		"p",
		"small",
		"big",
		"em",
		"strong",
		"s",
		"sub",
		"sup",
		"blockquote",
		"q",
		"mark",
		"ul",
		"ol",
		"li"
	]);
	const ALLOWED_ATTRIBUTES = /* @__PURE__ */ new Set([
		"src",
		"alt",
		"title",
		"cite",
		"href"
	]);
	/** Removed with their content: the others are only unwrapped */
	const REMOVED_TAGS = /* @__PURE__ */ new Set([
		"script",
		"style",
		"iframe",
		"object",
		"embed",
		"template",
		"noscript",
		"svg",
		"math",
		"link",
		"meta",
		"base",
		"title"
	]);
	function isSafeUrl(value, attribute) {
		const url = value.replace(/[\u0000-\u0020]/g, "").toLowerCase();
		const scheme = /^([a-z][a-z0-9+.-]*):/.exec(url)?.[1];
		if (scheme === void 0) return true;
		if (attribute === "src") return [
			"http",
			"https",
			"attachment"
		].includes(scheme) || /^data:image\/(png|jpeg|gif|webp);/.test(url);
		return [
			"http",
			"https",
			"mailto",
			"tel"
		].includes(scheme);
	}
	function cleanChildren(parent, document) {
		for (const node of Array.from(parent.childNodes)) {
			if (node.nodeType === 3) continue;
			if (node.nodeType !== 1) {
				node.remove();
				continue;
			}
			const element = node;
			const tag = element.tagName.toLowerCase();
			if (REMOVED_TAGS.has(tag)) {
				element.remove();
				continue;
			}
			cleanChildren(element, document);
			if (!ALLOWED_TAGS.has(tag)) {
				const span = document.createElement("span");
				span.append(...Array.from(element.childNodes));
				element.replaceWith(span);
				continue;
			}
			for (const { name, value } of Array.from(element.attributes)) {
				const isColor = tag === "span" && name === "data-text-color" && TEXT_COLORS.includes(value);
				const isAllowed = ALLOWED_ATTRIBUTES.has(name) && (![
					"src",
					"href",
					"cite"
				].includes(name) || isSafeUrl(value, name));
				if (!isColor && !isAllowed) element.removeAttribute(name);
			}
		}
	}
	function cleanNoteHtml(html) {
		if (!html) return "";
		const document = new DOMParser().parseFromString("<body>" + html, "text/html");
		cleanChildren(document.body, document);
		return document.body.innerHTML;
	}
	/** Plain text of a note, for the previews and the search */
	function noteHtmlToText(html) {
		const document = new DOMParser().parseFromString("<body>" + cleanNoteHtml(html), "text/html");
		document.querySelectorAll("br").forEach((br) => br.replaceWith("\n"));
		document.querySelectorAll("div,p,li,h1,h2,h3,h4,h5,h6,blockquote").forEach((block) => {
			// Before too: a list can follow some text which has no block of its own
			block.prepend("\n");
			block.append("\n");
		});
		return (document.body.textContent ?? "").replace(/[^\S\n]+/g, " ").replace(/ ?\n[ \n]*/g, "\n").trim();
	}

// ../../../../../../..packages/ui/src/editor/inline.ts
	const FORMATS = {
		bold: {
			tag: "b",
			selector: "b,strong"
		},
		italic: {
			tag: "i",
			selector: "i,em"
		},
		underline: {
			tag: "u",
			selector: "u"
		},
		strike: {
			tag: "s",
			selector: "s,strike"
		},
		highlight: {
			tag: "mark",
			selector: "mark"
		},
		code: {
			tag: "code",
			selector: "code"
		},
		color: {
			tag: "span",
			selector: "span[data-text-color]"
		},
		link: {
			tag: "a",
			selector: "a[href]"
		}
	};
	function closestFormat(root, node, format) {
		const found = (node instanceof Element ? node : node?.parentElement)?.closest(FORMATS[format].selector) ?? null;
		return found && found !== root && root.contains(found) ? found : null;
	}
	function isSpaceBetweenBlocks(node) {
		return node.data.trim() === "" && node.data.includes("\n");
	}
	/** Text nodes inside the range. The ones at its ends are split, so that they are covered completely. */
	function takeTextNodes(root, range) {
		if (range.collapsed) return [];
		let { startContainer, startOffset, endContainer, endOffset } = range;
		if (endContainer.nodeType === Node.TEXT_NODE && endOffset < endContainer.length) endContainer.splitText(endOffset);
		if (startContainer.nodeType === Node.TEXT_NODE && startOffset > 0) {
			const start = startContainer;
			const rest = startOffset < start.length ? start.splitText(startOffset) : null;
			if (endContainer === start && rest) {
				endContainer = rest;
				endOffset -= startOffset;
			}
			startContainer = rest ?? start;
			startOffset = rest ? 0 : start.length;
		}
		const covered = root.ownerDocument.createRange();
		covered.setStart(startContainer, startOffset);
		covered.setEnd(endContainer, endOffset);
		const nodes = [];
		const walker = root.ownerDocument.createTreeWalker(root, NodeFilter.SHOW_TEXT);
		while (walker.nextNode()) {
			const node = walker.currentNode;
			if (node.length === 0 || isSpaceBetweenBlocks(node)) continue;
			const starts = covered.comparePoint(node, 0) >= 0;
			const ends = covered.comparePoint(node, node.length) <= 0;
			if (starts && ends) nodes.push(node);
		}
		return nodes;
	}
	/** Leave only the branch of `node` inside `ancestor`: what is around goes in copies before and after it */
	function isolate(node, ancestor) {
		let child = node;
		while (child !== ancestor) {
			const parent = child.parentNode;
			if (child.previousSibling) {
				const before = parent.cloneNode(false);
				while (parent.firstChild !== child) before.append(parent.firstChild);
				parent.before(before);
			}
			if (child.nextSibling) {
				const after = parent.cloneNode(false);
				while (child.nextSibling) after.append(child.nextSibling);
				parent.after(after);
			}
			child = parent;
		}
	}
	function unwrap(element) {
		element.replaceWith(...Array.from(element.childNodes));
	}
	function removeFormat(root, nodes, format) {
		for (const node of nodes) {
			let ancestor = closestFormat(root, node, format);
			while (ancestor) {
				isolate(node, ancestor);
				unwrap(ancestor);
				ancestor = closestFormat(root, node, format);
			}
		}
	}
	function sameElement(a, b) {
		if (!(a instanceof Element) || a.tagName !== b.tagName || a.attributes.length !== b.attributes.length) return false;
		return Array.from(b.attributes).every(({ name, value }) => a.getAttribute(name) === value);
	}
	function createFormatElement(document, format, value) {
		const element = document.createElement(FORMATS[format].tag);
		if (format === "color") element.setAttribute("data-text-color", value);
		if (format === "link") element.setAttribute("href", value);
		return element;
	}
	function addFormat(root, nodes, format, value) {
		if (value !== void 0) removeFormat(root, nodes, format);
		for (const node of nodes) {
			if (closestFormat(root, node, format)) continue;
			const element = createFormatElement(root.ownerDocument, format, value);
			if (sameElement(node.previousSibling, element)) {
				node.previousSibling.append(node);
				const wrapper = node.parentElement;
				if (sameElement(wrapper.nextSibling, wrapper)) {
					const next = wrapper.nextSibling;
					wrapper.append(...Array.from(next.childNodes));
					next.remove();
				}
				continue;
			}
			node.replaceWith(element);
			element.append(node);
			if (sameElement(element.nextSibling, element)) {
				const next = element.nextSibling;
				element.append(...Array.from(next.childNodes));
				next.remove();
			}
		}
	}
	/** Remove the elements which a change has left empty */
	function removeEmpty(root) {
		const selector = Object.values(FORMATS).map((format) => format.selector).join(",");
		for (const element of Array.from(root.querySelectorAll(selector)).reverse()) if (element.textContent === "" && !element.querySelector("br,img")) element.remove();
	}

// ../../../../../../..packages/ui/src/editor/history.ts
	const MAX_STEPS = 200;
	function pathOf(root, node, offset) {
		const path = [offset];
		for (let current = node; current !== root; current = current.parentNode) path.unshift(Array.prototype.indexOf.call(current.parentNode.childNodes, current));
		return path;
	}
	function pointOf(root, path) {
		let node = root;
		for (const index of path.slice(0, -1)) node = node.childNodes[index] ?? node;
		const length = node.nodeType === Node.TEXT_NODE ? node.length : node.childNodes.length;
		return [node, Math.min(path[path.length - 1], length)];
	}
	function readCaret(root, range) {
		if (!range || !root.contains(range.startContainer) || !root.contains(range.endContainer)) return null;
		return {
			start: pathOf(root, range.startContainer, range.startOffset),
			end: pathOf(root, range.endContainer, range.endOffset)
		};
	}
	function caretToRange(root, caret) {
		const range = root.ownerDocument.createRange();
		range.setStart(...pointOf(root, caret.start));
		range.setEnd(...pointOf(root, caret.end));
		return range;
	}
	var NoteHistory = class {
		steps = [];
		index = -1;
		reset(html) {
			this.steps = [{
				html,
				caret: null
			}];
			this.index = 0;
		}
		/** `merge`: continue the last step, so that a word typed letter by letter is undone at once */
		push(html, caret, merge = false) {
			const last = this.steps[this.index];
			if (last?.html === html) {
				last.caret = caret;
				return;
			}
			this.steps.length = this.index + 1;
			if (merge && this.index > 0) this.steps[this.index] = {
				html,
				caret
			};
			else this.steps.push({
				html,
				caret
			});
			if (this.steps.length > MAX_STEPS) this.steps.shift();
			this.index = this.steps.length - 1;
		}
		get canUndo() {
			return this.index > 0;
		}
		get canRedo() {
			return this.index < this.steps.length - 1;
		}
		undo() {
			if (!this.canUndo) return null;
			const caret = this.steps[this.index].caret;
			const step = this.steps[--this.index];
			return {
				html: step.html,
				caret: step.caret ?? caret
			};
		}
		redo() {
			return this.canRedo ? this.steps[++this.index] : null;
		}
	};

// ../../../../../../..packages/ui/src/editor/NoteEditor.ts
	const SIMPLE_FORMATS = [
		"bold",
		"italic",
		"underline",
		"strike",
		"highlight"
	];
	const TYPING_PAUSE = 800;
	const CHANGE_DELAY = 200;
	const HEADINGS = "h1,h2,h3,h4,h5,h6";
	const LINE_BLOCKS = `div,p,li,blockquote,${HEADINGS}`;
	/** Commands of the system (menus, keyboards of phones) which must go through this editor */
	const NATIVE_FORMATS = {
		formatBold: "bold",
		formatItalic: "italic",
		formatUnderline: "underline",
		formatStrikeThrough: "strike"
	};
	const SHORTCUTS = {
		b: "bold",
		i: "italic",
		u: "underline"
	};
	const SHIFT_SHORTCUTS = {
		x: "strike",
		h: "highlight"
	};
	/** Give a scheme to an address written by hand. An empty string means that it cannot be a link. */
	function normalizeLink(value) {
		const text = value.trim();
		if (!text) return "";
		const url = /^[a-z][a-z0-9+.-]*:/i.test(text) && !/^[^/]+:\d/.test(text) ? text : /^[^\s@/]+@[^\s@/]+$/.test(text) ? `mailto:${text}` : `https://${text}`;
		try {
			return [
				"http:",
				"https:",
				"mailto:",
				"tel:"
			].includes(new URL(url).protocol) ? url : "";
		} catch {
			return "";
		}
	}
	/** Editor of the text of a note, on a contenteditable element */
	var NoteEditor = class {
		root;
		options;
		state = shallowReactive({
			bold: false,
			italic: false,
			underline: false,
			strike: false,
			highlight: false,
			bullets: false,
			numbers: false,
			heading: false,
			code: false,
			link: false,
			color: null,
			canUndo: false,
			canRedo: false,
			spellcheck: true
		});
		history = new NoteHistory();
		range = null;
		lastTyping = 0;
		lastInput = "";
		composing = false;
		pending = null;
		saved = "";
		stop = new AbortController();
		constructor(root, options) {
			this.root = root;
			this.options = options;
			const { signal } = this.stop;
			root.addEventListener("beforeinput", (event) => this.onBeforeInput(event), { signal });
			root.addEventListener("input", (event) => this.onInput(event), { signal });
			root.addEventListener("keydown", (event) => this.onKeyDown(event), { signal });
			root.addEventListener("paste", (event) => this.onPaste(event), { signal });
			root.addEventListener("click", (event) => this.onClick(event), { signal });
			root.addEventListener("compositionstart", () => {
				this.composing = true;
			}, { signal });
			root.addEventListener("compositionend", () => {
				this.composing = false;
				this.commit(true);
			}, { signal });
			root.addEventListener("blur", () => this.flush(), { signal });
			this.document.addEventListener("selectionchange", () => this.readSelection(), { signal });
			this.setHtml("");
		}
		get document() {
			return this.root.ownerDocument;
		}
		destroy() {
			this.flush();
			this.stop.abort();
		}
		/** Show another text. The history starts again. */
		setHtml(html) {
			this.cancelPending();
			const clean = cleanNoteHtml(html);
			this.root.innerHTML = clean;
			this.saved = this.getHtml();
			this.range = null;
			this.history.reset(this.root.innerHTML);
			this.updateState();
		}
		/** The same note changed elsewhere, for example by the synchronisation: the caret stays where it was */
		updateHtml(html) {
			const clean = cleanNoteHtml(html);
			if (clean === this.saved) return;
			const { saved } = this;
			this.flush();
			if (this.saved !== saved) return;
			const caret = this.hasFocus() ? readCaret(this.root, this.range) : null;
			this.cancelPending();
			this.root.innerHTML = clean;
			this.saved = this.getHtml();
			this.history.push(this.root.innerHTML, caret);
			if (caret) this.select(caretToRange(this.root, caret));
			this.updateState();
		}
		/** Clean HTML to save */
		getHtml() {
			const copy = this.root.cloneNode(true);
			if (copy.textContent.includes("​")) {
				copy.innerHTML = copy.innerHTML.replaceAll("​", "");
				removeEmpty(copy);
			}
			const html = cleanNoteHtml(copy.innerHTML);
			return html === "<br>" || html === "<div><br></div>" ? "" : html;
		}
		get isEmpty() {
			return (this.root.textContent ?? "").replaceAll("​", "") === "" && !this.root.querySelector("img,li,code");
		}
		focus() {
			this.root.focus();
			if (this.range) this.select(this.range);
		}
		focusEnd() {
			this.root.focus();
			const range = this.document.createRange();
			range.selectNodeContents(this.root);
			range.collapse(false);
			this.select(range);
		}
		/** Save now what is still waiting */
		flush() {
			if (this.pending === null && !this.composing) return;
			this.cancelPending();
			this.emit();
		}
		cancelPending() {
			if (this.pending !== null) clearTimeout(this.pending);
			this.pending = null;
		}
		emit() {
			const html = this.getHtml();
			if (html === this.saved) return;
			this.saved = html;
			this.options.onChange(html);
		}
		toggle(format) {
			this.change(() => this.toggleInline(format));
		}
		setColor(color) {
			if (color !== null && !TEXT_COLORS.includes(color)) return;
			this.change((range) => {
				if (range.collapsed) this.formatAtCaret(range, "color", color ?? void 0);
				else {
					const nodes = takeTextNodes(this.root, range);
					if (color) addFormat(this.root, nodes, "color", color);
					else removeFormat(this.root, nodes, "color");
					this.selectNodes(nodes);
				}
			});
		}
		toggleList(kind) {
			this.change(() => this.native(kind === "bullets" ? "insertUnorderedList" : "insertOrderedList"));
		}
		toggleHeading() {
			this.change((range) => {
				const heading = this.closest(this.startOf(range), HEADINGS);
				this.native("formatBlock", heading ? "<div>" : "<h2>");
			});
		}
		toggleCode() {
			this.change((range) => {
				const code = closestFormat(this.root, this.startOf(range), "code");
				if (code) {
					const nodes = Array.from(code.childNodes);
					unwrap(code);
					this.selectNodes(nodes);
					return;
				}
				const lines = this.linesOf(range);
				const element = this.document.createElement("code");
				lines.forEach((line, index) => {
					if (index > 0) element.append(this.document.createElement("br"));
					element.append(line);
				});
				const inside = this.document.createRange();
				if (lines.length === 0) {
					const holder = this.document.createTextNode("​");
					element.append(holder, this.document.createElement("br"));
					range.insertNode(element);
					inside.setStart(holder, holder.length);
				} else {
					range.deleteContents();
					range.insertNode(element);
					removeEmpty(this.root);
					inside.selectNodeContents(element);
				}
				this.select(inside);
			});
		}
		clearFormatting() {
			this.change((range) => {
				const formats = [
					"bold",
					"italic",
					"underline",
					"strike",
					"highlight",
					"color",
					"code",
					"link"
				];
				if (range.collapsed) {
					for (const format of formats) if (closestFormat(this.root, range.startContainer, format)) this.formatAtCaret(this.range, format);
				} else {
					const nodes = takeTextNodes(this.root, range);
					for (const format of formats) removeFormat(this.root, nodes, format);
					for (const node of nodes) {
						let other = node.parentElement?.closest("small,big,sub,sup,q");
						while (other && this.root.contains(other)) {
							unwrap(other);
							other = node.parentElement?.closest("small,big,sub,sup,q");
						}
					}
					this.selectNodes(nodes);
				}
				if (this.closest(this.startOf(this.range), HEADINGS)) this.native("formatBlock", "<div>");
				if (this.closest(this.startOf(this.range), "ul")) this.native("insertUnorderedList");
				else if (this.closest(this.startOf(this.range), "ol")) this.native("insertOrderedList");
			});
		}
		/** The link at the caret, or the selected text, for the window which asks the address */
		readLink() {
			const link = closestFormat(this.root, this.range && this.startOf(this.range), "link");
			if (link) return {
				url: link.getAttribute("href") ?? "",
				text: link.textContent ?? "",
				exists: true
			};
			const text = this.range?.toString() ?? "";
			return {
				url: /^https?:\/\/\S+$/.test(text.trim()) ? text.trim() : "",
				text,
				exists: false
			};
		}
		setLink(address, text) {
			const url = normalizeLink(address);
			if (!url) return false;
			this.change((range) => {
				const link = closestFormat(this.root, this.startOf(range), "link");
				if (link) {
					link.setAttribute("href", url);
					if (text && text !== link.textContent) link.textContent = text;
					this.selectNodes([link]);
				} else if (!range.collapsed && (!text || text === range.toString())) {
					const nodes = takeTextNodes(this.root, range);
					addFormat(this.root, nodes, "link", url);
					this.selectNodes(nodes);
				} else {
					const element = createFormatElement(this.document, "link", url);
					element.textContent = text || address.trim();
					range.deleteContents();
					range.insertNode(element);
					this.caretAfter(element);
				}
			});
			return true;
		}
		removeLink() {
			this.change((range) => {
				const link = closestFormat(this.root, this.startOf(range), "link");
				if (!link) return;
				const nodes = Array.from(link.childNodes);
				unwrap(link);
				this.selectNodes(nodes);
			});
		}
		undo() {
			this.applyStep(this.takeStep(() => this.history.undo()));
		}
		redo() {
			this.applyStep(this.takeStep(() => this.history.redo()));
		}
		setSpellcheck(active) {
			this.root.spellcheck = active;
			this.state.spellcheck = active;
		}
		takeStep(take) {
			this.commit(true);
			return take();
		}
		applyStep(step) {
			if (!step) return;
			this.root.innerHTML = step.html;
			if (step.caret) {
				this.root.focus();
				this.select(caretToRange(this.root, step.caret));
			}
			this.lastTyping = 0;
			this.updateState();
			this.emitSoon();
		}
		change(action) {
			this.commit(true);
			if (!this.hasFocus()) this.root.focus({ preventScroll: true });
			if (!this.range) this.focusEnd();
			this.select(this.range);
			action(this.range);
			this.dropNativeStyles();
			this.commit(false);
		}
		/** Put the present content in the history and save it */
		commit(typing) {
			if (this.composing) return;
			const now = Date.now();
			const merge = typing && now - this.lastTyping < TYPING_PAUSE;
			this.root.normalize();
			this.readSelection();
			this.history.push(this.root.innerHTML, readCaret(this.root, this.range), merge);
			this.lastTyping = typing ? now : 0;
			this.updateState();
			this.emitSoon();
		}
		emitSoon() {
			this.cancelPending();
			this.pending = setTimeout(() => {
				this.pending = null;
				this.emit();
			}, CHANGE_DELAY);
		}
		native(command, value) {
			this.document.execCommand?.("styleWithCSS", false, "false");
			this.document.execCommand?.(command, false, value);
			this.readSelection();
		}
		toggleInline(format) {
			const range = this.range;
			if (range.collapsed) {
				this.formatAtCaret(range, format);
				return;
			}
			const nodes = takeTextNodes(this.root, range);
			if (nodes.length === 0) return;
			if (nodes.every((node) => closestFormat(this.root, node, format))) removeFormat(this.root, nodes, format);
			else addFormat(this.root, nodes, format);
			this.selectNodes(nodes);
		}
		/** Turn a format on or off for what will be typed at the caret */
		formatAtCaret(range, format, value) {
			const holder = this.document.createTextNode("​");
			const link = format === "link" ? null : closestFormat(this.root, range.startContainer, "link");
			if (link) {
				const rest = this.document.createRange();
				rest.selectNodeContents(link);
				rest.setStart(range.startContainer, range.startOffset);
				if (rest.toString() === "") range.setStartAfter(link);
				range.collapse(true);
			}
			const inside = closestFormat(this.root, range.startContainer, format);
			range.insertNode(holder);
			if (inside) removeFormat(this.root, [holder], format);
			if (!inside || value !== void 0) {
				if (format !== "color" || value !== void 0) {
					const element = createFormatElement(this.document, format, value);
					holder.replaceWith(element);
					element.append(holder);
				}
			}
			const caret = this.document.createRange();
			caret.setStart(holder, holder.length);
			caret.collapse(true);
			this.select(caret);
		}
		/** Where the selection begins. A whole selected element is written as its position in the parent. */
		startOf(range) {
			const { startContainer: node, startOffset } = range;
			if (range.collapsed || node.nodeType === Node.TEXT_NODE) {
				if (!range.collapsed && startOffset === node.length) return this.nextText(node) ?? node;
				return node;
			}
			return node.childNodes[startOffset] ?? node;
		}
		closest(node, selector) {
			const element = (node instanceof Element ? node : node.parentElement)?.closest(selector) ?? null;
			return element && element !== this.root && this.root.contains(element) ? element : null;
		}
		linesOf(range) {
			const fragment = range.cloneContents();
			fragment.querySelectorAll("br").forEach((br) => br.replaceWith("\n"));
			fragment.querySelectorAll(LINE_BLOCKS).forEach((block) => block.append("\n"));
			const text = (fragment.textContent ?? "").replaceAll("​", "").replace(/\n+$/, "");
			return text === "" ? [] : text.split("\n");
		}
		hasFocus() {
			const active = this.document.activeElement;
			return active === this.root || this.root.contains(active);
		}
		select(range) {
			const selection = this.document.getSelection();
			selection?.removeAllRanges();
			selection?.addRange(range);
			this.range = range.cloneRange();
		}
		selectNodes(nodes) {
			const first = nodes[0];
			const last = nodes[nodes.length - 1];
			if (!first?.isConnected || !last.isConnected) return;
			const range = this.document.createRange();
			range.setStartBefore(first);
			range.setEndAfter(last);
			if (first.nodeType === Node.TEXT_NODE) range.setStart(first, 0);
			if (last.nodeType === Node.TEXT_NODE) range.setEnd(last, last.length);
			this.select(range);
		}
		caretAfter(node) {
			const range = this.document.createRange();
			range.setStartAfter(node);
			range.collapse(true);
			this.select(range);
		}
		readSelection() {
			const selection = this.document.getSelection();
			if (!selection || selection.rangeCount === 0) return;
			const range = selection.getRangeAt(0);
			if (!this.root.contains(range.commonAncestorContainer)) return;
			this.range = range.cloneRange();
			this.updateState();
		}
		updateState() {
			const start = this.range && this.startOf(this.range);
			const inside = start !== null && this.root.contains(start);
			for (const format of SIMPLE_FORMATS) this.state[format] = inside && closestFormat(this.root, start, format) !== null;
			this.state.code = inside && closestFormat(this.root, start, "code") !== null;
			this.state.link = inside && closestFormat(this.root, start, "link") !== null;
			this.state.color = inside ? closestFormat(this.root, start, "color")?.getAttribute("data-text-color") ?? null : null;
			this.state.heading = inside && this.closest(start, HEADINGS) !== null;
			const list = inside ? this.closest(start, "ul,ol") : null;
			this.state.bullets = list?.tagName === "UL";
			this.state.numbers = list?.tagName === "OL";
			this.state.canUndo = this.history.canUndo;
			this.state.canRedo = this.history.canRedo;
		}
		nextText(node) {
			const walker = this.document.createTreeWalker(this.root, NodeFilter.SHOW_TEXT);
			walker.currentNode = node;
			return walker.nextNode();
		}
		/** Web views add styles and classes when they change blocks or accept something dropped */
		dropNativeStyles() {
			this.root.querySelectorAll("[style],[class]").forEach((element) => {
				element.removeAttribute("style");
				element.removeAttribute("class");
				if (element.tagName === "SPAN" && element.attributes.length === 0) unwrap(element);
			});
		}
		onBeforeInput(event) {
			const format = NATIVE_FORMATS[event.inputType];
			if (format) {
				event.preventDefault();
				this.toggle(format);
			} else if (event.inputType === "historyUndo" || event.inputType === "historyRedo") {
				event.preventDefault();
				if (event.inputType === "historyUndo") this.undo();
				else this.redo();
			}
		}
		onInput(event) {
			if (this.composing || event.isComposing) return;
			const kind = event.inputType ?? "";
			if (kind.startsWith("insertFrom")) this.cleanAll();
			const continues = kind === this.lastInput && (kind === "insertText" || kind.startsWith("delete"));
			this.lastInput = kind;
			if (!continues) this.lastTyping = 0;
			this.commit(true);
		}
		cleanAll() {
			const caret = readCaret(this.root, this.range);
			const clean = cleanNoteHtml(this.root.innerHTML);
			if (clean === this.root.innerHTML) return;
			this.root.innerHTML = clean;
			if (caret) this.select(caretToRange(this.root, caret));
		}
		onKeyDown(event) {
			if (event.isComposing) return;
			const key = event.key.toLowerCase();
			if ((event.metaKey || event.ctrlKey) && !event.altKey) {
				const format = event.shiftKey ? SHIFT_SHORTCUTS[key] : SHORTCUTS[key];
				if (format) this.toggle(format);
				else if (key === "z") event.shiftKey ? this.redo() : this.undo();
				else if (key === "y" && !event.shiftKey) this.redo();
				else if (key === "k" && !event.shiftKey && this.options.onLinkRequest) this.options.onLinkRequest();
				else return;
				event.preventDefault();
				return;
			}
			if (event.key === "Enter" && !event.shiftKey) this.enterInCode(event);
		}
		/** In a block of code a new line stays in the block; on an empty last line it goes out of it */
		enterInCode(event) {
			const code = this.range && closestFormat(this.root, this.range.startContainer, "code");
			if (!code || !this.range) return;
			event.preventDefault();
			const range = this.range;
			range.deleteContents();
			const rest = this.document.createRange();
			rest.setStart(range.endContainer, range.endOffset);
			rest.setEndAfter(code.lastChild ?? code);
			const isLast = rest.toString() === "";
			const before = this.document.createRange();
			before.setStart(code, 0);
			before.setEnd(range.startContainer, range.startOffset);
			const written = before.cloneContents();
			const lastWritten = Array.from(written.childNodes).filter((node) => node.textContent !== "" || node.nodeName === "BR").pop();
			if (isLast && lastWritten?.nodeName === "BR") {
				while (code.lastChild && (code.lastChild.nodeName === "BR" || code.lastChild.textContent === "")) code.lastChild.remove();
				if (!code.querySelector("br")) code.append(this.document.createElement("br"));
				const line = this.document.createElement("div");
				line.append(this.document.createElement("br"));
				code.after(line);
				const caret = this.document.createRange();
				caret.setStart(line, 0);
				this.select(caret);
			} else {
				const line = this.document.createElement("br");
				range.insertNode(line);
				let next = line.nextSibling;
				while (next?.nodeType === Node.TEXT_NODE && next.length === 0) next = next.nextSibling;
				if (!next) line.after(this.document.createElement("br"));
				this.caretAfter(line);
			}
			this.commit(false);
		}
		onPaste(event) {
			const data = event.clipboardData;
			if (!data) return;
			const html = data.getData("text/html");
			const text = data.getData("text/plain");
			if (!html && !text) return;
			event.preventDefault();
			this.change((range) => {
				const inCode = closestFormat(this.root, range.startContainer, "code") !== null;
				const holder = this.document.createElement("div");
				if (html && !inCode) holder.innerHTML = cleanNoteHtml(html).replace(/^\s+|\s+$/g, "");
				else text.replace(/\r\n?/g, "\n").split("\n").forEach((line, index) => {
					if (index > 0) holder.append(this.document.createElement("br"));
					holder.append(line);
				});
				if (!html && normalizeLink(text) && /^https?:\/\/\S+$/.test(text.trim())) {
					const link = createFormatElement(this.document, "link", text.trim());
					link.textContent = text.trim();
					holder.replaceChildren(link);
				}
				const nodes = Array.from(holder.childNodes);
				if (nodes.length === 0) return;
				range.deleteContents();
				range.insertNode(this.fragment(nodes));
				this.caretAfter(nodes[nodes.length - 1]);
			});
		}
		fragment(nodes) {
			const fragment = this.document.createDocumentFragment();
			fragment.append(...nodes);
			return fragment;
		}
		onClick(event) {
			const link = event.target?.closest?.("a[href]");
			if (!link || !this.root.contains(link)) return;
			event.preventDefault();
			if (!this.root.isContentEditable || event.metaKey || event.ctrlKey) this.options.onOpenLink?.(link.getAttribute("href"));
		}
	};

// ../../../../../../..packages/core/src/page-address.ts
	const GLOBAL_KEY = "**global";
	const isOff = (value) => value === false || value === "no" || value === void 0;
	function splitAddress(address) {
		const [protocol, afterProtocol = ""] = address.split(":");
		return {
			protocol,
			rest: afterProtocol.startsWith("//") ? afterProtocol.slice(2) : afterProtocol
		};
	}
	/** Only the pages of the web can have notes */
	function isWebAddress(address) {
		return /^https?:\/\/[^/\s]+/i.test(address);
	}
	function getDomainKey(address) {
		const { protocol, rest } = splitAddress(address);
		return `${protocol}://${rest.split("/")[0]}`;
	}
	function getPageKey(address, settings = {}) {
		const { protocol, rest } = splitAddress(address);
		let page = rest;
		if (isOff(settings["consider-sections"])) page = page.split("#")[0];
		if (isOff(settings["consider-parameters"])) page = page.split("?")[0];
		return `${protocol}://${page}`;
	}
	function getNoteKind(key, entry) {
		if (key === "**global") return "global";
		if (key.endsWith("/*")) return "subdomain";
		if (entry?.type === 2 || entry?.domain) return "page";
		if (entry?.type === 1) return "domain";
		return /^[^:]+:\/\/[^/]+\/?$/.test(key) ? "domain" : "page";
	}
	/** "https://www.example.com/a" -> "example.com": the name under which the notes of a site are grouped */
	function getSiteName(key) {
		if (key === "**global") return "";
		return key.replace(/^[^:]*:\/\//, "").split(/[/?#]/)[0].replace(/^www\./, "").toLowerCase();
	}
	/** The address as it is shown: without protocol, "www." and final slash */
	function getDisplayAddress(key) {
		return key === "**global" ? "" : key.replace(/^[^:]*:\/\/(www\.)?/, "").replace(/\/$/, "");
	}

// ../../../../../../..packages/core/src/ids.ts
/** Random identifier of a note or of a screenshot, same form as the ones of the add-on (UUID version 4) */
	function createId() {
		const bytes = crypto.getRandomValues(/* @__PURE__ */ new Uint8Array(16));
		bytes[6] = bytes[6] & 15 | 64;
		bytes[8] = bytes[8] & 63 | 128;
		const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, "0")).join("");
		return [
			hex.slice(0, 8),
			hex.slice(8, 12),
			hex.slice(12, 16),
			hex.slice(16, 20),
			hex.slice(20)
		].join("-");
	}

exports.NoteEditor = NoteEditor;
exports.SIMPLE_FORMATS = SIMPLE_FORMATS;
exports.TEXT_COLORS = TEXT_COLORS;
exports.cleanNoteHtml = cleanNoteHtml;
exports.createId = createId;
exports.getDisplayAddress = getDisplayAddress;
exports.getDomainKey = getDomainKey;
exports.getNoteKind = getNoteKind;
exports.getPageKey = getPageKey;
exports.getSiteName = getSiteName;
exports.isWebAddress = isWebAddress;
exports.normalizeLink = normalizeLink;
exports.noteHtmlToText = noteHtmlToText;
return exports;
})({});