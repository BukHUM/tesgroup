<script>
(function () {
    function buildInverterQrData() {
        var serialEl = document.getElementById('serial_number');
        if (!serialEl) return null;
        var serial = serialEl.value.trim();
        if (!serial) return null;
        var clean = serial.replace(/[^A-Za-z0-9\-]/g, '').toUpperCase();
        if (!clean) return null;
        return 'QR-I-' + clean;
    }

    function renderInverterQrImage(qrData) {
        var display = document.getElementById('inverter-qr-code-display');
        var preview = document.getElementById('inverter-qr-preview');
        var label = document.getElementById('inverter-qr-code-label');
        if (!display || !preview) return;

        display.innerHTML = '';
        var url = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' + encodeURIComponent(qrData);
        var img = document.createElement('img');
        img.src = url;
        img.alt = 'QR Code';
        img.width = 180;
        img.height = 180;
        img.className = 'rounded-md';
        img.onerror = function () {
            img.src = 'https://chart.googleapis.com/chart?chs=180x180&cht=qr&chl=' + encodeURIComponent(qrData);
        };
        display.appendChild(img);
        if (label) label.textContent = qrData;
        preview.classList.remove('hidden');
    }

    function generateInverterQr() {
        var qrData = buildInverterQrData();
        if (!qrData) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'warning', title: 'กรุณาระบุหมายเลขซีเรียล', text: 'ต้องมีซีเรียลก่อนสร้าง QR Code' });
            } else {
                alert('กรุณาระบุหมายเลขซีเรียลก่อน');
            }
            return;
        }

        var qrcodeEl = document.getElementById('qr_code');
        if (qrcodeEl) qrcodeEl.value = qrData;
        renderInverterQrImage(qrData);
    }

    var btn = document.getElementById('btn_generate_inverter_qr');
    if (btn) btn.addEventListener('click', generateInverterQr);

    document.addEventListener('DOMContentLoaded', function () {
        var qrcodeEl = document.getElementById('qr_code');
        if (qrcodeEl && qrcodeEl.value.trim()) {
            renderInverterQrImage(qrcodeEl.value.trim());
        }
    });
})();
</script>
