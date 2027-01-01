/* Typeface: the text to try grows with what is written and with the chosen size. */
(function () {
    const text = document.getElementById('try');
    const size = document.getElementById('size');
    const out = document.getElementById('size-out');
    const grow = () => {
        text.style.height = 'auto';
        text.style.height = text.scrollHeight + text.offsetHeight - text.clientHeight + 'px';
    };
    const show = () => {
        text.style.fontSize = size.value + 'px';
        out.textContent = size.value + ' px';
        grow();
    };
    if (matchMedia('(max-width: 719px)').matches) size.value = 64;
    size.closest('label').hidden = false;
    size.addEventListener('input', show);
    text.addEventListener('input', grow);
    addEventListener('resize', grow);
    show();
    document.fonts.ready.then(grow);
})();
