<x-csp-script>
(function () {
    const allRegionsCheckbox = document.getElementById(@json($allRegionsCheckboxId ?? 'applies_all_regions'));
    const regionPicker = document.getElementById(@json($regionPickerId ?? 'parent_id'));
    const regionAllDisplay = document.getElementById(@json($regionAllDisplayId ?? 'routeRegionAllDisplay'));
    const hospitalTypesSection = document.getElementById(@json($hospitalTypesSectionId ?? 'routeHospitalTypesSection'));
    const hospitalTypesSelect = document.getElementById(@json($hospitalTypesSelectId ?? 'hospital_type_ids'));
    const isMultiRegionPicker = @json((bool) ($isMultiRegionPicker ?? false));

    if (!allRegionsCheckbox) return;

    function syncAllRegionsUi() {
        const checked = Boolean(allRegionsCheckbox.checked);

        if (regionAllDisplay) {
            regionAllDisplay.classList.toggle('hidden', !checked);
        }
        if (regionPicker) {
            regionPicker.classList.toggle('hidden', checked);
            regionPicker.disabled = checked;
            regionPicker.required = !checked;
            if (isMultiRegionPicker) {
                Array.from(regionPicker.options).forEach((opt) => {
                    opt.selected = false;
                });
            } else if (checked) {
                regionPicker.value = '';
            }
        }
        if (hospitalTypesSection) {
            hospitalTypesSection.classList.toggle('hidden', !checked);
        }
        if (hospitalTypesSelect) {
            hospitalTypesSelect.required = checked;
            hospitalTypesSelect.disabled = !checked;
        }
    }

    syncAllRegionsUi();
    allRegionsCheckbox.addEventListener('change', syncAllRegionsUi);
})();
</x-csp-script>
