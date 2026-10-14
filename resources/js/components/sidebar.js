/**
 * x-data="sidebar" on the app shell (resources/views/components/layouts/app.blade.php).
 * Initial state comes from data-sidebar-state (rendered by App\Support\Navigation::clientState()).
 * Changes are saved per user with a debounced PATCH — never in localStorage, so every user
 * keeps their own state across logins and devices. CSP-safe (works with @alpinejs/csp).
 *
 *   import sidebar from './components/sidebar'
 *   Alpine.data('sidebar', sidebar)
 */
import patchJson from '../lib/patch-json'

const DESKTOP = '(min-width: 64rem)' // Tailwind lg

export default () => ({
    expanded: [],
    collapsed: false,
    mobileOpen: false,
    flyout: null, // group key whose flyout is open in icon-rail mode
    url: '',
    timer: null,

    init() {
        const state = JSON.parse(this.$root.dataset.sidebarState || '{}')
        this.expanded = Array.isArray(state.expanded) ? state.expanded : []
        this.collapsed = Boolean(state.collapsed)
        this.url = state.url || ''
        this.syncTitles()
        this.$watch('collapsed', () => this.syncTitles())
        window.addEventListener('resize', () => { this.closeFlyout(); this.syncTitles() })
    },

    /** Desktop + collapsed = icon rail (icons only). */
    get rail() {
        return this.collapsed && window.matchMedia(DESKTOP).matches
    },

    /** In the rail, labels are shown as native tooltips on the icons. */
    syncTitles() {
        this.$root.querySelectorAll('[data-nav-label]').forEach((el) => {
            this.rail ? el.setAttribute('title', el.dataset.navLabel) : el.removeAttribute('title')
        })
    },

    groupClick(key) {
        this.rail ? this.toggleFlyout(key) : this.toggleGroup(key)
    },

    groupExpanded(key) {
        return this.rail ? this.flyout === key : this.isOpen(key)
    },

    isFlyout(key) {
        return this.rail && this.flyout === key
    },

    toggleFlyout(key) {
        if (this.flyout === key) return this.closeFlyout()

        const button = this.$root.querySelector(`[aria-controls="nav-${key}"]`)
        this.$root.style.setProperty('--flyout-top', `${button.getBoundingClientRect().top}px`)
        this.flyout = key

        this.$nextTick(() => { // keep the flyout inside the viewport
            const list = document.getElementById(`nav-${key}`)
            const overflow = list.getBoundingClientRect().bottom - (window.innerHeight - 8)
            if (overflow > 0) {
                this.$root.style.setProperty('--flyout-top', `${Math.max(8, button.getBoundingClientRect().top - overflow)}px`)
            }
            list.querySelector('a')?.focus()
        })
    },

    closeFlyout() {
        this.flyout = null
    },

    isOpen(key) {
        return this.expanded.includes(key)
    },

    toggleGroup(key) {
        this.expanded = this.isOpen(key)
            ? this.expanded.filter((k) => k !== key)
            : [...this.expanded, key]
        this.save()
    },

    /** aria-expanded of the hamburger: desktop = full sidebar (not rail), mobile = drawer open. */
    get menuVisible() {
        return window.matchMedia(DESKTOP).matches ? !this.collapsed : this.mobileOpen
    },

    toggleSidebar() {
        if (window.matchMedia(DESKTOP).matches) {
            this.collapsed = !this.collapsed
            this.closeFlyout()
            this.save()
        } else {
            this.mobileOpen = !this.mobileOpen
        }
    },

    closeMobile() {
        this.mobileOpen = false
        this.closeFlyout()
    },

    save() {
        clearTimeout(this.timer)
        this.timer = setTimeout(() => this.persist(), 400)
    },

    persist() {
        patchJson(this.url, { expanded: this.expanded, collapsed: this.collapsed })
    },
})
