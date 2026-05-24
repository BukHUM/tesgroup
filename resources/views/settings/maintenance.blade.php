@extends('layouts.app')

@section('title', 'บำรุงรักษาระบบ - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">ตั้งค่าระบบ</h2>
        <p class="text-gray-600">บำรุงรักษาระบบ — ล้าง cache/log, queue, Telescope และ archive รายการ</p>
    </div>

    @include('settings.partials.subnav')

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Cache / Optimize -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Cache & Optimize</h3>
            <p class="text-gray-600 text-sm mb-4">ล้าง cache/compiled files เพื่อลดปัญหาค้างจาก config/route/view</p>

            <div class="flex flex-wrap gap-3">
                <button onclick="postAction('{{ route('settings.clear-cache') }}', 'ล้าง Cache', 'ล้าง cache ระบบทั้งหมด')"
                        class="px-4 py-2 rounded-lg bg-purple-600 text-white hover:bg-purple-700">
                    ล้าง Cache (เดิม)
                </button>

                <button onclick="postAction('{{ route('settings.maintenance.optimize-clear') }}', 'Optimize: Clear', 'ล้าง cache + compiled files (optimize:clear)')"
                        class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">
                    optimize:clear
                </button>
            </div>
        </div>

        <!-- Queue -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Queue</h3>
            <p class="text-gray-600 text-sm mb-4">ใช้เมื่อ deploy/เปลี่ยน config แล้วต้องให้ worker โหลดใหม่</p>

            <button onclick="postAction('{{ route('settings.maintenance.queue-restart') }}', 'Restart Queue', 'สั่ง queue:restart')"
                    class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700">
                queue:restart
            </button>
        </div>

        <!-- Logs -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Logs</h3>
            <p class="text-gray-600 text-sm mb-4">ล้าง `storage/logs/laravel.log` และไฟล์ performance log ของวันปัจจุบัน</p>

            <button onclick="postAction('{{ route('settings.maintenance.clear-logs') }}', 'ล้าง Logs', 'ล้างไฟล์ log เพื่อให้ดู error ใหม่ได้ง่ายขึ้น')"
                    class="px-4 py-2 rounded-lg bg-gray-800 text-white hover:bg-gray-900">
                ล้าง Logs
            </button>
        </div>

        <!-- Telescope -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Telescope</h3>
            <p class="text-gray-600 text-sm mb-4">
                ตาราง `telescope_entries*` โตเร็วมาก แนะนำให้ใช้ <span class="font-medium">Prune</span> เป็นหลัก และใช้ <span class="font-medium">Clear</span> เมื่อจำเป็น
            </p>

            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-sm text-gray-700 mb-1">Prune (ชั่วโมงย้อนหลังที่ต้องการเก็บ)</label>
                    <input id="telescopeHours" type="number" min="1" value="{{ $telescopePruneHours }}"
                           class="w-40 border border-gray-300 rounded-lg px-3 py-2" />
                </div>

                <button onclick="pruneTelescope()"
                        class="px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700">
                    telescope:prune
                </button>

                <button onclick="postAction('{{ route('settings.maintenance.telescope.clear') }}', 'เคลียร์ Telescope', 'ลบข้อมูล Telescope ทั้งหมด (ย้อนกลับไม่ได้)')"
                        class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700">
                    telescope:clear
                </button>
            </div>
        </div>

        @php
            $ac = $archiveCandidates ?? [];
        @endphp
        <!-- Archive old transactions -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 lg:col-span-2">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Archive ธุรกรรม</h3>
            <p class="text-gray-600 text-sm mb-4">
                ย้ายเฉพาะรายการที่<strong>เสร็จสิ้นแล้ว</strong> (มีเวลาออก) และ<strong>วันที่เอกสารย้อนหลังเกิน</strong>ช่วงที่เลือก จากตารางหลักไปตารางคลังเพื่อลดขนาด DB
                — รายงานและการค้นหายังรวมข้อมูลจากคลังได้ตามปกติ
            </p>
            <p class="text-sm font-medium text-gray-800 mb-2">
                <i class="fas fa-hand-pointer text-gray-500 mr-1"></i>
                คลิกปุ่มด้านล่างเพื่อเริ่ม Archive (มีการยืนยันก่อนทำจริง)
            </p>
            <div class="flex flex-wrap gap-3 items-stretch">
                <button type="button" onclick="archivePreset('3_months')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 text-sm font-medium shadow-sm border border-indigo-700 min-h-[44px]">
                    <i class="fas fa-archive"></i>
                    เก่ากว่า 3 เดือน
                    <span class="ml-1 rounded border border-white/40 px-2 py-0.5 text-xs">{{ ($ac['3_months'] ?? 0) }} รายการ</span>
                </button>
                <button type="button" onclick="archivePreset('6_months')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-purple-600 text-white hover:bg-purple-700 text-sm font-medium shadow-sm border border-purple-700 min-h-[44px]">
                    <i class="fas fa-archive"></i>
                    เก่ากว่า 6 เดือน
                    <span class="ml-1 rounded border border-white/40 px-2 py-0.5 text-xs">{{ ($ac['6_months'] ?? 0) }} รายการ</span>
                </button>
                <button type="button" onclick="archivePreset('1_year')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-600 text-white hover:bg-blue-700 text-sm font-medium shadow-sm border border-blue-700 min-h-[44px]">
                    <i class="fas fa-archive"></i>
                    เก่ากว่า 1 ปี
                    <span class="ml-1 rounded border border-white/40 px-2 py-0.5 text-xs">{{ ($ac['1_year'] ?? 0) }} รายการ</span>
                </button>
                <button type="button" onclick="archivePreset('2_years')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-sm font-medium shadow-sm border border-emerald-700 min-h-[44px]">
                    <i class="fas fa-archive"></i>
                    เก่ากว่า 2 ปี
                    <span class="ml-1 rounded border border-white/40 px-2 py-0.5 text-xs">{{ ($ac['2_years'] ?? 0) }} รายการ</span>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
}

