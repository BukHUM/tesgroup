const STORAGE_KEY = 'tes.mobile-settings.rules.sections';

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

function loadOpenState() {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        return raw ? JSON.parse(raw) : {};
    } catch {
        return {};
    }
}

function saveOpenState(state) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
}

function getSectionDetails() {
    return document.querySelectorAll('[data-rules-section]');
}

function openSection(sectionId, { persist = true, scroll = false } = {}) {
    const section = document.getElementById(sectionId);
    if (!section) {
        return;
    }

    const details = section.querySelector('[data-rules-section]');
    if (details) {
        details.open = true;

        if (persist) {
            const state = loadOpenState();
            state[sectionId] = true;
            saveOpenState(state);
        }
    }

    if (scroll) {
        smoothScrollTo(section);
    }
}

function initSectionState() {
    const saved = loadOpenState();

    getSectionDetails().forEach((details) => {
        const id = details.dataset.rulesSection;
        details.open = saved[id] === true;

        details.addEventListener('toggle', () => {
            const state = loadOpenState();
            state[id] = details.open;
            saveOpenState(state);
        });
    });

    const hashId = window.location.hash ? window.location.hash.slice(1) : '';
    if (hashId && document.getElementById(hashId)) {
        requestAnimationFrame(() => {
            openSection(hashId, { persist: true, scroll: true });
            setActiveNavLink(hashId);
        });
    }
}

function setActiveNavLink(activeId) {
    const nav = document.getElementById('mobile-settings-rules-nav');
    if (!nav) {
        return;
    }

    nav.querySelectorAll('[data-rules-anchor]').forEach((link) => {
        const id = (link.getAttribute('href') || '').slice(1);
        const isActive = id === activeId;

        link.classList.toggle('bg-primary-50', isActive);
        link.classList.toggle('text-primary-700', isActive);
        link.classList.toggle('font-medium', isActive);
        link.setAttribute('aria-current', isActive ? 'location' : 'false');
    });
}

function initAnchorNav() {
    const nav = document.getElementById('mobile-settings-rules-nav');
    if (!nav) {
        return;
    }

    nav.querySelectorAll('[data-rules-anchor]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();

            const sectionId = (link.getAttribute('href') || '').slice(1);
            if (!sectionId) {
                return;
            }

            openSection(sectionId, { persist: true, scroll: true });
            history.replaceState(null, '', `#${sectionId}`);
            setActiveNavLink(sectionId);
        });
    });

    initScrollSpy(nav);
}

function initScrollSpy(nav) {
    const sections = [...nav.querySelectorAll('[data-rules-anchor]')]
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
                setActiveNavLink(visible.target.id);
            }
        },
        {
            rootMargin: '-15% 0px -55% 0px',
            threshold: [0, 0.15, 0.4],
        },
    );

    sections.forEach((section) => observer.observe(section));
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

export function initMobileSettingsRules() {
    if (!document.getElementById('mobile-settings-rules-nav')) {
        return;
    }

    initSectionState();
    initAnchorNav();
    initCheckinGateHours();
}

initMobileSettingsRules();
