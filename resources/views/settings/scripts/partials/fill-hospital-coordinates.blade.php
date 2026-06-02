<form id="scriptForm" class="space-y-8">
    @csrf

    @if(!empty($hospitalCoordinateStats))
        @php
            $missingActive = (int) ($hospitalCoordinateStats['missing_active'] ?? 0);
            $withActive = (int) ($hospitalCoordinateStats['with_coordinates_active'] ?? 0);
            $missingAll = (int) ($hospitalCoordinateStats['missing_all'] ?? 0);
            $totalActive = max(1, $missingActive + $withActive);
            $filledPct = (int) round(($withActive / $totalActive) * 100);
        @endphp

        <section id="coordStatsSection">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between mb-4">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">สถานะพิกัดโรงพยาบาล</h3>
                    <p id="coordStatsSubtitle" class="text-xs text-gray-500 mt-0.5">นับเฉพาะโรงที่สถานะใช้งาน — อัปเดตเมื่อเปิดหน้าหรือหลังบันทึกพิกัด</p>
                </div>
                <div class="text-xs text-gray-500 tabular-nums">
                    ครบแล้ว <span id="coordStatFilledPctHeader" class="font-semibold text-gray-800">{{ $filledPct }}%</span> ของโรงที่ใช้งาน
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="hospital-stat-card hospital-stat-card--amber">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-600">ยังไม่มีพิกัด</p>
                            <p id="coordStatMissingActive" class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ number_format($missingActive) }}</p>
                            <p class="text-xs text-gray-500">แห่ง · ใช้งาน</p>
                        </div>
                        <span class="hospital-stat-card__icon"><i class="fas fa-map-marker-alt"></i></span>
                    </div>
                    <p class="hospital-stat-card__hint mt-3 text-xs font-medium">เป้าหมายของสคริปต์ (ค่าเริ่มต้น)</p>
                </div>

                <div class="hospital-stat-card hospital-stat-card--green">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-600">มีพิกัดแล้ว</p>
                            <p id="coordStatWithActive" class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ number_format($withActive) }}</p>
                            <p class="text-xs text-gray-500">แห่ง · ใช้งาน</p>
                        </div>
                        <span class="hospital-stat-card__icon"><i class="fas fa-check-circle"></i></span>
                    </div>
                    <p class="hospital-stat-card__hint mt-3 text-xs font-medium">latitude / longitude ครบ</p>
                </div>

                @if($missingAll !== $missingActive)
                <div class="hospital-stat-card hospital-stat-card--gray">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-600">ยังไม่มีพิกัด</p>
                            <p id="coordStatMissingAll" class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ number_format($missingAll) }}</p>
                            <p class="text-xs text-gray-500">แห่ง · รวมระงับ</p>
                        </div>
                        <span class="hospital-stat-card__icon"><i class="fas fa-pause-circle"></i></span>
                    </div>
                    <p class="hospital-stat-card__hint mt-3 text-xs font-medium">รวม inactive=1</p>
                </div>
                @else
                <div class="hospital-stat-card hospital-stat-card--blue">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-600">รวมที่ใช้งาน</p>
                            <p id="coordStatTotalActive" class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ number_format($totalActive) }}</p>
                            <p class="text-xs text-gray-500">แห่ง</p>
                        </div>
                        <span class="hospital-stat-card__icon"><i class="fas fa-hospital"></i></span>
                    </div>
                    <p class="hospital-stat-card__hint mt-3 text-xs font-medium">มีพิกัด + ยังไม่มี</p>
                </div>
                @endif
            </div>

            <div class="mt-4">
                <div class="flex justify-between text-xs text-gray-500 mb-1.5">
                    <span>ความครบของพิกัด (ใช้งาน)</span>
                    <span class="tabular-nums font-medium text-gray-700">
                        <span id="coordStatProgressFraction">{{ number_format($withActive) }} / {{ number_format($totalActive) }}</span>
                    </span>
                </div>
                <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                    <div id="coordStatProgressBar" class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $filledPct }}%"></div>
                </div>
            </div>
        </section>
    @endif

    <section class="rounded-xl border border-gray-200 bg-gray-50/80 p-5 space-y-5">
        <div>
            <h3 class="text-sm font-semibold text-gray-900 mb-1">ตั้งค่าการค้นหา</h3>
            <p class="text-xs text-gray-500 leading-relaxed">
                ค้นจากชื่อโรงพยาบาลและหมายเหตุ ผ่าน Google Places หรือ OpenStreetMap แล้วบันทึกพิกัด
            </p>
        </div>

        @if(empty(config('google_maps.places_api_key')))
        <div class="flex gap-3 rounded-lg border border-amber-200/80 bg-amber-50 px-3.5 py-3 text-sm text-amber-900">
            <i class="fas fa-key mt-0.5 shrink-0 text-amber-600"></i>
            <p class="leading-relaxed">
                ยังไม่ได้ตั้ง <code class="rounded bg-amber-100/80 px-1 text-xs">GOOGLE_MAPS_API_KEY</code>
                — โหมด auto จะใช้ OSM แทน (ดู <code class="text-xs">docs/GOOGLE_MAPS.md</code>)
            </p>
        </div>
        @else
        <div class="flex gap-3 rounded-lg border border-emerald-200/80 bg-emerald-50/60 px-3.5 py-2.5 text-sm text-emerald-900">
            <i class="fab fa-google mt-0.5 shrink-0 text-emerald-600"></i>
            <span>Google Places API พร้อมใช้งาน — โหมด auto จะค้นจาก Google ก่อน</span>
        </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label for="provider" class="block text-sm font-medium text-gray-700 mb-1.5">ผู้ให้บริการค้นหา</label>
                <select id="provider" name="provider"
                        class="w-full max-w-md px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-primary-500 focus:border-primary-500">
                    <option value="auto" selected>Auto — Google ก่อน แล้ว fallback OSM</option>
                    <option value="google">Google เท่านั้น</option>
                    <option value="osm">OpenStreetMap เท่านั้น</option>
                </select>
            </div>
            <div>
                <label for="limit" class="block text-sm font-medium text-gray-700 mb-1.5">จำกัดจำนวนที่ประมวลผล</label>
                <input type="number" id="limit" name="limit" min="1" max="50000" placeholder="ว่าง = ทั้งหมด"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-primary-500 focus:border-primary-500">
            </div>
            <div>
                <label for="max_calls" class="block text-sm font-medium text-gray-700 mb-1.5">จำกัดเรียก API / รอบ</label>
                <input type="number" id="max_calls" name="max_calls" min="1" max="5000" value="200"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-primary-500 focus:border-primary-500">
            </div>
            <div>
                <label for="preview" class="block text-sm font-medium text-gray-700 mb-1.5">ตัวอย่างในผลลัพธ์</label>
                <input type="number" id="preview" name="preview" min="1" max="200" value="30"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-primary-500 focus:border-primary-500">
            </div>
            <div>
                <label for="sleep" class="block text-sm font-medium text-gray-700 mb-1.5">หน่วงระหว่างเรียก API (ms)</label>
                <input type="number" id="sleep" name="sleep" min="0" max="10000" value="250"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-primary-500 focus:border-primary-500">
            </div>
        </div>
    </section>

    <section>
        <h3 class="text-sm font-semibold text-gray-900 mb-3">ตัวเลือกเพิ่มเติม</h3>
        <div class="rounded-lg border border-gray-200 divide-y divide-gray-100 bg-white">
            <label class="flex items-start gap-3 px-4 py-3 cursor-pointer hover:bg-gray-50/80 transition-colors">
                <input type="checkbox" id="overwrite" name="overwrite" value="1"
                       class="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                <span>
                    <span class="block text-sm font-medium text-gray-800">ทับพิกัดเดิม</span>
                    <span class="block text-xs text-gray-500 mt-0.5">ค่าเริ่มต้น: เฉพาะโรงที่ยังไม่มีพิกัด</span>
                </span>
            </label>
            <label class="flex items-start gap-3 px-4 py-3 cursor-pointer hover:bg-gray-50/80 transition-colors">
                <input type="checkbox" id="includeInactive" name="include_inactive" value="1"
                       class="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                <span>
                    <span class="block text-sm font-medium text-gray-800">รวมโรงพยาบาลที่ถูกระงับ</span>
                    <span class="block text-xs text-gray-500 mt-0.5">inactive = 1</span>
                </span>
            </label>
        </div>
    </section>

    @php
        use App\Support\HospitalCollectionSchedule;

        $sched = $coordinateSchedule ?? [];
        $schedTimes = $sched['times'] ?? ['03:00', '11:00', '19:00'];
        if ($schedTimes === []) {
            $schedTimes = ['09:00'];
        }
        $schedTimes = array_map(
            fn (string $t) => HospitalCollectionSchedule::normalizeTime($t),
            array_values($schedTimes)
        );
    @endphp

    <section class="rounded-xl border border-indigo-200/80 bg-indigo-50/40 p-5 space-y-5" id="coordScheduleSection">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h3 class="text-sm font-semibold text-gray-900">อัปเดตพิกัดอัตโนมัติ (Cron)</h3>
                <p class="text-xs text-gray-600 mt-0.5 leading-relaxed">
                    ระบบจะเติมพิกัดทีละชุดตามเวลาที่กำหนด เพื่อไม่โดน rate limit — ค่าเริ่มต้นเฉพาะโรงที่ยังไม่มีพิกัด
                </p>
            </div>
            <label class="inline-flex items-center gap-2 shrink-0 cursor-pointer">
                <input type="checkbox" id="scheduleEnabled" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                       @checked(!empty($sched['enabled']))>
                <span class="text-sm font-medium text-gray-800">เปิดใช้งาน</span>
            </label>
        </div>

        <div id="scheduleFields" class="space-y-5 @if(empty($sched['enabled'])) opacity-60 @endif">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-sm font-medium text-gray-700">เวลารันต่อวัน (หลายรอบได้)</label>
                    <button type="button" id="btnAddScheduleTime"
                            class="text-xs font-medium text-primary-600 hover:text-primary-800">
                        <i class="fas fa-plus mr-1"></i>เพิ่มรอบ
                    </button>
                </div>
                <div id="scheduleTimesList" class="flex flex-wrap gap-2">
                    @foreach($schedTimes as $time)
                    <div class="schedule-time-row inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2 py-1">
                        <input type="text"
                               value="{{ $time }}"
                               maxlength="5"
                               inputmode="numeric"
                               autocomplete="off"
                               placeholder="09:00"
                               class="schedule-time-input w-[4.5rem] border-0 bg-transparent p-1 font-mono text-sm focus:ring-0">
                        <button type="button" class="schedule-time-remove text-gray-400 hover:text-red-600 px-1" title="ลบ">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    @endforeach
                </div>
                <p class="text-xs text-gray-500 mt-2">
                    รูปแบบ 24 ชม. เช่น <span class="font-mono">09:00</span> — สอดคล้องกับเวลาเปิด/ปิดโรงพยาบาลและรายการเก็บขน
                </p>
                <p class="text-xs text-gray-500 mt-1">เขตเวลา: {{ config('app.timezone') }} — ต้องมี cron เรียก <code class="text-xs">php artisan schedule:run</code> ทุกนาที</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="scheduleLimit" class="block text-sm font-medium text-gray-700 mb-1.5">จำนวน/รอบ</label>
                    <input type="number" id="scheduleLimit" min="1" max="500"
                           value="{{ (int) ($sched['limit_per_run'] ?? 30) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                </div>
                <div>
                    <label for="scheduleMaxCalls" class="block text-sm font-medium text-gray-700 mb-1.5">API สูงสุด/รอบ</label>
                    <input type="number" id="scheduleMaxCalls" min="1" max="500"
                           value="{{ (int) ($sched['max_calls'] ?? 30) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                </div>
                <div>
                    <label for="scheduleSleep" class="block text-sm font-medium text-gray-700 mb-1.5">หน่วง API (ms)</label>
                    <input type="number" id="scheduleSleep" min="0" max="10000"
                           value="{{ (int) ($sched['sleep_ms'] ?? 500) }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 divide-y divide-gray-100 bg-white">
                <label class="flex items-start gap-3 px-4 py-3 cursor-pointer hover:bg-gray-50/80">
                    <input type="checkbox" id="scheduleOverwrite" class="mt-0.5 rounded border-gray-300 text-primary-600"
                           @checked(!empty($sched['overwrite']))>
                    <span>
                        <span class="block text-sm font-medium text-gray-800">ทับพิกัดเดิม (อัตโนมัติ)</span>
                        <span class="block text-xs text-gray-500 mt-0.5">ปิด = เฉพาะโรงที่ยังไม่มีพิกัด (แนะนำ)</span>
                    </span>
                </label>
                <label class="flex items-start gap-3 px-4 py-3 cursor-pointer hover:bg-gray-50/80">
                    <input type="checkbox" id="scheduleIncludeInactive" class="mt-0.5 rounded border-gray-300 text-primary-600"
                           @checked(!empty($sched['include_inactive']))>
                    <span>
                        <span class="block text-sm font-medium text-gray-800">รวมโรงที่ถูกระงับ</span>
                        <span class="block text-xs text-gray-500 mt-0.5">inactive = 1</span>
                    </span>
                </label>
            </div>

            @if(!empty($sched['last_run_at']))
            <p class="text-xs text-gray-600">
                <i class="fas fa-clock mr-1 text-gray-400"></i>
                รันล่าสุด: {{ \Carbon\Carbon::parse($sched['last_run_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                @if(!empty($sched['last_run_message']))
                    — {{ $sched['last_run_message'] }}
                @endif
            </p>
            @endif

            <div class="flex justify-end">
                <button type="button" id="btnSaveSchedule"
                        class="inline-flex items-center px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 shadow-sm">
                    <i class="fas fa-calendar-check mr-2"></i>บันทึกตารางอัตโนมัติ
                </button>
            </div>
        </div>
    </section>

    <div id="dryRunCacheBanner" class="@if(empty($dryRunPreview['available'])) hidden @endif rounded-lg border border-emerald-200/80 bg-emerald-50/80 px-4 py-3 text-sm text-emerald-900">
        <div class="flex gap-3">
            <i class="fas fa-check-double mt-0.5 shrink-0 text-emerald-600"></i>
            <div>
                <p class="font-medium">มีผล Dry run พร้อมบันทึก</p>
                <p id="dryRunCacheBannerText" class="text-xs mt-0.5 text-emerald-800/90">
                    @if(!empty($dryRunPreview['available']))
                        พบพิกัด {{ number_format($dryRunPreview['resolved_count'] ?? 0) }} รายการ — กด «บันทึกพิกัด» จะใช้ผลนี้โดยไม่เรียก API ซ้ำ (ถ้าตั้งค่าเดิม)
                    @endif
                </p>
            </div>
        </div>
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-gray-200">
        <p class="text-xs text-gray-500">
            <i class="fas fa-info-circle mr-1"></i>
            แนะนำกด <strong>Dry run</strong> ตรวจตัวอย่างก่อนบันทึกจริง
        </p>
        <div class="flex flex-wrap gap-3">
            <button type="button" id="btnDryRun"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 shadow-sm">
                <i class="fas fa-search mr-2 text-primary-600"></i>Dry run
            </button>
            <button type="button" id="btnExecute"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-primary-600 text-white text-sm font-medium hover:bg-primary-700 disabled:opacity-50 shadow-sm">
                <i class="fas fa-save mr-2"></i>บันทึกพิกัด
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function () {
    const outputPanel = document.getElementById('outputPanel');
    const outputText = document.getElementById('outputText');
    const outputBadge = document.getElementById('outputBadge');
    const initUrl = @json(route('settings.scripts.fill-hospital-coordinates.init'));
    const stepUrl = @json(route('settings.scripts.fill-hospital-coordinates.step'));
    const statsUrl = @json(route('settings.scripts.fill-hospital-coordinates.stats'));
    const scheduleUrl = @json(route('settings.scripts.fill-hospital-coordinates.schedule'));
    const dryRunCacheBanner = document.getElementById('dryRunCacheBanner');
    const dryRunCacheBannerText = document.getElementById('dryRunCacheBannerText');
    const dryRunSessionKey = 'hospital_coord_dry_run_ready';
    let dryRunPreviewAvailable = @json(!empty($dryRunPreview['available']));
    let dryRunPreviewResolved = @json((int) ($dryRunPreview['resolved_count'] ?? 0));
    /** ใช้ cache Dry run ได้เมื่อ Dry run สำเร็จในแท็บนี้ */
    let dryRunReadyForSave = sessionStorage.getItem(dryRunSessionKey) === '1';

    function updateDryRunCacheBanner(available, resolvedCount) {
        dryRunPreviewAvailable = !!available;
        dryRunPreviewResolved = resolvedCount || 0;
        if (!dryRunCacheBanner) return;
        if (!available || resolvedCount <= 0) {
            dryRunCacheBanner.classList.add('hidden');
            return;
        }
        dryRunCacheBanner.classList.remove('hidden');
        if (dryRunCacheBannerText) {
            dryRunCacheBannerText.textContent =
                `พบพิกัด ${resolvedCount.toLocaleString('th-TH')} รายการ — กด «บันทึกพิกัด» จะใช้ผลนี้โดยไม่เรียก API ซ้ำ (ถ้าตั้งค่าเดิม)`;
        }
    }

    function formatThNumber(n) {
        return Number(n || 0).toLocaleString('th-TH');
    }

    async function refreshCoordinateStats() {
        const res = await fetch(statsUrl, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            cache: 'no-store',
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.stats) {
            return false;
        }

        const s = data.stats;
        const el = (id) => document.getElementById(id);
        if (el('coordStatMissingActive')) el('coordStatMissingActive').textContent = formatThNumber(s.missing_active);
        if (el('coordStatWithActive')) el('coordStatWithActive').textContent = formatThNumber(s.with_coordinates_active);
        if (el('coordStatMissingAll')) el('coordStatMissingAll').textContent = formatThNumber(s.missing_all);
        if (el('coordStatTotalActive')) el('coordStatTotalActive').textContent = formatThNumber(s.total_active);
        if (el('coordStatFilledPctHeader')) el('coordStatFilledPctHeader').textContent = (s.filled_pct ?? 0) + '%';
        if (el('coordStatProgressFraction')) {
            el('coordStatProgressFraction').textContent =
                formatThNumber(s.with_coordinates_active) + ' / ' + formatThNumber(s.total_active);
        }
        if (el('coordStatProgressBar')) el('coordStatProgressBar').style.width = (s.filled_pct ?? 0) + '%';
        if (el('coordStatsSubtitle')) {
            const now = new Date().toLocaleString('th-TH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            el('coordStatsSubtitle').textContent =
                'นับเฉพาะโรงที่สถานะใช้งาน — อัปเดตล่าสุด ' + now;
        }

        return true;
    }

    function collectPayload(execute) {
        const limitRaw = document.getElementById('limit')?.value?.trim();
        return {
            provider: document.getElementById('provider')?.value || 'auto',
            limit: limitRaw ? parseInt(limitRaw, 10) : null,
            preview: parseInt(document.getElementById('preview')?.value || '30', 10),
            max_calls: parseInt(document.getElementById('max_calls')?.value || '200', 10),
            sleep: parseInt(document.getElementById('sleep')?.value || '250', 10),
            overwrite: document.getElementById('overwrite')?.checked ? 1 : 0,
            include_inactive: document.getElementById('includeInactive')?.checked ? 1 : 0,
            execute: execute ? 1 : 0,
            use_dry_run_cache: execute && dryRunReadyForSave ? 1 : 0,
        };
    }

    function coordProgressHtml(modeLabel) {
        return `
            <div class="text-left w-full max-w-md mx-auto">
                <p class="text-xs font-medium text-primary-600 mb-3">${modeLabel}</p>
                <div class="flex justify-between text-xs text-gray-500 mb-1">
                    <span id="coordProgressLabel">กำลังเริ่มต้น...</span>
                    <span id="coordProgressPercent">0%</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">
                    <div id="coordProgressBar" class="bg-primary-600 h-2.5 rounded-full transition-all duration-300" style="width:0%"></div>
                </div>
                <p id="coordProgressStatus" class="text-sm text-gray-600 mt-3 min-h-[2.5rem]">เตรียมรายการโรงพยาบาล</p>
                <p id="coordProgressStep" class="text-xs text-gray-400 mt-1"></p>
            </div>
        `;
    }

    function setCoordProgress(percent, status, stepLabel) {
        const bar = document.getElementById('coordProgressBar');
        const pct = document.getElementById('coordProgressPercent');
        const statusEl = document.getElementById('coordProgressStatus');
        const stepEl = document.getElementById('coordProgressStep');
        const labelEl = document.getElementById('coordProgressLabel');
        const p = Math.max(0, Math.min(100, percent || 0));
        if (bar) bar.style.width = p + '%';
        if (pct) pct.textContent = p + '%';
        if (statusEl && status) statusEl.textContent = status;
        if (stepEl) stepEl.textContent = stepLabel ? stepLabel : '';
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

    async function runCoordinateJob(execute) {
        const payload = collectPayload(execute);
        const init = await postJson(initUrl, payload);

        if (init.using_dry_run_cache) {
            setCoordProgress(0, init.message || 'ใช้ผล Dry run', `ทั้งหมด ${init.total ?? 0} รายการ · ไม่เรียก API`);
        } else {
            setCoordProgress(0, init.message || 'เริ่มงาน', `ทั้งหมด ${init.total ?? 0} รายการ`);
        }

        const jobId = init.job_id;
        let lastStep = init;

        while (true) {
            const step = await postJson(stepUrl, { job_id: jobId });
            lastStep = step;

            setCoordProgress(
                step.progress ?? 0,
                step.message || 'กำลังดำเนินการ...',
                step.current_label || ''
            );

            if (step.done) {
                if (!step.success) {
                    throw new Error(step.message || 'ดำเนินการไม่สำเร็จ');
                }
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
            const maxCalls = parseInt(document.getElementById('max_calls')?.value || '200', 10);
            const limitRaw = document.getElementById('limit')?.value?.trim();
            let cacheHint;
            if (dryRunReadyForSave && dryRunPreviewResolved > 0) {
                cacheHint = `จะบันทึก ${dryRunPreviewResolved.toLocaleString('th-TH')} รายการจากผล Dry run (ไม่เรียก API ซ้ำ)`;
            } else if (!limitRaw) {
                cacheHint = `จะค้นหาและบันทึกจาก API ใหม่ (สูงสุด ${maxCalls.toLocaleString('th-TH')} รายการ/รอบ — ตั้ง «จำกัดจำนวน» ถ้าต้องการทดลองก่อน)`;
            } else {
                cacheHint = `จะค้นหาและบันทึกจาก API ใหม่ (ไม่เกิน ${Math.min(parseInt(limitRaw, 10), maxCalls).toLocaleString('th-TH')} รายการ)`;
            }
            const ok = await Swal.fire({
                title: 'ยืนยันบันทึกพิกัด',
                text: cacheHint,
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

        const modeLabel = execute
            ? (dryRunReadyForSave ? 'กำลังบันทึกจาก Dry run' : 'กำลังค้นหาและบันทึกพิกัด')
            : 'กำลัง Dry run';

        Swal.fire({
            title: modeLabel,
            html: coordProgressHtml(modeLabel),
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: async () => {
                try {
                    const step = await runCoordinateJob(execute);
                    Swal.close();
                    showOutput(step, execute);
                    if (!execute && step.preview_available) {
                        dryRunReadyForSave = true;
                        sessionStorage.setItem(dryRunSessionKey, '1');
                        updateDryRunCacheBanner(true, step.preview_resolved || 0);
                    }
                    if (execute) {
                        dryRunReadyForSave = false;
                        sessionStorage.removeItem(dryRunSessionKey);
                        updateDryRunCacheBanner(false, 0);
                        await refreshCoordinateStats();
                    }
                    const updatedCount = step.stats?.updated ?? 0;
                    const filledNewCount = step.stats?.filled_new ?? 0;
                    const overwrittenCount = step.stats?.overwritten_existing ?? 0;
                    const resolvedCount = step.stats?.resolved ?? 0;
                    let resultText;
                    if (!execute) {
                        resultText = 'ยังไม่บันทึก — กด «บันทึกพิกัด» เมื่อตรวจสอบแล้ว';
                    } else if (filledNewCount > 0) {
                        resultText = `เติมพิกัดใหม่ ${formatThNumber(filledNewCount)} รายการ (บันทึกรวม ${formatThNumber(updatedCount)} รายการ) — ตัวเลขด้านบนอัปเดตแล้ว`;
                    } else if (updatedCount > 0 && overwrittenCount > 0) {
                        resultText = `บันทึก ${formatThNumber(updatedCount)} รายการ แต่เป็นการทับพิกัดเดิมทั้งหมด (${formatThNumber(overwrittenCount)} รายการ) จึงทำให้ตัวเลขการ์ดด้านบนเท่าเดิม`;
                    } else if (resolvedCount === 0) {
                        resultText = 'ไม่พบพิกัดที่บันทึกได้ — ลองเปลี่ยน provider หรือตรวจชื่อโรงพยาบาล';
                    } else {
                        resultText = 'ไม่มีรายการใหม่ที่บันทึก (อาจบันทึกไปแล้วก่อนหน้านี้)';
                    }
                    await Swal.fire({
                        icon: (filledNewCount > 0 || !execute) ? 'success' : 'warning',
                        title: step.message || 'เสร็จสิ้น',
                        text: resultText,
                        timer: execute && filledNewCount > 0 ? 3500 : undefined,
                        showConfirmButton: !execute || filledNewCount === 0,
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

    const scheduleEnabled = document.getElementById('scheduleEnabled');
    const scheduleFields = document.getElementById('scheduleFields');
    const scheduleTimesList = document.getElementById('scheduleTimesList');

    function normalizeScheduleTimeInput(val) {
        if (typeof window.tesNormalizeTimeInput === 'function') {
            return window.tesNormalizeTimeInput(val);
        }
        const s = (val || '').trim();
        if (s === '') return '';
        let m = s.match(/^(\d{1,2})\s*:\s*(\d{2})$/);
        if (m) {
            const h = parseInt(m[1], 10);
            const min = parseInt(m[2], 10);
            if (h >= 0 && h <= 23 && min >= 0 && min <= 59) {
                return String(h).padStart(2, '0') + ':' + String(min).padStart(2, '0');
            }
            return null;
        }
        m = s.match(/^(\d{2})(\d{2})$/);
        if (m) {
            const h = parseInt(m[1], 10);
            const min = parseInt(m[2], 10);
            if (h >= 0 && h <= 23 && min >= 0 && min <= 59) {
                return String(h).padStart(2, '0') + ':' + String(min).padStart(2, '0');
            }
            return null;
        }
        return null;
    }

    function bindScheduleTimeInput(input) {
        if (!input || input.dataset.scheduleTimeBound) return;
        input.dataset.scheduleTimeBound = '1';
        input.addEventListener('blur', () => {
            const raw = input.value.trim();
            if (raw === '') {
                input.classList.remove('border-red-500');
                return;
            }
            const normalized = normalizeScheduleTimeInput(raw);
            if (normalized === null) {
                input.classList.add('border-red-500');
            } else {
                input.value = normalized;
                input.classList.remove('border-red-500');
            }
        });
    }

    function collectScheduleTimes() {
        const times = [];
        let hasInvalid = false;
        document.querySelectorAll('.schedule-time-input').forEach((el) => {
            const raw = el.value.trim();
            if (raw === '') return;
            const normalized = normalizeScheduleTimeInput(raw);
            if (normalized === null) {
                el.classList.add('border-red-500');
                hasInvalid = true;
            } else {
                el.value = normalized;
                el.classList.remove('border-red-500');
                times.push(normalized);
            }
        });
        if (hasInvalid) {
            throw new Error('รูปแบบเวลาไม่ถูกต้อง — ใช้ 24 ชม. เช่น 09:00 หรือ 17:30');
        }
        return times;
    }

    function bindScheduleTimeRemove(btn) {
        btn.addEventListener('click', () => {
            const rows = scheduleTimesList?.querySelectorAll('.schedule-time-row') ?? [];
            if (rows.length <= 1) return;
            btn.closest('.schedule-time-row')?.remove();
        });
    }

    function addScheduleTimeRow(value = '09:00') {
        if (!scheduleTimesList) return;
        const row = document.createElement('div');
        row.className = 'schedule-time-row inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2 py-1';
        const input = document.createElement('input');
        input.type = 'text';
        input.maxLength = 5;
        input.inputMode = 'numeric';
        input.autocomplete = 'off';
        input.placeholder = '09:00';
        input.value = value;
        input.className = 'schedule-time-input w-[4.5rem] border-0 bg-transparent p-1 font-mono text-sm focus:ring-0';
        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'schedule-time-remove text-gray-400 hover:text-red-600 px-1';
        removeBtn.title = 'ลบ';
        removeBtn.innerHTML = '<i class="fas fa-times"></i>';
        row.appendChild(input);
        row.appendChild(removeBtn);
        scheduleTimesList.appendChild(row);
        bindScheduleTimeInput(input);
        bindScheduleTimeRemove(removeBtn);
    }

    document.querySelectorAll('.schedule-time-input').forEach(bindScheduleTimeInput);
    document.querySelectorAll('.schedule-time-remove').forEach(bindScheduleTimeRemove);
    document.getElementById('btnAddScheduleTime')?.addEventListener('click', () => addScheduleTimeRow());

    scheduleEnabled?.addEventListener('change', () => {
        if (scheduleFields) {
            scheduleFields.classList.toggle('opacity-60', !scheduleEnabled.checked);
        }
    });

    async function saveSchedule() {
        const times = collectScheduleTimes();
        const payload = {
            enabled: scheduleEnabled?.checked ? 1 : 0,
            times,
            provider: document.getElementById('provider')?.value || 'auto',
            limit_per_run: parseInt(document.getElementById('scheduleLimit')?.value || '30', 10),
            max_calls: parseInt(document.getElementById('scheduleMaxCalls')?.value || '30', 10),
            sleep_ms: parseInt(document.getElementById('scheduleSleep')?.value || '500', 10),
            overwrite: document.getElementById('scheduleOverwrite')?.checked ? 1 : 0,
            include_inactive: document.getElementById('scheduleIncludeInactive')?.checked ? 1 : 0,
        };

        const res = await fetch(scheduleUrl, {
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
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'บันทึกตารางไม่สำเร็จ');
        }
        return data;
    }

    document.getElementById('btnSaveSchedule')?.addEventListener('click', async () => {
        const btn = document.getElementById('btnSaveSchedule');
        btn.disabled = true;
        try {
            const data = await saveSchedule();
            await Swal.fire({ icon: 'success', title: data.message || 'บันทึกแล้ว', timer: 2500, showConfirmButton: false });
        } catch (e) {
            await Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: e.message || 'เกิดข้อผิดพลาด' });
        } finally {
            btn.disabled = false;
        }
    });

    document.getElementById('btnDryRun')?.addEventListener('click', () => runScript(false));
    document.getElementById('btnExecute')?.addEventListener('click', () => runScript(true));

    if (dryRunReadyForSave && dryRunPreviewAvailable) {
        updateDryRunCacheBanner(true, dryRunPreviewResolved);
    } else if (dryRunPreviewAvailable && dryRunCacheBanner) {
        dryRunCacheBanner.classList.add('hidden');
    }
})();
</script>
@endpush
