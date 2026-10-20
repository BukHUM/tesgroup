@php
    $cacheStats = $cacheStats ?? [];
    $cacheDriver = $cacheStats['driver'] ?? config('cache.default');
    $ac = $archiveCandidates ?? [];
    $isDbCache = $cacheDriver === 'database';
    $cacheReady = $cacheStats['tables_ready'] ?? false;
    $cacheExpired = (int) ($cacheStats['cache_expired'] ?? 0);
@endphp
<p class="mb-5 max-w-xl text-xs text-amber-900 bg-amber-50 border border-amber-100 rounded-lg px-3 py-2">
    <i class="fas fa-triangle-exclamation mr-1"></i>
    การล้างข้อมูลบางอย่างย้อนกลับไม่ได้ — ระบบจะถามยืนยันก่อนทำทุกครั้ง
</p>

<div class="space-y-5">
        {{-- แถวบน: การดำเนินการด่วน (ความสูงใกล้เคียงกัน) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <x-settings.maintenance-section
                title="Cache แอป"
                description="หลัง deploy หรือ config/route/view ค้าง"
                icon="fa-bolt"
                icon-bg="bg-gray-100"
                icon-color="text-gray-600"
                compact
            >
                <div class="flex flex-wrap gap-2">
                    <button type="button"
                            onclick="postAction('{{ route('settings.clear-cache') }}', 'ล้าง Cache', 'ล้าง cache, config, route และ view')"
                            class="btn btn-primary flex-1 min-w-[8rem]">
                        <i class="fas fa-trash-can"></i>
                        ล้าง cache
                    </button>
                    <button type="button"
                            onclick="postAction('{{ route('settings.maintenance.optimize-clear') }}', 'Optimize: Clear', 'รัน optimize:clear')"
                            class="btn btn-secondary flex-1 min-w-[8rem]">
                        <i class="fas fa-broom"></i>
                        optimize:clear
                    </button>
                </div>
            </x-settings.maintenance-section>

            <x-settings.maintenance-section
                title="Queue"
                description="ให้ worker โหลดโค้ดใหม่หลัง deploy"
                icon="fa-list-check"
                icon-bg="bg-gray-100"
                icon-color="text-gray-600"
                compact
            >
                <button type="button"
                        onclick="postAction('{{ route('settings.maintenance.queue-restart') }}', 'Restart Queue', 'สั่ง queue:restart')"
                        class="btn btn-secondary w-full">
                    <i class="fas fa-rotate"></i>
                    queue:restart
                </button>
            </x-settings.maintenance-section>
        </div>

        {{-- Cache DB (แยกเต็มความกว้าง — ไม่จับคู่กับ cache แอป) --}}
        @if($isDbCache)
            <x-settings.maintenance-section
                title="Cache ในฐานข้อมูล"
                description="แต่ละ key มี TTL ของตัวเอง — ลบเฉพาะแถวหมดอายุ (ไม่ใช่เก็บตามวันแบบ audit log)"
                icon="fa-database"
                icon-bg="bg-indigo-100"
                icon-color="text-indigo-600"
                badge="DATABASE"
            >
                @if($cacheReady)
                    <div class="flex flex-col xl:flex-row xl:items-center gap-4 xl:gap-6">
                        <div class="flex flex-wrap gap-2 shrink-0">
                            <div class="maint-stat maint-stat--inline">
                                <span class="maint-stat__label">ทั้งหมด</span>
                                <span class="maint-stat__value">{{ number_format($cacheStats['cache_total'] ?? 0) }}</span>
                            </div>
                            <div class="maint-stat maint-stat--inline {{ $cacheExpired > 0 ? 'maint-stat--warn' : 'maint-stat--ok' }}">
                                <span class="maint-stat__label">หมดอายุ</span>
                                <span class="maint-stat__value">{{ number_format($cacheExpired) }}</span>
                            </div>
                            <div class="maint-stat maint-stat--inline">
                                <span class="maint-stat__label">ใช้งาน</span>
                                <span class="maint-stat__value">{{ number_format(max(0, ($cacheStats['cache_total'] ?? 0) - $cacheExpired)) }}</span>
                            </div>
                        </div>

                        <form id="cacheDbRetentionForm"
                              class="flex flex-wrap items-end gap-3 flex-1 min-w-0 p-3 rounded-lg bg-slate-50 border border-slate-100">
                            <label class="flex items-center gap-2 text-sm text-gray-800 cursor-pointer shrink-0">
                                <input type="checkbox" name="auto_prune_enabled" value="1"
                                       class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                       @checked($cacheAutoPruneEnabled ?? true)>
                                <span class="font-medium whitespace-nowrap">ล้างอัตโนมัติ</span>
                            </label>
                            <div class="w-36">
                                <label class="block text-xs font-medium text-gray-600 mb-1">ความถี่</label>
                                <select name="auto_prune_interval_hours"
                                        class="w-full text-sm border border-gray-300 rounded-lg px-2 py-1.5 focus:ring-2 focus:ring-primary-500">
                                    @foreach($cacheAutoPruneIntervalOptions ?? [6, 12, 24] as $h)
                                        <option value="{{ $h }}" @selected((int) ($cacheAutoPruneIntervalHours ?? 6) === (int) $h)>
                                            ทุก {{ $h }} ชม.
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                บันทึก
                            </button>
                            <button type="button" onclick="pruneDatabaseCacheStale()"
                                    class="btn btn-secondary {{ $cacheExpired === 0 ? 'opacity-60' : '' }}"
                                    @if($cacheExpired === 0) title="ไม่มีแถวหมดอายุ" @endif>
                                <i class="fas fa-filter-circle-xmark"></i>
                                ล้างหมดอายุ
                                @if($cacheExpired > 0)
                                    <span class="text-xs">({{ number_format($cacheExpired) }})</span>
                                @endif
                            </button>
                        </form>
                    </div>
                    <p class="text-[11px] text-gray-500 mt-3">
                        <i class="fas fa-clock mr-1"></i>
                        Scheduler: <code class="bg-gray-100 px-1 rounded">cache:prune-database</code> ทุก 6 ชม. (ต้องเปิด cron)
                    </p>
                @else
                    <div class="p-3 rounded-lg bg-amber-50 border border-amber-100 text-sm text-amber-900">
                        <i class="fas fa-exclamation-circle mr-1"></i>
                        ยังไม่มีตาราง <code class="text-xs">cache</code> — รัน <code class="text-xs">php artisan migrate</code>
                    </div>
                @endif
            </x-settings.maintenance-section>
        @endif

        {{-- Archive --}}
        <x-settings.maintenance-section
            title="Archive ธุรกรรม"
            description="ย้ายรายการที่เสร็จสิ้นและเก่ากว่าช่วงที่เลือกไปตารางคลัง — รายงานยังรวมข้อมูลได้"
            icon="fa-box-archive"
            icon-bg="bg-gray-100"
            icon-color="text-gray-600"
        >
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach([
                    '3_months' => ['label' => '3 เดือน', 'count' => $ac['3_months'] ?? 0],
                    '6_months' => ['label' => '6 เดือน', 'count' => $ac['6_months'] ?? 0],
                    '1_year' => ['label' => '1 ปี', 'count' => $ac['1_year'] ?? 0],
                    '2_years' => ['label' => '2 ปี', 'count' => $ac['2_years'] ?? 0],
                ] as $preset => $meta)
                    <button type="button" onclick="archivePreset('{{ $preset }}')"
                            class="maint-archive-card">
                        <span class="maint-archive-card__label">เก่ากว่า {{ $meta['label'] }}</span>
                        <span class="maint-archive-card__count">{{ number_format($meta['count']) }} รายการ</span>
                        <i class="fas fa-chevron-right maint-archive-card__icon"></i>
                    </button>
                @endforeach
            </div>
        </x-settings.maintenance-section>
</div>

@push('styles')
<style>
.maint-archive-card__label {
    display: block;
    font-size: 0.8125rem;
    font-weight: 600;
    color: rgb(24 33 38);
}
.maint-archive-card__count {
    display: block;
    font-size: 0.6875rem;
    color: rgb(107 122 130);
    margin-top: 0.125rem;
    font-variant-numeric: tabular-nums;
}
.maint-archive-card__icon {
    position: absolute;
    right: 0.625rem;
    top: 50%;
    transform: translateY(-50%);
    font-size: 0.625rem;
    color: rgb(148 163 172);
}
.maint-stat--inline {
    display: inline-flex;
    align-items: baseline;
    gap: 0.5rem;
    padding: 0.375rem 0.75rem;
    border-radius: 0.5rem;
    background: #fff;
    border: 1px solid rgb(243 244 246);
}
.maint-stat--warn { border-color: rgb(253 230 138); background: rgb(255 251 235); }
.maint-stat--ok { border-color: rgb(167 243 208); background: rgb(236 253 245); }
.maint-stat__label {
    font-size: 0.6875rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: rgb(107 114 128);
}
.maint-stat__value {
    font-size: 0.9375rem;
    font-weight: 700;
    color: rgb(17 24 39);
}
.maint-archive-card {
    position: relative;
    text-align: left;
    padding: 0.75rem 2rem 0.75rem 0.875rem;
    border-radius: 0.5rem;
    border: 1px solid rgb(228 231 233);
    background: #fff;
    transition: border-color 0.15s, background-color 0.15s;
}
.maint-archive-card:hover {
    border-color: rgb(30 136 229);
    background: rgb(245 250 253);
}
</style>
@endpush

@push('scripts')
<x-csp-script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" />
<x-csp-script>
function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
}

function humanServerError(payload, resStatus) {
    if (!payload || typeof payload !== 'object') {
        return 'เซิร์ฟเวอร์ตอบกลับไม่ถูกต้อง (HTTP ' + resStatus + ')';
    }
    if (payload.errors && typeof payload.errors === 'object') {
        const first = Object.values(payload.errors).flat().find(Boolean);
        if (first) return String(first);
    }
    const m = payload.message;
    if (typeof m === 'string' && m.trim()) return m;
    return 'คำขอล้มเหลว (HTTP ' + resStatus + ') — ลองดู laravel.log';
}

function postAction(url, title, text, body) {
    Swal.fire({
        title,
        text,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'ดำเนินการ',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#1e88e5',
        showLoaderOnConfirm: true,
        allowOutsideClick: () => !Swal.isLoading(),
        preConfirm: async () => {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: body != null ? JSON.stringify(body) : '{}'
            });
            const rawText = await res.text();
            let payload = null;
            try {
                payload = rawText ? JSON.parse(rawText) : null;
            } catch (e) {
                throw new Error('เซิร์ฟเวอร์ตอบกลับไม่ใช่ JSON — ลองรีเฟรชแล้วทำใหม่');
            }
            if (!res.ok || (payload && payload.success === false)) {
                throw new Error(humanServerError(payload, res.status));
            }
            if (!payload || typeof payload !== 'object') {
                throw new Error('คำตอบจากเซิร์ฟเวอร์ไม่ถูกต้อง');
            }
            return payload;
        }
    }).then((result) => {
        if (!result.isConfirmed || result.value == null) return;
        Swal.fire({
            icon: 'success',
            title: 'สำเร็จ',
            text: result.value.message || 'ดำเนินการเรียบร้อยแล้ว',
            confirmButtonText: 'ตกลง',
            timer: 8000,
            timerProgressBar: true
        }).then(() => {
            if (title.includes('cache') || title.includes('Cache') || title.includes('บันทึก')) {
                window.location.reload();
            }
        });
    });
}

