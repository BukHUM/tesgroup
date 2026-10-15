{{-- Fallback when Vite/app.js unavailable; normally TesTimeHhmm from app.js handles mask + blur --}}
@push('scripts')
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.tesNormalizeTimeInput !== 'function') {
        function pad2(n) {
            return String(n).padStart(2, '0');
        }

        window.tesNormalizeTimeInput = function (val) {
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
        };
    }

    // If app.js mask is active, skip duplicate listeners
    if (window.TesTimeHhmm) {
        return;
    }

    function maskPartial(val) {
        const digits = String(val || '').replace(/\D/g, '').slice(0, 4);
        if (digits.length === 0) return '';
        if (digits.length <= 2) return digits;
        return digits.slice(0, 2) + ':' + digits.slice(2);
    }

    function bindTimeInput(id) {
        const input = document.getElementById(id);
        if (!input || input.dataset.timeHhmmBound) return;
        input.dataset.timeHhmmBound = '1';

        input.addEventListener('input', function () {
            const old = input.value;
            const masked = maskPartial(old);
            if (masked !== old) {
                input.value = masked;
            }
        });

        input.addEventListener('blur', function () {
            const raw = input.value.trim();
            if (raw === '') {
                input.classList.remove('border-red-500');
                return;
            }
            const normalized = window.tesNormalizeTimeInput(raw);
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
});
</x-csp-script>
@endpush
