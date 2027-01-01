/* News: open and close the years, show one kind of change only. */
(function () {
    const years = [...document.querySelectorAll('.year')];
    const open = (year, on) => {
        year.classList.toggle('shut', !on);
        year.querySelector('.yb').setAttribute('aria-expanded', String(on));
    };
    years.forEach((year) => year.querySelector('.yb').addEventListener('click', () => open(year, year.classList.contains('shut'))));

    const filters = [...document.querySelectorAll('#filters button')];
    filters.forEach((filter) => filter.addEventListener('click', () => {
        const type = filter.dataset.type;
        filters.forEach((other) => other.setAttribute('aria-pressed', String(other === filter)));
        years.forEach((year, i) => {
            let shown = 0;
            year.querySelectorAll('.rel').forEach((release) => {
                let lines = 0;
                release.querySelectorAll('li').forEach((line) => {
                    line.hidden = Boolean(type) && line.dataset.type !== type;
                    if (!line.hidden) lines += 1;
                });
                release.hidden = lines === 0;
                if (lines) shown += 1;
            });
            year.hidden = shown === 0;
            year.querySelectorAll('[data-forms]').forEach((label) => site.count(label, shown));
            open(year, Boolean(type) || i === 0);
        });
    }));
})();
