<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>บันทึกแล้ว</title>
</head>
<body>
<x-csp-script>
(function () {
    if (window.parent && window.parent !== window) {
        window.parent.postMessage({
            type: 'tes-tx-form-saved',
            redirect: @json($redirectUrl),
            message: @json($message),
            success: @json(($flashKey ?? 'success') === 'success'),
        }, '*');
    }
})();
</x-csp-script>
<p class="p-6 text-center text-sm text-gray-600">บันทึกเรียบร้อย — กำลังปิด…</p>
</body>
</html>
