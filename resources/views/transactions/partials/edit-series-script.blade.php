@if(!empty($seriesSummary))
@push('scripts')
<script>
(function () {
    const form = document.getElementById('tx-edit-form');
    const scopeInput = document.getElementById('edit_scope');
    const modal = document.getElementById('tx-series-edit-modal');
    const previewBox = document.getElementById('tx-series-preview');
    const previewLoading = document.getElementById('tx-series-preview-loading');
    const confirmBtn = document.getElementById('tx-series-confirm-btn');
    const previewUrl = @json(route('transactions.series-edit-preview', $transaction));

    if (!form || !scopeInput || !modal) return;

    let pendingSubmit = false;

    function selectedScope() {
        const checked = document.querySelector('input[name="tx_series_scope_choice"]:checked');
        return checked ? checked.value : 'single';
    }

    function openModal() {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        refreshPreview();
    }

    function closeModal() {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        pendingSubmit = false;
    }

    async function refreshPreview() {
        const scope = selectedScope();
        previewBox.classList.add('hidden');
        previewLoading.classList.remove('hidden');

        try {
            const res = await fetch(`${previewUrl}?scope=${encodeURIComponent(scope)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            if (!res.ok) {
                previewBox.textContent = data.message || 'ไม่สามารถโหลดตัวอย่างได้';
                previewBox.classList.remove('hidden');
                return;
            }

            let text = `จะอัปเดต ${data.will_update_count} รายการ`;
            if (data.skipped_count > 0) {
                text += ` · ข้าม ${data.skipped_count} รายการ (เสร็จสิ้นหรือดำเนินการแล้ว)`;
            }
            if (scope === 'this_and_following') {
                text += ' — รายการที่เหลือจะได้รับการอัปเดตคนขับ พนักงาน รถ และเวลาเท่านั้น';
            }
            previewBox.textContent = text;
            previewBox.classList.remove('hidden');
        } catch (e) {
            previewBox.textContent = 'ไม่สามารถโหลดตัวอย่างได้';
            previewBox.classList.remove('hidden');
        } finally {
            previewLoading.classList.add('hidden');
        }
    }

    form.addEventListener('submit', function (e) {
        if (pendingSubmit) return;
        e.preventDefault();
        openModal();
    });

    document.querySelectorAll('input[name="tx_series_scope_choice"]').forEach(function (radio) {
        radio.addEventListener('change', refreshPreview);
    });

    confirmBtn?.addEventListener('click', function () {
        scopeInput.value = selectedScope();
        pendingSubmit = true;
        closeModal();
        form.submit();
    });

    modal.querySelectorAll('[data-tx-series-modal-dismiss]').forEach(function (el) {
        el.addEventListener('click', closeModal);
    });
})();
</script>
@endpush
@endif
