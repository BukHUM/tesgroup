<form id="scriptForm" class="space-y-6">
    @csrf

    <div class="rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-900">
        <i class="fas fa-map-marked-alt mr-1"></i>
        อ่านจังหวัดจาก <strong>ชื่อ / หมายเหตุ / zone_id</strong> หรือ <strong>reverse geocode จากพิกัด</strong> (Nominatim)
        แล้วตั้ง <code class="bg-blue-100 px-1 rounded">parent_zone_id</code> เป็นระดับ<strong>ภูมิภาค</strong> — ไม่ทับรายการที่ผูกสายงานแล้ว
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="source" class="block text-sm font-medium text-gray-700 mb-1">แหล่งข้อมูล</label>
            <select id="source" name="source" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                <option value="both" selected>ข้อความ + พิกัด</option>
                <option value="text">ข้อความอย่างเดียว (เร็ว)</option>
                <option value="coords">พิกัดอย่างเดียว</option>
            </select>
        </div>
        <div>
            <label for="limit" class="block text-sm font-medium text-gray-700 mb-1">จำกัดจำนวนที่ประมวลผล</label>
            <input type="number" id="limit" name="limit" min="1" max="50000" placeholder="ว่าง = ทั้งหมด"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div>
            <label for="preview" class="block text-sm font-medium text-gray-700 mb-1">ตัวอย่างในผลลัพธ์</label>
            <input type="number" id="preview" name="preview" min="1" max="200" value="30"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
        </div>
        <div>
            <label for="max_geocode" class="block text-sm font-medium text-gray-700 mb-1">จำกัด reverse geocode / รอบ</label>
            <input type="number" id="max_geocode" name="max_geocode" min="0" max="5000" value="500"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            <p class="mt-1 text-xs text-gray-500">0 = ไม่จำกัด (ช้า — หน่วง ~1.1 วินาที/ครั้ง)</p>
        </div>
    </div>

    <div class="flex flex-col gap-2">
        <label class="inline-flex items-center gap-2 cursor-pointer">
            <input type="checkbox" id="noGeocode" name="no_geocode" value="1"
                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            <span class="text-sm text-gray-800">ไม่ใช้ reverse geocode (แนะนำลองรอบแรกถ้ามีจังหวัดในหมายเหตุอยู่แล้ว)</span>
        </label>
        <label class="inline-flex items-center gap-2 cursor-pointer">
            <input type="checkbox" id="noOnlyMissing" name="no_only_missing" value="1"
                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            <span class="text-sm text-gray-800">รวมโรงที่ระบุเขตแล้ว (ต้องเปิด “ทับภูมิภาคเดิม” ด้วย)</span>
        </label>
        <label class="inline-flex items-center gap-2 cursor-pointer">
            <input type="checkbox" id="overwriteRegion" name="overwrite_region" value="1"
                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            <span class="text-sm text-gray-800">ทับภูมิภาคเดิม (เฉพาะที่ผูกระดับภาค ไม่ทับสายงาน)</span>
        </label>
        <label class="inline-flex items-center gap-2 cursor-pointer">
            <input type="checkbox" id="includeInactive" name="include_inactive" value="1"
                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            <span class="text-sm text-gray-800">รวมโรงพยาบาลที่ถูกระงับ (inactive=1)</span>
        </label>
    </div>

    <div class="flex flex-wrap gap-3 pt-2 border-t border-gray-100">
        <button type="button" id="btnDryRun"
                class="inline-flex items-center px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-medium hover:bg-primary-700 disabled:opacity-50">
            <i class="fas fa-search mr-2"></i>Dry run (ตรวจสอบ)
        </button>
        <button type="button" id="btnExecute"
                class="inline-flex items-center px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700 disabled:opacity-50">
            <i class="fas fa-save mr-2"></i>บันทึกจริง
        </button>
    </div>
</form>

<div id="outputPanel" class="mt-6 hidden">
    <div class="flex items-center justify-between mb-2">
        <h4 class="text-sm font-semibold text-gray-900">ผลลัพธ์</h4>
        <span id="outputBadge" class="text-xs font-medium px-2 py-0.5 rounded-full"></span>
    </div>
    <pre id="outputText" class="text-xs font-mono bg-gray-900 text-green-400 rounded-lg p-4 overflow-x-auto max-h-96 whitespace-pre-wrap"></pre>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function () {
    const outputPanel = document.getElementById('outputPanel');
    const outputText = document.getElementById('outputText');
    const outputBadge = document.getElementById('outputBadge');
    const runUrl = @json(route('settings.scripts.run', $script['slug']));

    function collectPayload(execute) {
        const limit = document.getElementById('limit')?.value;
        const preview = document.getElementById('preview')?.value;
        const maxGeocode = document.getElementById('max_geocode')?.value;
        return {
            source: document.getElementById('source')?.value || 'both',
            limit: limit ? parseInt(limit, 10) : null,
            preview: preview ? parseInt(preview, 10) : 30,
            max_geocode: maxGeocode !== '' ? parseInt(maxGeocode, 10) : 500,
            no_geocode: document.getElementById('noGeocode')?.checked ? 1 : 0,
            no_only_missing: document.getElementById('noOnlyMissing')?.checked ? 1 : 0,
            overwrite_region: document.getElementById('overwriteRegion')?.checked ? 1 : 0,
            include_inactive: document.getElementById('includeInactive')?.checked ? 1 : 0,
            execute: execute ? 1 : 0,
        };
    }

    async function runScript(execute) {
        if (execute) {
            const confirm = await Swal.fire({
                title: 'ยืนยันบันทึกภูมิภาค',
                html: 'จะอัปเดต <strong>parent_zone_id</strong> ของโรงพยาบาลตามผล dry-run<br>ตรวจสอบแล้วหรือยัง?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                confirmButtonText: 'ใช่, บันทึก',
                cancelButtonText: 'ยกเลิก',
            });
            if (!confirm.isConfirmed) return;
        }

        const btnDry = document.getElementById('btnDryRun');
        const btnExec = document.getElementById('btnExecute');
        btnDry.disabled = true;
        btnExec.disabled = true;

        try {
            const res = await fetch(runUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(collectPayload(execute)),
            });
            const data = await res.json().catch(() => ({}));

            outputPanel.classList.remove('hidden');
            outputText.textContent = data.output || data.message || '(ไม่มี output)';
            outputBadge.textContent = data.executed ? 'บันทึกจริง' : 'Dry run';
            outputBadge.className = 'text-xs font-medium px-2 py-0.5 rounded-full ' + (data.success ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800');

            Swal.fire({
                icon: data.success ? 'success' : 'error',
                title: data.message || (data.success ? 'เสร็จสิ้น' : 'ผิดพลาด'),
                timer: execute ? 5000 : 3000,
                showConfirmButton: !data.success,
            });
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'เชื่อมต่อไม่สำเร็จ', text: e.message });
        } finally {
            btnDry.disabled = false;
            btnExec.disabled = false;
        }
    }

    document.getElementById('btnDryRun')?.addEventListener('click', () => runScript(false));
    document.getElementById('btnExecute')?.addEventListener('click', () => runScript(true));
})();
</script>
@endpush
