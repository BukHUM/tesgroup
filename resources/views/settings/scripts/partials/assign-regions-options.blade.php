@php
    $entity = $entity ?? ($regionAssignEntity ?? 'hospital');
    $isFactory = $entity === 'factory';

    $entityLabel = $isFactory ? 'โรงกำจัดมูลฝอย' : 'โรงพยาบาล';
    $entityLabelShort = $isFactory ? 'โรงกำจัด' : 'โรง';

    $textFields = $isFactory
        ? 'ชื่อ / ที่อยู่ / หมายเหตุ / รหัส'
        : 'ชื่อ / หมายเหตุ / zone';

    $confirmTitle = $isFactory ? 'ยืนยันบันทึกภูมิภาคโรงกำจัด' : 'ยืนยันบันทึกภูมิภาคโรงพยาบาล';
@endphp

<form id="scriptForm" class="space-y-8">
    @csrf

    @if(!empty($regionAssignStats))
        @php
            $missingActive = (int) ($regionAssignStats['missing_region_active'] ?? 0);
            $hasRegion = (int) ($regionAssignStats['has_region_active'] ?? 0);
            $catalogCount = (int) ($regionAssignStats['provinces_in_catalog'] ?? 0);
            $totalActive = max(1, (int) ($regionAssignStats['total_active'] ?? ($missingActive + $hasRegion)));
            $assignedPct = (int) ($regionAssignStats['assigned_pct'] ?? 0);
            $listIndexRoute = $isFactory ? 'factories.index' : 'hospitals.index';
            $missingListUrl = route($listIndexRoute, ['status' => 'active', 'region_status' => 'missing']);
            $assignedListUrl = route($listIndexRoute, ['status' => 'active', 'region_status' => 'assigned']);
        @endphp

        <section id="regionStatsSection">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between mb-4">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">สถานะภูมิภาค{{ $entityLabel }}</h3>
                    <p id="regionStatsSubtitle" class="text-xs text-gray-500 mt-0.5">นับเฉพาะ{{ $entityLabelShort }}ที่สถานะใช้งาน — อัปเดตเมื่อเปิดหน้าหรือหลังบันทึก</p>
                </div>
                <div class="text-xs text-gray-500 tabular-nums">
                    ระบุแล้ว <span id="regionStatAssignedPctHeader" class="font-semibold text-gray-800">{{ $assignedPct }}%</span> ของ{{ $entityLabelShort }}ที่ใช้งาน
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <a href="{{ $missingListUrl }}"
                   class="hospital-stat-card hospital-stat-card--amber block no-underline text-inherit transition-shadow focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 hover:shadow-md"
                   title="เปิดรายการ{{ $entityLabelShort }}ที่ยังไม่ระบุภูมิภาค">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-600">ยังไม่ระบุภูมิภาค</p>
                            <p id="regionStatMissingActive" class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ number_format($missingActive) }}</p>
                            <p class="text-xs text-gray-500">แห่ง · ใช้งาน</p>
                        </div>
                        <span class="hospital-stat-card__icon"><i class="fas fa-map-marked-alt"></i></span>
                    </div>
                    <p class="hospital-stat-card__hint mt-3 text-xs font-medium flex items-center justify-between gap-2">
                        <span id="regionStatMissingHint">ระบบจะประมวลผลเฉพาะกลุ่มนี้</span>
                        <i class="fas fa-chevron-right shrink-0 text-xs opacity-70" aria-hidden="true"></i>
                    </p>
                </a>

                <a href="{{ $assignedListUrl }}"
                   class="hospital-stat-card hospital-stat-card--green block no-underline text-inherit transition-shadow focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 hover:shadow-md"
                   title="เปิดรายการ{{ $entityLabelShort }}ที่ระบุภูมิภาคแล้ว">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-600">ระบุภูมิภาคแล้ว</p>
                            <p id="regionStatHasRegion" class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ number_format($hasRegion) }}</p>
                            <p class="text-xs text-gray-500">แห่ง · ใช้งาน</p>
                        </div>
                        <span class="hospital-stat-card__icon"><i class="fas fa-check-circle"></i></span>
                    </div>
                    <p class="hospital-stat-card__hint mt-3 text-xs font-medium flex items-center justify-between gap-2">
                        <span>คลิกดูรายการ · มี parent_zone_id</span>
                        <i class="fas fa-chevron-right shrink-0 text-xs opacity-70" aria-hidden="true"></i>
                    </p>
                </a>

                <div class="hospital-stat-card hospital-stat-card--blue">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-600">จังหวัดในระบบ</p>
                            <p id="regionStatCatalog" class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ number_format($catalogCount) }}</p>
                            <p class="text-xs text-gray-500">จังหวัด · แมปภูมิภาค</p>
                        </div>
                        <span class="hospital-stat-card__icon"><i class="fas fa-list-alt"></i></span>
                    </div>
                    <p class="hospital-stat-card__hint mt-3 text-xs font-medium">
                        <a href="{{ route('parent-zones.provinces.index') }}" class="text-primary-600 hover:underline">จัดการรายการ</a>
                    </p>
                </div>
            </div>

            <div class="mt-4">
                <div class="flex justify-between text-xs text-gray-500 mb-1.5">
                    <span>ความครบของภูมิภาค (ใช้งาน)</span>
                    <span class="tabular-nums font-medium text-gray-700">
                        <span id="regionStatProgressFraction">{{ number_format($hasRegion) }} / {{ number_format($totalActive) }}</span>
                    </span>
                </div>
                <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                    <div id="regionStatProgressBar" class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $assignedPct }}%"></div>
                </div>
            </div>
        </section>
    @endif

    <section class="rounded-xl border border-gray-200 bg-gray-50/80 p-5">
        <h3 class="text-sm font-semibold text-gray-900 mb-2">ระบบทำอะไรให้อัตโนมัติ</h3>
        <ul class="text-sm text-gray-600 space-y-2 list-disc list-inside leading-relaxed">
            <li id="regionRuleScope">เลือกเฉพาะ{{ $entityLabelShort }}ที่<strong>ยังไม่มีภูมิภาค</strong> และสถานะ<strong>ใช้งาน</strong></li>
            <li>เทียบ <strong>{{ $textFields }}</strong> กับ<a href="{{ route('parent-zones.provinces.index') }}" class="text-primary-600 hover:underline">รายการจังหวัดในระบบ</a> แล้วตั้งภูมิภาค 7 ภาค</li>
            <li>ถ้าชื่อไม่มีจังหวัด แต่มี <strong>latitude / longitude</strong> → แมปจากพิกัด (เขตจังหวัด offline ไม่เรียก API)@if(!$isFactory) — <a href="{{ route('settings.scripts.show', ['slug' => 'fill-hospital-coordinates']) }}" class="text-primary-600 hover:underline">เติมพิกัด</a>@endif</li>
            <li id="regionRuleSkip">ไม่ทับรายการที่ระบุแล้ว หรือผูก<strong>สายงาน</strong>แล้ว</li>
            <li>ไม่มีทั้งชื่อจังหวัดและพิกัดใช้ไม่ได้ → ข้าม (เติมพิกัดหรือตั้งมือ)</li>
        </ul>

        <div class="mt-4 rounded-lg border border-amber-200/80 bg-amber-50/60 px-4 py-3">
            <label class="inline-flex items-start gap-2.5 cursor-pointer">
                <input type="checkbox" id="update_changed_regions" name="update_changed_regions" value="1"
                       class="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                <span class="text-sm text-gray-800 leading-relaxed">
                    <strong>อัปเดตภูมิภาคที่มีอยู่แล้ว</strong> เมื่อแมปจังหวัดเปลี่ยน
                    <span class="block text-xs text-gray-600 mt-0.5">เช่น โรงที่เคยอยู่ «กรุงเทพและปริมณฑล» แต่พิกัด/จังหวัดชี้ไป «ภาคกลาง» — อัปเดตเฉพาะรายการที่ภูมิภาคใหม่ต่างจากเดิม (ไม่ทับรายการที่ผูกสายงานแล้ว)</span>
                </span>
            </label>
        </div>
    </section>

    <div id="regionDryRunCacheBanner" class="@if(empty($regionDryRunPreview['available'])) hidden @endif rounded-lg border border-emerald-200/80 bg-emerald-50/80 px-4 py-3 text-sm text-emerald-900">
        <div class="flex gap-3">
            <i class="fas fa-check-double mt-0.5 shrink-0 text-emerald-600"></i>
            <div>
                <p class="font-medium">มีผล Dry run พร้อมบันทึก</p>
                <p id="regionDryRunCacheBannerText" class="text-xs mt-0.5 text-emerald-800/90">
                    @if(!empty($regionDryRunPreview['available']))
                        ระบุภูมิภาคได้ {{ number_format($regionDryRunPreview['resolved_count'] ?? 0) }} รายการ — กด «บันทึกภูมิภาค» จะเขียนลงฐานข้อมูลทันที
                    @endif
                </p>
            </div>
        </div>
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-gray-200">
        <p class="text-xs text-gray-500">
            <i class="fas fa-info-circle mr-1"></i>
            แนะนำกด <strong>Dry run</strong> ดูตัวอย่างก่อน แล้วกด <strong>บันทึกภูมิภาค</strong>
        </p>
        <div class="flex flex-wrap gap-3">
            <button type="button" id="btnDryRun"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 shadow-sm">
                <i class="fas fa-search mr-2 text-primary-600"></i>Dry run
            </button>
            <button type="button" id="btnExecute"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-primary-600 text-white text-sm font-medium hover:bg-primary-700 disabled:opacity-50 shadow-sm">
                <i class="fas fa-save mr-2"></i>บันทึกภูมิภาค
            </button>
        </div>
    </div>
