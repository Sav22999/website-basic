/* Home: the sheet number in the top bar and the small PDF reader to try. */
(function () {
    const count = document.getElementById('count');
    const sheets = [...document.querySelectorAll('[data-sheet]')];
    const showSheet = () => {
        const middle = innerHeight / 2;
        const current = sheets.filter((sheet) => sheet.getBoundingClientRect().top <= middle).pop() ?? sheets[0];
        count.textContent = current.dataset.sheet + '/' + sheets.length;
    };
    addEventListener('scroll', showSheet, { passive: true });
    showSheet();

    const byId = (id) => document.getElementById(id);
    const find = byId('find'), hits = byId('hits'), paper = byId('paper'), zoom = byId('zoom');
    const lines = [...byId('document').children];
    const search = () => {
        const found = lines.reduce((sum, line) => sum + site.highlight(line, find.value), 0);
        if (find.value.trim()) site.count(hits, found); else hits.textContent = '';
    };
    find.addEventListener('input', search);
    search();

    const steps = [75, 100, 125, 150, 200];
    let step = 1;
    const zoomBy = (change) => () => {
        step = Math.min(steps.length - 1, Math.max(0, step + change));
        zoom.textContent = steps[step] + '%';
        paper.style.setProperty('--zoom', steps[step] / 100);
    };
    byId('zoom-in').addEventListener('click', zoomBy(1));
    byId('zoom-out').addEventListener('click', zoomBy(-1));

    const press = (button) => {
        const on = button.getAttribute('aria-pressed') !== 'true';
        button.setAttribute('aria-pressed', String(on));
        return on;
    };
    byId('paper-night').addEventListener('click', (e) => paper.classList.toggle('dark', press(e.currentTarget)));
    byId('mark').addEventListener('click', (e) => byId('ribbon').toggleAttribute('hidden', !press(e.currentTarget)));
})();
