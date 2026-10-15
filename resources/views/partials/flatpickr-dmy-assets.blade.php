{{-- Flatpickr วัน/เดือน/ปี (d/m/Y) — include ครั้งเดียวต่อหน้า --}}
@once
@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
.flatpickr-input { cursor: pointer; background-color: #fff; }
.flatpickr-calendar {
    font-family: inherit;
    border-radius: 0.5rem;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}
.flatpickr-day.selected { background: #3b82f6; border-color: #3b82f6; }
.flatpickr-day.today { border-color: #3b82f6; }
.flatpickr-day.today:hover { background: #3b82f6; color: white; }
</style>
@endpush

@push('scripts')
<x-csp-script src="https://cdn.jsdelivr.net/npm/flatpickr" />
<x-csp-script>
(function () {
    function bindFlatpickrDmy(root) {
        if (typeof flatpickr === 'undefined') return;
        const scope = root || document;
        scope.querySelectorAll('.js-flatpickr-dmy').forEach(function (el) {
            if (el._flatpickr) return;
            flatpickr(el, {
                dateFormat: 'd/m/Y',
                allowInput: false,
                clickOpens: true,
                disableMobile: true,
                onChange: function (selectedDates, dateStr, instance) {
                    const hiddenInput = instance.element.nextElementSibling;
                    if (!hiddenInput || hiddenInput.type !== 'hidden') return;
                    hiddenInput.value = selectedDates.length > 0
                        ? instance.formatDate(selectedDates[0], 'Y-m-d')
                        : '';
                    hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                },
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindFlatpickrDmy(document);
    });
    window.bindFlatpickrDmy = bindFlatpickrDmy;
})();
</x-csp-script>
@endpush
@endonce