</form>

<div id="outputPanel" class="mt-6 hidden">
    <div class="rounded-xl border border-gray-200 overflow-hidden">
        <div class="flex items-center justify-between px-4 py-3 bg-gray-50 border-b border-gray-200">
            <h4 class="text-sm font-semibold text-gray-900">ผลลัพธ์</h4>
            <span id="outputBadge" class="text-xs font-medium px-2.5 py-0.5 rounded-full"></span>
        </div>
        <pre id="outputText" class="text-xs font-mono bg-gray-900 text-green-400 p-4 overflow-x-auto max-h-96 whitespace-pre-wrap m-0"></pre>
    </div>
</div>

@push('scripts')
<x-csp-script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" />
<x-csp-script>
(function () {
    const entity = @json($entity);
    const outputPanel = document.getElementById('outputPanel');
    const outputText = document.getElementById('outputText');
    const outputBadge = document.getElementById('outputBadge');
    const initUrl = @json(route('settings.scripts.assign-regions.init', ['entity' => $entity]));
    const stepUrl = @json(route('settings.scripts.assign-regions.step', ['entity' => $entity]));
    const statsUrl = @json(route('settings.scripts.assign-regions.stats', ['entity' => $entity]));
    const confirmTitle = @json($confirmTitle);
    const regionDryRunCacheBanner = document.getElementById('regionDryRunCacheBanner');
    const regionDryRunCacheBannerText = document.getElementById('regionDryRunCacheBannerText');
    const regionDryRunSessionKey = 'region_assign_dry_run_ready:' + entity;
    const serverDryRunAvailable = @json(!empty($regionDryRunPreview['available']));
    let regionDryRunReadyForSave = sessionStorage.getItem(regionDryRunSessionKey) === '1' || serverDryRunAvailable;
    let regionDryRunPreviewResolved = @json((int) ($regionDryRunPreview['resolved_count'] ?? 0));
    if (serverDryRunAvailable) {
        sessionStorage.setItem(regionDryRunSessionKey, '1');
    }

    function updateRegionDryRunBanner(available, resolvedCount) {
        if (!regionDryRunCacheBanner) return;
        if (!available || resolvedCount <= 0) {
            regionDryRunCacheBanner.classList.add('hidden');
            return;
        }
        regionDryRunCacheBanner.classList.remove('hidden');
        if (regionDryRunCacheBannerText) {
            regionDryRunCacheBannerText.textContent =
                `ระบุภูมิภาคได้ ${resolvedCount.toLocaleString('th-TH')} รายการ — กด «บันทึกภูมิภาค» จะเขียนลงฐานข้อมูลทันที`;
        }
    }

    function formatThNumber(n) {
        return Number(n || 0).toLocaleString('th-TH');
    }

    async function refreshRegionStats() {
        const res = await fetch(statsUrl, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.stats) return false;

        const s = data.stats;
        const el = (id) => document.getElementById(id);
        if (el('regionStatMissingActive')) el('regionStatMissingActive').textContent = formatThNumber(s.missing_region_active);
        if (el('regionStatHasRegion')) el('regionStatHasRegion').textContent = formatThNumber(s.has_region_active);
        if (el('regionStatCatalog')) el('regionStatCatalog').textContent = formatThNumber(s.provinces_in_catalog);
        if (el('regionStatAssignedPctHeader')) el('regionStatAssignedPctHeader').textContent = (s.assigned_pct ?? 0) + '%';
        if (el('regionStatProgressFraction')) {
            el('regionStatProgressFraction').textContent =
                formatThNumber(s.has_region_active) + ' / ' + formatThNumber(s.total_active);
        }
        if (el('regionStatProgressBar')) el('regionStatProgressBar').style.width = (s.assigned_pct ?? 0) + '%';
        if (el('regionStatsSubtitle')) {
            const now = new Date().toLocaleString('th-TH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            el('regionStatsSubtitle').textContent = 'นับเฉพาะที่สถานะใช้งาน — อัปเดตล่าสุด ' + now;
        }
        return true;
    }

    function collectPayload(execute) {
        const updateChanged = document.getElementById('update_changed_regions')?.checked ?? false;
        return {
            execute: execute ? 1 : 0,
            use_dry_run_cache: execute && regionDryRunReadyForSave ? 1 : 0,
            update_changed_regions: updateChanged ? 1 : 0,
        };
    }

    function syncRegionModeCopy() {
        const updateChanged = document.getElementById('update_changed_regions')?.checked ?? false;
        const entityShort = entity === 'factory' ? 'โรงกำจัด' : 'โรง';
        const scopeEl = document.getElementById('regionRuleScope');
        const skipEl = document.getElementById('regionRuleSkip');
        const missingHint = document.getElementById('regionStatMissingHint');
        if (scopeEl) {
            scopeEl.innerHTML = updateChanged
                ? `ตรวจ<strong>ทุก${entityShort}ที่ใช้งาน</strong> — ตั้งภูมิภาคใหม่ให้รายการที่<strong>ยังไม่มีภูมิภาค</strong> หรือ<strong>ภูมิภาคเปลี่ยนตามแมปจังหวัด</strong>`
                : `เลือกเฉพาะ${entityShort}ที่<strong>ยังไม่มีภูมิภาค</strong> และสถานะ<strong>ใช้งาน</strong>`;
        }
        if (skipEl) {
            skipEl.innerHTML = updateChanged
                ? 'ข้ามรายการที่ภูมิภาคเดิมตรงกับแมปใหม่แล้ว หรือผูก<strong>สายงาน</strong>แล้ว'
                : 'ไม่ทับรายการที่ระบุแล้ว หรือผูก<strong>สายงาน</strong>แล้ว';
        }
        if (missingHint) {
            missingHint.textContent = updateChanged
                ? 'โหมดอัปเดตครอบคลุมทุกรายการที่ใช้งาน'
                : 'ระบบจะประมวลผลเฉพาะกลุ่มนี้';
        }
    }

    function regionProgressHtml(modeLabel) {
        return `
            <div class="text-left w-full max-w-md mx-auto">
                <p class="text-xs font-medium text-primary-600 mb-3">${modeLabel}</p>
                <div class="flex justify-between text-xs text-gray-500 mb-1">
                    <span id="regionProgressLabel">กำลังเริ่มต้น...</span>
                    <span id="regionProgressPercent">0%</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">
                    <div id="regionProgressBar" class="bg-primary-600 h-2.5 rounded-full transition-all duration-300" style="width:0%"></div>
                </div>
                <p id="regionProgressStatus" class="text-sm text-gray-600 mt-3 min-h-[2.5rem]">เตรียมรายการ</p>
                <p id="regionProgressStep" class="text-xs text-gray-400 mt-1"></p>
            </div>
        `;
    }

    function setRegionProgress(percent, status, stepLabel) {
        const bar = document.getElementById('regionProgressBar');
        const pct = document.getElementById('regionProgressPercent');
        const statusEl = document.getElementById('regionProgressStatus');
        const stepEl = document.getElementById('regionProgressStep');
        const labelEl = document.getElementById('regionProgressLabel');
        const p = Math.max(0, Math.min(100, percent || 0));
        if (bar) bar.style.width = p + '%';
        if (pct) pct.textContent = p + '%';
        if (statusEl && status) statusEl.textContent = status;
        if (stepEl) stepEl.textContent = stepLabel || '';
        if (labelEl) labelEl.textContent = p >= 100 ? 'เสร็จสิ้น' : 'กำลังดำเนินการ';
    }

    async function postJson(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.success === false) {
            throw new Error(data.message || 'เกิดข้อผิดพลาด');
        }
        return data;
    }

    async function runRegionJob(execute) {
        const init = await postJson(initUrl, collectPayload(execute));
        const cacheHint = init.using_dry_run_cache ? ' · บันทึกจาก Dry run' : '';
        setRegionProgress(0, (init.message || 'เริ่มงาน') + cacheHint, `ทั้งหมด ${init.total ?? 0} รายการ`);

        const jobId = init.job_id;
        while (true) {
            const step = await postJson(stepUrl, { job_id: jobId });
            setRegionProgress(
                step.progress ?? 0,
                step.message || 'กำลังดำเนินการ...',
                step.current_label || ''
            );
            if (step.done) {
                if (!step.success) throw new Error(step.message || 'ดำเนินการไม่สำเร็จ');
                return step;
            }
        }
    }

    function showOutput(step, execute) {
        outputPanel.classList.remove('hidden');
        outputText.textContent = step.output || step.message || '';
        outputBadge.textContent = execute ? 'บันทึกจริง' : 'Dry run';
        outputBadge.className = 'text-xs font-medium px-2.5 py-0.5 rounded-full bg-green-100 text-green-800';
    }

    async function runScript(execute) {
        if (execute) {
            const hint = regionDryRunReadyForSave && regionDryRunPreviewResolved > 0
                ? `บันทึก ${regionDryRunPreviewResolved.toLocaleString('th-TH')} รายการที่ระบุภูมิภาคได้จาก Dry run`
                : (document.getElementById('update_changed_regions')?.checked
                    ? 'ตรวจทุกรายการที่ใช้งาน — อัปเดตเฉพาะที่ภูมิภาคเปลี่ยนหรือยังไม่มีภูมิภาค'
                    : 'บันทึกเฉพาะรายการที่ยังไม่มีภูมิภาคและจับจังหวัดจากชื่อได้');

            const ok = await Swal.fire({
                title: confirmTitle,
                text: hint,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#2563eb',
                confirmButtonText: 'บันทึก',
                cancelButtonText: 'ยกเลิก',
            });
            if (!ok.isConfirmed) return;
        }

        const btnDry = document.getElementById('btnDryRun');
        const btnExec = document.getElementById('btnExecute');
        btnDry.disabled = true;
        btnExec.disabled = true;

        const modeLabel = execute ? 'กำลังบันทึกภูมิภาค' : 'กำลัง Dry run';

        Swal.fire({
            title: modeLabel,
            html: regionProgressHtml(modeLabel),
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: async () => {
                try {
                    const step = await runRegionJob(execute);
                    Swal.close();
                    showOutput(step, execute);
                    if (!execute && step.preview_available) {
                        regionDryRunReadyForSave = true;
                        regionDryRunPreviewResolved = step.preview_resolved || 0;
                        sessionStorage.setItem(regionDryRunSessionKey, '1');
                        updateRegionDryRunBanner(true, regionDryRunPreviewResolved);
                    }
                    if (execute) {
                        regionDryRunReadyForSave = false;
                        sessionStorage.removeItem(regionDryRunSessionKey);
                        updateRegionDryRunBanner(false, 0);
                        await refreshRegionStats();
                    }
                    const updated = step.stats?.updated ?? 0;
                    const resolved = step.stats?.resolved ?? 0;
                    let resultText = execute
                        ? (updated > 0
                            ? `บันทึกภูมิภาค ${formatThNumber(updated)} รายการ`
                            : (resolved > 0 ? 'พบภูมิภาคได้แต่ไม่มีการบันทึก' : 'ไม่พบรายการที่จับจังหวัดจากชื่อได้ — ตรวจชื่อ/หมายเหตุ'))
                        : 'ยังไม่บันทึก — กด «บันทึกภูมิภาค» เมื่อตรวจสอบแล้ว';
                    await Swal.fire({
                        icon: (execute && updated === 0 && resolved === 0) ? 'warning' : 'success',
                        title: step.message || 'เสร็จสิ้น',
                        text: resultText,
                        timer: execute && updated > 0 ? 3500 : undefined,
                        showConfirmButton: !execute || updated === 0,
                    });
                } catch (e) {
                    Swal.close();
                    outputPanel.classList.remove('hidden');
                    outputText.textContent = e.message || 'เกิดข้อผิดพลาด';
                    outputBadge.textContent = 'ผิดพลาด';
                    outputBadge.className = 'text-xs font-medium px-2.5 py-0.5 rounded-full bg-red-100 text-red-800';
                    await Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: e.message || 'เกิดข้อผิดพลาด' });
                } finally {
                    btnDry.disabled = false;
                    btnExec.disabled = false;
                }
            },
        });
    }

    document.getElementById('btnDryRun')?.addEventListener('click', () => runScript(false));
    document.getElementById('btnExecute')?.addEventListener('click', () => runScript(true));
    document.getElementById('update_changed_regions')?.addEventListener('change', () => {
        regionDryRunReadyForSave = false;
        sessionStorage.removeItem(regionDryRunSessionKey);
        updateRegionDryRunBanner(false, 0);
        syncRegionModeCopy();
    });
    syncRegionModeCopy();

    if (regionDryRunReadyForSave && serverDryRunAvailable) {
        updateRegionDryRunBanner(true, regionDryRunPreviewResolved);
    }
})();
</x-csp-script>
@endpush
