/* Help: search in the questions and answers. */
(function () {
    const find = document.getElementById('find'), hits = document.getElementById('hits'), none = document.getElementById('none');
    const items = [...document.querySelectorAll('.qa')].map((box) => ({ box, texts: [box.querySelector('h2'), box.querySelector('p')], open: box.open }));
    let searching = false;
    find.addEventListener('input', () => {
        const query = find.value.trim();
        if (query && !searching) items.forEach((item) => { item.open = item.box.open; });
        let found = 0;
        items.forEach((item) => {
            const match = item.texts.map((text) => site.highlight(text, query)).some(Boolean);
            item.box.hidden = Boolean(query) && !match;
            item.box.open = query ? match : item.open;
            if (match) found += 1;
        });
        searching = Boolean(query);
        if (query) site.count(hits, found); else hits.textContent = '';
        none.hidden = !query || found > 0;
        if (!none.hidden) {
            const [before, after] = none.dataset.text.split('{q}');
            none.innerHTML = before + '<span></span>' + after;
            none.querySelector('span').textContent = query;
        }
    });
})();
