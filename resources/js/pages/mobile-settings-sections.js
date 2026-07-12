function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function smoothScrollTo(element) {
    if (!element) {
        return;
    }

    element.scrollIntoView({
        behavior: prefersReducedMotion() ? 'auto' : 'smooth',
        block: 'start',
    });
}

function storageKeyForNav(nav) {
    return nav.dataset.storageKey || 'tes.mobile-settings.sections';
}

function loadOpenState(nav) {
    try {
        const raw = localStorage.getItem(storageKeyForNav(nav));
        return raw ? JSON.parse(raw) : {};
    } catch {
        return {};
    }
}

function saveOpenState(nav, state) {
    localStorage.setItem(storageKeyForNav(nav), JSON.stringify(state));
}

function openSection(sectionId, nav, { persist = true, scroll = false } = {}) {
    const section = document.getElementById(sectionId);
    if (!section) {
        return;
    }

    const details = section.querySelector('[data-settings-section]');
    if (details) {
        details.open = true;

        if (persist) {
            const state = loadOpenState(nav);
            state[sectionId] = true;
            saveOpenState(nav, state);
        }
    }

    if (scroll) {
        smoothScrollTo(section);
    }
}

function setActiveNavLink(nav, activeId) {
    nav.querySelectorAll('[data-settings-anchor]').forEach((link) => {
        const id = (link.getAttribute('href') || '').slice(1);
        const isActive = id === activeId;

        link.classList.toggle('bg-primary-50', isActive);
        link.classList.toggle('text-primary-700', isActive);
        link.classList.toggle('font-medium', isActive);
        link.setAttribute('aria-current', isActive ? 'location' : 'false');
    });
}

function initScrollSpy(nav) {
    const sections = [...nav.querySelectorAll('[data-settings-anchor]')]
        .map((link) => document.getElementById((link.getAttribute('href') || '').slice(1)))
        .filter(Boolean);

    if (!sections.length) {
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            const visible = entries
                .filter((entry) => entry.isIntersecting)
                .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];

            if (visible) {
                setActiveNavLink(nav, visible.target.id);
            }
        },
        {
            rootMargin: '-15% 0px -55% 0px',
            threshold: [0, 0.15, 0.4],
        },
    );

    sections.forEach((section) => observer.observe(section));
}

function initSectionState(nav) {
    const saved = loadOpenState(nav);

    document.querySelectorAll('[data-settings-section]').forEach((details) => {
        const id = details.dataset.settingsSection;
        details.open = saved[id] === true;

        details.addEventListener('toggle', () => {
            const state = loadOpenState(nav);
            state[id] = details.open;
            saveOpenState(nav, state);
        });
    });

    const hashId = window.location.hash ? window.location.hash.slice(1) : '';
    if (hashId && document.getElementById(hashId)) {
        requestAnimationFrame(() => {
            openSection(hashId, nav, { persist: true, scroll: true });
            setActiveNavLink(nav, hashId);
        });
    }
}

function initAnchorNav(nav) {
    nav.querySelectorAll('[data-settings-anchor]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();

            const sectionId = (link.getAttribute('href') || '').slice(1);
            if (!sectionId) {
                return;
            }

            openSection(sectionId, nav, { persist: true, scroll: true });
            history.replaceState(null, '', `#${sectionId}`);
            setActiveNavLink(nav, sectionId);
        });
    });

    initScrollSpy(nav);
}

function initCheckinGateHours() {
    const modeSelect = document.getElementById('mobile_checkin_gate_mode');
    const hoursWrap = document.getElementById('mobile-checkin-stale-hours-wrap');
    const hoursInput = document.getElementById('mobile_checkin_stale_hours');

    if (!modeSelect || !hoursWrap) {
        return;
    }

    const syncGateHours = () => {
        const isHoursMode = modeSelect.value === 'last_active_hours';
        hoursWrap.classList.toggle('hidden', !isHoursMode);

        if (hoursInput) {
            hoursInput.disabled = !isHoursMode;
        }
    };

    modeSelect.addEventListener('change', syncGateHours);
    syncGateHours();
}

function initDemoPanels() {
    const master = document.getElementById('mobile-demo-master-toggle');
    if (!master) {
        return;
    }

    const gatedPanels = () => document.querySelectorAll('[data-demo-gated]');
    const bypassToggles = () => document.querySelectorAll('.demo-bypass-toggle input[type="checkbox"]');
    const bannerPanel = document.getElementById('mobile-demo-banner-panel');
    const presetButtons = () => document.querySelectorAll('.demo-preset-btn');

    const setCheckbox = (name, on) => {
        const input = document.querySelector(`.demo-bypass-toggle input[type="checkbox"][name="${name}"]`);
        if (input && !input.disabled) {
            input.checked = on;
        }
    };

    const applyPreset = (preset) => {
        if (!master.checked) {
            return;
        }

        const allOff = [
            'mobile_demo_bypass_gps',
            'mobile_demo_bypass_proximity',
            'mobile_demo_bypass_hardware_scan',
            'mobile_demo_bypass_manual_weight',
            'mobile_demo_bypass_checkin_gate',
            'mobile_demo_bypass_backlog_gate',
            'mobile_demo_bypass_scheduled_due_gate',
            'mobile_demo_bypass_work_route_scope',
            'mobile_demo_bypass_departure_prereqs',
            'mobile_demo_bypass_tank_qr',
            'mobile_demo_force_sign_modes_none',
            'mobile_demo_bypass_end_day_equipment',
        ];
        allOff.forEach((name) => setCheckbox(name, false));

        if (preset === 'emulator') {
            [
                'mobile_demo_bypass_gps',
                'mobile_demo_bypass_proximity',
                'mobile_demo_bypass_hardware_scan',
                'mobile_demo_bypass_manual_weight',
                'mobile_demo_bypass_checkin_gate',
                'mobile_demo_bypass_departure_prereqs',
                'mobile_demo_bypass_tank_qr',
            ].forEach((name) => setCheckbox(name, true));
        } else if (preset === 'field') {
            ['mobile_demo_bypass_gps', 'mobile_demo_bypass_proximity'].forEach((name) => setCheckbox(name, true));
        }
    };

    const syncDemoPanel = () => {
        const on = master.checked;

        gatedPanels().forEach((panel) => {
            panel.classList.toggle('opacity-60', !on);
        });

        bypassToggles().forEach((el) => {
            el.disabled = !on;
        });

        presetButtons().forEach((btn) => {
            btn.disabled = !on;
        });

        if (bannerPanel) {
            bannerPanel.querySelectorAll('.demo-banner-toggle input[type="checkbox"]').forEach((el) => {
                el.disabled = !on;
                if (!on) {
                    el.checked = false;
                }
            });
            bannerPanel.querySelectorAll('.demo-banner-text').forEach((el) => {
                el.disabled = !on;
            });
        }
    };

    master.addEventListener('change', syncDemoPanel);
    document.querySelectorAll('.demo-preset-btn').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            applyPreset(btn.dataset.preset || '');
        });
    });
    syncDemoPanel();
}

export function initMobileSettingsSections() {
    const navs = document.querySelectorAll('[data-settings-anchor-nav]');
    if (!navs.length) {
        return;
    }

    navs.forEach((nav) => {
        initSectionState(nav);
        initAnchorNav(nav);
    });

    initCheckinGateHours();
    initDemoPanels();
}

initMobileSettingsSections();
