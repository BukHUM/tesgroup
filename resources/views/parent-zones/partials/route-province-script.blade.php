<x-csp-script>
(function () {
    const regionPicker = document.getElementById(@json($regionPickerId ?? 'parent_id'));
    const provinceSection = document.getElementById(@json($provinceSectionId ?? 'routeProvinceSection'));
    const provinceSelect = document.getElementById(@json($provinceSelectId ?? 'thailand_province_ids'));
    const provinceHint = document.getElementById(@json($provinceHintId ?? 'thailand_province_ids_hint'));
    const routeNameInput = document.getElementById(@json($routeNameInputId ?? 'parent_zone_name'));
    const allRegionsCheckbox = document.getElementById(@json($allRegionsCheckboxId ?? ''));
    const isMultiRegionPicker = @json((bool) ($isMultiRegionPicker ?? false));
    const regionCodesById = @json($routeProvinceFormData['region_codes_by_id'] ?? []);
    const provinces = @json($routeProvinceFormData['provinces'] ?? []);

    if (!regionPicker || !provinceSelect || !provinceSection) {
        return;
    }

    let lastAutoFilledName = '';

    function readDatasetSelectedIds() {
        try {
            return JSON.parse(provinceSelect.dataset.selected || '[]')
                .map(String)
                .filter((id) => id !== '');
        } catch (e) {
            return [];
        }
    }

    function pendingSelectedIds() {
        const fromDataset = readDatasetSelectedIds();
        if (fromDataset.length > 0) {
            return fromDataset;
        }

        return Array.from(provinceSelect.selectedOptions)
            .map((opt) => String(opt.value))
            .filter((id) => id !== '');
    }

    function selectedRegionIds() {
        if (isMultiRegionPicker) {
            return Array.from(regionPicker.selectedOptions)
                .map((opt) => parseInt(opt.value, 10))
                .filter((id) => id > 0);
        }

        const id = parseInt(regionPicker.value, 10);

        return id > 0 ? [id] : [];
    }

    function selectedRegionCodes() {
        return selectedRegionIds()
            .map((id) => regionCodesById[String(id)] || regionCodesById[id])
            .filter(Boolean);
    }

    function shouldShowProvincePicker() {
        if (allRegionsCheckbox?.checked) {
            return false;
        }

        return selectedRegionCodes().length === 1;
    }

    function filteredProvinces() {
        const codes = selectedRegionCodes();
        if (codes.length !== 1) {
            return [];
        }

        const code = codes[0];

        return provinces.filter((p) => p.region_code === code);
    }

    function rebuildProvinceOptions() {
        const show = shouldShowProvincePicker();
        provinceSection.classList.toggle('hidden', !show);

        if (!show) {
            provinceSelect.innerHTML = '';
            provinceSelect.disabled = true;
            if (provinceHint) {
                if (allRegionsCheckbox?.checked) {
                    provinceHint.textContent = 'สายงานทุกภูมิภาคไม่ต้องเลือกจังหวัด';
                } else if (isMultiRegionPicker && selectedRegionIds().length > 1) {
                    provinceHint.textContent = 'เลือกจังหวัดได้เมื่อเลือกภูมิภาคเดียวเท่านั้น';
                } else {
                    provinceHint.textContent = 'เลือกภูมิภาคก่อน แล้วจึงเลือกจังหวัดในภูมิภาคนั้น';
                }
            }

            return;
        }

        provinceSelect.disabled = false;
        const list = filteredProvinces();
        const keepIds = new Set(pendingSelectedIds());

        let html = '';
        list.forEach((p) => {
            const selected = keepIds.has(String(p.id)) ? ' selected' : '';
            html += `<option value="${p.id}"${selected}>${p.name_th}</option>`;
        });

        provinceSelect.innerHTML = html;

        if (readDatasetSelectedIds().length > 0) {
            provinceSelect.dataset.selected = '[]';
        }

        const firstSelected = provinceSelect.querySelector('option:checked');
        firstSelected?.scrollIntoView({ block: 'nearest' });

        if (provinceHint) {
            provinceHint.textContent = list.length > 0
                ? `มี ${list.length} จังหวัดในภูมิภาคที่เลือก — เลือกได้หลายจังหวัด`
                : 'ยังไม่มีรายการจังหวัดในภูมิภาคนี้';
        }
    }

    function maybeFillRouteName() {
        if (!routeNameInput) {
            return;
        }

        const names = Array.from(provinceSelect.selectedOptions)
            .map((opt) => opt.textContent.trim())
            .filter(Boolean);

        const joined = names.join(', ');

        if (joined === '') {
            if (routeNameInput.value === lastAutoFilledName) {
                routeNameInput.value = '';
            }
            lastAutoFilledName = '';

            return;
        }

        if (routeNameInput.value === '' || routeNameInput.value === lastAutoFilledName) {
            routeNameInput.value = joined;
            lastAutoFilledName = joined;
        }
    }

    rebuildProvinceOptions();
    maybeFillRouteName();

    regionPicker.addEventListener('change', () => {
        rebuildProvinceOptions();
    });

    if (isMultiRegionPicker) {
        regionPicker.addEventListener('click', () => {
            setTimeout(rebuildProvinceOptions, 0);
        });
    }

    allRegionsCheckbox?.addEventListener('change', () => {
        if (allRegionsCheckbox.checked) {
            provinceSelect.dataset.selected = '[]';
        }
        rebuildProvinceOptions();
    });

    provinceSelect.addEventListener('change', maybeFillRouteName);
})();
</x-csp-script>
