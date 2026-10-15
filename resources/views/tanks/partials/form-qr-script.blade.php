<x-csp-script>
(function () {
    var MIN_TANK_CODE_LENGTH = 5;

    function renderQrPreview(tankCode) {
        var qrDisplay = document.getElementById('qr-code-display');
        var qrPreview = document.getElementById('qr-preview');
        var qrEmpty = document.getElementById('qr-preview-empty');
        var qrLabel = document.getElementById('qr-code-label');
        if (!qrDisplay) return;

        tankCode = (tankCode || '').trim();
        if (tankCode.length < MIN_TANK_CODE_LENGTH) {
            qrDisplay.innerHTML = '';
            if (qrPreview) qrPreview.classList.add('hidden');
            if (qrEmpty) qrEmpty.classList.remove('hidden');
            if (qrLabel) qrLabel.textContent = '';
            return;
        }

        if (qrEmpty) qrEmpty.classList.add('hidden');
        if (qrPreview) qrPreview.classList.remove('hidden');
        if (qrLabel) qrLabel.textContent = tankCode;

        qrDisplay.innerHTML = '';
        var size = 160;
        var url = 'https://api.qrserver.com/v1/create-qr-code/?size=' + size + 'x' + size + '&data=' + encodeURIComponent(tankCode);
        var img = document.createElement('img');
        img.src = url;
        img.alt = 'QR Code';
        img.width = size;
        img.height = size;
        img.className = 'rounded-md';
        img.onerror = function () {
            img.src = 'https://chart.googleapis.com/chart?chs=' + size + 'x' + size + '&cht=qr&chl=' + encodeURIComponent(tankCode);
        };
        qrDisplay.appendChild(img);
    }

    document.addEventListener('DOMContentLoaded', function () {
        var tankCodeEl = document.getElementById('tank_code');
        if (!tankCodeEl) return;

        function syncPreview() {
            renderQrPreview(tankCodeEl.value);
        }

        if (!tankCodeEl.readOnly) {
            tankCodeEl.addEventListener('input', syncPreview);
            tankCodeEl.addEventListener('change', syncPreview);
        }

        syncPreview();
    });
})();
</x-csp-script>
