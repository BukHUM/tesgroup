@php
    $prefix = $prefix ?? 'filter';
    $hiddenId = $hiddenId ?? 'id';
    $items = $items ?? [];
    $emptyText = $emptyText ?? 'ไม่พบรายการ — ลองค้นหาด้วยคำอื่น';
    $icon = $icon ?? 'fa-search';
    $subField = $subField ?? null;
    $allOptionLabel = $allOptionLabel ?? null;
@endphp
@once
@push('scripts')
<x-csp-script>
(function () {
    if (typeof window.tesBindSearchableFilterDropdown === 'function') {
        return;
    }

    window.tesFilterDropdownRegistry = window.tesFilterDropdownRegistry || {};

    window.tesBindSearchableFilterDropdown = function (cfg) {
        const searchId = cfg.prefix + '_search';
        const dropdownId = cfg.prefix + '_dropdown';
        const suggestionsId = cfg.prefix + '_suggestions';
        const clearId = cfg.prefix + '_clear_choice';

        const searchInput = document.getElementById(searchId);
        const dropdown = document.getElementById(dropdownId);
        const hiddenInput = document.getElementById(cfg.hiddenId);
        const suggestions = document.getElementById(suggestionsId);
        if (!searchInput || !dropdown || !hiddenInput || !suggestions) return;

        let items = Array.isArray(cfg.items) ? cfg.items.slice() : [];
        const emptyText = cfg.emptyText || 'ไม่พบรายการ';
        const icon = cfg.icon || 'fa-search';
        const subField = cfg.subField || null;
        const allOptionLabel = cfg.allOptionLabel || null;
        const limit = cfg.limit || 80;
        let suppressChange = false;

        function escapeHtml(text) {
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function highlightKeyword(text, keyword) {
            const raw = String(text ?? '');
            const kw = String(keyword ?? '').trim();
            if (!kw) return escapeHtml(raw);
            const lowerRaw = raw.toLocaleLowerCase('th');
            const lowerKw = kw.toLocaleLowerCase('th');
            const markOpen = '<mark class="bg-yellow-200 text-yellow-800 px-1 rounded font-semibold">';
            let html = '';
            let last = 0;
            let pos = lowerRaw.indexOf(lowerKw, last);
            if (pos === -1) return escapeHtml(raw);
            while (pos !== -1) {
                if (pos > last) html += escapeHtml(raw.slice(last, pos));
                html += markOpen + escapeHtml(raw.slice(pos, pos + kw.length)) + '</mark>';
                last = pos + kw.length;
                pos = lowerRaw.indexOf(lowerKw, last);
            }
            if (last < raw.length) html += escapeHtml(raw.slice(last));
            return html;
        }

        function filteredItems(searchTermRaw) {
            const searchTerm = String(searchTermRaw ?? '').trim().toLocaleLowerCase('th');
            if (searchTerm.length === 0) {
                return items.slice(0, limit);
            }
            return items.filter(function (item) {
                const hay = String(item.search || item.label || '').toLocaleLowerCase('th');
                return hay.includes(searchTerm) || String(item.id).includes(searchTerm);
            }).slice(0, limit);
        }

        function rememberDropdownHome(el) {
            if (!el || el._tesPortalHome) return;
            el._tesPortalHome = { parent: el.parentNode, next: el.nextSibling };
        }

        function portalDropdown(el) {
            rememberDropdownHome(el);
            if (el.parentNode !== document.body) document.body.appendChild(el);
        }

        function restoreDropdownDom(el) {
            const home = el && el._tesPortalHome;
            if (!home || !home.parent) return;
            if (el.parentNode === document.body) {
                if (home.next && home.next.parentNode === home.parent) {
                    home.parent.insertBefore(el, home.next);
                } else {
                    home.parent.appendChild(el);
                }
            }
        }

        function resetDropdownStyle(el) {
            if (!el) return;
            el.style.position = '';
            el.style.top = '';
            el.style.left = '';
            el.style.width = '';
            el.style.maxHeight = '';
            el.style.zIndex = '';
        }

        function floatDropdown(el, input) {
            if (!el || !input || el.classList.contains('hidden')) return;
            const rect = input.getBoundingClientRect();
            const gap = 4;
            const cap = Math.min(320, Math.floor(window.innerHeight * 0.5));
            const spaceBelow = window.innerHeight - rect.bottom - gap - 12;
            const spaceAbove = rect.top - gap - 12;
            let maxH = cap;
            let top = rect.bottom + gap;
            if (spaceBelow < 180 && spaceAbove > spaceBelow) {
                maxH = Math.min(cap, spaceAbove);
                top = Math.max(8, rect.top - gap - maxH);
            } else {
                maxH = Math.min(cap, Math.max(160, spaceBelow));
            }
            el.style.position = 'fixed';
            el.style.top = top + 'px';
            el.style.left = rect.left + 'px';
            el.style.width = Math.max(rect.width, 220) + 'px';
            el.style.maxHeight = maxH + 'px';
            el.style.zIndex = '10050';
        }

        function showDropdown() {
            dropdown.classList.remove('hidden');
            portalDropdown(dropdown);
            floatDropdown(dropdown, searchInput);
        }

        function hideDropdown() {
            dropdown.classList.add('hidden');
            resetDropdownStyle(dropdown);
            restoreDropdownDom(dropdown);
            suggestions.innerHTML = '';
            if (kbNav) kbNav.reset();
        }

        function emitChange() {
            if (suppressChange) return;
            hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function clearSelection(emit) {
            hiddenInput.value = '';
            searchInput.value = '';
            hideDropdown();
            if (emit !== false) emitChange();
        }

        function selectItem(item) {
            hiddenInput.value = item.id;
            searchInput.value = item.label;
            hideDropdown();
            emitChange();
        }

        function renderSuggestions() {
            const searchTermRaw = searchInput.value.trim();
            suggestions.innerHTML = '';
            const filtered = filteredItems(searchTermRaw);

            if (allOptionLabel && searchTermRaw.length === 0) {
                const allRow = document.createElement('div');
                allRow.className = 'cursor-pointer border-b border-gray-50 p-3 last:border-b-0 hover:bg-primary-50';
                allRow.innerHTML = '<div class="flex min-w-0 items-start gap-3">' +
                    '<div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100">' +
                    '<i class="fas fa-globe text-sm text-gray-600"></i></div>' +
                    '<div class="min-w-0 flex-1">' +
                    '<div class="text-sm font-medium text-gray-900">' + escapeHtml(allOptionLabel) + '</div>' +
                    '</div></div>';
                allRow.addEventListener('click', function () {
                    clearSelection(true);
                });
                suggestions.appendChild(allRow);
            }

            if (filtered.length === 0 && !(allOptionLabel && searchTermRaw.length === 0)) {
                const noResults = document.createElement('div');
                noResults.className = 'p-6 text-center text-gray-500 text-sm';
                noResults.textContent = emptyText;
                suggestions.appendChild(noResults);
                if (kbNav) kbNav.reset();
                return;
            }

            filtered.forEach(function (item) {
                const sub = subField && item[subField] ? String(item[subField]) : '';
                const row = document.createElement('div');
                row.className = 'cursor-pointer border-b border-gray-50 p-3 last:border-b-0 hover:bg-primary-50';
                row.innerHTML = '<div class="flex min-w-0 items-start gap-3">' +
                    '<div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-50">' +
                    '<i class="fas ' + icon + ' text-sm text-primary-600"></i></div>' +
                    '<div class="min-w-0 flex-1">' +
                    '<div class="text-sm font-medium text-gray-900">' + highlightKeyword(item.label, searchTermRaw) + '</div>' +
                    (sub
                        ? '<div class="text-xs text-gray-500">' + highlightKeyword(sub, searchTermRaw) + '</div>'
                        : '') +
                    '</div></div>';
                row.addEventListener('click', function () {
                    selectItem(item);
                });
                suggestions.appendChild(row);
            });
            if (kbNav) kbNav.reset();
        }

        const kbNav = typeof window.tesAttachDropdownKeyboardNav === 'function'
            ? window.tesAttachDropdownKeyboardNav({
                searchInput: searchInput,
                dropdown: dropdown,
                getOptions: function () {
                    return Array.from(suggestions.querySelectorAll(':scope > .cursor-pointer'));
                },
                isOpen: function () { return !dropdown.classList.contains('hidden'); },
                onOpen: function () {
                    showDropdown();
                    renderSuggestions();
                    floatDropdown(dropdown, searchInput);
                },
                onClose: hideDropdown,
            })
            : null;

        function setItems(nextItems, options) {
            options = options || {};
            items = Array.isArray(nextItems) ? nextItems.slice() : [];
            const keepId = String(hiddenInput.value || '');
            if (keepId !== '') {
                const still = items.find(function (item) {
                    return String(item.id) === keepId;
                });
                if (!still) {
                    suppressChange = !!options.silentClear;
                    clearSelection(true);
                    suppressChange = false;
                } else {
                    searchInput.value = still.label;
                }
            }
        }

        searchInput.addEventListener('focus', function () {
            showDropdown();
            requestAnimationFrame(function () {
                renderSuggestions();
                floatDropdown(dropdown, searchInput);
            });
        });

        searchInput.addEventListener('input', function () {
            hiddenInput.value = '';
            if (dropdown.classList.contains('hidden')) showDropdown();
            renderSuggestions();
            floatDropdown(dropdown, searchInput);
        });

        const clearBtn = document.getElementById(clearId);
        if (clearBtn) {
            clearBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                clearSelection(true);
            });
        }

        document.addEventListener('click', function (e) {
            if (!dropdown.contains(e.target) && e.target !== searchInput) {
                hideDropdown();
            }
        });

        window.addEventListener('scroll', function () {
            if (!dropdown.classList.contains('hidden')) {
                floatDropdown(dropdown, searchInput);
            }
        }, true);
        window.addEventListener('resize', function () {
            if (!dropdown.classList.contains('hidden')) {
                floatDropdown(dropdown, searchInput);
            }
        });

        window.tesFilterDropdownRegistry[cfg.prefix] = {
            setItems: setItems,
            clear: function () { clearSelection(true); },
            getValue: function () { return hiddenInput.value; },
        };
    };
})();
</x-csp-script>
@endpush
@endonce

@push('scripts')
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.tesBindSearchableFilterDropdown === 'function') {
        window.tesBindSearchableFilterDropdown({
            prefix: @json($prefix),
            hiddenId: @json($hiddenId),
            items: @json($items),
            emptyText: @json($emptyText),
            icon: @json($icon),
            subField: @json($subField),
            allOptionLabel: @json($allOptionLabel),
        });
    }
});
</x-csp-script>
@endpush
