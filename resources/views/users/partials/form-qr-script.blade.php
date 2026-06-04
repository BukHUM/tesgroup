<script>
(function () {
    function normalizeEmployeeCode(raw) {
        return (raw || '').replace(/\s+/g, '').trim().toUpperCase();
    }

    function previewFromUserCode(raw) {
        var code = normalizeEmployeeCode(raw);
        if (!code || !/^[A-Z0-9._-]+$/.test(code)) {
            return '';
        }
        return 'EMP-' + code;
    }

    function renderQrPreview(qrData) {
        var qrDisplay = document.getElementById('employee-qr-code-display');
        var qrPreview = document.getElementById('employee-qr-preview');
        var qrLabel = document.getElementById('employee-qr-code-label');
        var qrInput = document.getElementById('employee_qrcode_display');
        var hint = document.getElementById('employee-qr-preview-hint');
        if (!qrDisplay) return;

        qrData = (qrData || '').trim();
        if (qrInput && !qrInput.hasAttribute('data-locked')) {
            qrInput.value = qrData;
        }

        if (!qrData) {
            qrDisplay.innerHTML = '';
            if (qrPreview) qrPreview.classList.add('hidden');
            if (qrLabel) qrLabel.textContent = '';
            if (hint) hint.classList.remove('hidden');
            return;
        }

        if (qrPreview) qrPreview.classList.remove('hidden');
        if (hint) hint.classList.add('hidden');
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

    function syncPreviewFromForm() {
        var root = document.getElementById('employee-qr-fields-root');
        var qrInput = document.getElementById('employee_qrcode_display');
        if (!root || !qrInput) return;

        if (qrInput.getAttribute('data-locked') === '1') {
            renderQrPreview(qrInput.value);
            return;
        }

        var userCodeEl = document.getElementById('user_code');
        if (!userCodeEl) return;
        renderQrPreview(previewFromUserCode(userCodeEl.value));
    }

    document.addEventListener('DOMContentLoaded', function () {
        var qrInput = document.getElementById('employee_qrcode_display');
        var userCodeEl = document.getElementById('user_code');
        var root = document.getElementById('employee-qr-fields-root');

        if (qrInput && (qrInput.value || '').trim() !== '' && root && root.getAttribute('data-is-create') !== '1') {
            var stored = (qrInput.value || '').trim();
            if (stored.indexOf('EMP-') === 0) {
                qrInput.setAttribute('data-locked', '1');
            }
        }

        syncPreviewFromForm();

        if (userCodeEl) {
            userCodeEl.addEventListener('input', syncPreviewFromForm);
            userCodeEl.addEventListener('change', syncPreviewFromForm);
        }
    });
})();
</script>
