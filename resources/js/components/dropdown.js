/**
 * Accessible menu button (x-data="dropdown"), used by <x-user-menu>. CSP-safe.
 * Needs x-ref="button" and x-ref="menu" (items with role="menuitem").
 * Click toggles · first item focused on open · ↑/↓ move · Esc closes and refocuses the button ·
 * click outside / Tab closes.
 *
 *   import dropdown from './components/dropdown'
 *   Alpine.data('dropdown', dropdown)
 */
export default () => ({
    open: false,

    toggle() {
        this.open ? this.close() : this.show()
    },

    show() {
        this.open = true
        this.$nextTick(() => this.items()[0]?.focus())
    },

    close() {
        if (!this.open) return
        this.open = false
        this.$refs.button?.focus()
    },

    dismiss() {
        this.open = false // outside click / Tab: don't steal focus
    },

    items() {
        return [...(this.$refs.menu?.querySelectorAll('[role="menuitem"]') ?? [])]
    },

    move(step) {
        const items = this.items()
        if (items.length === 0) return
        const index = items.indexOf(document.activeElement)
        items[(index + step + items.length) % items.length].focus()
    },

    next() {
        this.move(1)
    },

    prev() {
        this.move(-1)
    },
})
