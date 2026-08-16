/**
 * ArrowUp / ArrowDown / Enter / Escape navigation for searchable dropdowns.
 *
 * Usage:
 *   const nav = window.tesAttachDropdownKeyboardNav({
 *     searchInput,
 *     dropdown,          // element toggled with .hidden
 *     getOptions,        // () => HTMLElement[] selectable rows/buttons
 *     isOpen,            // optional () => boolean
 *     onOpen,            // optional — ArrowDown while closed
 *     onClose,           // Escape / optional close
 *     activeClass,       // default highlight classes
 *   });
 *   // After re-rendering options: nav.reset();
 */
export function attachDropdownKeyboardNav(cfg) {
    const searchInput = cfg.searchInput;
    const dropdown = cfg.dropdown;
    if (!searchInput || !dropdown) {
        return { reset() {}, destroy() {} };
    }

    const activeClass = cfg.activeClass
        || 'tes-dd-active bg-primary-100 ring-1 ring-inset ring-primary-300';
    const activeClasses = activeClass.split(/\s+/).filter(Boolean);
    let activeIndex = -1;

    function isOpen() {
        if (typeof cfg.isOpen === 'function') {
            return cfg.isOpen();
        }
        return !dropdown.classList.contains('hidden');
    }

    function optionEls() {
        if (typeof cfg.getOptions === 'function') {
            return Array.from(cfg.getOptions()).filter(Boolean);
        }
        const sticky = Array.from(
            dropdown.querySelectorAll('.sticky button, .sticky [data-tes-dd-option]'),
        );
        const suggestions = dropdown.querySelector('[id$="_suggestions"]')
            || dropdown.querySelector('[id$="-content"]')
            || dropdown;
        const rows = Array.from(
            suggestions.querySelectorAll(
                ':scope > .cursor-pointer, :scope > [data-tes-dd-option], :scope > a.search-result-item, :scope > button',
            ),
        );
        return sticky.concat(rows);
    }

    function clearActive() {
        optionEls().forEach((el) => {
            activeClasses.forEach((c) => el.classList.remove(c));
            el.removeAttribute('aria-selected');
        });
    }

    function setActive(index) {
        const opts = optionEls();
        if (opts.length === 0) {
            activeIndex = -1;
            return;
        }
        activeIndex = Math.max(-1, Math.min(index, opts.length - 1));
        clearActive();
        if (activeIndex < 0) return;
        const el = opts[activeIndex];
        activeClasses.forEach((c) => el.classList.add(c));
        el.setAttribute('aria-selected', 'true');
        if (typeof el.scrollIntoView === 'function') {
            el.scrollIntoView({ block: 'nearest' });
        }
    }

    function activateCurrent() {
        const opts = optionEls();
        const el = opts[activeIndex];
        if (!el) return false;
        el.click();
        return true;
    }

    function onKeydown(e) {
        const key = e.key;
        if (key !== 'ArrowDown' && key !== 'ArrowUp' && key !== 'Enter' && key !== 'Escape') {
            return;
        }

            if (!isOpen()) {
                if (key === 'ArrowDown' && typeof cfg.onOpen === 'function') {
                    e.preventDefault();
                    cfg.onOpen();
                    // Highlight first option after open/render (double rAF covers nested open+render).
                    requestAnimationFrame(function () {
                        requestAnimationFrame(function () { setActive(0); });
                    });
                }
                return;
            }

        const opts = optionEls();
        if (key === 'Escape') {
            e.preventDefault();
            activeIndex = -1;
            clearActive();
            if (typeof cfg.onClose === 'function') cfg.onClose();
            return;
        }

        if (opts.length === 0) return;

        if (key === 'ArrowDown') {
            e.preventDefault();
            setActive(activeIndex < 0 ? 0 : activeIndex + 1);
            return;
        }

        if (key === 'ArrowUp') {
            e.preventDefault();
            if (activeIndex <= 0) {
                setActive(-1);
            } else {
                setActive(activeIndex - 1);
            }
            return;
        }

        if (key === 'Enter' && activeIndex >= 0) {
            e.preventDefault();
            activateCurrent();
        }
    }

    searchInput.addEventListener('keydown', onKeydown);

    return {
        reset() {
            activeIndex = -1;
            clearActive();
        },
        setActive,
        destroy() {
            searchInput.removeEventListener('keydown', onKeydown);
        },
    };
}

if (typeof window !== 'undefined') {
    window.tesAttachDropdownKeyboardNav = attachDropdownKeyboardNav;
}
