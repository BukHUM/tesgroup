<x-csp-script>
(function () {
    const bulkUrl = @json(route('transactions.bulk-status'));
    const checkboxClass = 'transaction-bulk-checkbox';
    const selectAllId = 'selectAllTransactions';

    const bulkBar = document.getElementById('transactionBulkActionBar');
    const bulkCountEl = document.getElementById('transactionBulkSelectedCount');
    const statusSelect = document.getElementById('transactionBulkStatusSelect');
    const selectAllEl = document.getElementById(selectAllId);

    function getBoxes() {
        return [...document.querySelectorAll('.' + checkboxClass + ':not(:disabled)')];
    }

    function getSelectedIds() {
        return getBoxes().filter(cb => cb.checked).map(cb => parseInt(cb.value, 10));
    }

    function updateBar() {
        const count = getSelectedIds().length;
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

    document.getElementById('transactionBulkClearBtn')?.addEventListener('click', () => {
        getBoxes().forEach(cb => { cb.checked = false; });
        if (selectAllEl) {
            selectAllEl.checked = false;
            selectAllEl.indeterminate = false;
        }
        updateBar();
    });

    document.getElementById('transactionBulkApplyBtn')?.addEventListener('click', async () => {
        const ids = getSelectedIds();
        if (!ids.length) {
            Swal.fire({ icon: 'warning', title: 'กรุณาเลือกรายการอย่างน้อย 1 รายการ' });
            return;
        }

        const status = statusSelect?.value ?? '';
        const statusLabel = statusSelect?.selectedOptions?.[0]?.textContent?.trim() ?? status;
        const statusHint = statusSelect?.selectedOptions?.[0]?.title ?? '';

        const confirm = await Swal.fire({
            title: 'ยืนยันการเปลี่ยนสถานะ',
            html: `เปลี่ยน <strong>${ids.length}</strong> รายการเป็น<br><strong>${statusLabel}</strong>`
                + (statusHint ? `<br><span class="text-sm text-gray-500">${statusHint}</span>` : ''),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'อัปเดต',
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
                body: JSON.stringify({ status, ids }),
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
    });
})();
</x-csp-script>
