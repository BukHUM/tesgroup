@php
    $hospitalSearchRoutes = collect($allRoutes ?? [])->map(function ($routeRow) {
        return [
            'id' => $routeRow['id'],
            'label' => $routeRow['label'],
            'region_name' => $routeRow['region_name'] ?? '—',
            'parent_id' => $routeRow['region_id'] ?? null,
            'applies_all_regions' => (bool) ($routeRow['applies_all_regions'] ?? false),
        ];
    })->values();
@endphp

@push('scripts')
<x-csp-script>
window.hospitalSearchRoutes = @json($hospitalSearchRoutes);
</x-csp-script>
@endpush

@include('partials.bind-searchable-route-dropdown-script', [
    'prefix' => 'hospital_route',
    'hiddenId' => 'route_id',
    'routes' => $hospitalSearchRoutes,
    'routesWindowKey' => 'hospitalSearchRoutes',
])

@push('scripts')
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const routesByRegion = @json($routesByRegionId);
    const hospitalSearchRoutes = window.hospitalSearchRoutes || [];
    const regionOptions = @json(
        collect($regions ?? [])->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->parent_zone_name,
        ])->values()
    );

    const routeHidden = document.getElementById('route_id');
    const routeSearch = document.getElementById('hospital_route_search');
    const regionDisplay = document.getElementById('region_display');
    const regionIdInput = document.getElementById('region_id');
    const btnAddRoute = document.getElementById('btn_add_route');
    const addRouteModal = document.getElementById('addRouteModal');
    const addRouteForm = document.getElementById('addRouteForm');
    const modalRegionLabel = document.getElementById('modal_region_label');
    const modalParentId = document.getElementById('modal_parent_id');
    const modalRegionReadonlyWrap = document.getElementById('modal_region_readonly_wrap');
    const modalRegionPickWrap = document.getElementById('modal_region_pick_wrap');
    const modalRegionSelect = document.getElementById('modal_region_select');
    const ajaxStoreUrl = @json(route('hospitals.routes.ajax-store'));
    const resolveRegionFromCoordsUrl = @json(route('hospitals.resolve-region-from-coords'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const routeFilterHint = document.getElementById('route_region_filter_hint');

    let initialRouteId = @json($initialRouteId ?? null);
    let coordsFilterRegionId = null;
    let coordsResolveToken = 0;

    const routeById = {};
    hospitalSearchRoutes.forEach(function (r) {
        routeById[String(r.id)] = r;
    });

    function regionLabel(rid) {
        const opt = regionOptions.find(function (r) {
            return String(r.id) === String(rid);
        });
        return opt ? opt.name : '—';
    }

    function updateRouteFilterHint() {
        if (!routeFilterHint) return;
        if (coordsFilterRegionId) {
            routeFilterHint.textContent = 'แสดงสายงานในภูมิภาค: ' + regionLabel(coordsFilterRegionId) + ' (จากพิกัดสถานที่)';
        } else {
            routeFilterHint.textContent = 'ไม่บังคับ — เลือกภายหลังได้';
        }
    }

    function applyRouteRegionFilter(regionId) {
        coordsFilterRegionId = regionId ? String(regionId) : null;
        const ctrl = window.tesRouteDropdownControllers?.hospital_route;
        if (ctrl && typeof ctrl.setFilterRegionId === 'function') {
            ctrl.setFilterRegionId(coordsFilterRegionId);
        }
        updateRouteFilterHint();
    }

    async function resolveRegionFromCoords(lat, lng) {
        const token = ++coordsResolveToken;
        try {
            const url = resolveRegionFromCoordsUrl
                + '?lat=' + encodeURIComponent(lat)
                + '&lng=' + encodeURIComponent(lng);
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (token !== coordsResolveToken) return;

            if (data.ok && data.region_id) {
                applyRouteRegionFilter(data.region_id);
                if (!routeHidden?.value) {
                    regionIdInput.value = String(data.region_id);
                    regionDisplay.value = data.region_name || regionLabel(data.region_id);
                }
            } else {
                applyRouteRegionFilter(null);
            }
        } catch (err) {
            if (token === coordsResolveToken) {
                applyRouteRegionFilter(null);
            }
        }
    }

    document.addEventListener('hospital-coords-changed', function (e) {
        const lat = e.detail?.lat;
        const lng = e.detail?.lng;
        if (!lat || !lng) {
            applyRouteRegionFilter(null);
            if (!routeHidden?.value) {
                regionDisplay.value = '';
                regionIdInput.value = '';
            }
            return;
        }
        resolveRegionFromCoords(lat, lng);
    });

    function syncRegionFromRoute(item) {
        const routeId = routeHidden?.value || '';
        if (!routeId) {
            regionDisplay.value = '';
            regionIdInput.value = '';
            return;
        }

        const row = item || routeById[String(routeId)];
        const rid = row?.parent_id != null ? String(row.parent_id) : (routeHidden.getAttribute('data-parent') || '');
        const rname = row?.region_name || routeHidden.getAttribute('data-region') || regionLabel(rid);

        regionIdInput.value = rid;
        regionDisplay.value = rname;
    }

    function selectRouteRow(route, selectId) {
        const label = route.label;
        routeById[String(route.id)] = route;

        const exists = hospitalSearchRoutes.find(function (r) {
            return String(r.id) === String(route.id);
        });
        if (!exists) {
            hospitalSearchRoutes.push(route);
        }

        if (routeHidden) {
            routeHidden.value = selectId ? String(selectId) : String(route.id);
            routeHidden.setAttribute('data-region', route.region_name || '');
            routeHidden.setAttribute('data-parent', route.parent_id != null ? String(route.parent_id) : '');
        }
        if (routeSearch) {
            routeSearch.value = label;
        }
        syncRegionFromRoute(route);
    }

    function resolveModalRegionId() {
        if (regionIdInput.value) {
            return regionIdInput.value;
        }
        if (modalRegionSelect && !modalRegionPickWrap.classList.contains('hidden')) {
            return modalRegionSelect.value;
        }
        return '';
    }

    function openAddRouteModal() {
        const rid = regionIdInput.value;
        const needsRegionPick = !rid;

        if (modalRegionPickWrap && modalRegionReadonlyWrap) {
            modalRegionPickWrap.classList.toggle('hidden', !needsRegionPick);
            modalRegionReadonlyWrap.classList.toggle('hidden', needsRegionPick);
        }

        if (needsRegionPick) {
            if (modalRegionSelect && !modalRegionSelect.value && regionOptions.length > 0) {
                modalRegionSelect.value = String(regionOptions[0].id);
            }
            modalParentId.value = modalRegionSelect?.value || '';
            if (modalRegionLabel) {
                modalRegionLabel.textContent = regionLabel(modalParentId.value);
            }
        } else {
            modalParentId.value = rid;
            if (modalRegionLabel) {
                modalRegionLabel.textContent = regionDisplay.value || regionLabel(rid);
            }
        }

        document.getElementById('modal_parent_zone_code').value = '';
        document.getElementById('modal_parent_zone_name').value = '';
        ['modal_code_error', 'modal_name_error', 'modal_form_error'].forEach(function (id) {
            const el = document.getElementById(id);
            el.classList.add('hidden');
            el.textContent = '';
        });
        addRouteModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeAddRouteModal() {
        addRouteModal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    routeHidden?.addEventListener('tes-route-change', function (e) {
        initialRouteId = null;
        syncRegionFromRoute(e.detail?.item || null);
    });

    modalRegionSelect?.addEventListener('change', function () {
        modalParentId.value = modalRegionSelect.value;
        if (modalRegionLabel) {
            modalRegionLabel.textContent = regionLabel(modalRegionSelect.value);
        }
    });

    btnAddRoute?.addEventListener('click', openAddRouteModal);

    addRouteModal.querySelectorAll('[data-dismiss-route-modal]').forEach(function (el) {
        el.addEventListener('click', closeAddRouteModal);
    });

    addRouteForm?.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('modal_route_submit')?.click();
        }
    });

    document.getElementById('modal_route_submit')?.addEventListener('click', function () {
        const submitBtn = document.getElementById('modal_route_submit');
        const code = document.getElementById('modal_parent_zone_code')?.value?.trim() || '';
        const name = document.getElementById('modal_parent_zone_name')?.value?.trim() || '';
        const formError = document.getElementById('modal_form_error');
        const codeEl = document.getElementById('modal_code_error');
        const nameEl = document.getElementById('modal_name_error');
        const parentId = resolveModalRegionId();

        formError.classList.add('hidden');
        codeEl?.classList.add('hidden');
        nameEl?.classList.add('hidden');

        if (!parentId) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: 'เลือกภูมิภาค',
                    text: 'กรุณาเลือกภูมิภาคก่อนเพิ่มสายงานใหม่',
                });
            } else if (modalRegionSelect) {
                modalRegionSelect.focus();
            }
            return;
        }

        if (!code) {
            if (codeEl) {
                codeEl.textContent = 'กรุณาระบุรหัสสาย';
                codeEl.classList.remove('hidden');
            }
            document.getElementById('modal_parent_zone_code')?.focus();
            return;
        }
        if (!name) {
            if (nameEl) {
                nameEl.textContent = 'กรุณาระบุรายละเอียดสายงาน';
                nameEl.classList.remove('hidden');
            }
            document.getElementById('modal_parent_zone_name')?.focus();
            return;
        }

        submitBtn.disabled = true;
        modalParentId.value = parentId;

        fetch(ajaxStoreUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                parent_id: parentId,
                parent_zone_code: code,
                parent_zone_name: name,
                inactive: 0,
            }),
        })
            .then(function (res) {
                return res.json().then(function (data) {
                    if (!res.ok) {
                        throw data;
                    }
                    return data;
                });
            })
            .then(function (data) {
                const rid = String(data.region_id);
                if (!routesByRegion[rid]) {
                    routesByRegion[rid] = [];
                }
                const newRoute = {
                    id: data.route.id,
                    label: data.route.label,
                    code: data.route.code,
                };
                routesByRegion[rid].push(newRoute);

                const routePayload = {
                    id: data.route.id,
                    label: data.route.label,
                    region_name: regionLabel(rid),
                    parent_id: parseInt(rid, 10),
                    applies_all_regions: false,
                };

                selectRouteRow(routePayload, data.route.id);
                closeAddRouteModal();

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'bottom-end',
                        icon: 'success',
                        title: data.message || 'เพิ่มสายงานเรียบร้อยแล้ว',
                        showConfirmButton: false,
                        timer: 3000,
                    });
                }
            })
            .catch(function (err) {
                const errors = err.errors || {};
                const codeErr = document.getElementById('modal_code_error');
                const nameErr = document.getElementById('modal_name_error');
                codeErr.classList.add('hidden');
                nameErr.classList.add('hidden');
                if (errors.parent_zone_code) {
                    codeErr.textContent = errors.parent_zone_code[0];
                    codeErr.classList.remove('hidden');
                }
                if (errors.parent_zone_name) {
                    nameErr.textContent = errors.parent_zone_name[0];
                    nameErr.classList.remove('hidden');
                }
                if (errors.parent_id) {
                    formError.textContent = errors.parent_id[0];
                    formError.classList.remove('hidden');
                } else if (!errors.parent_zone_code && !errors.parent_zone_name) {
                    formError.textContent = err.message || 'ไม่สามารถบันทึกสายงานได้';
                    formError.classList.remove('hidden');
                }
            })
            .finally(function () {
                submitBtn.disabled = false;
            });
    });

    if (initialRouteId && routeHidden && !routeHidden.value) {
        const row = routeById[String(initialRouteId)];
        if (row) {
            selectRouteRow(row, initialRouteId);
        }
    } else {
        syncRegionFromRoute(null);
    }

    const latEl = document.getElementById('latitude');
    const lngEl = document.getElementById('longitude');
    if (latEl?.value && lngEl?.value && !coordsFilterRegionId) {
        resolveRegionFromCoords(latEl.value, lngEl.value);
    }
});
</x-csp-script>
@endpush
