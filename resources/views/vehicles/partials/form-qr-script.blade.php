<x-csp-script>
(function () {
    function renderQrPreview(qrData) {
        var qrDisplay = document.getElementById('qr-code-display');
        var qrPreview = document.getElementById('qr-preview');
        var qrEmpty = document.getElementById('qr-preview-empty');
        var qrLabel = document.getElementById('qr-code-label');
        if (!qrDisplay) return;

        qrData = (qrData || '').trim();
        if (!qrData) {
            qrDisplay.innerHTML = '';
            if (qrPreview) qrPreview.classList.add('hidden');
            if (qrEmpty) qrEmpty.classList.remove('hidden');
            if (qrLabel) qrLabel.textContent = '';
            return;
        }

        if (qrEmpty) qrEmpty.classList.add('hidden');
        if (qrPreview) qrPreview.classList.remove('hidden');
        if (qrLabel) qrLabel.textContent = qrData;

        qrDisplay.innerHTML = '';
        var size = 160;
        var url = 'https://api.qrserver.com/v1/create-qr-code/?size=' + size + 'x' + size + '&data=' + encodeURIComponent(qrData);
        var img = document.createElement('img');
        img.src = url;
        img.alt = 'QR Code';
        img.width = size;
        img.height = size;
        img.className = 'rounded-md';
        img.onerror = function () {
            img.src = 'https://chart.googleapis.com/chart?chs=' + size + 'x' + size + '&cht=qr&chl=' + encodeURIComponent(qrData);
        };
        qrDisplay.appendChild(img);
    }

    function generateVehicleQr() {
        var carNoEl = document.getElementById('car_no');
        var qrcodeEl = document.getElementById('qrcode');
        if (!carNoEl || !qrcodeEl) return;

        var carNo = (carNoEl.value || '').trim();
        if (!carNo) {
            carNoEl.focus();
            return;
        }

        var qrData = 'CAR_' + carNo + '_' + Date.now();
        qrcodeEl.value = qrData;
        renderQrPreview(qrData);
    }

    document.addEventListener('DOMContentLoaded', function () {
        var qrcodeEl = document.getElementById('qrcode');
        var generateBtn = document.getElementById('btn-generate-vehicle-qr');
        var carNoEl = document.getElementById('car_no');

        if (qrcodeEl && qrcodeEl.value.trim()) {
            renderQrPreview(qrcodeEl.value);
        }

        if (generateBtn) {
            generateBtn.addEventListener('click', generateVehicleQr);
        }

        if (carNoEl) {
            carNoEl.addEventListener('blur', function () {
                if (!qrcodeEl || qrcodeEl.value.trim()) return;
                if ((carNoEl.value || '').trim()) {
                    generateVehicleQr();
                }
            });
        }
    });
})();
</x-csp-script>