function pruneDatabaseCacheStale() {
    postAction(
        '{{ route('settings.maintenance.cache-database.prune') }}',
        'ล้าง cache หมดอายุ',
        'ลบเฉพาะแถวในตาราง cache ที่หมดอายุแล้ว'
    );
}

const cacheDbForm = document.getElementById('cacheDbRetentionForm');
if (cacheDbForm) {
    cacheDbForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const enabled = cacheDbForm.querySelector('[name="auto_prune_enabled"]').checked;
        const hours = parseInt(cacheDbForm.querySelector('[name="auto_prune_interval_hours"]').value, 10);
        postAction(
            '{{ route('settings.maintenance.cache-database.retention') }}',
            'บันทึกการตั้งค่า',
            enabled ? 'เปิดล้างอัตโนมัติทุก ' + hours + ' ชม.' : 'ปิดล้างอัตโนมัติ',
            { auto_prune_enabled: enabled, auto_prune_interval_hours: hours }
        );
    });
}

function archiveProgressHtml(processed, total, percent, etaSeconds) {
    const pct = Math.min(100, Math.max(0, Number(percent) || 0));
    const etaText = formatEtaSeconds(etaSeconds);
    return '' +
      '<p class="text-sm text-gray-600 mb-3 text-left">ย้ายรายการไปตาราง archive (ทำทีละชุด)</p>' +
      '<div class="w-full bg-gray-200 rounded-full h-4 mb-2 overflow-hidden">' +
        '<div class="bg-indigo-600 h-4 rounded-full transition-all duration-300" style="width:' + pct + '%"></div>' +
      '</div>' +
      '<div class="flex justify-between text-sm text-gray-700">' +
        '<span>' + Number(processed).toLocaleString() + ' / ' + Number(total).toLocaleString() + ' รายการ</span>' +
        '<span class="font-semibold">' + (Math.abs(pct - Math.round(pct)) < 0.05 ? Math.round(pct) : pct.toFixed(1)) + '%</span>' +
      '</div>' +
      '<p class="text-xs text-gray-500 mt-2 mb-0 text-left">เหลือโดยประมาณ: <strong>' + etaText + '</strong></p>';
}

