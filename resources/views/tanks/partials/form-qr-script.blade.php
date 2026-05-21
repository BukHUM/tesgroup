<script>
(function () {
    function generateQRCode() {
        var tankCodeEl = document.getElementById('tank_code');
        var qrcodeEl = document.getElementById('qrcode');
        if (!tankCodeEl || !qrcodeEl) return;

        var tankCode = tankCodeEl.value.trim();
        if (!tankCode) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ title: 'กรุณาระบุรหัสถัง', icon: 'warning' });
            } else {
                alert('กรุณาใส่รหัสถังก่อน');
            }
            return;
        }

        var qrData = 'QR-' + tankCode;
        qrcodeEl.value = qrData;

        var qrDisplay = document.getElementById('qr-code-display');
        var qrPreview = document.getElementById('qr-preview');
        if (!qrDisplay) return;

        qrDisplay.innerHTML = '';
        var url = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' + encodeURIComponent(qrData);
        var img = document.createElement('img');
        img.src = url;
        img.alt = 'QR Code';
        img.width = 160;
        img.height = 160;
        img.className = 'rounded-md';
        img.onerror = function () {
            img.src = 'https://chart.googleapis.com/chart?chs=160x160&cht=qr&chl=' + encodeURIComponent(qrData);
        };
        qrDisplay.appendChild(img);
        if (qrPreview) qrPreview.classList.remove('hidden');
    }

    var btn = document.getElementById('btn_generate_tank_qr');
    if (btn) btn.addEventListener('click', generateQRCode);

    var tankCodeInput = document.getElementById('tank_code');
    if (tankCodeInput) {
        tankCodeInput.addEventListener('input', function () {
            var qrcodeEl = document.getElementById('qrcode');
            if (this.value.trim() && qrcodeEl && !qrcodeEl.value) {
                generateQRCode();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var qrcodeEl = document.getElementById('qrcode');
        if (qrcodeEl && qrcodeEl.value) {
            var qrDisplay = document.getElementById('qr-code-display');
            var qrPreview = document.getElementById('qr-preview');
            if (!qrDisplay) return;
            qrDisplay.innerHTML = '';
            var url = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' + encodeURIComponent(qrcodeEl.value);
            var img = document.createElement('img');
            img.src = url;
            img.alt = 'QR Code';
            img.width = 160;
            img.height = 160;
            img.className = 'rounded-md';
            img.onerror = function () {
                img.src = 'https://chart.googleapis.com/chart?chs=160x160&cht=qr&chl=' + encodeURIComponent(qrcodeEl.value);
            };
            qrDisplay.appendChild(img);
            if (qrPreview) qrPreview.classList.remove('hidden');
        }
    });
})();
</script>
