/**
 * HH:MM (24h) text inputs — auto-insert ":" so users only type digits (e.g. 0900 → 09:00).
 */

export const TIME_HHMM_SELECTOR = [
    '#time_in',
    '#time_out',
    '.collection-time-input',
    '.schedule-time-input',
    '[data-time-hhmm]',
].join(',');

function pad2(n) {
    return String(n).padStart(2, '0');
}

/**
 * Live mask while typing (partial values allowed).
 * @param {string} value
 * @returns {string}
 */
export function maskHhmmPartial(value) {
    const digits = String(value ?? '').replace(/\D/g, '').slice(0, 4);
    if (digits.length === 0) {
        return '';
    }
    if (digits.length <= 2) {
        return digits;
    }

    return `${digits.slice(0, 2)}:${digits.slice(2)}`;
}

/**
 * Full normalize / validate.
 * @param {string} val
 * @returns {string|null} '' if empty, "HH:MM" if valid, null if invalid
 */
export function normalizeHhmm(val) {
    const s = String(val ?? '').trim();
    if (s === '') {
        return '';
    }

    let m = s.match(/^(\d{1,2})\s*:\s*(\d{2})$/);
    if (m) {
        const h = parseInt(m[1], 10);
        const min = parseInt(m[2], 10);
        if (h >= 0 && h <= 23 && min >= 0 && min <= 59) {
            return `${pad2(h)}:${pad2(min)}`;
        }

        return null;
    }

    m = s.match(/^(\d{2})(\d{2})$/);
    if (m) {
        const h = parseInt(m[1], 10);
        const min = parseInt(m[2], 10);
        if (h >= 0 && h <= 23 && min >= 0 && min <= 59) {
            return `${pad2(h)}:${pad2(min)}`;
        }

        return null;
    }

    return null;
}

function digitCountBefore(str, pos) {
    return String(str).slice(0, Math.max(0, pos)).replace(/\D/g, '').length;
}

function caretFromDigitCount(str, count) {
    if (count <= 0) {
        return 0;
    }
    let seen = 0;
    for (let i = 0; i < str.length; i++) {
        if (/\d/.test(str[i])) {
            seen += 1;
            if (seen === count) {
                return i + 1;
            }
        }
    }

    return str.length;
}

/**
 * @param {HTMLInputElement} input
 */
export function applyHhmmMask(input) {
    const old = input.value;
    const masked = maskHhmmPartial(old);
    if (masked === old) {
        return;
    }

    const digitsBefore = digitCountBefore(old, input.selectionStart ?? old.length);
    input.value = masked;
    const next = caretFromDigitCount(masked, digitsBefore);
    try {
        input.setSelectionRange(next, next);
    } catch {
        // ignore (input not focused / unsupported)
    }
}

/**
 * @param {HTMLInputElement} input
 */
export function normalizeHhmmInputOnBlur(input) {
    const raw = input.value.trim();
    if (raw === '') {
        input.classList.remove('border-red-500');
        return;
    }

    const normalized = normalizeHhmm(raw);
    if (normalized === null) {
        input.classList.add('border-red-500');
    } else {
        input.value = normalized;
        input.classList.remove('border-red-500');
    }
}

function isTimeHhmmInput(el) {
    return el instanceof HTMLInputElement && el.matches(TIME_HHMM_SELECTOR);
}

let initialized = false;

export function initTimeHhmmMask() {
    if (initialized || typeof document === 'undefined') {
        return;
    }
    initialized = true;

    // Capture so mask runs before page scripts that sync state from input.value
    document.addEventListener(
        'input',
        (e) => {
            if (isTimeHhmmInput(e.target)) {
                applyHhmmMask(e.target);
            }
        },
        true,
    );

    // focusout bubbles (blur does not)
    document.addEventListener('focusout', (e) => {
        if (isTimeHhmmInput(e.target)) {
            normalizeHhmmInputOnBlur(e.target);
        }
    });
}