function formatEtaSeconds(sec) {
    if (sec === null || sec === undefined || sec === '') return 'กำลังคำนวณ…';
    const s = Number(sec);
    if (!isFinite(s) || s < 0) return '—';
    if (s <= 0) return 'เกือบเสร็จ';
    if (s < 60) return 'ประมาณ ' + Math.ceil(s) + ' วินาที';
    const m = Math.floor(s / 60);
    const rs = Math.ceil(s % 60);
    return 'ประมาณ ' + m + ' นาที ' + rs + ' วินาที';
}

async function archivePreset(preset) {
    const confirm = await Swal.fire({
        title: 'Archive ธุรกรรม',
        text: 'ยืนยันการย้ายรายการที่เข้าเกณฑ์ไปตาราง archive?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'ดำเนินการ',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#4f46e5'
    });
    if (!confirm.isConfirmed) return;

    let startPayload;
    try {
        const res = await fetch('{{ route('settings.maintenance.archive-transactions-start') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ preset })
        });
        const raw = await res.text();
        try {
            startPayload = raw ? JSON.parse(raw) : null;
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: 'เซิร์ฟเวอร์ตอบกลับไม่ถูกต้อง (HTTP ' + res.status + ')' });
            return;
        }
        if (!res.ok || startPayload.success === false) {
            Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: humanServerError(startPayload, res.status) });
            return;
        }
    } catch (e) {
        Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: 'ไม่สามารถเริ่มงานได้' });
        return;
    }

    if (!startPayload) {
        Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: 'ไม่ได้รับข้อมูลจากเซิร์ฟเวอร์' });
        return;
    }

    if (!startPayload.total) {
        Swal.fire({
            icon: 'info',
            title: 'ไม่มีรายการ',
            text: startPayload.message || 'ไม่มีรายการที่เข้าเกณฑ์'
        });
        return;
    }

    Swal.fire({
        title: 'กำลัง Archive…',
        html: archiveProgressHtml(0, startPayload.total, 0, null),
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: () => {
            (async () => {
                let lastStep = null;
                try {
                    while (true) {
                        const res = await fetch('{{ route('settings.maintenance.archive-transactions-step') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken(),
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({ run_id: startPayload.run_id })
                        });
                        const raw = await res.text();
                        let step = null;
                        try {
                            step = raw ? JSON.parse(raw) : null;
                        } catch (e) {
                            throw new Error('เซิร์ฟเวอร์ตอบกลับไม่ถูกต้อง');
                        }
                        if (!res.ok || !step || step.success === false) {
                            throw new Error(humanServerError(step, res.status));
                        }
                        lastStep = step;
                        const pct = typeof step.percent === 'number'
                            ? step.percent
                            : Math.min(100, Math.round(step.processed / Math.max(1, step.total) * 1000) / 10);
                        Swal.update({
                            html: archiveProgressHtml(step.processed, step.total, pct, step.eta_seconds)
                        });
                        if (step.done) break;
                    }
                    Swal.close();
                    Swal.fire({
                        icon: 'success',
                        title: 'สำเร็จ',
                        text: (lastStep && lastStep.message) ? lastStep.message : 'Archive เสร็จสมบูรณ์',
                        confirmButtonText: 'ตกลง',
                        timer: 12000,
                        timerProgressBar: true
                    }).then(() => window.location.reload());
                } catch (err) {
                    Swal.close();
                    Swal.fire({
                        icon: 'error',
                        title: 'เกิดข้อผิดพลาด',
                        text: err && err.message ? err.message : String(err)
                    });
                }
            })();
        }
    });
}
</x-csp-script>
@endpush
