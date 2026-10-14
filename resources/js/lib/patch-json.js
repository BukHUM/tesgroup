/** Fire-and-forget PATCH with CSRF for saving UI preferences (sidebar, panels). */
export default function patchJson(url, body) {
    if (!url) return Promise.resolve()

    return fetch(url, {
        method: 'PATCH',
        keepalive: true,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        },
        body: JSON.stringify(body),
    }).catch(() => {}) // UI already updated; the next change saves again
}
