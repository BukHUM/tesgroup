@php
    $validationSwalTitle = $validationSwalTitle ?? 'ไม่สามารถบันทึกข้อมูลได้';
    $validationSwalHint = $validationSwalHint ?? null;
@endphp
@if($errors->any())
@push('scripts')
<x-csp-script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" />
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swal === 'undefined') {
        return;
    }
    const messages = @json($errors->all());
    const hint = @json($validationSwalHint);
    let html = '<ul class="mt-2 list-disc space-y-1 pl-5 text-left text-sm text-gray-700">';
    messages.forEach(function (msg) {
        html += '<li>' + escapeHtml(msg) + '</li>';
    });
    html += '</ul>';
    if (hint) {
        html += '<p class="mt-3 text-left text-xs text-gray-500">' + escapeHtml(hint) + '</p>';
    }
    Swal.fire({
        icon: 'warning',
        title: @json($validationSwalTitle),
        html: html,
        confirmButtonText: 'ตกลง',
        focusConfirm: true,
    });
});
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</x-csp-script>
@endpush
@endif
