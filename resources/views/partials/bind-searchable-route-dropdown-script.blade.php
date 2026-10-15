@php
    $prefix = $prefix ?? 'route';
    $hiddenId = $hiddenId ?? 'parent_zone_id';
    $regionDisplayId = ($prefix ?? 'route').'_region_display';
    $routesWindowKey = $routesWindowKey ?? null;
    $routesJson = json_encode($routes ?? []);
@endphp
@push('scripts')
<x-csp-script>
(function () {
    const config = {
        prefix: @json($prefix),
        hiddenId: @json($hiddenId),
        regionDisplayId: @json($regionDisplayId),
        routesWindowKey: @json($routesWindowKey),
        routes: {!! $routesJson !!},
    };

    if (typeof window.tesBindSearchableRouteDropdown !== 'function') {
        window.tesBindSearchableRouteDropdown = function (cfg) {
            const searchId = cfg.prefix + '_search';
            const dropdownId = cfg.prefix + '_dropdown';
            const suggestionsId = cfg.prefix + '_suggestions';
            const clearId = cfg.prefix + '_clear_choice';

            const searchInput = document.getElementById(searchId);
            const dropdown = document.getElementById(dropdownId);
            const hiddenInput = document.getElementById(cfg.hiddenId);
            const suggestions = document.getElementById(suggestionsId);
            const regionDisp = document.getElementById(cfg.regionDisplayId);
            if (!searchInput || !dropdown || !hiddenInput || !suggestions) return;

            function syncRegionDisplay() {
                if (!regionDisp) return;
                const region = hiddenInput.getAttribute('data-region') || '';
                regionDisp.textContent = region || '—';
            }

            function notifyRouteChange(item) {
                hiddenInput.dispatchEvent(new CustomEvent('tes-route-change', {
                    bubbles: true,
                    detail: { item: item || null },
                }));
            }

            function routeMatchesRegionFilter(item) {
                if (cfg.filterRegionId == null || cfg.filterRegionId === '') {
                    return true;
                }
                if (item.applies_all_regions) {
                    return true;
                }
                return item.parent_id != null && String(item.parent_id) === String(cfg.filterRegionId);
            }

            cfg.filterRegionId = null;
            cfg.setFilterRegionId = function (regionId) {
                cfg.filterRegionId = regionId != null && regionId !== '' ? String(regionId) : null;
                const currentId = hiddenInput.value;
                if (currentId) {
                    const item = cfg.routes.find(function (r) {
                        return String(r.id) === String(currentId);
                    });
                    if (item && !routeMatchesRegionFilter(item)) {
                        hiddenInput.value = '';
                        hiddenInput.removeAttribute('data-region');
                        hiddenInput.removeAttribute('data-parent');
                        searchInput.value = '';
                        syncRegionDisplay();
                        notifyRouteChange(null);
                    }
                }
            };

            window.tesRouteDropdownControllers = window.tesRouteDropdownControllers || {};
            window.tesRouteDropdownControllers[cfg.prefix] = cfg;

            function rememberDropdownHome(el) {
                if (!el || el._tesPortalHome) return;
                el._tesPortalHome = { parent: el.parentNode, next: el.nextSibling };
            }

            function portalDropdown(el) {
                rememberDropdownHome(el);
                if (el.parentNode !== document.body) document.body.appendChild(el);
                el.setAttribute('data-tes-portaled', '1');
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
                el.removeAttribute('data-tes-portaled');
            }

            function resetDropdownStyle(el) {
                if (!el) return;
                el.style.position = '';
                el.style.top = '';
                el.style.left = '';
                el.style.width = '';
                el.style.maxHeight = '';
                el.style.zIndex = '';
                el.removeAttribute('data-tes-floating');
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
                el.setAttribute('data-tes-floating', '1');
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
                const markClose = '</mark>';
                let html = '';
                let last = 0;
                let pos = lowerRaw.indexOf(lowerKw, last);

                if (pos === -1) return escapeHtml(raw);

                while (pos !== -1) {
                    if (pos > last) html += escapeHtml(raw.slice(last, pos));
                    html += markOpen + escapeHtml(raw.slice(pos, pos + kw.length)) + markClose;
                    last = pos + kw.length;
                    pos = lowerRaw.indexOf(lowerKw, last);
                }
                if (last < raw.length) html += escapeHtml(raw.slice(last));
                return html;
            }

            function renderSuggestions() {
                const searchTermRaw = searchInput.value.trim();
                const searchTerm = searchTermRaw.toLocaleLowerCase('th');
                suggestions.innerHTML = '';
                const filtered = cfg.routes.filter(function (item) {
                    if (!routeMatchesRegionFilter(item)) {
                        return false;
                    }
                    if (searchTerm.length === 0) return true;
                    const lab = (item.label || '').toLocaleLowerCase('th');
                    const reg = (item.region_name || '').toLocaleLowerCase('th');
                    const code = (item.code || '').toLocaleLowerCase('th');
                    return lab.includes(searchTerm) || reg.includes(searchTerm) || code.includes(searchTerm) || String(item.id).includes(searchTerm);
                });

                if (filtered.length === 0) {
                    const noResults = document.createElement('div');
                    noResults.className = 'p-8 text-center text-gray-500';
                    noResults.innerHTML = '<div class="text-sm font-semibold mb-2 text-gray-600">ไม่พบสายงาน</div><div class="text-xs text-gray-400">ลองค้นหาด้วยหมายเลขสาย ชื่อจังหวัด หรือภูมิภาค</div>';
                    suggestions.appendChild(noResults);
                    if (kbNav) kbNav.reset();
                    return;
                }

                filtered.forEach(function (item) {
                    const row = document.createElement('div');
                    row.className = 'cursor-pointer border-b border-gray-50 p-3 last:border-b-0 hover:bg-primary-50';
                    const highlightedName = highlightKeyword(item.label, searchTermRaw);
                    const highlightedRegion = highlightKeyword(String(item.region_name || '—'), searchTermRaw);
                    row.innerHTML = '<div class="flex min-w-0 items-start gap-3">' +
                        '<div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-50">' +
                        '<i class="fas fa-road text-sm text-primary-600"></i></div>' +
                        '<div class="min-w-0 flex-1 break-words">' +
                        '<div class="text-base font-medium text-gray-900">' + highlightedName + '</div>' +
                        '<div class="break-words text-sm text-gray-500">' + highlightedRegion + '</div>' +
                        '</div></div>';
                    row.addEventListener('click', function () {
                        hiddenInput.value = item.id;
                        hiddenInput.setAttribute('data-region', item.region_name || '');
                        hiddenInput.setAttribute('data-parent', item.parent_id != null ? String(item.parent_id) : '');
                        searchInput.value = item.label;
                        hideDropdown();
                        syncRegionDisplay();
                        notifyRouteChange(item);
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
                        const sticky = Array.from(dropdown.querySelectorAll('.sticky button, .sticky [data-tes-dd-option]'));
                        const rows = Array.from(suggestions.querySelectorAll(':scope > .cursor-pointer'));
                        return sticky.concat(rows);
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

            searchInput.addEventListener('focus', function () {
                showDropdown();
                requestAnimationFrame(function () {
                    renderSuggestions();
                    floatDropdown(dropdown, searchInput);
                });
            });

            searchInput.addEventListener('input', function () {
                if (dropdown.classList.contains('hidden')) showDropdown();
                renderSuggestions();
                floatDropdown(dropdown, searchInput);
            });

            const clearBtn = document.getElementById(clearId);
            if (clearBtn) {
                clearBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    hiddenInput.value = '';
                    hiddenInput.removeAttribute('data-region');
                    hiddenInput.removeAttribute('data-parent');
                    searchInput.value = '';
                    hideDropdown();
                    syncRegionDisplay();
                    notifyRouteChange(null);
                });
            }

            if (!window.__tesRouteDropdownDismissBound) {
                window.__tesRouteDropdownDismissBound = true;
                document.addEventListener('pointerdown', function (e) {
                    if (e.target.closest('[id$="_search"], [id$="_dropdown"], label[for]')) return;
                    document.querySelectorAll('[id$="_dropdown"]:not(.hidden)').forEach(function (dd) {
                        dd.classList.add('hidden');
                        resetDropdownStyle(dd);
                        restoreDropdownDom(dd);
                        const sug = document.getElementById(dd.id.replace(/_dropdown$/, '_suggestions'));
                        if (sug) sug.innerHTML = '';
                    });
                });
                window.addEventListener('scroll', function () {
                    document.querySelectorAll('[id$="_dropdown"][data-tes-portaled="1"]:not(.hidden)').forEach(function (dd) {
                        const input = document.getElementById(dd.id.replace(/_dropdown$/, '_search'));
                        if (input) floatDropdown(dd, input);
                    });
                }, true);
                window.addEventListener('resize', function () {
                    document.querySelectorAll('[id$="_dropdown"][data-tes-portaled="1"]:not(.hidden)').forEach(function (dd) {
                        const input = document.getElementById(dd.id.replace(/_dropdown$/, '_search'));
                        if (input) floatDropdown(dd, input);
                    });
                });
            }

            syncRegionDisplay();
        };
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (config.routesWindowKey && Array.isArray(window[config.routesWindowKey])) {
            config.routes = window[config.routesWindowKey];
        }
        window.tesBindSearchableRouteDropdown(config);
    });
})();
</x-csp-script>
@endpush

@push('styles')
<style>
[id$="_dropdown"] {
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    margin-top: 4px;
    overflow-x: hidden;
    z-index: 60;
}
[id$="_dropdown"][data-tes-portaled="1"] {
    margin-top: 0;
    position: fixed !important;
    z-index: 10050 !important;
}
[id$="_suggestions"] { overflow-x: hidden; }
[id$="_suggestions"] mark {
    background-color: #fef3c7 !important;
    color: #92400e !important;
    padding: 2px 4px !important;
    border-radius: 4px !important;
    font-weight: 600 !important;
}
</style>
@endpush
