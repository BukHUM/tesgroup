<form id="scriptForm" class="space-y-6">
    @csrf

    <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-900">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        สคริปต์นี้จะลบ <strong>บันทึกรายการเก็บขนทั้งหมด</strong> รวมรายละเอียดถัง/น้ำหนัก พนักงานประจำรถ
        factory visit การประเมินลูกค้า และข้อมูล archive — แนะนำให้กด <strong>Dry run</strong> ก่อนเสมอ
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <label class="inline-flex items-center gap-2 cursor-pointer">
            <input type="checkbox" id="includeInactive" name="include_inactive" value="1"
                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            <span class="text-sm text-gray-800">รวมรายการที่ inactive=1</span>
        </label>
        <label class="inline-flex items-center gap-2 cursor-pointer">
            <input type="checkbox" id="skipArchive" name="skip_archive" value="1"
                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            <span class="text-sm text-gray-800">ไม่ลบข้อมูล archive (ค่าเริ่มต้นลบ archive ด้วย)</span>
        </label>
    </div>

    <div class="flex flex-wrap gap-3 pt-2 border-t border-gray-100">
        <button type="button" id="btnDryRun"
                class="inline-flex items-center px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-medium hover:bg-primary-700 disabled:opacity-50">
            <i class="fas fa-search mr-2"></i>Dry run (ตรวจสอบ)
        </button>
        <button type="button" id="btnExecute"
                class="inline-flex items-center px-4 py-2 rounded-lg bg-red-600 text-white text-sm font-medium hover:bg-red-700 disabled:opacity-50">
            <i class="fas fa-trash-alt mr-2"></i>ลบทั้งหมด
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
<x-csp-script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" />
<x-csp-script>
(function () {
    const outputPanel = document.getElementById('outputPanel');
    const outputText = document.getElementById('outputText');
    const outputBadge = document.getElementById('outputBadge');
    const runUrl = @json(route('settings.scripts.run', $script['slug']));

    function collectPayload(execute) {
        return {
            include_inactive: document.getElementById('includeInactive')?.checked ? 1 : 0,
            skip_archive: document.getElementById('skipArchive')?.checked ? 1 : 0,
            execute: execute ? 1 : 0,
        };
    }

    async function runScript(execute) {
        const payload = collectPayload(execute);

        if (execute) {
            const confirm = await Swal.fire({
                title: 'ยืนยันลบบันทึกรายการทั้งหมด',
                html: 'จะลบรายการเก็บขนทั้งระบบและข้อมูลที่เกี่ยวข้อง<br><strong>การกระทำนี้ย้อนกลับไม่ได้</strong>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'ใช่, ลบทั้งหมด',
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
            outputBadge.textContent = data.executed ? 'ลบจริง' : 'Dry run';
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
</x-csp-script>
@endpush
