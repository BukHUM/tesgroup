<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('hospital-main-form');
    const saveBtn = document.getElementById('hospital-form-save-btn');
    if (!form || !saveBtn) return;

    function isHospitalFormField(field) {
        return field && form.contains(field) && !field.closest('#addRouteModal, #addHospitalTypeModal');
    }

    function isEmptyOptionalField(field) {
        return !field.required && String(field.value ?? '').trim() === '';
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
            form.querySelectorAll('[required]').forEach(function (field) {
                if (!isHospitalFormField(field) || field.disabled) {
                    return;
                }
                if (!String(field.value).trim()) {
                    isValid = false;
                    field.classList.add('border-red-500');
                    if (!firstInvalid) {
                        firstInvalid = field;
                    }
                } else {
                    field.classList.remove('border-red-500');
                }
            });

            if (!isValid) {
                firstInvalid?.focus({ preventScroll: false });
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'ข้อมูลไม่ครบถ้วน',
                        text: 'กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน',
                    });
                }
                return;
            }

            let html5Invalid = null;
            form.querySelectorAll('input, select, textarea').forEach(function (field) {
                if (!isHospitalFormField(field) || field.disabled || isEmptyOptionalField(field)) {
                    return;
                }
                if (!field.checkValidity()) {
                    html5Invalid = html5Invalid || field;
                }
            });

            if (html5Invalid) {
                html5Invalid.focus({ preventScroll: false });
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'ข้อมูลไม่ถูกต้อง',
                        text: html5Invalid.validationMessage || 'กรุณาตรวจสอบช่องที่ไฮไลต์ในแบบฟอร์ม',
                    });
                }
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
</script>
