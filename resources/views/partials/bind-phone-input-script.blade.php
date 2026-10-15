@push('scripts')
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    function digitsOnly(value) {
        return String(value || '').replace(/\D/g, '');
    }

    /**
     * จัดรูปเบอร์ไทย: 02-XXX-XXXX | 0XX-XXX-XXXX (มือถือ) | 0XX-XXX-XXX (สายต่างจังหวัด 9 หลัก)
     */
    function formatThaiPhone(value) {
        let d = digitsOnly(value);
        if (d === '') {
            return '';
        }

        if (d.startsWith('02')) {
            d = d.slice(0, 9);
            if (d.length <= 2) {
                return d;
            }
            if (d.length <= 5) {
                return d.slice(0, 2) + '-' + d.slice(2);
            }

            return d.slice(0, 2) + '-' + d.slice(2, 5) + '-' + d.slice(5);
        }

        if (/^0[6789]/.test(d)) {
            d = d.slice(0, 10);
            if (d.length <= 3) {
                return d;
            }
            if (d.length <= 6) {
                return d.slice(0, 3) + '-' + d.slice(3);
            }

            return d.slice(0, 3) + '-' + d.slice(3, 6) + '-' + d.slice(6);
        }

        d = d.slice(0, 9);
        if (d.length <= 3) {
            return d;
        }
        if (d.length <= 6) {
            return d.slice(0, 3) + '-' + d.slice(3);
        }

        return d.slice(0, 3) + '-' + d.slice(3, 6) + '-' + d.slice(6);
    }

    function caretIndexForDigitCount(formatted, digitCount) {
        if (digitCount <= 0) {
            return 0;
        }
        let seen = 0;
        for (let i = 0; i < formatted.length; i++) {
            if (/\d/.test(formatted[i])) {
                seen++;
                if (seen >= digitCount) {
                    return i + 1;
                }
            }
        }

        return formatted.length;
    }

    function bindPhoneInput(input) {
        if (!input || input.dataset.phoneFormatBound === '1') {
            return;
        }
        input.dataset.phoneFormatBound = '1';

        if (input.value.trim() !== '') {
            input.value = formatThaiPhone(input.value);
        }

        input.addEventListener('input', function () {
            const before = input.value;
            const start = input.selectionStart ?? before.length;
            const digitsBeforeCaret = digitsOnly(before.slice(0, start)).length;
            const formatted = formatThaiPhone(before);
            input.value = formatted;
            const nextCaret = caretIndexForDigitCount(formatted, digitsBeforeCaret);
            try {
                input.setSelectionRange(nextCaret, nextCaret);
            } catch (e) {
                /* ignore */
            }
        });

        input.addEventListener('blur', function () {
            if (input.value.trim() !== '') {
                input.value = formatThaiPhone(input.value);
            }
        });
    }

    document.querySelectorAll('[data-phone-format]').forEach(bindPhoneInput);

    window.tesFormatThaiPhone = formatThaiPhone;
});
</x-csp-script>
@endpush
