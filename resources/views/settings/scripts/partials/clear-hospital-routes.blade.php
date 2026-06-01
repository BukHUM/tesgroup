<form id="scriptForm" class="space-y-6">
    @csrf

    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
        <i class="fas fa-info-circle mr-1"></i>
        สคริปต์นี้จะล้างการผูก <strong>สายงาน (Route)</strong> ของโรงพยาบาล โดยตั้งค่า <code class="bg-amber-100 px-1 rounded">parent_zone_id = NULL</code>
        — แนะนำให้กด <strong>Dry run</strong> ตรวจสอบก่อน
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="limit" class="block text-sm font-medium text-gray-700 mb-1">จำนวนตัวอย่างที่แสดง (Dry run)</label>
            <input type="number" id="limit" name="limit" min="1" max="5000" value="20"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500">
            <p class="mt-1 text-xs text-gray-500">เป็นแค่จำนวนตัวอย่างใน output (ไม่ใช่จำนวนที่ล้าง)</p>
        </div>
        <div class="flex items-end">
            <label class="inline-flex items-center gap-2 cursor-pointer pb-2">
                <input type="checkbox" id="includeInactive" name="include_inactive" value="1"
                       class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                <span class="text-sm text-gray-800">รวมโรงพยาบาลที่ถูกระงับ (inactive=1)</span>
            </label>
        </div>
    </div>

    <div class="flex flex-wrap gap-3 pt-2 border-t border-gray-100">
        <button type="button" id="btnDryRun"
                class="inline-flex items-center px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-medium hover:bg-primary-700 disabled:opacity-50">
            <i class="fas fa-search mr-2"></i>Dry run (ตรวจสอบ)
        </button>
        <button type="button" id="btnExecute"
                class="inline-flex items-center px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-medium hover:bg-red-700 disabled:opacity-50">
            <i class="fas fa-eraser mr-2"></i>ล้างจริง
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
    const form = document.getElementById('scriptForm');
    const outputPanel = document.getElementById('outputPanel');
    const outputText = document.getElementById('outputText');
    const outputBadge = document.getElementById('outputBadge');
    const runUrl = @json(route('settings.scripts.run', $script['slug']));

    function collectPayload(execute) {
        const limit = document.getElementById('limit')?.value;
        return {
            limit: limit ? parseInt(limit, 10) : null,
            include_inactive: document.getElementById('includeInactive')?.checked ? 1 : 0,
            execute: execute ? 1 : 0,
        };
    }

    async function runScript(execute) {
        const payload = collectPayload(execute);

        if (execute) {
            const confirm = await Swal.fire({
                title: 'ยืนยันการล้างจริง',
                html: 'การกระทำนี้ย้อนกลับไม่ได้<br><strong>ตรวจสอบผล dry-run แล้วหรือยัง?</strong>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'ใช่, ล้างจริง',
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
                body: JSON.stringify(payload),
            });
            const data = await res.json().catch(() => ({}));

            outputPanel.classList.remove('hidden');
            outputText.textContent = data.output || data.message || '(ไม่มี output)';
            outputBadge.textContent = data.executed ? 'ล้างจริง' : 'Dry run';
            outputBadge.className = 'text-xs font-medium px-2 py-0.5 rounded-full ' + (data.success ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800');

            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: data.message,
                    timer: execute ? 4000 : 2500,
                    showConfirmButton: !execute,
                });
            } else {
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: data.message || 'สคริปต์ล้มเหลว' });
            }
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

