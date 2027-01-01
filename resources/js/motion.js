/*
 * Animaciones del sitio. Son un añadido: si la persona pidió reducir el movimiento,
 * o el navegador no tiene lo necesario, no se oculta ni se mueve nada.
 */
const allowsMotion = window.matchMedia('(prefers-reduced-motion: no-preference)').matches;

const whenVisible = (elements, onVisible, margin = '0px 0px -8% 0px') => {
    const observer = new IntersectionObserver((entries) => {
        entries
            .filter((entry) => entry.isIntersecting)
            .forEach((entry, position) => {
                observer.unobserve(entry.target);
                onVisible(entry.target, position);
            });
    }, { rootMargin: margin });

    elements.forEach((element) => observer.observe(element));
};

/* Sombra del encabezado al desplazarse */
const header = document.querySelector('[data-header]');

if (header) {
    const markScrolled = () => header.toggleAttribute('data-scrolled', window.scrollY > 8);

    window.addEventListener('scroll', markScrolled, { passive: true });
    markScrolled();
}

if (allowsMotion && 'IntersectionObserver' in window) {
    /* Solo se oculta lo que todavía no se ve, para que nada parpadee al cargar. */
    const fold = window.innerHeight * 0.92;
    const waiting = [...document.querySelectorAll('[data-reveal], [data-reveal-children] > *')]
        .filter((element) => element.getBoundingClientRect().top > fold);

    waiting.forEach((element) => element.classList.add('reveal-wait'));
    whenVisible(waiting, (element, position) => {
        element.style.setProperty('--reveal-delay', `${Math.min(position, 8) * 80}ms`);
        element.classList.replace('reveal-wait', 'reveal-in');
    });

    /* Cifras que cuentan hasta su valor */
    whenVisible([...document.querySelectorAll('[data-count]')], (element) => {
        const target = Number(element.textContent.trim());

        if (!Number.isFinite(target) || target === 0) {
            return;
        }

        const start = performance.now();
        const duration = 900;
        const step = (now) => {
            const progress = Math.min(1, (now - start) / duration);
            element.textContent = String(Math.round(target * (1 - (1 - progress) ** 3)));

            if (progress < 1) {
                requestAnimationFrame(step);
            }
        };

        element.textContent = '0';
        requestAnimationFrame(step);
    }, '0px');

    /* Celebración al aprobar */
    const stage = document.querySelector('[data-celebrate]');

    if (stage) {
        const colors = ['#08478a', '#0b6b4f', '#1c396b', '#e9f0f8', '#f2b84b'];

        for (let piece = 0; piece < 36; piece++) {
            const confetti = document.createElement('span');
            const angle = Math.random() * Math.PI * 2;
            const distance = 120 + Math.random() * 260;

            confetti.className = 'confetti';
            confetti.setAttribute('aria-hidden', 'true');
            confetti.style.background = colors[piece % colors.length];
            confetti.style.setProperty('--x', `${Math.cos(angle) * distance}px`);
            confetti.style.setProperty('--y', `${Math.sin(angle) * distance * 0.6 + 140}px`);
            confetti.style.setProperty('--turn', `${Math.random() * 720 - 360}deg`);
            confetti.style.setProperty('--delay', `${300 + Math.random() * 250}ms`);
            confetti.addEventListener('animationend', () => confetti.remove());
            stage.append(confetti);
        }
    }
}

/** Resalta un elemento que acaba de cambiar, por ejemplo el total del pago. */
export const flash = (element) => {
    if (!element || !allowsMotion) {
        return;
    }

    element.classList.remove('flash');
    element.getBoundingClientRect();
    element.classList.add('flash');
};
