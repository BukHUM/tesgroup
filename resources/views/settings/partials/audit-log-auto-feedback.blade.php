<div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
    <div class="p-6 border-b border-gray-200">
        <h3 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
            <i class="fas fa-ticket text-violet-600"></i>
            เปิดเคส Feedback อัตโนมัติจาก Log
        </h3>
        <p class="text-sm text-gray-600 mt-1">
            เมื่อพบ log ระดับ <strong>Error, Critical, Alert, Emergency</strong>
            (ไม่รวม Warning) ระบบจะสร้างคำขอ Feedback (เคส) และแจ้งทีม —
            error ชนิดเดียวกันจะถูกจัดกลุ่มด้วย fingerprint ที่ normalize แล้ว
            · ไม่สร้างซ้ำภายใน <strong>{{ (int) ($logAutoFeedbackDedupeHours ?? 24) }}</strong> ชั่วโมง
            · ถ้าเคสยังเปิดอยู่จะบันทึก「เกิดซ้ำ」ใน timeline แทนการเปิดเคสใหม่
            · ตรวจทุก <strong>10 นาที</strong> (cron)
        </p>
    </div>
    <div class="p-6 flex flex-col lg:flex-row lg:flex-wrap lg:items-end gap-4">
        <label class="flex items-center gap-3 cursor-pointer">
            <input type="checkbox" id="logAutoFeedbackEnabled" class="rounded border-gray-300 text-primary-600"
                   {{ !empty($logAutoFeedbackEnabled) ? 'checked' : '' }}>
            <span class="text-sm font-medium text-gray-900">เปิดใช้งาน</span>
        </label>
        <div class="w-full sm:w-40">
            <label for="logAutoFeedbackDedupeHours" class="block text-sm font-medium text-gray-700 mb-1">Dedupe (ชม.)</label>
            <input type="number" id="logAutoFeedbackDedupeHours" min="1" max="168"
                   value="{{ (int) ($logAutoFeedbackDedupeHours ?? 24) }}"
                   class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
            <p class="text-xs text-gray-500 mt-1">ไม่เปิดเคสใหม่ถ้า error เดิมเพิ่งแจ้งไป</p>
        </div>
        <div class="w-full sm:w-40">
            <label for="logAutoFeedbackMinOccurrences" class="block text-sm font-medium text-gray-700 mb-1">ขั้นต่ำ (ครั้ง)</label>
            <input type="number" id="logAutoFeedbackMinOccurrences" min="1" max="20"
                   value="{{ (int) ($logAutoFeedbackMinOccurrences ?? 1) }}"
                   class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
            <p class="text-xs text-gray-500 mt-1">เกิดกี่ครั้งก่อนเปิดเคสครั้งแรก</p>
        </div>
        <button type="button" id="logAutoFeedbackSaveBtn"
                class="px-4 py-2 text-sm rounded-lg bg-primary-600 text-white hover:bg-primary-700">
            <i class="fas fa-save mr-1"></i>บันทึก
        </button>
        <p id="logAutoFeedbackResult" class="w-full text-sm hidden"></p>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const saveBtn = document.getElementById('logAutoFeedbackSaveBtn');
    const enabledEl = document.getElementById('logAutoFeedbackEnabled');
    const dedupeEl = document.getElementById('logAutoFeedbackDedupeHours');
    const minOccurrencesEl = document.getElementById('logAutoFeedbackMinOccurrences');
    const resultEl = document.getElementById('logAutoFeedbackResult');
    if (!saveBtn || !enabledEl) return;

    const saveUrl = @json(route('settings.audit-log.log-auto-feedback'));
    const csrf = @json(csrf_token());

    function showResult(text, ok) {
        if (!resultEl) return;
        resultEl.textContent = text;
        resultEl.className = 'w-full text-sm ' + (ok ? 'text-green-700' : 'text-red-700');
        resultEl.classList.remove('hidden');
    }

    saveBtn.addEventListener('click', async function () {
        saveBtn.disabled = true;
        try {
            const body = new FormData();
            body.append('_token', csrf);
            body.append('enabled', enabledEl.checked ? '1' : '0');
            body.append('dedupe_hours', dedupeEl ? dedupeEl.value : '24');
            body.append('min_occurrences', minOccurrencesEl ? minOccurrencesEl.value : '1');
            const res = await fetch(saveUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body,
            });
            const data = await res.json();
            showResult(data.message || '', data.success);
        } catch (e) {
            showResult('บันทึกไม่สำเร็จ', false);
        } finally {
            saveBtn.disabled = false;
        }
    });
})();
</script>
@endpush
