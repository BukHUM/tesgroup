@if(session('success') || session('error') || session('warning') || session('info'))
    @push('scripts')
    <x-csp-script>
    document.addEventListener('DOMContentLoaded', function () {
        @if(session('success'))
        const successMsg = @json(session('success'));
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: 'สำเร็จ',
                text: successMsg,
                confirmButtonText: 'ตกลง',
            });
        } else if (typeof showAppToast === 'function') {
            showAppToast({ icon: 'success', title: successMsg, timer: 4000 });
        }
        @endif

        @if(session('error'))
        const errorMsg = @json(session('error'));
        if (typeof showAppToast === 'function') {
            showAppToast({ icon: 'error', title: errorMsg, timer: 5000 });
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: errorMsg,
                confirmButtonText: 'ตกลง',
            });
        }
        @endif

        @if(session('warning'))
        const warningMsg = @json(session('warning'));
        if (typeof showAppToast === 'function') {
            showAppToast({ icon: 'warning', title: warningMsg, timer: 4500 });
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'warning', title: warningMsg, confirmButtonText: 'ตกลง' });
        }
        @endif

        @if(session('info'))
        const infoMsg = @json(session('info'));
        if (typeof showAppToast === 'function') {
            showAppToast({ icon: 'info', title: infoMsg, timer: 4000 });
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'info', title: infoMsg, confirmButtonText: 'ตกลง' });
        }
        @endif
    });
    </x-csp-script>
    @endpush
@endif
