@props([
    'bulkUrl',
    'prefix' => 'qr',
    'checkboxClass' => 'qr-bulk-checkbox',
    'selectAllId' => 'selectAllQrCodes',
])

<script>
(function () {
    const bulkUrl = @json($bulkUrl);
    const prefix = @json($prefix);
    const checkboxClass = @json($checkboxClass);
    const selectAllId = @json($selectAllId);

    const bulkBar = document.getElementById(prefix + 'BulkActionBar');
    const bulkCountEl = document.getElementById(prefix + 'BulkSelectedCount');
    const selectAllEl = document.getElementById(selectAllId);

    function getBoxes() {
        return [...document.querySelectorAll('.' + checkboxClass + ':not(:disabled)')];
    }

    function getSelectedItems() {
        return getBoxes().filter(cb => cb.checked).map(cb => cb.value);
    }

    function updateBar() {
        const count = getSelectedItems().length;
        if (!bulkBar || !bulkCountEl) return;
        bulkCountEl.textContent = String(count);
        bulkBar.classList.toggle('hidden', count === 0);
        if (selectAllEl) {
            const boxes = getBoxes();
            selectAllEl.checked = boxes.length > 0 && boxes.every(cb => cb.checked);
            selectAllEl.indeterminate = count > 0 && !selectAllEl.checked;
        }
    }

    document.querySelectorAll('.' + checkboxClass).forEach(cb => cb.addEventListener('change', updateBar));

    selectAllEl?.addEventListener('change', () => {
        const checked = selectAllEl.checked;
        getBoxes().forEach(cb => { cb.checked = checked; });
        updateBar();
    });

    document.getElementById(prefix + 'BulkClearBtn')?.addEventListener('click', () => {
        getBoxes().forEach(cb => { cb.checked = false; });
        if (selectAllEl) {
            selectAllEl.checked = false;
            selectAllEl.indeterminate = false;
        }
        updateBar();
    });

    async function runBulk(action) {
        const items = getSelectedItems();
        if (!items.length) {
            Swal.fire({ icon: 'warning', title: 'กรุณาเลือกรายการอย่างน้อย 1 รายการ' });
            return;
        }

        const labels = {
            suspend: { title: 'ยืนยันการระงับ', text: `ต้องการระงับ ${items.length} รายการหรือไม่?`, btn: 'ระงับ', color: '#d97706' },
            activate: { title: 'ยืนยันการเปิดใช้งาน', text: `ต้องการเปิดใช้งาน ${items.length} รายการหรือไม่?`, btn: 'เปิดใช้งาน', color: '#16a34a' },
            delete: { title: 'ยืนยันการลบ', text: `ต้องการลบ QR Code ${items.length} รายการหรือไม่? รายการที่ระงับแล้วจะถูกเอาออกจากระบบ`, btn: 'ลบ', color: '#dc2626' },
        };
        const cfg = labels[action];
        const confirm = await Swal.fire({
            title: cfg.title,
            text: cfg.text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: cfg.color,
            cancelButtonColor: '#6b7280',
            confirmButtonText: cfg.btn,
            cancelButtonText: 'ยกเลิก',
        });
        if (!confirm.isConfirmed) return;

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        const params = new URLSearchParams(window.location.search);
        params.set('return_to', window.location.href);

        try {
            const res = await fetch(bulkUrl + '?' + params.toString(), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ action, items }),
                credentials: 'same-origin',
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.success === false) {
                throw new Error(data.message || 'ไม่สามารถดำเนินการได้');
            }
            let detail = data.message || 'ดำเนินการเรียบร้อยแล้ว';
            if (Array.isArray(data.skipped) && data.skipped.length) {
                const lines = data.skipped.slice(0, 5).map(s => `• ${s.name}: ${s.reason}`);
                if (data.skipped.length > 5) lines.push(`• ... และอีก ${data.skipped.length - 5} รายการ`);
                detail += '\n\n' + lines.join('\n');
            }
            Swal.fire({ icon: 'success', title: 'สำเร็จ!', text: detail, confirmButtonText: 'ตกลง' })
                .then(() => window.location.assign(data.redirect || window.location.href));
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: e.message || 'ไม่สามารถดำเนินการได้' });
        }
    }

    document.getElementById(prefix + 'BulkSuspendBtn')?.addEventListener('click', () => runBulk('suspend'));
    document.getElementById(prefix + 'BulkActivateBtn')?.addEventListener('click', () => runBulk('activate'));
    document.getElementById(prefix + 'BulkDeleteBtn')?.addEventListener('click', () => runBulk('delete'));
})();
</script>
