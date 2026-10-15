<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const configs = [
        {
            kind: 'material',
            selectId: 'material',
            btnId: 'btn_add_tank_material',
            modalId: 'addTankMaterialModal',
            inputId: 'modal_tank_material_name',
            nameErrorId: 'modal_tank_material_name_error',
            formErrorId: 'modal_tank_material_form_error',
            submitId: 'modal_tank_material_submit',
            ajaxUrl: @json(route('tanks.materials.ajax-store')),
            emptyLabel: '— ไม่ระบุ —',
            required: false,
        },
        {
            kind: 'color',
            selectId: 'color',
            btnId: 'btn_add_tank_color',
            modalId: 'addTankColorModal',
            inputId: 'modal_tank_color_name',
            nameErrorId: 'modal_tank_color_name_error',
            formErrorId: 'modal_tank_color_form_error',
            submitId: 'modal_tank_color_submit',
            ajaxUrl: @json(route('tanks.colors.ajax-store')),
            emptyLabel: 'เลือกสีถัง',
            required: true,
        },
    ];

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    configs.forEach(function (cfg) {
        const select = document.getElementById(cfg.selectId);
        const btn = document.getElementById(cfg.btnId);
        const modal = document.getElementById(cfg.modalId);
        const input = document.getElementById(cfg.inputId);
        const submitBtn = document.getElementById(cfg.submitId);
        const nameError = document.getElementById(cfg.nameErrorId);
        const formError = document.getElementById(cfg.formErrorId);

        if (!select || !btn || !modal || !input || !submitBtn) return;

        function openModal() {
            input.value = '';
            nameError?.classList.add('hidden');
            formError?.classList.add('hidden');
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            input.focus();
        }

        function closeModal() {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        function appendOption(name, selectIt) {
            const exists = Array.from(select.options).some(function (opt) {
                return opt.value === name;
            });
            if (!exists) {
                const opt = document.createElement('option');
                opt.value = name;
                opt.textContent = name;
                select.appendChild(opt);
            }
            if (selectIt) {
                select.value = name;
            }
        }

        btn.addEventListener('click', openModal);

        modal.querySelectorAll('[data-dismiss-tank-option-modal="' + cfg.kind + '"]').forEach(function (el) {
            el.addEventListener('click', closeModal);
        });

        submitBtn.addEventListener('click', function () {
            const name = input.value.trim();
            nameError?.classList.add('hidden');
            formError?.classList.add('hidden');

            if (!name) {
                if (nameError) {
                    nameError.textContent = 'กรุณาระบุชื่อ';
                    nameError.classList.remove('hidden');
                }
                input.focus();
                return;
            }

            submitBtn.disabled = true;

            fetch(cfg.ajaxUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ name: name }),
            })
                .then(function (res) {
                    return res.json().then(function (data) {
                        if (!res.ok) throw data;
                        return data;
                    });
                })
                .then(function (data) {
                    appendOption(data.option.name, true);
                    closeModal();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'bottom-end',
                            icon: 'success',
                            title: data.message || 'บันทึกเรียบร้อย',
                            showConfirmButton: false,
                            timer: 3000,
                        });
                    }
                })
                .catch(function (err) {
                    const msg = (err.errors && err.errors.name && err.errors.name[0])
                        || err.message
                        || 'ไม่สามารถบันทึกได้';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'warning', title: 'บันทึกไม่สำเร็จ', text: msg, confirmButtonText: 'ตกลง' });
                    } else if (formError) {
                        formError.textContent = msg;
                        formError.classList.remove('hidden');
                    }
                })
                .finally(function () {
                    submitBtn.disabled = false;
                });
        });
    });
});
</x-csp-script>
