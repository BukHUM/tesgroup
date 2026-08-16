/**
 * Shared Alpine component for list-page AJAX search suggestions.
 * Usage: x-data="listSearchSuggest({ url: '...', minChars: 2 })"
 */
export function registerListSearchSuggest(Alpine) {
    Alpine.data('listSearchSuggest', (config = {}) => ({
        url: config.url || '',
        minChars: config.minChars ?? 2,
        debounceMs: config.debounceMs ?? 300,
        query: config.initialQuery || '',
        open: false,
        loading: false,
        error: '',
        items: [],
        activeIndex: -1,
        _timer: null,

        get hasItems() {
            return this.items.length > 0;
        },

        onInput() {
            const q = (this.query || '').trim();
            clearTimeout(this._timer);
            if (q.length < this.minChars) {
                this.open = false;
                this.items = [];
                this.loading = false;
                this.error = '';
                return;
            }
            this._timer = setTimeout(() => this.fetchSuggestions(q), this.debounceMs);
        },

        async fetchSuggestions(q) {
            if (!this.url) return;
            this.loading = true;
            this.error = '';
            this.open = true;
            this.activeIndex = -1;
            try {
                const res = await fetch(`${this.url}?q=${encodeURIComponent(q)}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'application/json',
                    },
                    credentials: 'same-origin',
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const data = await res.json();
                this.items = Array.isArray(data) ? data : (data.data || data.suggestions || []);
            } catch (e) {
                console.error('listSearchSuggest', e);
                this.items = [];
                this.error = 'ไม่สามารถโหลดคำแนะนำได้';
            } finally {
                this.loading = false;
            }
        },

        onKeydown(e) {
            if (!this.open) {
                if (e.key === 'ArrowDown' && (this.query || '').trim().length >= this.minChars) {
                    e.preventDefault();
                    this.fetchSuggestions((this.query || '').trim());
                }
                return;
            }
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                this.activeIndex = Math.min(this.activeIndex + 1, this.items.length - 1);
                this.$nextTick(() => this.scrollActiveIntoView());
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                this.activeIndex = Math.max(this.activeIndex - 1, -1);
                this.$nextTick(() => this.scrollActiveIntoView());
            } else if (e.key === 'Enter') {
                if (this.activeIndex >= 0 && this.items[this.activeIndex]) {
                    e.preventDefault();
                    this.go(this.items[this.activeIndex]);
                }
            } else if (e.key === 'Escape') {
                this.close();
            }
        },

        scrollActiveIntoView() {
            const root = this.$refs?.results || this.$el;
            if (!root || this.activeIndex < 0) return;
            const el = root.querySelector('[data-suggest-index="' + this.activeIndex + '"]')
                || root.querySelectorAll('[data-suggest-item]')[this.activeIndex];
            if (el && typeof el.scrollIntoView === 'function') {
                el.scrollIntoView({ block: 'nearest' });
            }
        },

        go(item) {
            const url = item.url || item.href;
            if (url) {
                window.location.href = url;
            }
        },

        close() {
            this.open = false;
            this.activeIndex = -1;
        },

        label(item) {
            return item.label || item.name || item.title || item.hospital_name || item.full_name || '';
        },

        subtitle(item) {
            return item.subtitle || item.code || item.hospital_code || item.detail || '';
        },
    }));
}
