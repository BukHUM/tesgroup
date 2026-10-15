@include('partials.bind-searchable-route-dropdown-script', [
    'prefix' => 'vehicle_print_route',
    'hiddenId' => 'vehicle_print_route_id',
    'routesWindowKey' => 'vehiclePrintRoutes',
    'routes' => $parentZoneRoutes,
])

<x-csp-script>
(function () {
    const modal = document.getElementById('vehicle-print-qr-modal');
    const form = document.getElementById('vehicle-print-qr-form');
    const routeHidden = document.getElementById('vehicle_print_route_id');
    const submitBtn = document.getElementById('vehicle-print-qr-submit');
    const openBtn = document.getElementById('vehicle-print-qr-open-btn');

    if (!modal || !form || !routeHidden) {
        return;
    }

    function syncSubmitState() {
        const routeId = parseInt(routeHidden.value || '0', 10);
        if (submitBtn) {
            submitBtn.disabled = routeId <= 0;
        }
    }

    function openModal() {
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        syncSubmitState();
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

    modal.querySelectorAll('[data-dismiss-vehicle-print-qr]').forEach(function (el) {
        el.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    routeHidden.addEventListener('tes-route-change', syncSubmitState);
    routeHidden.addEventListener('change', syncSubmitState);

    form.addEventListener('submit', function (e) {
        const routeId = parseInt(routeHidden.value || '0', 10);
        if (!routeId) {
            e.preventDefault();
            alert('กรุณาเลือกสายงาน');
            return;
        }
        closeModal();
    });

    document.addEventListener('DOMContentLoaded', syncSubmitState);
})();
</x-csp-script>
