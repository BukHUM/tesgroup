function pathIsQr(path) {
    return ['/vehicles', '/tanks', '/printers', '/scales', '/inverters'].some((p) => path.includes(p));
}

function pathIsSettings(path) {
    if (path.startsWith('/settings/notifications')) return true;
    return path === '/settings' || path === '/settings/backup' || path.startsWith('/settings/backup/');
}

function pathIsSystemTools(path) {
    return path.startsWith('/system-health')
        || path.startsWith('/settings/scripts')
        || path.startsWith('/settings/audit-log')
        || path === '/settings/maintenance'
        || path.startsWith('/settings/maintenance/');
}

function makeSubmenu(storageKey, submenuId, iconId, shouldExpand) {
    let expanded = localStorage.getItem(storageKey) === 'true';

    function apply(open) {
        const submenu = document.getElementById(submenuId);
        const icon = document.getElementById(iconId);
        if (!submenu || !icon) return;
        submenu.classList.toggle('hidden', !open);
        icon.classList.toggle('fa-chevron-up', open);
        icon.classList.toggle('fa-chevron-down', !open);
        expanded = open;
        localStorage.setItem(storageKey, open ? 'true' : 'false');
    }

    function toggle() {
        apply(!expanded);
    }

    function expand() {
        apply(true);
    }

    if (shouldExpand(window.location.pathname) || expanded) {
        expand();
    }

    return { toggle, expand };
}

export function initNavSubmenus() {
    const qr = makeSubmenu('qrCodeMenuExpanded', 'qrCodeSubmenu', 'qrCodeMenuIcon', pathIsQr);
    const settings = makeSubmenu('settingsMenuExpanded', 'settingsSubmenu', 'settingsMenuIcon', pathIsSettings);
    const systemTools = makeSubmenu('systemToolsMenuExpanded', 'systemToolsSubmenu', 'systemToolsMenuIcon', pathIsSystemTools);
    const feedback = makeSubmenu(
        'feedbackMenuExpanded',
        'feedbackSubmenu',
        'feedbackMenuIcon',
        (path) => path.startsWith('/feedback'),
    );
    const hospital = makeSubmenu(
        'hospitalMenuExpanded',
        'hospitalSubmenu',
        'hospitalMenuIcon',
        (path) => path.startsWith('/hospitals') || path.startsWith('/hospital-types'),
    );
    const zone = makeSubmenu(
        'zoneMenuExpanded',
        'zoneSubmenu',
        'zoneMenuIcon',
        (path) => path.includes('/parent-zones'),
    );
    const staff = makeSubmenu(
        'staffAdminMenuExpanded',
        'staffAdminSubmenu',
        'staffAdminMenuIcon',
        (path) => path.startsWith('/users') || path.startsWith('/roles'),
    );
    const transactions = makeSubmenu(
        'transactionsMenuExpanded',
        'transactionsSubmenu',
        'transactionsMenuIcon',
        (path) => path.startsWith('/transactions'),
    );

    window.toggleQRCodeMenu = qr.toggle;
    window.expandQRCodeMenu = qr.expand;
    window.toggleSettingsMenu = settings.toggle;
    window.expandSettingsMenu = settings.expand;
    window.toggleSystemToolsMenu = systemTools.toggle;
    window.expandSystemToolsMenu = systemTools.expand;
    window.toggleFeedbackMenu = feedback.toggle;
    window.expandFeedbackMenu = feedback.expand;
    window.toggleHospitalMenu = hospital.toggle;
    window.expandHospitalMenu = hospital.expand;
    window.toggleZoneMenu = zone.toggle;
    window.expandZoneMenu = zone.expand;
    window.toggleStaffAdminMenu = staff.toggle;
    window.expandStaffAdminMenu = staff.expand;
    window.toggleTransactionsMenu = transactions.toggle;
    window.expandTransactionsMenu = transactions.expand;
}
