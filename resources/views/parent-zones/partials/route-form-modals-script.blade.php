<x-csp-script>
(function () {
    const createModal = document.getElementById('createRouteModal');
    const editModal = document.getElementById('editRouteModal');
    const openCreateBtn = document.getElementById('btnOpenCreateRouteModal');
    const createFirstInput = document.getElementById('create_parent_zone_code');
    const editFirstInput = document.getElementById('edit_parent_zone_code');

    function openModal(modal, focusEl) {
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        setTimeout(() => focusEl?.focus(), 50);
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        if (createModal?.classList.contains('hidden') && editModal?.classList.contains('hidden')) {
            document.body.classList.remove('overflow-hidden');
        }
    }

    function closeAllModals() {
        closeModal(createModal);
        closeModal(editModal);
        document.body.classList.remove('overflow-hidden');
    }

    function setMultiSelectValues(select, values) {
        if (!select) return;
        const set = new Set((values || []).map(String));
        Array.from(select.options).forEach((opt) => {
            opt.selected = set.has(String(opt.value));
        });
    }

    function populateEditModal(payload) {
        const form = document.getElementById('editRouteForm');
        if (!form || !payload) return;

        form.action = payload.update_url || '#';

        document.getElementById('edit_parent_zone_code').value = payload.parent_zone_code || '';
        document.getElementById('edit_parent_zone_name').value = payload.parent_zone_name || '';

        const allRegionsCheckbox = document.getElementById('edit_applies_all_regions');
        const parentSelect = document.getElementById('edit_parent_id');
        const provinceSelect = document.getElementById('edit_thailand_province_ids');

        if (provinceSelect) {
            provinceSelect.dataset.selected = JSON.stringify(payload.thailand_province_ids || []);
        }

        if (allRegionsCheckbox) {
            allRegionsCheckbox.checked = Boolean(payload.applies_all_regions);
        }

        if (parentSelect) {
            parentSelect.value = payload.parent_id ? String(payload.parent_id) : '';
        }

        setMultiSelectValues(document.getElementById('edit_hospital_type_ids'), payload.hospital_type_ids || []);

        const inactive = String(payload.inactive ?? '0');
        form.querySelectorAll('.edit-inactive-radio').forEach((radio) => {
            radio.checked = radio.value === inactive;
        });

        const outsideFactory = document.getElementById('edit_mobile_allow_outside_factory_checkin');
        if (outsideFactory) {
            outsideFactory.checked = Boolean(payload.mobile_allow_outside_factory_checkin);
        }

        const skipTank = document.getElementById('edit_mobile_skip_tank_on_truck');
        if (skipTank) {
            skipTank.checked = Boolean(payload.mobile_skip_tank_on_truck);
        }

        const returnToInput = document.getElementById('edit_return_to');
        if (returnToInput) {
            returnToInput.value = payload.return_to || '';
        }

        allRegionsCheckbox?.dispatchEvent(new Event('change'));
        parentSelect?.dispatchEvent(new Event('change'));
    }

    openCreateBtn?.addEventListener('click', () => openModal(createModal, createFirstInput));

    document.querySelectorAll('[data-route-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            closeModal(btn.closest('#createRouteModal') || btn.closest('#editRouteModal'));
        });
    });

    [createModal, editModal].forEach((modal) => {
        modal?.addEventListener('click', (e) => {
            if (e.target === modal || e.target?.matches?.('[data-route-modal-backdrop]')) {
                closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllModals();
    });

    document.querySelectorAll('.btn-edit-route').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            let payload = null;
            try {
                payload = JSON.parse(btn.dataset.route || '{}');
            } catch (err) {
                payload = null;
            }
            if (!payload?.id) return;
            populateEditModal(payload);
            openModal(editModal, editFirstInput);
        });
    });

    @if(!empty($openCreateModal))
    openModal(createModal, createFirstInput);
    @endif

    @if(!empty($openEditModal))
    @if(!empty($initialEditRoute))
    populateEditModal(@json($initialEditRoute));
    @endif
    openModal(editModal, editFirstInput);
    @endif
})();
</x-csp-script>

@include('parent-zones.partials.route-all-regions-script', [
    'allRegionsCheckboxId' => 'create_apply_all_regions',
    'regionPickerId' => 'create_parent_ids',
    'regionAllDisplayId' => 'createRouteRegionAllDisplay',
    'isMultiRegionPicker' => true,
    'hospitalTypesSectionId' => 'createRouteHospitalTypesSection',
    'hospitalTypesSelectId' => 'create_hospital_type_ids',
])
@include('parent-zones.partials.route-province-script', [
    'allRegionsCheckboxId' => 'create_apply_all_regions',
    'regionPickerId' => 'create_parent_ids',
    'provinceSectionId' => 'createRouteProvinceSection',
    'provinceSelectId' => 'create_thailand_province_ids',
    'provinceHintId' => 'create_thailand_province_ids_hint',
    'routeNameInputId' => 'create_parent_zone_name',
    'isMultiRegionPicker' => true,
    'routeProvinceFormData' => $routeProvinceFormData ?? ['region_codes_by_id' => [], 'provinces' => []],
])
@include('parent-zones.partials.route-all-regions-script', [
    'allRegionsCheckboxId' => 'edit_applies_all_regions',
    'regionPickerId' => 'edit_parent_id',
    'regionAllDisplayId' => 'editRouteRegionAllDisplay',
    'isMultiRegionPicker' => false,
    'hospitalTypesSectionId' => 'editRouteHospitalTypesSection',
    'hospitalTypesSelectId' => 'edit_hospital_type_ids',
])
@include('parent-zones.partials.route-province-script', [
    'allRegionsCheckboxId' => 'edit_applies_all_regions',
    'regionPickerId' => 'edit_parent_id',
    'provinceSectionId' => 'editRouteProvinceSection',
    'provinceSelectId' => 'edit_thailand_province_ids',
    'provinceHintId' => 'edit_thailand_province_ids_hint',
    'routeNameInputId' => 'edit_parent_zone_name',
    'isMultiRegionPicker' => false,
    'routeProvinceFormData' => $routeProvinceFormData ?? ['region_codes_by_id' => [], 'provinces' => []],
])
