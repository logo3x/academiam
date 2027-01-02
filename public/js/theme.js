/*
 * Aplica el modo claro u oscuro antes de pintar la página, para que no parpadee.
 * Usa la misma preferencia que el panel de administración.
 */
(function () {
    var mode = 'system';

    try {
        mode = localStorage.getItem('filament:theme:mode') || 'system';
    } catch (error) {}

    var isDark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);

    document.documentElement.classList.toggle('dark', isDark);
})();
