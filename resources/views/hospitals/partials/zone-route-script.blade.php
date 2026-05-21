<script>
document.addEventListener('DOMContentLoaded', function () {
    const routesByRegion = @json($routesByRegionId);
    const regionSelect = document.getElementById('region_id');
    const routeSelect = document.getElementById('route_id');
    const routeHelp = document.getElementById('route_help');
    const routeRequiredMark = document.getElementById('route_required_mark');
    const btnAddRoute = document.getElementById('btn_add_route');
    const addRouteModal = document.getElementById('addRouteModal');
    const addRouteForm = document.getElementById('addRouteForm');
    const modalRegionLabel = document.getElementById('modal_region_label');
    const modalParentId = document.getElementById('modal_parent_id');
    const ajaxStoreUrl = @json(route('hospitals.routes.ajax-store'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let initialRegionId = @json($initialRegionId ?? null);
    let initialRouteId = @json($initialRouteId ?? null);
    let pendingRouteId = null;

    function regionLabel(rid) {
        const opt = regionSelect.querySelector('option[value="' + rid + '"]');
        return opt ? opt.textContent.trim() : '—';
    }

    function syncAddRouteButton() {
        const hasRegion = !!regionSelect.value;
        btnAddRoute.disabled = !hasRegion;
        btnAddRoute.title = hasRegion ? 'เพิ่มสายงานในภูมิภาคที่เลือก' : 'เลือกภูมิภาคก่อน';
    }

    function rebuildRouteOptions(selectRouteId) {
        const rid = regionSelect.value;
        routeSelect.innerHTML = '<option value="">-- เลือกสายงาน --</option>';
        routeHelp.classList.add('hidden');
        routeSelect.setAttribute('disabled', 'disabled');
        routeSelect.removeAttribute('required');
        routeRequiredMark.classList.add('hidden');

        if (!rid) {
            routeSelect.innerHTML = '<option value="">เลือกภูมิภาคก่อน</option>';
            syncAddRouteButton();
            return;
        }

        routeSelect.removeAttribute('disabled');
        const list = routesByRegion[String(rid)] || [];

        if (list.length === 0) {
            routeSelect.innerHTML = '<option value="">ยังไม่มีสาย — กดเพิ่มสายงาน</option>';
            routeHelp.classList.remove('hidden');
            syncAddRouteButton();
            return;
        }

        routeRequiredMark.classList.remove('hidden');
        routeSelect.setAttribute('required', 'required');
        list.forEach(function (r) {
            const opt = document.createElement('option');
            opt.value = r.id;
            opt.textContent = r.label + (r.code ? ' (' + r.code + ')' : '');
            routeSelect.appendChild(opt);
        });

        const pick = selectRouteId ?? pendingRouteId ?? (initialRouteId && String(initialRegionId) === String(rid) ? initialRouteId : null);
        if (pick) {
            routeSelect.value = String(pick);
            pendingRouteId = null;
        }

        syncAddRouteButton();
    }

    function openAddRouteModal() {
        const rid = regionSelect.value;
        if (!rid) {
            return;
        }
        modalParentId.value = rid;
        modalRegionLabel.textContent = regionLabel(rid);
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

    regionSelect.addEventListener('change', function () {
        initialRouteId = null;
        pendingRouteId = null;
        routeSelect.value = '';
        rebuildRouteOptions();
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
                routesByRegion[rid].push({
                    id: data.route.id,
                    label: data.route.label,
                    code: data.route.code,
                });
                pendingRouteId = data.route.id;
                if (regionSelect.value !== rid) {
                    regionSelect.value = rid;
                }
                rebuildRouteOptions(data.route.id);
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
                const codeEl = document.getElementById('modal_code_error');
                const nameEl = document.getElementById('modal_name_error');
                codeEl.classList.add('hidden');
                nameEl.classList.add('hidden');
                if (errors.parent_zone_code) {
                    codeEl.textContent = errors.parent_zone_code[0];
                    codeEl.classList.remove('hidden');
                }
                if (errors.parent_zone_name) {
                    nameEl.textContent = errors.parent_zone_name[0];
                    nameEl.classList.remove('hidden');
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

    rebuildRouteOptions(initialRouteId);
});
</script>
