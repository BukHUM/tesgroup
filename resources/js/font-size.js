/**
 * TES Group — typography scale via --tes-font-scale (Tailwind text-* only).
 * Layout spacing (padding, width, etc.) is not scaled.
 */
export const FONT_SCALE_LEVELS = [0.875, 0.9375, 1, 1.0625, 1.125, 1.1875, 1.25];

export const FONT_SCALE_DEFAULT_INDEX = 2;

const STORAGE_KEY = 'tes-font-scale-index';

function clampIndex(index) {
    return Math.max(0, Math.min(FONT_SCALE_LEVELS.length - 1, index));
}

function readStoredIndex() {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (raw === null || raw === '') {
        return FONT_SCALE_DEFAULT_INDEX;
    }
    const parsed = parseInt(raw, 10);
    if (Number.isNaN(parsed) || parsed < 0 || parsed >= FONT_SCALE_LEVELS.length) {
        return FONT_SCALE_DEFAULT_INDEX;
    }

    return parsed;
}

export function applyFontScaleIndex(index, { animate = true } = {}) {
    const root = document.documentElement;
    const safeIndex = clampIndex(index);
    const scale = FONT_SCALE_LEVELS[safeIndex];

    root.style.setProperty('--tes-font-scale', String(scale));
    localStorage.setItem(STORAGE_KEY, String(safeIndex));
    updateFontScaleControls(safeIndex);

    window.dispatchEvent(new CustomEvent('tes-font-scale-change', {
        detail: { index: safeIndex, scale },
    }));

    return safeIndex;
}

export function updateFontScaleControls(index) {
    const safeIndex = clampIndex(index);
    const scale = FONT_SCALE_LEVELS[safeIndex];
    const percent = Math.round(scale * 100);

    document.querySelectorAll('[data-font-size-label]').forEach((el) => {
        el.textContent = `${percent}%`;
    });

    document.querySelectorAll('[data-font-decrease]').forEach((btn) => {
        const disabled = safeIndex <= 0;
        btn.disabled = disabled;
        btn.setAttribute('aria-disabled', disabled ? 'true' : 'false');
        btn.classList.toggle('is-disabled', disabled);
    });

    document.querySelectorAll('[data-font-increase]').forEach((btn) => {
        const disabled = safeIndex >= FONT_SCALE_LEVELS.length - 1;
        btn.disabled = disabled;
        btn.setAttribute('aria-disabled', disabled ? 'true' : 'false');
        btn.classList.toggle('is-disabled', disabled);
    });

    document.querySelectorAll('[data-font-reset]').forEach((btn) => {
        const isDefault = safeIndex === FONT_SCALE_DEFAULT_INDEX;
        btn.disabled = isDefault;
        btn.setAttribute('aria-disabled', isDefault ? 'true' : 'false');
        btn.classList.toggle('is-disabled', isDefault);
    });
}

export function initFontSize() {
    let currentIndex = applyFontScaleIndex(readStoredIndex(), { animate: false });

    document.querySelectorAll('[data-font-decrease]').forEach((btn) => {
        btn.addEventListener('click', () => {
            currentIndex = applyFontScaleIndex(currentIndex - 1);
        });
    });

    document.querySelectorAll('[data-font-increase]').forEach((btn) => {
        btn.addEventListener('click', () => {
            currentIndex = applyFontScaleIndex(currentIndex + 1);
        });
    });

    document.querySelectorAll('[data-font-reset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            currentIndex = applyFontScaleIndex(FONT_SCALE_DEFAULT_INDEX);
        });
    });
}

/** For inline &lt;head&gt; — avoids flash before app.js loads */
export function fontScaleBootstrapScript() {
    const levels = FONT_SCALE_LEVELS.join(',');

    return `(function(){var L=[${levels}],k='${STORAGE_KEY}',i=parseInt(localStorage.getItem(k),10);if(!isNaN(i)&&L[i]!=null){document.documentElement.style.setProperty('--tes-font-scale',L[i]);}})();`;
}
