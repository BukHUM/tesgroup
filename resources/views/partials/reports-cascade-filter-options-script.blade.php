{{-- Cascade report filter options by date range + route --}}
@php
    $url = $url ?? route('reports.filter-options');
    $dateFromId = $dateFromId ?? 'date_from';
    $dateToId = $dateToId ?? 'date_to';
    $routePrefix = $routePrefix ?? 'route';
    $routeHiddenId = $routeHiddenId ?? 'route_id';
    $hospitalPrefix = $hospitalPrefix ?? 'hospital';
    $driverPrefix = $driverPrefix ?? 'driver';
    $carPrefix = $carPrefix ?? 'car';
    $factorySelectId = $factorySelectId ?? null;
    $wasteSelectId = $wasteSelectId ?? null;
@endphp
@once
@push('scripts')
<x-csp-script>
(function () {
    if (typeof window.tesBindReportFilterCascade === 'function') {
        return;
    }

    window.tesBindReportFilterCascade = function (cfg) {
        const dateFrom = document.getElementById(cfg.dateFromId);
        const dateTo = document.getElementById(cfg.dateToId);
        const routeHidden = document.getElementById(cfg.routeHiddenId);
        if (!dateFrom || !dateTo || !routeHidden) return;

        let timer = null;
        let seq = 0;

        function debounce(fn, ms) {
            return function () {
                clearTimeout(timer);
                timer = setTimeout(fn, ms);
            };
        }

        function fillSelect(selectEl, rows, valueKey, labelFn, selected) {
            if (!selectEl) return;
            const current = selected != null ? String(selected) : String(selectEl.value || '');
            selectEl.innerHTML = '';
            const all = document.createElement('option');
            all.value = '';
            all.textContent = 'ทั้งหมด';
            selectEl.appendChild(all);
            (rows || []).forEach(function (row) {
                const opt = document.createElement('option');
                opt.value = row[valueKey];
                opt.textContent = labelFn(row);
                selectEl.appendChild(opt);
            });
            if (current && Array.from(selectEl.options).some(function (o) { return o.value === current; })) {
                selectEl.value = current;
            } else {
                selectEl.value = '';
            }
        }

        function applyPayload(data, requestedRouteId) {
            const reg = window.tesFilterDropdownRegistry || {};
            if (reg[cfg.routePrefix] && data.routesForDropdown) {
                const before = String(routeHidden.value || '');
                reg[cfg.routePrefix].setItems(data.routesForDropdown, { silentClear: true });
                const after = String(routeHidden.value || '');
                if (before !== '' && after === '' && String(requestedRouteId || '') === before) {
                    refreshDebounced();
                    return;
                }
            }
            if (reg[cfg.hospitalPrefix] && data.hospitalsForDropdown) {
                reg[cfg.hospitalPrefix].setItems(data.hospitalsForDropdown, { silentClear: false });
            }
            if (reg[cfg.driverPrefix] && data.driversForDropdown) {
                reg[cfg.driverPrefix].setItems(data.driversForDropdown, { silentClear: false });
            }
            if (reg[cfg.carPrefix] && data.carsForDropdown) {
                reg[cfg.carPrefix].setItems(data.carsForDropdown, { silentClear: false });
            }

            const factorySelect = cfg.factorySelectId ? document.getElementById(cfg.factorySelectId) : null;
            fillSelect(factorySelect, data.factories || [], 'id', function (f) {
                return f.shot_name || f.full_name || ('#' + f.id);
            });

            const wasteSelect = cfg.wasteSelectId ? document.getElementById(cfg.wasteSelectId) : null;
            fillSelect(wasteSelect, data.wasteTypes || [], 'id', function (w) {
                return w.waste_name || ('#' + w.id);
            });
        }

        function refresh() {
            const from = (dateFrom.value || '').trim();
            const to = (dateTo.value || '').trim();
            if (!from || !to) return;

            const mySeq = ++seq;
            const routeId = routeHidden.value || '0';
            const params = new URLSearchParams({
                date_from: from,
                date_to: to,
                route_id: routeId,
            });

            fetch(cfg.url + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            })
                .then(function (res) {
                    if (!res.ok) throw new Error('filter-options ' + res.status);
                    return res.json();
                })
                .then(function (data) {
                    if (mySeq !== seq) return;
                    applyPayload(data, routeId);
                })
                .catch(function () {
                    /* keep previous options on network error */
                });
        }

        const refreshDebounced = debounce(refresh, 250);

        dateFrom.addEventListener('change', refreshDebounced);
        dateTo.addEventListener('change', refreshDebounced);
        routeHidden.addEventListener('change', refreshDebounced);
    };
})();
</x-csp-script>
@endpush
@endonce

@push('scripts')
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.tesBindReportFilterCascade === 'function') {
        window.tesBindReportFilterCascade({
            url: @json($url),
            dateFromId: @json($dateFromId),
            dateToId: @json($dateToId),
            routePrefix: @json($routePrefix),
            routeHiddenId: @json($routeHiddenId),
            hospitalPrefix: @json($hospitalPrefix),
            driverPrefix: @json($driverPrefix),
            carPrefix: @json($carPrefix),
            factorySelectId: @json($factorySelectId),
            wasteSelectId: @json($wasteSelectId),
        });
    }
});
</x-csp-script>
@endpush
