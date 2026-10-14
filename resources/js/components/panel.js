/**
 * x-data="panel" on <x-ui.panel>. Collapsed by default; the user's choice is saved per user
 * (PATCH /preferences/panels). Initial state comes from data-panel-open (rendered server-side).
 *
 *   import panel from './components/panel'
 *   Alpine.data('panel', panel)
 */
import patchJson from '../lib/patch-json'

export default () => ({
    open: false,
    key: '',
    url: '',
    timer: null,

    init() {
        const { panelKey, panelOpen, panelUrl } = this.$root.dataset
        this.key = panelKey || ''
        this.open = panelOpen === 'true'
        this.url = panelUrl || ''
    },

    toggle() {
        this.open = !this.open
        clearTimeout(this.timer)
        this.timer = setTimeout(() => patchJson(this.url, { key: this.key, expanded: this.open }), 300)
    },
})
