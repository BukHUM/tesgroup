@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
    #hospital-contract-dropzone.is-dragover {
        border-color: #42a5f5;
        background: #eff6ff;
    }
    .flatpickr-input { cursor: pointer; }
</style>
@endpush

@push('scripts')
<x-csp-script src="https://cdn.jsdelivr.net/npm/flatpickr" />
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    function bindContractDatePicker(displayId, hiddenId, onChangeExtra) {
        const display = document.getElementById(displayId);
        const hidden = document.getElementById(hiddenId);
        if (!display || typeof flatpickr === 'undefined') return null;

        return flatpickr(display, {
            dateFormat: 'd/m/Y',
            allowInput: true,
            clickOpens: true,
            defaultDate: display.value || null,
            onChange: function (selectedDates) {
                if (hidden) {
                    hidden.value = selectedDates.length > 0
                        ? instance.formatDate(selectedDates[0], 'Y-m-d')
                        : '';
                }
                if (typeof onChangeExtra === 'function') {
                    onChangeExtra(selectedDates);
                }
            },
            onClose: function (selectedDates, dateStr) {
                if (hidden && !dateStr.trim()) {
                    hidden.value = '';
                }
            },
        });
    }

    const endPicker = bindContractDatePicker('contract_end_date_display', 'contract_end_date');
    const startPicker = bindContractDatePicker('contract_start_date_display', 'contract_start_date', function (selectedDates) {
        if (!endPicker) return;
        if (selectedDates.length > 0) {
            endPicker.set('minDate', selectedDates[0]);
        } else {
            endPicker.set('minDate', null);
        }
    });

    const startHidden = document.getElementById('contract_start_date');
    if (endPicker && startHidden && startHidden.value) {
        const parts = startHidden.value.split('-');
        if (parts.length === 3) {
            endPicker.set('minDate', new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10)));
        }
    }

    const zone = document.getElementById('hospital-contract-dropzone');
    const input = document.getElementById('contract_document');
    const selectedName = document.getElementById('hospital-contract-selected-name');

    if (!zone || !input) return;

    function showSelectedFile(file) {
        if (!file || !selectedName) return;
        selectedName.textContent = 'ไฟล์ที่เลือก: ' + file.name;
        selectedName.classList.remove('hidden');
    }

    zone.addEventListener('click', function () {
        input.click();
    });

    input.addEventListener('change', function () {
        if (input.files && input.files[0]) {
            showSelectedFile(input.files[0]);
        }
    });

    ['dragenter', 'dragover'].forEach(function (ev) {
        zone.addEventListener(ev, function (e) {
            e.preventDefault();
            e.stopPropagation();
            zone.classList.add('is-dragover');
        });
    });

    ['dragleave', 'drop'].forEach(function (ev) {
        zone.addEventListener(ev, function (e) {
            e.preventDefault();
            e.stopPropagation();
            zone.classList.remove('is-dragover');
        });
    });

    zone.addEventListener('drop', function (e) {
        const files = e.dataTransfer?.files;
        if (!files || !files.length) return;
        const dt = new DataTransfer();
        dt.items.add(files[0]);
        input.files = dt.files;
        showSelectedFile(files[0]);
    });
});
</x-csp-script>
@endpush
