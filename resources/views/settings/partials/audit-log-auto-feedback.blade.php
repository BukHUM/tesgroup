<div class="mb-6">
    <x-ui.panel
        key="settings.audit-log.auto-feedback"
        title="เปิดเคส Feedback อัตโนมัติจาก Log"
        description="เมื่อพบ log ระดับ Error ขึ้นไป ระบบสร้างคำขอ Feedback และแจ้งทีมให้อัตโนมัติ ตรวจทุก 10 นาที"
    >
        <x-slot:status>
            @if(!empty($logAutoFeedbackEnabled))
                <span class="badge badge-success">เปิดใช้งาน</span>
            @else
                <span class="badge badge-muted">ปิดอยู่</span>
            @endif
        </x-slot:status>

        <x-ui.hint>
            <x-slot:why>ทีมจะรู้ทันทีเมื่อระบบเกิด error โดยไม่ต้องมีคนแจ้ง — error ชนิดเดียวกันถูกจัดกลุ่มด้วย fingerprint ไม่สร้างซ้ำภายใน {{ (int) ($logAutoFeedbackDedupeHours ?? 24) }} ชั่วโมง และถ้าเคสยังเปิดอยู่จะบันทึก "เกิดซ้ำ" ใน timeline แทนการเปิดเคสใหม่ (ครอบคลุมระดับ Error, Critical, Alert, Emergency ไม่รวม Warning)</x-slot:why>
        </x-ui.hint>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 items-start">
            <div class="min-w-0">
                <span class="block text-sm font-medium text-gray-700 mb-1">สถานะ</span>
                <label for="logAutoFeedbackEnabled"
                       class="flex h-10 items-center gap-2.5 cursor-pointer rounded-lg border border-gray-300 bg-white px-3 hover:bg-gray-50">
                    <input type="checkbox" id="logAutoFeedbackEnabled"
                           class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                           {{ !empty($logAutoFeedbackEnabled) ? 'checked' : '' }}>
                    <span class="text-sm font-medium text-gray-900">เปิดใช้งาน</span>
                </label>
                <p class="text-xs text-gray-500 mt-1.5 leading-snug">เปิด/ปิดการสร้างเคสอัตโนมัติ</p>
            </div>

            <div class="min-w-0">
                <label for="logAutoFeedbackDedupeHours" class="block text-sm font-medium text-gray-700 mb-1">Dedupe (ชม.)</label>
                <input type="number" id="logAutoFeedbackDedupeHours" min="1" max="168"
                       value="{{ (int) ($logAutoFeedbackDedupeHours ?? 24) }}"
                       class="form-control">
                <p class="text-xs text-gray-500 mt-1.5 leading-snug">ไม่เปิดเคสใหม่ถ้า error เดิมเพิ่งแจ้งไป</p>
            </div>

            <div class="min-w-0">
                <label for="logAutoFeedbackMinOccurrences" class="block text-sm font-medium text-gray-700 mb-1">ขั้นต่ำ (ครั้ง)</label>
                <input type="number" id="logAutoFeedbackMinOccurrences" min="1" max="20"
                       value="{{ (int) ($logAutoFeedbackMinOccurrences ?? 1) }}"
                       class="form-control">
                <p class="text-xs text-gray-500 mt-1.5 leading-snug">เกิดกี่ครั้งก่อนเปิดเคสครั้งแรก</p>
            </div>

            <div class="min-w-0 sm:col-span-2 xl:col-span-1">
                <span class="block text-sm font-medium text-gray-700 mb-1">&nbsp;</span>
                <button type="button" id="logAutoFeedbackSaveBtn" class="btn btn-primary w-full">
                    <i class="fas fa-save" aria-hidden="true"></i>
                    บันทึก
                </button>
                <p class="text-xs text-transparent mt-1.5 leading-snug select-none" aria-hidden="true">-</p>
            </div>
        </div>
        <p id="logAutoFeedbackResult" class="mt-3 text-sm hidden"></p>
    </x-ui.panel>
</div>

@push('scripts')
<x-csp-script>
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
        resultEl.className = 'mt-3 text-sm ' + (ok ? 'text-green-700' : 'text-red-700');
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
</x-csp-script>
@endpush

