@include('partials.bind-searchable-route-dropdown-script', [
    'prefix' => 'inverter_print_route',
    'hiddenId' => 'inverter_print_route_id',
    'routesWindowKey' => 'inverterPrintRoutes',
    'routes' => $parentZoneRoutes,
])

<script>
(function () {
    const modal = document.getElementById('inverter-print-qr-modal');
    const form = document.getElementById('inverter-print-qr-form');
    const routeHidden = document.getElementById('inverter_print_route_id');
    const hospitalSelect = document.getElementById('inverter_print_hospital_id');
    const hospitalHint = document.getElementById('inverter-print-hospital-hint');
    const submitBtn = document.getElementById('inverter-print-qr-submit');
    const openBtn = document.getElementById('inverter-print-qr-open-btn');
    const allHospitals = {!! json_encode($hospitalsForPrint ?? []) !!};

    if (!modal || !form || !routeHidden || !hospitalSelect) {
        return;
    }

    function getRouteContext() {
        const routeId = parseInt(routeHidden.value || '0', 10);
        const regionId = parseInt(routeHidden.getAttribute('data-parent') || '0', 10);
        return { routeId, regionId };
    }

    function hospitalMatchesRoute(hospital, routeId, regionId) {
        const pz = hospital.parent_zone_id != null ? parseInt(hospital.parent_zone_id, 10) : NaN;
        if (!routeId) return false;
        if (pz === routeId) return true;
        return regionId > 0 && pz === regionId;
    }

    function rebuildHospitalOptions() {
        const { routeId, regionId } = getRouteContext();
        const hasRoute = routeId > 0;

        hospitalSelect.innerHTML = '';
        const allOpt = document.createElement('option');
        allOpt.value = '';
        allOpt.textContent = hasRoute ? '— ทุกโรงพยาบาลในสายงาน —' : '— เลือกสายงานก่อน —';
        hospitalSelect.appendChild(allOpt);

        if (hasRoute) {
            allHospitals.forEach(function (h) {
                if (!hospitalMatchesRoute(h, routeId, regionId)) return;
                const opt = document.createElement('option');
                opt.value = String(h.id);
                opt.textContent = h.hospital_name;
                hospitalSelect.appendChild(opt);
            });
        }

        hospitalSelect.disabled = !hasRoute;
        if (submitBtn) submitBtn.disabled = !hasRoute;
        if (hospitalHint) {
            hospitalHint.textContent = hasRoute
                ? 'ไม่เลือก = พิมพ์ทุกโรงพยาบาลในสายงาน · เลือก = เฉพาะโรงที่เลือก'
                : 'เลือกสายงานก่อน จึงจะเลือกโรงพยาบาลได้';
            hospitalHint.classList.toggle('text-amber-700', !hasRoute);
            hospitalHint.classList.toggle('text-gray-500', hasRoute);
        }
    }

    function openModal() {
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        rebuildHospitalOptions();
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
    }

    if (openBtn) {
        openBtn.addEventListener('click', function (e) {
            e.preventDefault();
            openModal();
        });
    }

    modal.querySelectorAll('[data-dismiss-inverter-print-qr]').forEach(function (el) {
        el.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    routeHidden.addEventListener('tes-route-change', rebuildHospitalOptions);
    routeHidden.addEventListener('change', rebuildHospitalOptions);

    form.addEventListener('submit', function (e) {
        const { routeId } = getRouteContext();
        if (!routeId) {
            e.preventDefault();
            alert('กรุณาเลือกสายงาน');
            return;
        }
        closeModal();
    });

    document.addEventListener('DOMContentLoaded', rebuildHospitalOptions);
})();
</script>
