<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('hospital-main-form');
    const saveBtn = document.getElementById('hospital-form-save-btn');
    if (!form || !saveBtn) return;

    function isHospitalFormField(field) {
        return field && form.contains(field)
            && !field.closest('#addRouteModal, #addHospitalTypeModal, #portal-access-panel');
    }

    function isEmptyOptionalField(field) {
        return !field.required && String(field.value ?? '').trim() === '';
    }

    function escapeHtml(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function resolveFieldLabel(field) {
        if (!field) {
            return 'ข้อมูลที่จำเป็น';
        }
        let labelEl = null;
        if (field.id) {
            labelEl = form.querySelector('label[for="' + CSS.escape(field.id) + '"]');
        }
        if (!labelEl) {
            labelEl = field.closest('div')?.querySelector('label') || null;
        }
        if (labelEl) {
            const clone = labelEl.cloneNode(true);
            clone.querySelectorAll('.text-red-500, [aria-hidden="true"]').forEach(function (el) {
                el.remove();
            });
            const text = (clone.textContent || '').replace(/\s+/g, ' ').trim();
            if (text) {
                return text;
            }
        }
        if (field.name) {
            return field.name;
        }
        if (field.id) {
            return field.id;
        }
        return 'ข้อมูลที่จำเป็น';
    }

    function showHospitalValidationSwal(title, items) {
        if (typeof Swal === 'undefined') {
            window.alert(items.map(function (item) {
                return item.detail ? item.label + ': ' + item.detail : item.label;
            }).join('\n'));
            return;
        }
        let html = '<ul class="mt-1 list-none space-y-2 pl-0 text-left text-sm">';
        items.forEach(function (item) {
            html += '<li class="flex gap-2 rounded-md border border-amber-100 bg-amber-50/90 px-3 py-2.5">' +
                '<i class="fas fa-exclamation-circle mt-0.5 shrink-0 text-amber-600"></i>' +
                '<span class="min-w-0"><strong class="text-gray-900">' + escapeHtml(item.label) + '</strong>';
            if (item.detail) {
                html += '<br><span class="text-gray-600">' + escapeHtml(item.detail) + '</span>';
            }
            html += '</span></li>';
        });
        html += '</ul>';
        html += '<p class="mt-3 text-left text-xs text-gray-500">ระบบจะเลื่อนไปยังช่องแรกที่ต้องแก้ไขให้อัตโนมัติ</p>';
        Swal.fire({
            icon: 'warning',
            title: title,
            html: html,
            confirmButtonText: 'ตกลง',
            focusConfirm: true,
        });
    }

    async function submitHospitalForm() {
        if (form.dataset.hospitalValidating === '1' || form.dataset.hospitalSubmitting === '1') {
            return;
        }

        form.dataset.hospitalValidating = '1';
        saveBtn.disabled = true;

        try {
            if (typeof window.hospitalFormSyncCollectionSchedule === 'function') {
                window.hospitalFormSyncCollectionSchedule();
            }
            if (typeof window.hospitalFormSyncLineRecipients === 'function') {
                window.hospitalFormSyncLineRecipients();
            }

            const routeSelect = document.getElementById('route_id');
            if (routeSelect?.disabled && routeSelect.value) {
                routeSelect.disabled = false;
            }

            let coordsOk = true;
            if (typeof window.hospitalFormSyncMapCoords === 'function') {
                coordsOk = await window.hospitalFormSyncMapCoords();
            }

            if (!coordsOk) {
                const mapCoords = document.getElementById('map_coords');
                mapCoords?.classList.add('border-red-500');
                mapCoords?.focus();
                const preview = document.getElementById('map_coords_preview');
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'พิกัดไม่ครบหรือไม่ถูกต้อง',
                        text: preview?.textContent?.trim()
                            || 'กรุณาระบุพิกัดสถานที่ — กรอกละติจูด,ลองจิจูด หรือเลือกจากแผนที่',
                    });
                }
                return;
            }

            let isValid = true;
            let firstInvalid = null;
            const missingRequired = [];
            const seenMissing = new Set();
            form.querySelectorAll('[required]').forEach(function (field) {
                if (!isHospitalFormField(field) || field.disabled) {
                    return;
                }
                const fieldKey = field.id || field.name || '';
                if (!String(field.value).trim()) {
                    isValid = false;
                    field.classList.add('border-red-500');
                    if (!seenMissing.has(fieldKey)) {
                        seenMissing.add(fieldKey);
                        missingRequired.push({
                            label: resolveFieldLabel(field),
                            detail: 'กรุณากรอกข้อมูล',
                        });
                    }
                    if (!firstInvalid) {
                        firstInvalid = field;
                    }
                } else {
                    field.classList.remove('border-red-500');
                }
            });

            if (!isValid) {
                firstInvalid?.focus({ preventScroll: false });
                showHospitalValidationSwal(
                    missingRequired.length === 1 ? 'ข้อมูลไม่ครบถ้วน' : 'ข้อมูลไม่ครบถ้วน (' + missingRequired.length + ' รายการ)',
                    missingRequired
                );
                return;
            }

            let html5Invalid = null;
            let html5InvalidLabel = '';
            let html5InvalidMessage = '';
            form.querySelectorAll('input, select, textarea').forEach(function (field) {
                if (!isHospitalFormField(field) || field.disabled || isEmptyOptionalField(field)) {
                    return;
                }
                if (!field.checkValidity()) {
                    if (!html5Invalid) {
                        html5Invalid = field;
                        html5InvalidLabel = resolveFieldLabel(field);
                        html5InvalidMessage = field.validationMessage || 'กรุณาตรวจสอบข้อมูลในช่องนี้';
                    }
                }
            });

            if (html5Invalid) {
                html5Invalid.focus({ preventScroll: false });
                showHospitalValidationSwal('ข้อมูลไม่ถูกต้อง', [{
                    label: html5InvalidLabel,
                    detail: html5InvalidMessage,
                }]);
                return;
            }

            form.dataset.hospitalSubmitting = '1';
            HTMLFormElement.prototype.submit.call(form);
        } catch (err) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'ส่งฟอร์มไม่สำเร็จ',
                    text: 'กรุณาลองอีกครั้ง',
                });
            }
        } finally {
            if (form.dataset.hospitalSubmitting !== '1') {
                form.dataset.hospitalValidating = '';
                saveBtn.disabled = false;
            }
        }
    }

    saveBtn.addEventListener('click', submitHospitalForm);

    form.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') {
            return;
        }
        if (e.target.closest('textarea, #addRouteModal, #addHospitalTypeModal')) {
            return;
        }
        if (e.target.closest('button, a, [contenteditable="true"]')) {
            return;
        }
        e.preventDefault();
        submitHospitalForm();
    });
});
</x-csp-script>
