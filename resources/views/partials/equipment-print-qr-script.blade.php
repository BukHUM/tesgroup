{{--
  Shared logic for equipment QR PDF print modals (tanks / printers / scales / inverters).

  Required vars:
    $modalId, $formId, $routeHiddenId, $hospitalSelectId, $hospitalHintId,
    $submitBtnId, $openBtnId, $routePrefix, $dismissSelector, $parentZoneRoutes
  Optional:
    $hospitalsForPrint, $routesWindowKey
--}}
@include('partials.bind-searchable-route-dropdown-script', [
    'prefix' => $routePrefix,
    'hiddenId' => $routeHiddenId,
    'routesWindowKey' => ($routesWindowKey ?? null),
    'routes' => $parentZoneRoutes,
])

<x-csp-script>
(function () {
    const modal = document.getElementById(@json($modalId));
    const form = document.getElementById(@json($formId));
    const routeHidden = document.getElementById(@json($routeHiddenId));
    const hospitalSelect = document.getElementById(@json($hospitalSelectId));
    const hospitalHint = document.getElementById(@json($hospitalHintId));
    const submitBtn = document.getElementById(@json($submitBtnId));
    const openBtn = document.getElementById(@json($openBtnId));
    const searchInput = document.getElementById(@json($routePrefix.'_search'));
    const dropdown = document.getElementById(@json($routePrefix.'_dropdown'));
    const allHospitals = {!! json_encode($hospitalsForPrint ?? []) !!};
    const UNASSIGNED = 'unassigned';

    if (!modal || !form || !routeHidden || !hospitalSelect) {
        return;
    }

    function getRouteContext() {
        const raw = (routeHidden.value || '').trim();
        if (raw === UNASSIGNED) {
            return { routeId: 0, regionId: 0, unassigned: true, raw: UNASSIGNED };
        }
        const routeId = parseInt(raw || '0', 10);
        const regionId = parseInt(routeHidden.getAttribute('data-parent') || '0', 10);
        return { routeId: Number.isFinite(routeId) ? routeId : 0, regionId, unassigned: false, raw };
    }

    function hospitalMatchesRoute(hospital, routeId, regionId) {
        const pz = hospital.parent_zone_id != null ? parseInt(hospital.parent_zone_id, 10) : NaN;
        if (!routeId) return true;
        if (pz === routeId) return true;
        return regionId > 0 && pz === regionId;
    }

    function rebuildHospitalOptions() {
        const ctx = getRouteContext();
        const hasRoute = ctx.routeId > 0;
        const unassigned = ctx.unassigned;

        hospitalSelect.innerHTML = '';
        const allOpt = document.createElement('option');
        allOpt.value = '';
        if (unassigned) {
            allOpt.textContent = '— ไม่ระบุโรงพยาบาล (ทุกโรง · เฉพาะที่ยังไม่ผูกสาย) —';
        } else if (hasRoute) {
            allOpt.textContent = '— ไม่ระบุโรงพยาบาล (ทุกโรงในสายงาน) —';
        } else {
            allOpt.textContent = '— ไม่ระบุโรงพยาบาล (พิมพ์ทั้งหมด) —';
        }
        hospitalSelect.appendChild(allOpt);

        allHospitals.forEach(function (h) {
            if (hasRoute && !hospitalMatchesRoute(h, ctx.routeId, ctx.regionId)) return;
            const opt = document.createElement('option');
            opt.value = String(h.id);
            opt.textContent = h.hospital_name;
            hospitalSelect.appendChild(opt);
        });

        hospitalSelect.disabled = false;
        if (submitBtn) submitBtn.disabled = false;
        if (hospitalHint) {
            if (unassigned) {
                hospitalHint.textContent = 'พิมพ์เฉพาะรายการที่ยังไม่ผูกสายงาน · เลือกโรงพยาบาลได้ถ้าต้องการจำกัด';
            } else if (hasRoute) {
                hospitalHint.textContent = 'ไม่เลือกโรงพยาบาล = ทุกโรงในสายงาน · เลือก = เฉพาะโรงที่เลือก';
            } else {
                hospitalHint.textContent = 'ไม่เลือกสายงาน + ไม่เลือกโรงพยาบาล = พิมพ์ทั้งหมด (สูงสุด 500 รายการ)';
            }
            hospitalHint.classList.remove('text-amber-700');
            hospitalHint.classList.add('text-gray-500');
        }
    }

    function selectUnassigned() {
        routeHidden.value = UNASSIGNED;
        routeHidden.removeAttribute('data-region');
        routeHidden.removeAttribute('data-parent');
        if (searchInput) searchInput.value = 'ยังไม่ผูกสายงาน';
        routeHidden.dispatchEvent(new Event('change', { bubbles: true }));
        routeHidden.dispatchEvent(new CustomEvent('tes-route-change', {
            bubbles: true,
            detail: { item: { id: UNASSIGNED, label: 'ยังไม่ผูกสายงาน' } },
        }));
        if (dropdown) dropdown.classList.add('hidden');
        rebuildHospitalOptions();
    }

    function ensureUnassignedOption() {
        if (!dropdown || dropdown.querySelector('[data-print-qr-unassigned]')) return;
        const sticky = dropdown.querySelector('.sticky');
        if (!sticky) return;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.setAttribute('data-print-qr-unassigned', '1');
        btn.className = 'mt-1 w-full rounded p-1 text-left text-sm transition-colors hover:bg-amber-50 text-amber-800';
        btn.innerHTML = '<i class="fas fa-unlink mr-1 text-amber-600"></i>เฉพาะที่ยังไม่ผูกสายงาน';
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            selectUnassigned();
        });
        sticky.appendChild(btn);
    }

    function openModal() {
        ensureUnassignedOption();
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

    modal.querySelectorAll(@json($dismissSelector)).forEach(function (el) {
        el.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    routeHidden.addEventListener('tes-route-change', rebuildHospitalOptions);
    routeHidden.addEventListener('change', rebuildHospitalOptions);

    // Clearing the route dropdown must not leave "unassigned" stuck in the search box.
    const clearBtn = document.getElementById(@json($routePrefix.'_clear_choice'));
    if (clearBtn) {
        clearBtn.innerHTML = '<i class="fas fa-times-circle mr-1 text-gray-500"></i>ไม่ระบุสายงาน (พิมพ์ทั้งหมด)';
        clearBtn.addEventListener('click', function () {
            setTimeout(rebuildHospitalOptions, 0);
        });
    }

    form.addEventListener('submit', function () {
        closeModal();
    });

    document.addEventListener('DOMContentLoaded', function () {
        ensureUnassignedOption();
        rebuildHospitalOptions();
    });
})();
</x-csp-script>
