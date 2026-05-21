@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function normalizeTimeInput(val) {
        const s = (val || '').trim();
        if (s === '') return '';

        let m = s.match(/^(\d{1,2})\s*:\s*(\d{2})$/);
        if (m) {
            const h = parseInt(m[1], 10);
            const min = parseInt(m[2], 10);
            if (h >= 0 && h <= 23 && min >= 0 && min <= 59) {
                return pad2(h) + ':' + pad2(min);
            }
            return null;
        }

        m = s.match(/^(\d{2})(\d{2})$/);
        if (m) {
            const h = parseInt(m[1], 10);
            const min = parseInt(m[2], 10);
            if (h >= 0 && h <= 23 && min >= 0 && min <= 59) {
                return pad2(h) + ':' + pad2(min);
            }
            return null;
        }

        return null;
    }

    function bindTimeInput(id) {
        const input = document.getElementById(id);
        if (!input) return;

        input.addEventListener('blur', function () {
            const raw = input.value.trim();
            if (raw === '') {
                input.classList.remove('border-red-500');
                return;
            }
            const normalized = normalizeTimeInput(raw);
            if (normalized === null) {
                input.classList.add('border-red-500');
            } else {
                input.value = normalized;
                input.classList.remove('border-red-500');
            }
        });
    }

    bindTimeInput('time_in');
    bindTimeInput('time_out');

    window.tesNormalizeTimeInput = normalizeTimeInput;
});
</script>
@endpush
