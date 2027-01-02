import { flash } from './motion';

/* Los eventos se delegan en el documento porque la página de pago reemplaza parte de su contenido. */
const closest = (event, selector) => (event.target instanceof Element ? event.target.closest(selector) : null);

/* Menú del celular */
const menuButton = document.querySelector('[data-menu-toggle]');

if (menuButton) {
    const menu = document.getElementById(menuButton.getAttribute('aria-controls'));
    const toggleMenu = (open) => {
        menu.classList.toggle('hidden', !open);
        menuButton.setAttribute('aria-expanded', String(open));
        menuButton.textContent = open ? 'Cerrar' : 'Menú';
    };

    menuButton.addEventListener('click', () => toggleMenu(menuButton.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menuButton.getAttribute('aria-expanded') === 'true') {
            toggleMenu(false);
            menuButton.focus();
        }
    });
}

/* Modo claro u oscuro. La preferencia es la misma del panel de administración. */
const themeToggle = document.querySelector('[data-theme-toggle]');

if (themeToggle) {
    const root = document.documentElement;
    const reflect = () => themeToggle.setAttribute('aria-pressed', String(root.classList.contains('dark')));

    themeToggle.addEventListener('click', () => {
        const isDark = root.classList.toggle('dark');

        try {
            localStorage.setItem('filament:theme:mode', isDark ? 'dark' : 'light');
        } catch {
            /* Sin almacenamiento el cambio dura hasta salir de la página. */
        }

        reflect();
    });
    reflect();
}

/* Tras un envío con errores, el foco va al primer campo por corregir. */
document.querySelector('main [aria-invalid="true"]')?.focus();

/* Mostrar u ocultar la clave */
document.addEventListener('click', (event) => {
    const button = closest(event, '[data-password-toggle]');

    if (!button) {
        return;
    }

    const input = document.getElementById(button.getAttribute('aria-controls'));
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Ocultar' : 'Mostrar';
    button.setAttribute('aria-pressed', String(show));
});

/* Confirmación antes de acciones que no se pueden deshacer */
const confirmDialog = document.getElementById('confirm-dialog');

const askConfirmation = (message, onAccept) => {
    confirmDialog.querySelector('[data-confirm-message]').textContent = message;
    confirmDialog.returnValue = '';
    confirmDialog.addEventListener('close', () => confirmDialog.returnValue === 'accept' && onAccept(), { once: true });
    confirmDialog.showModal();
};

const pendingAnswers = (form) => {
    const current = form.querySelector('[name="options[]"]:checked') ? 0 : 1;

    return Number(form.dataset.pendingOthers) + current;
};

const confirmationMessage = (form, submitter) => {
    if (form.dataset.confirm) {
        return form.dataset.confirm;
    }

    if (submitter?.value !== 'finish' || form.dataset.pendingOthers === undefined) {
        return null;
    }

    const pending = pendingAnswers(form);

    if (pending === 0) {
        return 'Respondiste todas las preguntas. Al terminar no podrás cambiar las respuestas.';
    }

    return `Te ${pending === 1 ? 'falta 1 pregunta' : `faltan ${pending} preguntas`} por responder. Cuentan como incorrectas.`;
};

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.matches('[data-live]')) {
        event.preventDefault();
        refreshRegion(form);

        return;
    }

    if (form.method !== 'post') {
        return;
    }

    const message = form.dataset.confirmed ? null : confirmationMessage(form, event.submitter);

    if (message) {
        event.preventDefault();
        askConfirmation(message, () => {
            form.dataset.confirmed = 'true';
            form.requestSubmit(event.submitter);
        });

        return;
    }

    /* Un doble clic no debe crear dos órdenes. El navegador ya tomó los datos cuando esto se ejecuta. */
    setTimeout(() => {
        event.submitter?.setAttribute('data-loading', '');
        document.querySelectorAll('button').forEach((button) => {
            if (button.form === form) {
                button.disabled = true;
            }
        });
    });
});

window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('button:disabled').forEach((button) => (button.disabled = false));
        document.querySelectorAll('[data-loading]').forEach((button) => button.removeAttribute('data-loading'));
        document.querySelectorAll('form[data-confirmed]').forEach((form) => delete form.dataset.confirmed);
    }
});

/* Filtros y opciones que se aplican al cambiar */
document.addEventListener('change', (event) => {
    closest(event, '[data-autosubmit]')?.form.requestSubmit();
});

/*
 * Cambiar el destinatario, los cupos o el cupón actualiza el precio sin recargar la página,
 * para conservar lo que la persona ya escribió. Si algo falla, se navega de la forma normal.
 */
async function refreshRegion(form) {
    const region = document.getElementById(form.dataset.live);
    const url = `${form.action}?${new URLSearchParams(new FormData(form))}`;
    const typed = [...region.querySelectorAll('[data-keep] input, [data-keep] select')]
        .filter((field) => field.name && !['hidden', 'checkbox'].includes(field.type))
        .filter((field) => field.type !== 'radio' || field.checked);

    region.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(url, { headers: { Accept: 'text/html' } });
        const fresh = response.ok && !response.redirected
            ? new DOMParser().parseFromString(await response.text(), 'text/html').getElementById(region.id)
            : null;

        if (!fresh) {
            throw new Error('Respuesta inesperada');
        }

        /* Se lee aquí y no al empezar: durante el evento change el foco todavía está en tránsito. */
        const focused = document.activeElement;

        region.replaceChildren(...fresh.childNodes);
        history.replaceState(null, '', url);

        typed.forEach((field) => {
            const target = region.querySelector(
                field.type === 'radio'
                    ? `[data-keep] [name="${field.name}"][value="${field.value}"]`
                    : `[data-keep] [name="${field.name}"]`,
            );

            if (target) {
                field.type === 'radio' ? (target.checked = true) : (target.value = field.value);
            }
        });

        const focusSelector = focused?.id
            ? `#${focused.id}`
            : `[name="${focused?.name}"][value="${focused?.value}"]`;
        region.querySelector(focusSelector)?.focus({ preventScroll: true });
        region.removeAttribute('aria-busy');
        flash(region.querySelector('[data-live-summary]'));
        document.getElementById('live-status').textContent = region.querySelector('[data-live-summary]')?.dataset.liveSummary ?? '';
    } catch {
        window.location.assign(url);
    }
}

/* El servidor controla el tiempo; este contador solo lo muestra y envía lo respondido al terminar. */
const timer = document.querySelector('[data-seconds-left]');

if (timer) {
    const deadline = Date.now() + Number(timer.dataset.secondsLeft) * 1000;
    const form = document.getElementById('exam-form');
    const status = document.getElementById('live-status');

    const tick = () => {
        const left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
        timer.textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;

        if (left <= 60 && !timer.dataset.warned) {
            timer.dataset.warned = 'true';
            timer.parentElement.classList.add('bg-red-100', 'text-red-900', 'timer-urgent');
            status.textContent = 'Queda menos de un minuto.';
        }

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