/** Laravel JSON errors / ข้อความที่ไม่ใช่ string — อย่าโยนเข้า Error() ตรงๆ (array จะกลายเป็น "1,2,3…") */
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
                throw new Error('เซิร์ฟเวอร์ตอบกลับไม่ใช่ JSON — อาจหมดเวลา (timeout) หรือ session หลุด ลองรีเฟรชแล้วทำใหม่');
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
        if (!result.isConfirmed || result.value == null) {
            return;
        }
        Swal.fire({
            icon: 'success',
            title: 'สำเร็จ',
            text: result.value.message || 'ดำเนินการเรียบร้อยแล้ว',
            confirmButtonText: 'ตกลง',
            timer: 8000,
            timerProgressBar: true
        });
    });
}

function pruneTelescope() {
    const hours = parseInt(document.getElementById('telescopeHours').value || '48', 10);
    postAction(
        '{{ route('settings.maintenance.telescope.prune') }}',
        'Prune Telescope',
        `ลบข้อมูลที่เก่ากว่า ${hours} ชั่วโมง`,
        { hours }
    );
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
    if (sec === null || sec === undefined || sec === '') {
        return 'กำลังคำนวณ…';
    }
    const s = Number(sec);
    if (!isFinite(s) || s < 0) {
        return '—';
    }
    if (s <= 0) {
        return 'เกือบเสร็จ';
    }
    if (s < 60) {
        return 'ประมาณ ' + Math.ceil(s) + ' วินาที';
    }
    const m = Math.floor(s / 60);
    const rs = Math.ceil(s % 60);
    return 'ประมาณ ' + m + ' นาที ' + rs + ' วินาที';
}

async function archivePreset(preset) {
    const confirm = await Swal.fire({
        title: 'Archive ธุรกรรม',
        text: 'ยืนยันการย้ายรายการที่เข้าเกณฑ์ไปตาราง archive? (ใช้เวลาสักครู่ถ้ามีจำนวนมาก)',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'ดำเนินการ',
        cancelButtonText: 'ยกเลิก'
    });
    if (!confirm.isConfirmed) {
        return;
    }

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
        Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: 'ไม่สามารถเริ่มงานได้ — ลองรีเฟรชหน้าแล้วใหม่' });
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
            text: startPayload.message || 'ไม่มีรายการที่เข้าเกณฑ์ในช่วงที่เลือก'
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
                        if (step.done) {
                            break;
                        }
                    }
                    Swal.close();
                    Swal.fire({
                        icon: 'success',
                        title: 'สำเร็จ',
                        text: (lastStep && lastStep.message) ? lastStep.message : 'Archive เสร็จสมบูรณ์',
                        confirmButtonText: 'ตกลง',
                        timer: 12000,
                        timerProgressBar: true
                    });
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
</script>
@endpush
@endsection

