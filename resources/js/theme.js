/**
 * TES Group — always use light theme (dark mode toggle removed from UI).
 */
export function initTheme() {
    const root = document.documentElement;
    root.classList.remove('dark');
    localStorage.setItem('tes-theme', 'light');
}
