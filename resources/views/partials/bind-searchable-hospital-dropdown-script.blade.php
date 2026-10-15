@php
    $prefix = $prefix ?? 'hospital';
    $hiddenId = $hiddenId ?? 'hospital_id';
    $routeHiddenId = $routeHiddenId ?? 'route_parent_zone_id';
    $hintId = $hintId ?? null;
    $standalone = $standalone ?? false;
    $hospitalsJson = json_encode($hospitals ?? []);
@endphp
@push('scripts')
<x-csp-script>
(function () {
    const config = {
        prefix: @json($prefix),
        hiddenId: @json($hiddenId),
        routeHiddenId: @json($routeHiddenId),
        hintId: @json($hintId),
        standalone: @json($standalone),
        hospitals: {!! $hospitalsJson !!},
    };

    if (typeof window.tesBindSearchableHospitalDropdown !== 'function') {
        window.tesBindSearchableHospitalDropdown = function (cfg) {
            const searchId = cfg.prefix + '_search';
            const dropdownId = cfg.prefix + '_dropdown';
            const suggestionsId = cfg.prefix + '_suggestions';
            const clearId = cfg.prefix + '_clear_choice';

            const searchInput = document.getElementById(searchId);
            const dropdown = document.getElementById(dropdownId);
            const hiddenInput = document.getElementById(cfg.hiddenId);
            const routeHidden = cfg.standalone ? null : document.getElementById(cfg.routeHiddenId);
            const suggestions = document.getElementById(suggestionsId);
            const hintEl = cfg.hintId ? document.getElementById(cfg.hintId) : null;
            if (!searchInput || !dropdown || !hiddenInput || !suggestions) return;
            if (!cfg.standalone && !routeHidden) return;

            function getRouteContext() {
                if (cfg.standalone) {
                    return { routeId: 0, regionId: 0 };
                }
                const routeId = parseInt(routeHidden.value || '0', 10);
                const regionId = parseInt(routeHidden.getAttribute('data-parent') || '0', 10);
                return { routeId, regionId };
            }

            function hospitalMatchesRoute(hospital, routeId, regionId) {
                if (cfg.standalone) return true;
                const pz = hospital.parent_zone_id != null ? parseInt(hospital.parent_zone_id, 10) : NaN;
                if (!routeId) return false;
                if (pz === routeId) return true;
                return regionId > 0 && pz === regionId;
            }

            function filteredHospitals(searchTermRaw) {
                const { routeId, regionId } = getRouteContext();
                const searchTerm = String(searchTermRaw ?? '').trim().toLocaleLowerCase('th');

                return cfg.hospitals.filter(function (item) {
                    if (!hospitalMatchesRoute(item, routeId, regionId)) return false;
                    if (searchTerm.length === 0) return true;
                    const name = (item.hospital_name || '').toLocaleLowerCase('th');
                    return name.includes(searchTerm) || String(item.id).includes(searchTerm);
                });
            }

            function syncRouteUi() {
                if (cfg.standalone) {
                    searchInput.disabled = false;
                    searchInput.placeholder = 'พิมพ์ค้นหาหรือคลิกเลือกโรงพยาบาล...';
                    if (hintEl) {
                        hintEl.classList.remove('text-amber-700');
                        hintEl.textContent = 'เลือกโรงพยาบาลที่ติดตั้งถังได้ (ไม่บังคับ)';
                    }
                    return;
                }

                const { routeId } = getRouteContext();
                const hasRoute = routeId > 0;

                searchInput.disabled = !hasRoute;
                searchInput.placeholder = hasRoute
                    ? 'พิมพ์ค้นหาหรือคลิกเลือกโรงพยาบาล...'
                    : '— เลือกสายงานก่อน —';

                if (hintEl) {
                    hintEl.classList.toggle('text-amber-700', !hasRoute);
                    hintEl.textContent = hasRoute
                        ? 'เลือกโรงพยาบาลที่ติดตั้งถัง — แสดงเฉพาะโรงพยาบาลในสายงานที่เลือก'
                        : 'เลือกสายงานก่อน จึงจะเลือกโรงพยาบาลได้';
                }

                if (!hasRoute) {
                    hiddenInput.value = '';
                    searchInput.value = '';
                    hideDropdown();
                } else if (hiddenInput.value) {
                    const selected = cfg.hospitals.find(function (h) {
                        return String(h.id) === String(hiddenInput.value);
                    });
                    if (!selected || !hospitalMatchesRoute(selected, routeId, getRouteContext().regionId)) {
                        hiddenInput.value = '';
                        searchInput.value = '';
                    } else {
                        searchInput.value = selected.hospital_name || '';
                    }
                }
            }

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
                suggestions.innerHTML = '';
                const filtered = filteredHospitals(searchTermRaw);

                if (filtered.length === 0) {
                    const noResults = document.createElement('div');
                    noResults.className = 'p-8 text-center text-gray-500';
                    noResults.innerHTML = '<div class="text-sm font-semibold mb-2 text-gray-600">ไม่พบโรงพยาบาล</div><div class="text-xs text-gray-400">ไม่มีโรงพยาบาลในสายนี้ หรือลองค้นหาด้วยชื่อบางส่วน</div>';
                    suggestions.appendChild(noResults);
                    if (kbNav) kbNav.reset();
                    return;
                }

                filtered.forEach(function (item) {
                    const row = document.createElement('div');
                    row.className = 'cursor-pointer border-b border-gray-50 p-3 last:border-b-0 hover:bg-primary-50';
                    const highlightedName = highlightKeyword(item.hospital_name, searchTermRaw);
                    const highlightedId = highlightKeyword(String(item.id), searchTermRaw);
                    row.innerHTML = '<div class="flex min-w-0 items-start gap-3">' +
                        '<div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-50">' +
                        '<i class="fas fa-hospital text-sm text-primary-600"></i></div>' +
                        '<div class="min-w-0 flex-1 break-words">' +
                        '<div class="text-base font-medium text-gray-900">' + highlightedName + '</div>' +
                        '<div class="text-sm text-gray-500">โรงพยาบาล (ID: ' + highlightedId + ')</div></div></div>';
                    row.addEventListener('click', function () {
                        hiddenInput.value = item.id;
                        searchInput.value = item.hospital_name;
                        hideDropdown();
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
                        if (searchInput.disabled) return;
                        showDropdown();
                        renderSuggestions();
                        floatDropdown(dropdown, searchInput);
                    },
                    onClose: hideDropdown,
                })
                : null;

            searchInput.addEventListener('focus', function () {
                if (searchInput.disabled) return;
                showDropdown();
                requestAnimationFrame(function () {
                    renderSuggestions();
                    floatDropdown(dropdown, searchInput);
                });
            });

            searchInput.addEventListener('input', function () {
                if (searchInput.disabled) return;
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
                    searchInput.value = '';
                    hideDropdown();
                });
            }

            function onRouteChange() {
                syncRouteUi();
            }

            if (routeHidden) {
                routeHidden.addEventListener('tes-route-change', onRouteChange);
                routeHidden.addEventListener('change', onRouteChange);
            }

            syncRouteUi();
        };
    }

    document.addEventListener('DOMContentLoaded', function () {
        window.tesBindSearchableHospitalDropdown(config);
    });
})();
</x-csp-script>
@endpush
