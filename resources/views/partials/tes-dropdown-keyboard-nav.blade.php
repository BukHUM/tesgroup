{{-- Shared keyboard nav for searchable dropdowns; no-ops if Vite already defined it. --}}
@once
<x-csp-script>
(function () {
    if (typeof window.tesAttachDropdownKeyboardNav === 'function') return;

    window.tesAttachDropdownKeyboardNav = function (cfg) {
        var searchInput = cfg.searchInput;
        var dropdown = cfg.dropdown;
        if (!searchInput || !dropdown) {
            return { reset: function () {}, destroy: function () {} };
        }

        var activeClass = cfg.activeClass
            || 'tes-dd-active bg-primary-100 ring-1 ring-inset ring-primary-300';
        var activeClasses = activeClass.split(/\s+/).filter(Boolean);
        var activeIndex = -1;

        function isOpen() {
            if (typeof cfg.isOpen === 'function') return cfg.isOpen();
            return !dropdown.classList.contains('hidden');
        }

        function optionEls() {
            if (typeof cfg.getOptions === 'function') {
                return Array.prototype.slice.call(cfg.getOptions()).filter(Boolean);
            }
            var sticky = Array.prototype.slice.call(
                dropdown.querySelectorAll('.sticky button, .sticky [data-tes-dd-option]')
            );
            var suggestions = dropdown.querySelector('[id$="_suggestions"]')
                || dropdown.querySelector('[id$="-content"]')
                || dropdown;
            var rows = Array.prototype.slice.call(
                suggestions.querySelectorAll(
                    ':scope > .cursor-pointer, :scope > [data-tes-dd-option], :scope > a.search-result-item, :scope > button'
                )
            );
            return sticky.concat(rows);
        }

        function clearActive() {
            optionEls().forEach(function (el) {
                activeClasses.forEach(function (c) { el.classList.remove(c); });
                el.removeAttribute('aria-selected');
            });
        }

        function setActive(index) {
            var opts = optionEls();
            if (opts.length === 0) {
                activeIndex = -1;
                return;
            }
            activeIndex = Math.max(-1, Math.min(index, opts.length - 1));
            clearActive();
            if (activeIndex < 0) return;
            var el = opts[activeIndex];
            activeClasses.forEach(function (c) { el.classList.add(c); });
            el.setAttribute('aria-selected', 'true');
            if (typeof el.scrollIntoView === 'function') {
                el.scrollIntoView({ block: 'nearest' });
            }
        }

        function onKeydown(e) {
            var key = e.key;
            if (key !== 'ArrowDown' && key !== 'ArrowUp' && key !== 'Enter' && key !== 'Escape') {
                return;
            }

            if (!isOpen()) {
                if (key === 'ArrowDown' && typeof cfg.onOpen === 'function') {
                    e.preventDefault();
                    cfg.onOpen();
                    requestAnimationFrame(function () {
                        requestAnimationFrame(function () { setActive(0); });
                    });
                }
                return;
            }

            var opts = optionEls();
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
                setActive(activeIndex <= 0 ? -1 : activeIndex - 1);
                return;
            }

            if (key === 'Enter' && activeIndex >= 0) {
                e.preventDefault();
                var current = opts[activeIndex];
                if (current) current.click();
            }
        }

        searchInput.addEventListener('keydown', onKeydown);

        return {
            reset: function () {
                activeIndex = -1;
                clearActive();
            },
            setActive: setActive,
            destroy: function () {
                searchInput.removeEventListener('keydown', onKeydown);
            },
        };
    };
})();
</x-csp-script>
@endonce
