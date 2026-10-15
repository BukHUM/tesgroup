<x-csp-script>
(function () {
    function renderQrPreview(qrData) {
        var qrDisplay = document.getElementById('qr-code-display');
        var qrPreview = document.getElementById('qr-preview');
        var qrLabel = document.getElementById('qr-code-label');
        if (!qrDisplay) return;

        qrData = (qrData || '').trim();
        if (!qrData) {
            qrDisplay.innerHTML = '';
            if (qrPreview) qrPreview.classList.add('hidden');
            if (qrLabel) qrLabel.textContent = '';
            return;
        }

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

    document.addEventListener('DOMContentLoaded', function () {
        var qrInput = document.getElementById('qr_code');
        if (qrInput && qrInput.value.trim()) {
            renderQrPreview(qrInput.value);
        }
    });
})();
</x-csp-script>
