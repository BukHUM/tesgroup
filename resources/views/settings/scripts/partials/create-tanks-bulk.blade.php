@php
    $parentZoneRoutes = $parentZoneRoutes ?? collect();
    $hospitals = $hospitals ?? collect();
    $fc = 'w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-primary-500 focus:border-primary-500';
    $fl = 'block text-sm font-medium text-gray-700 mb-1';
@endphp

<form id="scriptForm" class="space-y-6">
    @csrf

    <div class="rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-900">
        <i class="fas fa-info-circle mr-1"></i>
        ระบบจะสร้างถังพร้อมรหัสอัตโนมัติรูปแบบ <code class="bg-blue-100 px-1 rounded">BIN-YYMMDDxxxx</code>
        — ความจุและน้ำหนักเริ่มต้น 0, สถานะ «ใช้งาน»
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="count" class="{{ $fl }}">
                จำนวนที่จะสร้าง <span class="text-red-500">*</span>
            </label>
            <input type="number" id="count" name="count" min="1" max="500" value="10" required
                   class="{{ $fc }}">
            <p class="mt-1 text-xs text-gray-500">สูงสุด 500 ถังต่อครั้ง</p>
        </div>
    </div>

    <div class="space-y-4 rounded-lg border border-gray-100 bg-gray-50/80 p-4">
        <p class="text-sm font-medium text-gray-800">สถานที่ตั้ง (ไม่บังคับ)</p>

        @include('partials.searchable-route-dropdown', [
            'prefix' => 'script_tank_route',
            'hiddenName' => 'route_parent_zone_id',
            'hiddenId' => 'route_parent_zone_id',
            'routes' => $parentZoneRoutes,
            'selectedId' => old('route_parent_zone_id'),
            'showRegion' => true,
            'required' => false,
            'inputClass' => $fc,
            'labelClass' => $fl,
            'hint' => 'ไม่ระบุก็ได้ — ถ้าระบุสายงาน จะเลือกโรงพยาบาลในสายนั้นได้',
        ])

        @include('partials.searchable-hospital-dropdown', [
            'prefix' => 'script_tank_hospital',
            'hiddenName' => 'hospital_id',
            'hiddenId' => 'hospital_id',
            'hospitals' => $hospitals,
            'selectedId' => old('hospital_id'),
            'inputClass' => $fc,
            'labelClass' => $fl,
            'hintId' => 'script-tank-hospital-hint',
        ])
    </div>

    <div class="flex flex-wrap gap-3 pt-2 border-t border-gray-100">
        <button type="button" id="btnDryRun"
                class="inline-flex items-center px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-medium hover:bg-primary-700 disabled:opacity-50">
            <i class="fas fa-search mr-2"></i>Dry run (ตรวจสอบ)
        </button>
        <button type="button" id="btnExecute"
                class="inline-flex items-center px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-medium hover:bg-emerald-700 disabled:opacity-50">
            <i class="fas fa-plus-circle mr-2"></i>สร้างจริง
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
@include('partials.bind-searchable-route-dropdown-script', ['prefix' => 'script_tank_route'])
@include('partials.bind-searchable-hospital-dropdown-script', ['prefix' => 'script_tank_hospital'])
<script>
(function () {
    const outputPanel = document.getElementById('outputPanel');
    const outputText = document.getElementById('outputText');
    const outputBadge = document.getElementById('outputBadge');
    const runUrl = @json(route('settings.scripts.run', $script['slug']));

    function collectPayload(execute) {
        const count = document.getElementById('count')?.value;
        const routeId = document.getElementById('route_parent_zone_id')?.value;
        const hospitalId = document.getElementById('hospital_id')?.value;

        return {
            count: count ? parseInt(count, 10) : null,
            route_parent_zone_id: routeId ? parseInt(routeId, 10) : null,
            hospital_id: hospitalId ? parseInt(hospitalId, 10) : null,
            execute: execute ? 1 : 0,
        };
    }

    async function runScript(execute) {
        const payload = collectPayload(execute);

        if (!payload.count || payload.count < 1) {
            Swal.fire({ icon: 'warning', title: 'กรุณาระบุจำนวน', text: 'จำนวนที่จะสร้างต้องอย่างน้อย 1' });
            return;
        }

        if (execute) {
            const confirm = await Swal.fire({
                title: 'ยืนยันการสร้างถัง',
                html: 'จะสร้างถังขยะ <strong>' + payload.count + '</strong> รายการ<br>ตรวจสอบผล dry-run แล้วหรือยัง?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                confirmButtonText: 'ใช่, สร้างจริง',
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
            outputBadge.textContent = data.executed ? 'สร้างจริง' : 'Dry run';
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
