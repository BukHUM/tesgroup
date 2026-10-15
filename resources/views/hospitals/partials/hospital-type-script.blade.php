<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('hospital_type');
    const btnAddType = document.getElementById('btn_add_hospital_type');
    const addTypeModal = document.getElementById('addHospitalTypeModal');
    const addTypeForm = document.getElementById('addHospitalTypeForm');
    const ajaxStoreUrl = @json(route('hospitals.types.ajax-store'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function openAddHospitalTypeModal() {
        document.getElementById('modal_type_name').value = '';
        const nameErr = document.getElementById('modal_type_name_error');
        const formErr = document.getElementById('modal_hospital_type_form_error');
        nameErr.classList.add('hidden');
        nameErr.textContent = '';
        formErr.classList.add('hidden');
        formErr.textContent = '';
        addTypeModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        document.getElementById('modal_type_name').focus();
    }

    function closeAddHospitalTypeModal() {
        addTypeModal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function appendTypeOption(name, selectIt) {
        const exists = Array.from(typeSelect.options).some(function (opt) {
            return opt.value === name;
        });
        if (!exists) {
            const opt = document.createElement('option');
            opt.value = name;
            opt.textContent = name;
            typeSelect.appendChild(opt);
        }
        if (selectIt) {
            typeSelect.value = name;
        }
    }

    btnAddType.addEventListener('click', openAddHospitalTypeModal);

    addTypeModal.querySelectorAll('[data-dismiss-hospital-type-modal]').forEach(function (el) {
        el.addEventListener('click', closeAddHospitalTypeModal);
    });

    addTypeForm?.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            document.getElementById('modal_hospital_type_submit')?.click();
        }
    });

    document.getElementById('modal_hospital_type_submit')?.addEventListener('click', function () {
        const submitBtn = document.getElementById('modal_hospital_type_submit');
        const typeName = document.getElementById('modal_type_name')?.value?.trim() || '';
        const formError = document.getElementById('modal_hospital_type_form_error');
        const nameError = document.getElementById('modal_type_name_error');

        formError.classList.add('hidden');
        nameError?.classList.add('hidden');

        if (!typeName) {
            if (nameError) {
                nameError.textContent = 'กรุณาระบุชื่อประเภท';
                nameError.classList.remove('hidden');
            }
            document.getElementById('modal_type_name')?.focus();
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
            body: JSON.stringify({ type_name: typeName }),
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
                appendTypeOption(data.type.name, true);
                closeAddHospitalTypeModal();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'bottom-end',
                        icon: 'success',
                        title: data.message || 'เพิ่มประเภทเรียบร้อยแล้ว',
                        showConfirmButton: false,
                        timer: 3000,
                    });
                }
            })
            .catch(function (err) {
                const errors = err.errors || {};
                const messages = [];
                if (errors.type_name && errors.type_name[0]) {
                    messages.push(errors.type_name[0]);
                } else if (err.message) {
                    messages.push(err.message);
                } else {
                    messages.push('ไม่สามารถเพิ่มประเภทโรงพยาบาลได้ กรุณาลองใหม่');
                }
                const title = 'ไม่สามารถเพิ่มประเภทโรงพยาบาลได้';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: title,
                        html: '<p class="text-sm text-gray-700 text-left">' + messages.map(function (m) {
                            return escapeHtml(m);
                        }).join('</p><p class="text-sm text-gray-700 text-left mt-2">') + '</p>',
                        confirmButtonText: 'ตกลง',
                    });
                } else {
                    formError.textContent = messages.join(' ');
                    formError.classList.remove('hidden');
                }
            })
            .finally(function () {
                submitBtn.disabled = false;
            });
    });

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});
</x-csp-script>
