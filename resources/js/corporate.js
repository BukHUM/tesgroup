import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('corpShell', (opts = {}) => ({
    mobileOpen: false,
    searchOpen: false,
    searchQ: '',
    searchResults: [],
    searchTried: false,
    searchTimer: null,
    openFaq: null,
    searchUrl: opts.searchUrl || '/corporate/search',

    toggleFaq(id) {
        this.openFaq = this.openFaq === id ? null : id;
    },

    openSearch() {
        this.searchOpen = true;
        this.mobileOpen = false;
        this.$nextTick(() => this.$refs.searchInput?.focus());
    },

    closeSearch() {
        this.searchOpen = false;
    },

    onSearchInput() {
        if (this.searchTimer) {
            clearTimeout(this.searchTimer);
        }
        this.searchTimer = setTimeout(() => this.runSearch(), 280);
    },

    async runSearch() {
        const q = (this.searchQ || '').trim();
        if (q.length < 2) {
            this.searchResults = [];
            this.searchTried = false;
            return;
        }

        try {
            const url = new URL(this.searchUrl, window.location.origin);
            url.searchParams.set('q', q);
            url.searchParams.set('json', '1');
            const res = await fetch(url.toString(), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) {
                throw new Error('search failed');
            }
            const data = await res.json();
            this.searchResults = Array.isArray(data.results) ? data.results : [];
            this.searchTried = true;
        } catch {
            this.searchResults = [];
            this.searchTried = true;
        }
    },
}));

Alpine.start();
