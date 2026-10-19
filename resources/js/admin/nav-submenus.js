/**
 * Sidebar group menus (legacy authenticated shell).
 * Accordion: only one top-level group stays open at a time.
 */

function pathIsQr(path) {
    return ['/vehicles', '/tanks', '/tank-change-requests', '/printers', '/scales', '/inverters'].some((p) =>
        path.includes(p),
    );
}

function pathIsSettings(path) {
    if (path.startsWith('/settings/notifications')) return true;
    if (path.startsWith('/settings/security')) return true;
    if (path.startsWith('/settings/mobile')) return true;
    if (path.startsWith('/settings/backup')) return true;
    if (path === '/settings' || path === '/settings/display') return true;
    if (path === '/settings/clear-cache' || path === '/settings/clear-data' || path === '/settings/export-data') {
        return true;
    }

    return false;
}

function pathIsSystemTools(path) {
    return (
        path.startsWith('/system-health')
        || path.startsWith('/settings/scripts')
        || path.startsWith('/settings/audit-log')
        || path === '/settings/maintenance'
        || path.startsWith('/settings/maintenance/')
    );
}

function pathIsTransactions(path) {
    return (
        path.startsWith('/transactions')
        || path.startsWith('/collection-satisfaction')
        || path.startsWith('/factory-visits')
        || path.startsWith('/collection-cancel-requests')
    );
}

/** @type {Array<{ id: string, apply: (open: boolean, opts?: { exclusive?: boolean }) => void, matchesPath: (path: string) => boolean, storageKey: string }>} */
const menus = [];

function makeSubmenu(storageKey, submenuId, iconId, matchesPath) {
    let expanded = false;

    const menu = {
        id: submenuId,
        storageKey,
        matchesPath,
        apply(open, { exclusive = true } = {}) {
            if (open && exclusive) {
                menus.forEach((other) => {
                    if (other.id !== submenuId) {
                        other.apply(false, { exclusive: false });
                    }
                });
            }

            const submenu = document.getElementById(submenuId);
            const icon = document.getElementById(iconId);
            if (!submenu || !icon) return;

            submenu.classList.toggle('hidden', !open);
            icon.classList.toggle('fa-chevron-up', open);
            icon.classList.toggle('fa-chevron-down', !open);
            expanded = open;
            localStorage.setItem(storageKey, open ? 'true' : 'false');
        },
        toggle() {
            menu.apply(!expanded);
        },
        expand() {
            menu.apply(true);
        },
    };

    menus.push(menu);

    return menu;
}

function syncInitialState(all) {
    const path = window.location.pathname;
    const pathMatches = all.filter((m) => m.matchesPath(path));

    if (pathMatches.length > 0) {
        all.forEach((m) => m.apply(pathMatches.includes(m), { exclusive: false }));

        return;
    }

    // No section owns this page — restore at most one remembered group.
    let opened = false;
    all.forEach((m) => {
        const want = !opened && localStorage.getItem(m.storageKey) === 'true';
        if (want) opened = true;
        m.apply(want, { exclusive: false });
    });
}

export function initNavSubmenus() {
    menus.length = 0;

    const all = [
        makeSubmenu('qrCodeMenuExpanded', 'qrCodeSubmenu', 'qrCodeMenuIcon', pathIsQr),
        makeSubmenu('settingsMenuExpanded', 'settingsSubmenu', 'settingsMenuIcon', pathIsSettings),
        makeSubmenu('systemToolsMenuExpanded', 'systemToolsSubmenu', 'systemToolsMenuIcon', pathIsSystemTools),
        makeSubmenu(
            'feedbackMenuExpanded',
            'feedbackSubmenu',
            'feedbackMenuIcon',
            (path) => path.startsWith('/feedback'),
        ),
        makeSubmenu(
            'hospitalMenuExpanded',
            'hospitalSubmenu',
            'hospitalMenuIcon',
            (path) => path.startsWith('/hospitals') || path.startsWith('/hospital-types'),
        ),
        makeSubmenu(
            'zoneMenuExpanded',
            'zoneSubmenu',
            'zoneMenuIcon',
            (path) => path.includes('/parent-zones'),
        ),
        makeSubmenu(
            'staffAdminMenuExpanded',
            'staffAdminSubmenu',
            'staffAdminMenuIcon',
            (path) => path.startsWith('/users') || path.startsWith('/roles'),
        ),
        makeSubmenu(
            'transactionsMenuExpanded',
            'transactionsSubmenu',
            'transactionsMenuIcon',
            pathIsTransactions,
        ),
    ];

    syncInitialState(all);

    window.toggleQRCodeMenu = all[0].toggle;
    window.expandQRCodeMenu = all[0].expand;
    window.toggleSettingsMenu = all[1].toggle;
    window.expandSettingsMenu = all[1].expand;
    window.toggleSystemToolsMenu = all[2].toggle;
    window.expandSystemToolsMenu = all[2].expand;
    window.toggleFeedbackMenu = all[3].toggle;
    window.expandFeedbackMenu = all[3].expand;
    window.toggleHospitalMenu = all[4].toggle;
    window.expandHospitalMenu = all[4].expand;
    window.toggleZoneMenu = all[5].toggle;
    window.expandZoneMenu = all[5].expand;
    window.toggleStaffAdminMenu = all[6].toggle;
    window.expandStaffAdminMenu = all[6].expand;
    window.toggleTransactionsMenu = all[7].toggle;
    window.expandTransactionsMenu = all[7].expand;
}
