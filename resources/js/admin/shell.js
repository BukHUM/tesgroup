import Alpine from 'alpinejs';
import { initNavSubmenus } from './nav-submenus';
import { initListDelete } from './list-delete';
import { createNotificationController } from './notifications';
import { initGlobalSearch } from './global-search';
import { registerListSearchSuggest } from './list-search-suggest';
import autoSubmit from '../components/auto-submit';
import panel from '../components/panel';
import sidebar from '../components/sidebar';
import dropdown from '../components/dropdown';
import copyValue from '../components/copy-value';
import transferForward from '../components/transfer-forward';
import shipmentCrewForm from '../components/shipment-crew-form';

window.Alpine = Alpine;
registerListSearchSuggest(Alpine);
Alpine.data('autoSubmit', autoSubmit);
Alpine.data('panel', panel);
Alpine.data('sidebar', sidebar);
Alpine.data('dropdown', dropdown);
Alpine.data('copyValue', copyValue);
Alpine.data('transferForward', transferForward);
Alpine.data('shipmentCrewForm', shipmentCrewForm);

const MOBILE_BP = 768;

function isMobileView() {
    return window.innerWidth < MOBILE_BP;
}

Alpine.data('adminShell', () => ({
    navigating: false,
    mobileSidebarOpen: false,
    userMenuOpen: false,
    notificationOpen: false,
    mobileSearchOpen: false,
    _notifications: null,
    _search: null,

    init() {
        this.applySidebarLayout();
        this.prefetchSidebarLinks();

        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                this.navigating = false;
            }
        });

        window.addEventListener('resize', () => this.applySidebarLayout());

        document.addEventListener('tes:open-mobile-search', () => this.openMobileSearch());

        this._notifications = createNotificationController(() => ({
            badge: document.getElementById('notificationBadge'),
            markAllBtn: document.getElementById('markAllReadBtn'),
            list: document.getElementById('notificationList'),
        }));

        this._search = initGlobalSearch({
            onCloseMobile: () => this.closeMobileSearch(),
        });

        initNavSubmenus();
        initListDelete();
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

        if (link.dataset.adminNoNav === '1') {
            return;
        }

        try {
            if (link.origin !== window.location.origin) {
                return;
            }
        } catch {
            return;
        }

        this.navigating = true;
        if (this.mobileSidebarOpen) {
            this.mobileSidebarOpen = false;
        }
    },

    prefetchSidebarLinks() {
        document.querySelectorAll('.tes-sidebar a[href]').forEach((link) => {
            if (link.target === '_blank' || link.dataset.adminNoPrefetch === '1') {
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
        const el = document.createElement('link');
        el.rel = 'prefetch';
        el.href = href;
        document.head.appendChild(el);
    },

    toggleMobileSidebar() {
        if (!isMobileView()) return;
        this.mobileSidebarOpen = !this.mobileSidebarOpen;
        this.applySidebarLayout();
    },

    closeMobileSidebar() {
        this.mobileSidebarOpen = false;
        this.applySidebarLayout();
    },

    applySidebarLayout() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');
        const sidebarTexts = document.querySelectorAll('.sidebar-text');
        if (!sidebar || !mainContent) return;

        const setNavCollapsed = (collapsed) => {
            document.querySelectorAll('nav a').forEach((item) => {
                item.classList.toggle('nav-item-collapsed', collapsed);
            });
        };

        if (isMobileView()) {
            sidebar.classList.remove('sidebar-collapsed', 'sidebar-expanded');
            mainContent.classList.remove('ml-64', 'ml-16');
            sidebar.classList.toggle('mobile-open', this.mobileSidebarOpen);
            sidebarTexts.forEach((text) => {
                text.style.display = this.mobileSidebarOpen ? 'block' : 'none';
            });
            setNavCollapsed(!this.mobileSidebarOpen);
            if (sidebarBackdrop) {
                sidebarBackdrop.classList.toggle('hidden', !this.mobileSidebarOpen);
                sidebarBackdrop.setAttribute('aria-hidden', this.mobileSidebarOpen ? 'false' : 'true');
            }
        } else {
            this.mobileSidebarOpen = false;
            sidebar.classList.remove('mobile-open', 'sidebar-collapsed');
            sidebar.classList.add('sidebar-expanded');
            mainContent.classList.remove('ml-16');
            mainContent.classList.add('ml-64');
            sidebarTexts.forEach((text) => { text.style.display = 'block'; });
            setNavCollapsed(false);
            if (sidebarBackdrop) {
                sidebarBackdrop.classList.add('hidden');
            }
        }
    },

    toggleUserMenu() {
        this.userMenuOpen = !this.userMenuOpen;
        if (this.userMenuOpen) this.notificationOpen = false;
    },

    closeUserMenu() {
        this.userMenuOpen = false;
    },

    async toggleNotifications() {
        this.notificationOpen = !this.notificationOpen;
        if (this.notificationOpen) {
            this.userMenuOpen = false;
            await this._notifications?.loadNotifications();
        }
    },

    closeNotifications() {
        this.notificationOpen = false;
    },

    markAllNotificationsRead(event) {
        event?.stopPropagation?.();
        this._notifications?.markAllAsRead();
    },

    openMobileSearch() {
        this.mobileSearchOpen = true;
        document.body.classList.add('overflow-hidden');
        this.$nextTick(() => {
            document.getElementById('globalSearchInputMobile')?.focus();
        });
    },

    closeMobileSearch() {
        this.mobileSearchOpen = false;
        document.body.classList.remove('overflow-hidden');
        this._search?.hideMobileResults?.();
    },
}));

Alpine.start();
