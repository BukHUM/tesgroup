import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('portalShell', () => ({
    navigating: false,

    init() {
        this.prefetchPortalLinks();
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                this.navigating = false;
            }
        });
    },

    onNavClick(event) {
        const link = event.target.closest('a[href]');
        if (!link || link.target === '_blank' || link.hasAttribute('download')) {
            return;
        }

        const href = link.getAttribute('href') ?? '';
        if (href === '' || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return;
        }

        if (link.dataset.portalNoNav === '1') {
            return;
        }

        if (link.origin !== window.location.origin) {
            return;
        }

        this.navigating = true;
    },

    prefetchPortalLinks() {
        document.querySelectorAll('a[href^="/portal"]').forEach((link) => {
            if (link.target === '_blank' || link.dataset.portalNoPrefetch === '1') {
                return;
            }

            const prefetch = () => this.prefetchHref(link.href);
            link.addEventListener('mouseenter', prefetch, { once: true, passive: true });
            link.addEventListener('touchstart', prefetch, { once: true, passive: true });
        });
    },

    prefetchHref(href) {
        if (!href || document.querySelector(`link[rel="prefetch"][href="${href}"]`)) {
            return;
        }

        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.href = href;
        document.head.appendChild(link);
    },
}));

Alpine.start();
