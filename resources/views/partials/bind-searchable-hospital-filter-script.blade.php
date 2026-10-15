@php
    $prefix = $prefix ?? 'filter_hospital';
    $hiddenId = $hiddenId ?? 'hospital_id';
    $hospitalsJson = json_encode($hospitals ?? []);
@endphp
@push('scripts')
<x-csp-script>
(function () {
    const config = {
        prefix: @json($prefix),
        hiddenId: @json($hiddenId),
        hospitals: {!! $hospitalsJson !!},
    };

    if (typeof window.tesBindSearchableHospitalFilter !== 'function') {
        window.tesBindSearchableHospitalFilter = function (cfg) {
            const searchId = cfg.prefix + '_search';
            const dropdownId = cfg.prefix + '_dropdown';
            const suggestionsId = cfg.prefix + '_suggestions';
            const clearId = cfg.prefix + '_clear_choice';

            const searchInput = document.getElementById(searchId);
            const dropdown = document.getElementById(dropdownId);
            const hiddenInput = document.getElementById(cfg.hiddenId);
            const suggestions = document.getElementById(suggestionsId);
            if (!searchInput || !dropdown || !hiddenInput || !suggestions) return;

            function filteredHospitals(searchTermRaw) {
                const searchTerm = String(searchTermRaw ?? '').trim().toLocaleLowerCase('th');
                if (searchTerm.length === 0) {
                    return cfg.hospitals.slice(0, 80);
                }
                return cfg.hospitals.filter(function (item) {
                    const name = (item.hospital_name || '').toLocaleLowerCase('th');
                    return name.includes(searchTerm) || String(item.id).includes(searchTerm);
                }).slice(0, 80);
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

            function renderSuggestions() {
                const searchTermRaw = searchInput.value.trim();
                suggestions.innerHTML = '';
                const filtered = filteredHospitals(searchTermRaw);

                if (filtered.length === 0) {
                    const noResults = document.createElement('div');
                    noResults.className = 'p-6 text-center text-gray-500 text-sm';
                    noResults.textContent = 'ไม่พบโรงพยาบาล — ลองค้นหาด้วยชื่อบางส่วน';
                    suggestions.appendChild(noResults);
                    if (kbNav) kbNav.reset();
                    return;
                }

                filtered.forEach(function (item) {
                    const row = document.createElement('div');
                    row.className = 'cursor-pointer border-b border-gray-50 p-3 last:border-b-0 hover:bg-primary-50';
                    row.innerHTML = '<div class="flex min-w-0 items-start gap-3">' +
                        '<div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-50">' +
                        '<i class="fas fa-hospital text-sm text-primary-600"></i></div>' +
                        '<div class="min-w-0 flex-1">' +
                        '<div class="text-sm font-medium text-gray-900">' + highlightKeyword(item.hospital_name, searchTermRaw) + '</div>' +
                        '<div class="text-xs text-gray-500">ID: ' + escapeHtml(String(item.id)) + '</div></div></div>';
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
                    searchInput.value = '';
                    hideDropdown();
                });
            }

            document.addEventListener('click', function (e) {
                if (!dropdown.contains(e.target) && e.target !== searchInput) {
                    hideDropdown();
                }
            });
        };
    }

    document.addEventListener('DOMContentLoaded', function () {
        window.tesBindSearchableHospitalFilter(config);
    });
})();
</x-csp-script>
@endpush
