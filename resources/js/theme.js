/**
 * TES Group theme — light / dark, persisted in localStorage.
 */
export function initTheme() {
    const root = document.documentElement;
    const stored = localStorage.getItem('tes-theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

    function apply(mode) {
        root.classList.add('theme-transitioning');
        if (mode === 'dark') {
            root.classList.add('dark');
        } else {
            root.classList.remove('dark');
        }
        localStorage.setItem('tes-theme', mode);
        updateToggleButtons(mode);
        window.dispatchEvent(new CustomEvent('tes-theme-change', { detail: { mode } }));
        setTimeout(() => root.classList.remove('theme-transitioning'), 350);
    }

    function updateToggleButtons(mode) {
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            const icon = btn.querySelector('[data-theme-icon]');
            if (!icon) return;
            if (mode === 'dark') {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
                btn.setAttribute('aria-label', 'สลับเป็นโหมดสว่าง');
                btn.setAttribute('title', 'โหมดสว่าง');
            } else {
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon');
                btn.setAttribute('aria-label', 'สลับเป็นโหมดมืด');
                btn.setAttribute('title', 'โหมดมืด');
            }
        });
    }

    const initial = stored === 'dark' || stored === 'light'
        ? stored
        : (prefersDark ? 'dark' : 'light');
    apply(initial);

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const next = root.classList.contains('dark') ? 'light' : 'dark';
            apply(next);
        });
    });
}
