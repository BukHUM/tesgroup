/**
 * Format dates in the user's local timezone (avoid toISOString() UTC shift).
 */

export function dateToLocalIso(date) {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
}

export function localTodayIso() {
    return dateToLocalIso(new Date());
}

export function localYesterdayIso() {
    const d = new Date();
    d.setDate(d.getDate() - 1);
    return dateToLocalIso(d);
}

export function isoToDisplay(iso) {
    if (!iso || iso.length < 10) {
        return '';
    }
    const parts = iso.substring(0, 10).split('-');
    if (parts.length !== 3) {
        return '';
    }
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}
