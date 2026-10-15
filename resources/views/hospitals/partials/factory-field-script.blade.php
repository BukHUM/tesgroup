@push('scripts')
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const allFactories = @json($allFactories ?? []);
    const searchInput = document.getElementById('hospital_factory_search');
    const dropdown = document.getElementById('hospital_factory_dropdown');
    const hiddenInput = document.getElementById('default_factory_id');
    const suggestions = document.getElementById('hospital_factory_suggestions');
    const clearBtn = document.getElementById('hospital_factory_clear_choice');
    const routeHidden = document.getElementById('route_id');
    const regionHidden = document.getElementById('region_id');
    const routeHint = document.getElementById('hospital_factory_route_hint');

    if (!searchInput || !dropdown || !hiddenInput || !suggestions) {
        return;
    }

    function routeId() {
        return parseInt(routeHidden?.value || '0', 10) || 0;
    }

    function regionId() {
        return parseInt(regionHidden?.value || '0', 10) || 0;
    }

    function allowedFactoryIds() {
        const rid = routeId();
        if (rid > 0) {
            const routeLinked = allFactories
                .filter(function (f) { return parseInt(f.parent_zone_id, 10) === rid; })
                .map(function (f) { return parseInt(f.id, 10); })
                .filter(function (id) { return id > 0; });
            if (routeLinked.length > 0) {
                return routeLinked;
            }
        }

        const regId = regionId();
        if (regId > 0) {
            const regional = allFactories
                .filter(function (f) {
                    const fRegion = parseInt(f.region_id, 10) || 0;
                    const fParent = parseInt(f.parent_zone_id, 10) || 0;
                    return fRegion === regId || fParent === regId;
                })
                .map(function (f) { return parseInt(f.id, 10); })
                .filter(function (id) { return id > 0; });
            if (regional.length > 0) {
                return regional;
            }
        }

        return allFactories
            .map(function (f) { return parseInt(f.id, 10); })
            .filter(function (id) { return id > 0; });
    }

    function filteredFactories(query) {
        const allowed = new Set(allowedFactoryIds());
        const q = (query || '').trim().toLowerCase();
        return allFactories.filter(function (f) {
            if (!allowed.has(parseInt(f.id, 10))) {
                return false;
            }
            if (q === '') {
                return true;
            }
            return String(f.full_name || '').toLowerCase().includes(q);
        });
    }

    function updateRouteHint() {
        if (!routeHint) {
            return;
        }
        const rid = routeId();
        const regId = regionId();
        if (rid > 0) {
            routeHint.textContent = 'แสดงโรงกำจัดในสายงานที่เลือก (หรือภูมิภาคเดียวกันหากไม่มีในสาย)';
        } else if (regId > 0) {
            routeHint.textContent = 'แสดงโรงกำจัดในภูมิภาคที่เลือก';
        } else {
            routeHint.textContent = 'ไม่บังคับ — เลือกโรงกำจัดที่รับมอบมูลฝอยจากโรงพยาบาลนี้ (เลือกสายงานเพื่อกรองรายการ)';
        }
    }

    function clearSelection() {
        hiddenInput.value = '';
        searchInput.value = '';
    }

    function clearIfInvalid() {
        if (!hiddenInput.value) {
            return;
        }
        const allowed = new Set(allowedFactoryIds());
        const current = parseInt(hiddenInput.value, 10) || 0;
        if (!allowed.has(current)) {
            clearSelection();
        }
    }

    function renderSuggestions(query) {
        const items = filteredFactories(query).slice(0, 80);
        suggestions.innerHTML = '';
        if (items.length === 0) {
            suggestions.innerHTML = '<p class="px-3 py-2 text-sm text-gray-500">ไม่พบโรงกำจัด — ลองเลือกสายงานหรือค้นหาด้วยชื่อบางส่วน</p>';
            return;
        }
        items.forEach(function (item) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'block w-full border-b border-gray-50 px-3 py-2.5 text-left text-sm text-gray-900 transition hover:bg-primary-50';
            btn.textContent = item.full_name || ('#' + item.id);
            btn.addEventListener('click', function () {
                hiddenInput.value = String(item.id);
                searchInput.value = item.full_name || '';
                dropdown.classList.add('hidden');
            });
            suggestions.appendChild(btn);
        });
    }

    let factoryKbNav = null;

    function openDropdown() {
        renderSuggestions(searchInput.value);
        dropdown.classList.remove('hidden');
        if (factoryKbNav) factoryKbNav.reset();
    }

    factoryKbNav = typeof window.tesAttachDropdownKeyboardNav === 'function'
        ? window.tesAttachDropdownKeyboardNav({
            searchInput: searchInput,
            dropdown: dropdown,
            getOptions: function () {
                return Array.from(suggestions.querySelectorAll(':scope > button'));
            },
            isOpen: function () { return !dropdown.classList.contains('hidden'); },
            onOpen: openDropdown,
            onClose: function () { dropdown.classList.add('hidden'); },
        })
        : null;

    searchInput.addEventListener('focus', openDropdown);
    searchInput.addEventListener('input', openDropdown);
    searchInput.addEventListener('click', openDropdown);

    document.addEventListener('click', function (e) {
        if (!dropdown.contains(e.target) && e.target !== searchInput) {
            dropdown.classList.add('hidden');
        }
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            clearSelection();
            dropdown.classList.add('hidden');
        });
    }

    if (routeHidden) {
        routeHidden.addEventListener('change', function () {
            clearIfInvalid();
            updateRouteHint();
        });
        routeHidden.addEventListener('tes-route-change', function () {
            clearIfInvalid();
            updateRouteHint();
        });
    }
    if (regionHidden) {
        regionHidden.addEventListener('change', function () {
            clearIfInvalid();
            updateRouteHint();
        });
    }

    updateRouteHint();
});
</x-csp-script>
@endpush
