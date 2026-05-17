<form id="scriptForm" class="space-y-6">
    @csrf

    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
        <i class="fas fa-info-circle mr-1"></i>
        สคริปต์ลบเฉพาะรายการที่ตรงเงื่อนไข — กด <strong>Dry run</strong> ก่อน จะเห็นสรุป
        <strong>จะลบ / ข้าม</strong> ในผลลัพธ์ (บัญชี Admin ถูกข้ามเว้นแต่ติ๊กรวม Admin)
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">สถานะที่จะลบ <span class="text-red-500">*</span></label>
        <div class="flex flex-wrap gap-4">
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="status[]" value="active" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                <span class="text-sm text-gray-800">ใช้งาน</span>
            </label>
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="status[]" value="inactive" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" checked>
                <span class="text-sm text-gray-800">ระงับ</span>
            </label>
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">ตำแหน่ง / แผนก <span class="text-red-500">*</span></label>
        <label class="inline-flex items-center gap-2 mb-3 cursor-pointer">
            <input type="checkbox" id="departmentAll" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" checked>
            <span class="text-sm font-medium text-gray-800">ทุกตำแหน่ง</span>
        </label>
        <div id="departmentList" class="max-h-48 overflow-y-auto border border-gray-200 rounded-lg p-3 space-y-2 hidden">
            @foreach($departments ?? [] as $dep)
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="department[]" value="{{ $dep->dep_id }}" class="dep-checkbox rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                    <span class="text-sm text-gray-800">{{ $dep->dep_id }} — {{ $dep->dep_name }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="limit" class="block text-sm font-medium text-gray-700 mb-1">จำกัดจำนวน (ไม่บังคับ)</label>
            <input type="number" id="limit" name="limit" min="1" max="5000" placeholder="เช่น 100"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500">
        </div>
        <div class="flex items-end">
            <label class="inline-flex items-center gap-2 cursor-pointer pb-2">
                <input type="checkbox" id="includeAdmin" name="include_admin" value="1" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                <span class="text-sm text-gray-800">รวมบัญชี Admin (ระดับสูง)</span>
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
            <i class="fas fa-trash-alt mr-2"></i>ลบจริง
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
    const deptAll = document.getElementById('departmentAll');
    const deptList = document.getElementById('departmentList');
    const outputPanel = document.getElementById('outputPanel');
    const outputText = document.getElementById('outputText');
    const outputBadge = document.getElementById('outputBadge');
    const runUrl = @json(route('settings.scripts.run', $script['slug']));

    deptAll?.addEventListener('change', () => {
        const all = deptAll.checked;
        deptList.classList.toggle('hidden', all);
        deptList.querySelectorAll('.dep-checkbox').forEach(cb => {
            cb.disabled = all;
            if (all) cb.checked = false;
        });
    });

    function collectPayload(execute) {
        const status = [...form.querySelectorAll('input[name="status[]"]:checked')].map(el => el.value);
        let department = [];
        if (deptAll?.checked) {
            department = ['*'];
        } else {
            department = [...form.querySelectorAll('.dep-checkbox:checked')].map(el => el.value);
        }
        const limit = document.getElementById('limit')?.value;
        return {
            status,
            department,
            limit: limit ? parseInt(limit, 10) : null,
            include_admin: document.getElementById('includeAdmin')?.checked ? 1 : 0,
            execute: execute ? 1 : 0,
        };
    }

    function validate(payload) {
        if (!payload.status.length) {
            Swal.fire({ icon: 'warning', title: 'เลือกสถานะอย่างน้อย 1 รายการ' });
            return false;
        }
        if (!payload.department.length) {
            Swal.fire({ icon: 'warning', title: 'เลือกแผนกอย่างน้อย 1 รายการ หรือเลือกทุกตำแหน่ง' });
            return false;
        }
        return true;
    }

    async function runScript(execute) {
        const payload = collectPayload(execute);
        if (!validate(payload)) return;

        if (execute) {
            const confirm = await Swal.fire({
                title: 'ยืนยันการลบจริง',
                html: 'ข้อมูลจะถูกลบถาวร<br><strong>ตรวจสอบผล dry-run แล้วหรือยัง?</strong>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'ใช่, ลบจริง',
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
</script>
@endpush
