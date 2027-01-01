/* Top bar: theme, languages and menu on the phone. Also what more than one page needs. */
(function () {
    const root = document.documentElement;
    const save = (key, value) => { try { localStorage.setItem(key, value); } catch (e) { /* storage blocked: the choice lasts for this page */ } };
    const forget = (key) => { try { localStorage.removeItem(key); } catch (e) { /* storage blocked: nothing was saved */ } };

    // Theme: "auto" follows the device and is the default, so only the other two are saved
    const theme = document.getElementById('theme');
    const device = matchMedia('(prefers-color-scheme: dark)');
    const showTheme = () => {
        const pick = root.dataset.pick;
        root.dataset.theme = pick !== 'auto' ? pick : device.matches ? 'dark' : 'light';
        theme.querySelectorAll('button').forEach((button) => {
            const on = button.dataset.themePick === pick;
            button.setAttribute('aria-pressed', String(on));
            if (on) theme.querySelector('summary').setAttribute('aria-label', theme.querySelector('summary').dataset.label.replace('{name}', button.textContent.trim()));
        });
    };
    theme.addEventListener('click', (e) => {
        const button = e.target.closest('button');
        if (!button) return;
        root.dataset.pick = button.dataset.themePick;
        if (root.dataset.pick === 'auto') forget('theme'); else save('theme', root.dataset.pick);
        showTheme();
        theme.open = false;
        theme.querySelector('summary').focus();
    });
    device.addEventListener('change', showTheme);
    showTheme();

    const lang = document.getElementById('lang');
    const nav = document.getElementById('nav');
    const burger = document.getElementById('burger');
    const openMenu = (open) => {
        nav.classList.toggle('open', open);
        burger.setAttribute('aria-expanded', String(open));
    };
    burger.addEventListener('click', () => openMenu(!nav.classList.contains('open')));
    // One menu open at a time
    const drops = [theme, lang];
    drops.forEach((drop) => drop.addEventListener('toggle', () => {
        if (!drop.open) return;
        openMenu(false);
        drops.forEach((other) => { if (other !== drop) other.open = false; });
    }));
    // The language chosen here also applies to the addresses without a language (see include/layout.php)
    lang.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => save('lang', a.hreflang)));
    document.addEventListener('click', (e) => drops.forEach((drop) => { if (drop.open && !drop.contains(e.target)) drop.open = false; }));
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        drops.forEach((drop) => { if (drop.open) { drop.open = false; drop.querySelector('summary').focus(); } });
        if (nav.classList.contains('open')) { openMenu(false); burger.focus(); }
    });
})();

const site = {
    /* Shows the text of an element with the words found highlighted; returns how many they are. */
    highlight(element, query) {
        const text = element.dataset.text ?? (element.dataset.text = element.textContent);
        const low = text.toLocaleLowerCase();
        const words = query.trim().toLocaleLowerCase();
        element.textContent = '';
        let from = 0, found = 0;
        if (words) {
            for (let at = low.indexOf(words); at !== -1; at = low.indexOf(words, from)) {
                const mark = document.createElement('mark');
                mark.className = 'hit';
                mark.textContent = text.slice(at, at + words.length);
                element.append(text.slice(from, at), mark);
                from = at + words.length;
                found += 1;
            }
        }
        element.append(text.slice(from));
        return found;
    },

    /* "1 result", "3 results" in the language of the page; the forms are in data-forms. */
    count(element, n) {
        const forms = JSON.parse(element.dataset.forms);
        const form = forms[new Intl.PluralRules(document.documentElement.lang).select(n)] ?? forms.other ?? Object.values(forms).pop();
        element.textContent = form.replace('{n}', n);
    }
};
