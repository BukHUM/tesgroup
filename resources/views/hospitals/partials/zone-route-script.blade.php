<script>
document.addEventListener('DOMContentLoaded', function () {
    const routesByRegion = @json($routesByRegionId);
    const allRoutes = @json($allRoutes ?? []);
    const routeSelect = document.getElementById('route_id');
    const regionDisplay = document.getElementById('region_display');
    const regionIdInput = document.getElementById('region_id');
    const btnAddRoute = document.getElementById('btn_add_route');
    const addRouteModal = document.getElementById('addRouteModal');
    const addRouteForm = document.getElementById('addRouteForm');
    const modalRegionLabel = document.getElementById('modal_region_label');
    const modalParentId = document.getElementById('modal_parent_id');
    const ajaxStoreUrl = @json(route('hospitals.routes.ajax-store'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let initialRouteId = @json($initialRouteId ?? null);
    let pendingRouteId = null;

    const routeById = {};
    allRoutes.forEach(function (r) {
        routeById[String(r.id)] = r;
    });

    function regionLabel(rid) {
        const match = allRoutes.find(function (r) {
            return String(r.region_id) === String(rid);
        });
        if (match) {
            return match.region_name;
        }
        return '—';
    }

    function syncRegionFromRoute() {
        const routeId = routeSelect.value;
        if (!routeId) {
            regionDisplay.value = '';
            regionIdInput.value = '';
            btnAddRoute.disabled = true;
            btnAddRoute.title = 'เลือกสายงานก่อน เพื่อกำหนดภูมิภาคสำหรับเพิ่มสายงาน';
            return;
        }

        const opt = routeSelect.options[routeSelect.selectedIndex];
        const rid = opt?.dataset?.regionId || routeById[String(routeId)]?.region_id || '';
        const rname = opt?.dataset?.regionName || routeById[String(routeId)]?.region_name || '—';

        regionIdInput.value = rid;
        regionDisplay.value = rname;
        btnAddRoute.disabled = !rid;
        btnAddRoute.title = rid ? 'เพิ่มสายงานในภูมิภาคของสายที่เลือก' : 'เลือกสายงานก่อน';
    }

    function appendRouteOption(route, selectId) {
        const exists = routeSelect.querySelector('option[value="' + route.id + '"]');
        if (exists) {
            if (selectId) {
                routeSelect.value = String(selectId);
            }
            syncRegionFromRoute();
            return;
        }

        const opt = document.createElement('option');
        opt.value = route.id;
        opt.textContent = route.label + (route.code ? ' (' + route.code + ')' : '');
        opt.dataset.regionId = String(route.region_id);
        opt.dataset.regionName = route.region_name || regionLabel(route.region_id);

        const options = Array.from(routeSelect.options).slice(1);
        let inserted = false;
        const labelText = opt.textContent;
        for (let i = 0; i < options.length; i++) {
            if (options[i].textContent.localeCompare(labelText, 'th') > 0) {
                routeSelect.insertBefore(opt, options[i]);
                inserted = true;
                break;
            }
        }
        if (!inserted) {
            routeSelect.appendChild(opt);
        }

        routeById[String(route.id)] = route;
        if (selectId) {
            routeSelect.value = String(selectId);
        }
        syncRegionFromRoute();
    }

    function openAddRouteModal() {
        const rid = regionIdInput.value;
        if (!rid) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: 'เลือกสายงานก่อน',
                    text: 'กรุณาเลือกสายงานเพื่อกำหนดภูมิภาค ก่อนเพิ่มสายงานใหม่',
                });
            }
            return;
        }
        modalParentId.value = rid;
        modalRegionLabel.textContent = regionDisplay.value || regionLabel(rid);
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

    routeSelect.addEventListener('change', function () {
        initialRouteId = null;
        pendingRouteId = null;
        syncRegionFromRoute();
    });

    btnAddRoute.addEventListener('click', openAddRouteModal);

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

        formError.classList.add('hidden');
        codeEl?.classList.add('hidden');
        nameEl?.classList.add('hidden');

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

        fetch(ajaxStoreUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                parent_id: modalParentId.value,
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
                    region_id: parseInt(rid, 10),
                    region_name: regionDisplay.value || regionLabel(rid),
                    label: data.route.label,
                    code: data.route.code,
                };
                allRoutes.push(routePayload);
                pendingRouteId = data.route.id;
                appendRouteOption(routePayload, data.route.id);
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

    if (initialRouteId && !routeSelect.value) {
        routeSelect.value = String(initialRouteId);
    }
    if (pendingRouteId) {
        routeSelect.value = String(pendingRouteId);
    }
    syncRegionFromRoute();
});
</script>
