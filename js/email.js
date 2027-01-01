/* Contact form: the same checks as include/contact.php, before sending. */
(function () {
    const form = document.getElementById('contact');
    const byId = (id) => document.getElementById(id);
    let verified = false;
    byId('browser_lang').value = navigator.language || '';

    const topic = () => form.querySelector('[name=topic]:checked')?.value ?? '';
    const showOther = () => byId('other').toggleAttribute('data-closed', topic() !== 'other');

    const show = (id, text) => {
        const message = byId(id + '-error');
        message.hidden = !text;
        message.querySelector('span').textContent = text;
        if (id === 'altcha') byId(id).toggleAttribute('data-bad', Boolean(text));
        else if (id !== 'topic') byId(id).setAttribute('aria-invalid', String(Boolean(text)));
        if (!form.querySelector('.err:not([hidden])')) byId('summary').hidden = true;
    };

    form.addEventListener('input', (e) => { if (e.target.name !== 'topic' && byId(e.target.id + '-error')) show(e.target.id, ''); });
    form.querySelectorAll('[name=topic]').forEach((radio) => radio.addEventListener('change', () => { show('topic', ''); showOther(); }));
    form.querySelector('altcha-widget').addEventListener('statechange', (e) => {
        verified = e.detail.state === 'verified';
        if (verified) show('altcha', '');
    });

    form.addEventListener('submit', (e) => {
        const wrong = {};
        ['name', 'user_email', 'description'].forEach((id) => { if (!byId(id).value.trim()) wrong[id] = byId(id).dataset.empty; });
        if (!wrong.user_email && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(byId('user_email').value.trim())) wrong.user_email = byId('user_email').dataset.wrong;
        if (!topic()) wrong.topic = byId('topic').dataset.empty;
        if (topic() === 'other' && !byId('topic_other').value.trim()) wrong.topic_other = byId('topic_other').dataset.empty;
        if (!verified) wrong.altcha = byId('altcha').dataset.empty;

        const order = ['name', 'user_email', 'topic', 'topic_other', 'description', 'altcha'];
        order.forEach((id) => show(id, wrong[id] ?? ''));
        const first = order.find((id) => wrong[id]);
        if (!first) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        byId('summary').textContent = byId('summary').dataset.text;
        byId('summary').hidden = false;
        const field = byId(first);
        (field.matches('input, textarea') ? field : field.querySelector('input'))?.focus();
    }, true);
})();
