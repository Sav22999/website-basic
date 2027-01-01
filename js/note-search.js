/**
 * The search with rules, the same in every product of Notefox. Nothing here knows the page: see js/notes.js.
 *
 * A term is {text, words, mode, where}. All its words must be there, in any order, whatever their case and accents.
 * - mode: "any", at least one of the terms with this rule is there; "must", always there; "not", never there
 * - where: "all"; "note", so title, text, address, folder, tags and date; "page", only the text of the page saved
 *   with the note
 */
window.NotefoxSearch = (function () {
    "use strict";

    // the signs which phones and word processors write in place of a minus are good too
    var SIGNS = /^([+\-\u2010-\u2015\u2212\uff0b\uff0d])(?=\S)/;
    var PHRASE = 140;

    /** Lower case and without accents: "perche" finds "Perché". In Greek the last sigma is a sigma. */
    function fold(text) {
        return text.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().replace(/ς/g, "σ");
    }

    function wordsOf(text) {
        return fold(text).split(/\s+/).filter(Boolean);
    }

    /** "+word" must be there, "-word" must not. A sign alone, or before a space, is normal text. Null: nothing is written. */
    function readTerm(text) {
        var clean = text.trim().replace(/\s+/g, " ");
        var sign = (SIGNS.exec(clean) || [])[1];
        var name = sign ? clean.slice(1) : clean;
        var words = wordsOf(name);
        if (words.length === 0) return null;
        return {text: name, words: words, mode: !sign ? "any" : sign === "+" || sign === "\uff0b" ? "must" : "not", where: "all"};
    }

    /** The same words with another case, other accents or other spaces are the same term. */
    function isSameTerm(a, b) {
        return a.words.join(" ") === b.words.join(" ");
    }

    /** texts: {note, page}, already folded. */
    function has(texts, term) {
        return term.words.every(function (word) {
            return term.where !== "page" && texts.note.indexOf(word) !== -1 || term.where !== "note" && texts.page.indexOf(word) !== -1;
        });
    }

    function matches(texts, terms) {
        var any = terms.filter(function (term) {
            return term.mode === "any";
        });
        return terms.every(function (term) {
            return term.mode === "any" || has(texts, term) === (term.mode === "must");
        }) && (any.length === 0 || any.some(function (term) {
            return has(texts, term);
        }));
    }

    /** The words to mark: never the ones which must not be there, nor the ones looked for only elsewhere. */
    function wordsToMark(terms, elsewhere) {
        return Array.from(new Set(terms.reduce(function (words, term) {
            return term.mode === "not" || term.where === elsewhere ? words : words.concat(term.words);
        }, [])));
    }

    /** Where the words are in a text, as [start, end], in order and without overlaps. */
    function findWords(text, words) {
        if (words.length === 0 || !text) return [];
        var folded = fold(text);
        var places = null;
        // a letter can become more than one, or none: each one remembers its place. Nearly every text does not need it
        if (folded.length !== text.length || /[\u0300-\u036f]/.test(text)) {
            folded = "";
            places = [];
            var place = 0;
            Array.from(text).forEach(function (letter) {
                var simple = fold(letter);
                for (var i = 0; i < simple.length; i++) places.push(place);
                folded += simple;
                place += letter.length;
            });
        }

        function endOf(index) {
            var next = index + 1;
            if (!places) return next;
            while (next < places.length && places[next] === places[index]) next++;
            return next < places.length ? places[next] : text.length;
        }

        var found = [];
        words.forEach(function (word) {
            for (var at = folded.indexOf(word); at !== -1; at = folded.indexOf(word, at + word.length)) {
                found.push([places ? places[at] : at, endOf(at + word.length - 1)]);
            }
        });
        return found.sort(function (a, b) {
            return a[0] - b[0];
        }).reduce(function (ranges, range) {
            var last = ranges[ranges.length - 1];
            if (last && range[0] <= last[1]) last[1] = Math.max(last[1], range[1]);
            else ranges.push(range);
            return ranges;
        }, []);
    }

    /**
     * When a word is only in the saved page: the phrase of the page which has it, on one line. Without it nobody
     * would understand why the note is in the list. page: the text as it was saved.
     */
    function findPhrase(texts, page, terms) {
        var word = null;
        terms.some(function (term) {
            if (term.mode === "not" || term.where === "note" || !has(texts, term)) return false;
            word = term.words.find(function (candidate) {
                return texts.note.indexOf(candidate) === -1;
            }) || null;
            return word !== null;
        });
        if (word === null) return null;
        var place = findWords(page, [word])[0] || [0, 0];
        // from the end of the phrase before to the end of this one, and not more than a line or two
        var before = page.slice(Math.max(0, place[0] - PHRASE), place[0]);
        var previous = /^[\s\S]*(?:[.!?。！？]\s|\n)/.exec(before);
        var rest = /^[\s\S]*?(?=[.!?。！？](?:\s|$)|\n|$)/.exec(page.slice(place[1], place[1] + PHRASE * 2));
        var line = page.slice(place[0] - before.length + (previous ? previous[0].length : 0), place[1] + rest[0].length).replace(/\s+/g, " ").trim();
        if (line.length <= PHRASE) return line;
        var at = Math.max(0, (findWords(line, [word])[0] || [0])[0] - Math.round(PHRASE / 3));
        var cut = at === 0 ? 0 : line.indexOf(" ", at) + 1;
        return (cut > 0 ? "…" : "") + line.slice(cut, cut + PHRASE).trim() + (cut + PHRASE < line.length ? "…" : "");
    }

    return {fold: fold, wordsOf: wordsOf, readTerm: readTerm, isSameTerm: isSameTerm, matches: matches, wordsToMark: wordsToMark, findWords: findWords, findPhrase: findPhrase};
}());
