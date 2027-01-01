document.querySelectorAll('[data-menu-toggle]').forEach((button) => {
    const menu = document.getElementById(button.getAttribute('aria-controls'));

    button.addEventListener('click', () => {
        const isHidden = menu.classList.toggle('hidden');
        button.setAttribute('aria-expanded', String(!isHidden));
    });
});

document.querySelectorAll('[data-autosubmit]').forEach((input) => {
    input.addEventListener('change', () => input.form.requestSubmit());
});

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

/* El servidor controla el tiempo; este contador solo lo muestra y envía lo respondido al terminar. */
const timer = document.querySelector('[data-seconds-left]');

if (timer) {
    const deadline = Date.now() + Number(timer.dataset.secondsLeft) * 1000;
    const form = document.getElementById('exam-form');

    const tick = () => {
        const left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
        timer.textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;

        if (left === 0) {
            clearInterval(interval);
            const field = document.createElement('input');
            field.type = 'hidden';
            field.name = 'go';
            field.value = 'finish';
            form.append(field);
            form.submit();
        }
    };

    const interval = setInterval(tick, 1000);
    tick();
}
