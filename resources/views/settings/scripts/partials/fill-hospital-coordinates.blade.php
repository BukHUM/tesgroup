<form id="scriptForm" class="space-y-6 pb-4">
    @csrf

    @php
        $missingActive = (int) ($hospitalCoordinateStats['missing_active'] ?? 0);
        $missingAddressActive = (int) ($hospitalCoordinateStats['missing_address_active'] ?? 0);
        $withActive = (int) ($hospitalCoordinateStats['with_coordinates_active'] ?? 0);
        $missingAll = (int) ($hospitalCoordinateStats['missing_all'] ?? 0);
        $totalActive = max(1, $missingActive + $withActive);
        $filledPct = (int) round(($withActive / $totalActive) * 100);
        $addressPct = $withActive > 0
            ? (int) round((($withActive - $missingAddressActive) / $withActive) * 100)
            : 100;
    @endphp

    @if(!empty($hospitalCoordinateStats))
        <section id="coordStatsSection" class="rounded-xl border border-gray-200 bg-gray-50/60 px-4 py-3">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <p id="coordStatsSubtitle" class="text-xs text-gray-500">สถานะโรงที่ใช้งาน — อัปเดตเมื่อเปิดหน้าหรือหลังบันทึก</p>
                <span class="text-xs text-gray-500 tabular-nums">
                    พิกัดครบ <span id="coordStatFilledPctHeader" class="font-semibold text-gray-800">{{ $filledPct }}%</span>
                    · ที่อยู่ <span id="coordStatAddressPct" class="font-semibold text-gray-800">{{ $addressPct }}%</span>
                </span>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200/80 bg-amber-50 px-2.5 py-1.5 text-amber-950">
                    <i class="fas fa-map-marker-alt text-amber-600"></i>
                    ไม่มีพิกัด <strong id="coordStatMissingActive" class="tabular-nums font-semibold">{{ number_format($missingActive) }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200/80 bg-emerald-50 px-2.5 py-1.5 text-emerald-950">
                    <i class="fas fa-check-circle text-emerald-600"></i>
                    มีพิกัด <strong id="coordStatWithActive" class="tabular-nums font-semibold">{{ number_format($withActive) }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-orange-200/80 bg-orange-50 px-2.5 py-1.5 text-orange-950">
                    <i class="fas fa-map-marked-alt text-orange-600"></i>
                    ไม่มีที่อยู่ <strong id="coordStatMissingAddress" class="tabular-nums font-semibold">{{ number_format($missingAddressActive) }}</strong>
                </span>
                @if($missingAll !== $missingActive)
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-gray-700">
                    <i class="fas fa-pause-circle text-gray-400"></i>
                    ไม่มีพิกัด (รวมระงับ) <strong id="coordStatMissingAll" class="tabular-nums font-semibold">{{ number_format($missingAll) }}</strong>
                </span>
                @else
                <span class="hidden"><span id="coordStatTotalActive">{{ number_format($totalActive) }}</span></span>
                @endif
            </div>
            <div class="mt-2.5 flex items-center gap-2">
                <div class="h-1.5 flex-1 rounded-full bg-gray-200 overflow-hidden">
                    <div id="coordStatProgressBar" class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $filledPct }}%"></div>
                </div>
                <span id="coordStatProgressFraction" class="text-[11px] tabular-nums text-gray-500 shrink-0">{{ number_format($withActive) }}/{{ number_format($totalActive) }}</span>
            </div>
        </section>
    @endif

    {{-- แผงรันหลัก — อยู่ด้านบน ไม่ต้องเลื่อนหาปุ่ม --}}
    <section class="rounded-xl border-2 border-primary-200/80 bg-gradient-to-b from-primary-50/50 to-white p-5 space-y-4 shadow-sm" id="coordRunPanel">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h3 class="text-sm font-semibold text-gray-900">รันงาน</h3>
                <p class="text-xs text-gray-500 mt-0.5">เลือกโหมดและจำนวน แล้วกด Dry run หรือบันทึกได้ทันที</p>
            </div>
            @if(!empty(config('google_maps.places_api_key')))
            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-medium text-emerald-800 shrink-0">
                <i class="fab fa-google"></i> Google API พร้อม
            </span>
            @else
            <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-medium text-amber-800 shrink-0">
                <i class="fas fa-key"></i> ใช้ OSM (ไม่มี Google key)
            </span>
            @endif
        </div>

        <div>
            <p class="text-xs font-medium text-gray-600 mb-2">โหมด</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2" id="targetCards" role="radiogroup" aria-label="โหมดการทำงาน">
                <button type="button" data-target="missing_address"
                        class="target-card text-left rounded-lg border-2 px-3 py-2.5 transition-colors border-primary-500 bg-primary-50/80 ring-1 ring-primary-200">
                    <span class="block text-sm font-semibold text-gray-900">เติมที่อยู่ที่ขาด</span>
                    <span class="block text-[11px] text-gray-600 mt-0.5 target-card-count" data-count-key="missing_address">{{ number_format($missingAddressActive) }} แห่ง · ไม่ทับพิกัด</span>
                </button>
                <button type="button" data-target="missing_coords"
                        class="target-card text-left rounded-lg border-2 px-3 py-2.5 transition-colors border-gray-200 bg-white hover:border-gray-300 hover:bg-gray-50">
                    <span class="block text-sm font-semibold text-gray-900">เติมพิกัดที่ขาด</span>
                    <span class="block text-[11px] text-gray-600 mt-0.5 target-card-count" data-count-key="missing_coords">{{ number_format($missingActive) }} แห่ง</span>
                </button>
                <button type="button" data-target="overwrite_all"
                        class="target-card text-left rounded-lg border-2 px-3 py-2.5 transition-colors border-gray-200 bg-white hover:border-gray-300 hover:bg-gray-50">
                    <span class="block text-sm font-semibold text-gray-900">ทับข้อมูลเดิม</span>
                    <span class="block text-[11px] text-gray-600 mt-0.5">refresh พิกัด+ที่อยู่ทั้งหมด</span>
                </button>
            </div>
            <select id="target" name="target" class="sr-only" tabindex="-1" aria-hidden="true">
                <option value="missing_address" selected>missing_address</option>
                <option value="missing_coords">missing_coords</option>
                <option value="overwrite_all">overwrite_all</option>
            </select>
            <p id="targetHint" class="text-xs text-gray-500 mt-2 leading-relaxed"></p>
        </div>

        <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
            <div class="flex-1 min-w-0">
                <p class="text-xs font-medium text-gray-600 mb-2">จำนวนต่อรอบ</p>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" class="batch-preset inline-flex items-center px-3 py-1.5 rounded-lg border text-xs font-medium transition-colors border-gray-300 bg-white text-gray-700 hover:bg-gray-50" data-limit="50">50</button>
                    <button type="button" class="batch-preset inline-flex items-center px-3 py-1.5 rounded-lg border text-xs font-medium transition-colors border-gray-300 bg-white text-gray-700 hover:bg-gray-50" data-limit="100">100</button>
                    <button type="button" class="batch-preset inline-flex items-center px-3 py-1.5 rounded-lg border text-xs font-medium transition-colors border-gray-300 bg-white text-gray-700 hover:bg-gray-50" data-limit="200">200</button>
                    <button type="button" id="batchPresetAll" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-dashed border-gray-300 bg-white text-xs font-medium text-gray-500 hover:bg-gray-50">ทั้งหมด</button>
                    <label class="inline-flex items-center gap-1.5 text-xs text-gray-600 ml-1">
                        <span class="text-gray-500">หรือ</span>
                        <input type="number" id="limit" name="limit" min="1" max="50000" placeholder="กำหนดเอง"
                               class="w-20 px-2 py-1.5 border border-gray-300 rounded-lg text-sm bg-white focus:ring-primary-500 focus:border-primary-500">
                    </label>
                </div>
            </div>
            <div class="w-full lg:w-48 shrink-0">
                <label for="provider" class="block text-xs font-medium text-gray-600 mb-1.5">แหล่งค้นหา</label>
                <select id="provider" name="provider"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white focus:ring-primary-500 focus:border-primary-500">
                    <option value="auto" selected>Auto (Google→OSM)</option>
                    <option value="google">Google</option>
                    <option value="osm">OSM</option>
                </select>
            </div>
        </div>

        <label class="inline-flex items-center gap-2 cursor-pointer text-sm text-gray-700">
            <input type="checkbox" id="includeInactive" name="include_inactive" value="1"
                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            <span>รวมโรงที่ถูกระงับ (inactive)</span>
        </label>

        <div id="dryRunCacheBanner" class="@if(empty($dryRunPreview['available'])) hidden @endif rounded-lg border border-emerald-200/80 bg-emerald-50/90 px-3 py-2.5 text-sm text-emerald-900">
            <div class="flex gap-2 items-start">
                <i class="fas fa-check-double mt-0.5 shrink-0 text-emerald-600 text-xs"></i>
                <div class="min-w-0">
                    <p class="text-xs font-medium">มีผล Dry run พร้อมบันทึก</p>
                    <p id="dryRunCacheBannerText" class="text-[11px] mt-0.5 text-emerald-800/90 truncate">
                        @if(!empty($dryRunPreview['available']))
                            {{ number_format($dryRunPreview['resolved_count'] ?? 0) }} รายการ — บันทึกได้โดยไม่เรียก API ซ้ำ
                        @endif
                    </p>
                </div>
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-1 border-t border-primary-100">
            <p class="text-[11px] text-gray-500">
                <i class="fas fa-info-circle mr-1"></i>
                <span id="runSummaryText">—</span>
            </p>
            <div class="flex flex-wrap gap-2 shrink-0">
                <button type="button" id="btnDryRun"
                        class="inline-flex items-center justify-center px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 shadow-sm">
                    <i class="fas fa-search mr-2 text-primary-600"></i>Dry run
                </button>
                <button type="button" id="btnExecute"
                        class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-primary-600 text-white text-sm font-medium hover:bg-primary-700 disabled:opacity-50 shadow-sm">
                    <i class="fas fa-save mr-2"></i>บันทึก
                </button>
            </div>
        </div>
    </section>

    <details class="group rounded-xl border border-gray-200 bg-white open:shadow-sm">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-medium text-gray-800 hover:bg-gray-50/80 rounded-xl [&::-webkit-details-marker]:hidden">
            <span><i class="fas fa-sliders-h mr-2 text-gray-400"></i>ตั้งค่าขั้นสูง (API, ตัวอย่าง, หน่วง)</span>
            <i class="fas fa-chevron-down text-xs text-gray-400 transition-transform group-open:rotate-180"></i>
        </summary>
        <div class="px-4 pb-4 pt-1 border-t border-gray-100 space-y-4">
            @if(empty(config('google_maps.places_api_key')))
            <div class="flex gap-2 rounded-lg border border-amber-200/80 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                <i class="fas fa-key mt-0.5 shrink-0"></i>
                <p>ตั้ง <code class="rounded bg-amber-100/80 px-1">GOOGLE_MAPS_API_KEY</code> ใน .env — ดู docs/GOOGLE_MAPS.md</p>
            </div>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="max_calls" class="block text-xs font-medium text-gray-600 mb-1">จำกัด API / รอบ</label>
                    <input type="number" id="max_calls" name="max_calls" min="1" max="5000" value="200"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                </div>
                <div>
                    <label for="preview" class="block text-xs font-medium text-gray-600 mb-1">ตัวอย่างในผลลัพธ์</label>
                    <input type="number" id="preview" name="preview" min="1" max="200" value="30"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                </div>
                <div>
                    <label for="sleep" class="block text-xs font-medium text-gray-600 mb-1">หน่วง API (ms)</label>
                    <input type="number" id="sleep" name="sleep" min="0" max="10000" value="250"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                </div>
            </div>
        </div>
    </details>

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

    <details class="group rounded-xl border border-indigo-200/60 bg-indigo-50/30 open:shadow-sm" id="coordScheduleSection">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-medium text-gray-800 hover:bg-indigo-50/50 rounded-xl [&::-webkit-details-marker]:hidden">
            <span><i class="fas fa-calendar-alt mr-2 text-indigo-400"></i>อัปเดตอัตโนมัติ (Cron)</span>
            <span class="flex items-center gap-2">
                @if(!empty($sched['enabled']))
                <span class="text-[10px] font-medium uppercase tracking-wide text-indigo-600 bg-indigo-100 px-1.5 py-0.5 rounded">เปิด</span>
                @endif
                <i class="fas fa-chevron-down text-xs text-gray-400 transition-transform group-open:rotate-180"></i>
            </span>
        </summary>
        <div class="px-4 pb-4 pt-1 border-t border-indigo-100/80 space-y-4">
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="checkbox" id="scheduleEnabled" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                       @checked(!empty($sched['enabled']))>
                <span class="text-sm font-medium text-gray-800">เปิดใช้งาน Cron</span>
            </label>

            <div id="scheduleFields" class="space-y-4 @if(empty($sched['enabled'])) opacity-60 @endif">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-xs font-medium text-gray-700">เวลารันต่อวัน</label>
                        <button type="button" id="btnAddScheduleTime" class="text-xs font-medium text-primary-600 hover:text-primary-800">
                            <i class="fas fa-plus mr-1"></i>เพิ่มรอบ
                        </button>
                    </div>
                    <div id="scheduleTimesList" class="flex flex-wrap gap-2">
                        @foreach($schedTimes as $time)
                        <div class="schedule-time-row inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2 py-1">
                            <input type="text" value="{{ $time }}" maxlength="5" inputmode="numeric" autocomplete="off" placeholder="09:00"
                                   class="schedule-time-input w-[4.5rem] border-0 bg-transparent p-1 font-mono text-sm focus:ring-0">
                            <button type="button" class="schedule-time-remove text-gray-400 hover:text-red-600 px-1" title="ลบ"><i class="fas fa-times"></i></button>
                        </div>
                        @endforeach
                    </div>
                    <p class="text-[11px] text-gray-500 mt-1.5">เขตเวลา {{ config('app.timezone') }} · ต้องมี cron เรียก schedule:run</p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label for="scheduleLimit" class="block text-xs font-medium text-gray-600 mb-1">จำนวน/รอบ</label>
                        <input type="number" id="scheduleLimit" min="1" max="500" value="{{ (int) ($sched['limit_per_run'] ?? 30) }}"
                               class="w-full px-2 py-1.5 border border-gray-300 rounded-lg text-sm bg-white">
                    </div>
                    <div>
                        <label for="scheduleMaxCalls" class="block text-xs font-medium text-gray-600 mb-1">API/รอบ</label>
                        <input type="number" id="scheduleMaxCalls" min="1" max="500" value="{{ (int) ($sched['max_calls'] ?? 30) }}"
                               class="w-full px-2 py-1.5 border border-gray-300 rounded-lg text-sm bg-white">
                    </div>
                    <div>
                        <label for="scheduleSleep" class="block text-xs font-medium text-gray-600 mb-1">หน่วง ms</label>
                        <input type="number" id="scheduleSleep" min="0" max="10000" value="{{ (int) ($sched['sleep_ms'] ?? 500) }}"
                               class="w-full px-2 py-1.5 border border-gray-300 rounded-lg text-sm bg-white">
                    </div>
                    <div>
                        <label for="scheduleTarget" class="block text-xs font-medium text-gray-600 mb-1">โหมด</label>
                        <select id="scheduleTarget" class="w-full px-2 py-1.5 border border-gray-300 rounded-lg text-sm bg-white">
                            <option value="missing_address" @selected(($sched['target'] ?? 'missing_address') === 'missing_address')>เติมที่อยู่</option>
                            <option value="missing_coords" @selected(($sched['target'] ?? '') === 'missing_coords')>เติมพิกัด</option>
                            <option value="overwrite_all" @selected(($sched['target'] ?? '') === 'overwrite_all')>ทับทั้งหมด</option>
                        </select>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer text-sm text-gray-700">
                    <input type="checkbox" id="scheduleIncludeInactive" class="rounded border-gray-300 text-primary-600"
                           @checked(!empty($sched['include_inactive']))>
                    <span>รวมโรงที่ถูกระงับ</span>
                </label>

                @if(!empty($sched['last_run_at']))
                <p class="text-[11px] text-gray-600">
                    <i class="fas fa-clock mr-1 text-gray-400"></i>
                    รันล่าสุด {{ \Carbon\Carbon::parse($sched['last_run_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                    @if(!empty($sched['last_run_message'])) — {{ $sched['last_run_message'] }} @endif
                </p>
                @endif

                <div class="flex justify-end">
                    <button type="button" id="btnSaveSchedule"
                            class="inline-flex items-center px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-700">
                        <i class="fas fa-calendar-check mr-1.5"></i>บันทึกตาราง
                    </button>
                </div>
            </div>
        </div>
    </details>
</form>

<div id="outputPanel" class="mt-4 hidden">
    <div class="rounded-xl border border-gray-200 overflow-hidden">
        <div class="flex items-center justify-between px-4 py-2.5 bg-gray-50 border-b border-gray-200">
            <h4 class="text-sm font-semibold text-gray-900">ผลลัพธ์</h4>
            <span id="outputBadge" class="text-xs font-medium px-2 py-0.5 rounded-full"></span>
        </div>
        <pre id="outputText" class="text-xs font-mono bg-gray-900 text-green-400 p-4 overflow-x-auto max-h-80 whitespace-pre-wrap m-0"></pre>
    </div>
</div>

{{-- แถบ action ติดล่างจอเมื่อเลื่อนลงไปดู Cron / ผลลัพธ์ --}}
<div id="coordStickyBar" class="fixed bottom-0 left-0 right-0 z-30 pointer-events-none opacity-0 translate-y-full transition-all duration-200">
    <div class="pointer-events-auto mx-auto max-w-3xl px-4 pb-4 sm:px-6">
        <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white/95 backdrop-blur-md px-4 py-3 shadow-lg ring-1 ring-black/5">
            <p class="text-xs text-gray-600 min-w-0 truncate" id="stickyRunSummary">—</p>
            <div class="flex gap-2 shrink-0">
                <button type="button" id="btnDryRunSticky"
                        class="inline-flex items-center px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50">
                    <i class="fas fa-search mr-1.5 text-primary-600"></i>Dry run
                </button>
                <button type="button" id="btnExecuteSticky"
                        class="inline-flex items-center px-3 py-1.5 rounded-lg bg-primary-600 text-white text-xs font-medium hover:bg-primary-700 disabled:opacity-50">
                    <i class="fas fa-save mr-1.5"></i>บันทึก
                </button>
            </div>
        </div>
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
    const runPanel = document.getElementById('coordRunPanel');
    const stickyBar = document.getElementById('coordStickyBar');
    const dryRunSessionKey = 'hospital_coord_dry_run_ready';
    let coordStatsSnapshot = @json($hospitalCoordinateStats ?? []);
    let dryRunPreviewAvailable = @json(!empty($dryRunPreview['available']));
    let dryRunPreviewResolved = @json((int) ($dryRunPreview['resolved_count'] ?? 0));
    let dryRunReadyForSave = sessionStorage.getItem(dryRunSessionKey) === '1';

    const targetShortLabels = {
        missing_address: 'เติมที่อยู่ที่ขาด',
        missing_coords: 'เติมพิกัดที่ขาด',
        overwrite_all: 'ทับข้อมูลเดิม',
    };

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
                `${resolvedCount.toLocaleString('th-TH')} รายการ — บันทึกได้โดยไม่เรียก API ซ้ำ`;
        }
    }

    function formatThNumber(n) {
        return Number(n || 0).toLocaleString('th-TH');
    }

    async function refreshCoordinateStats() {
        const res = await fetch(statsUrl, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.stats) return false;

        const s = data.stats;
        const el = (id) => document.getElementById(id);
        if (el('coordStatMissingActive')) el('coordStatMissingActive').textContent = formatThNumber(s.missing_active);
        if (el('coordStatWithActive')) el('coordStatWithActive').textContent = formatThNumber(s.with_coordinates_active);
        if (el('coordStatMissingAddress')) el('coordStatMissingAddress').textContent = formatThNumber(s.missing_address_active);
        if (el('coordStatMissingAll')) el('coordStatMissingAll').textContent = formatThNumber(s.missing_all);
        if (el('coordStatTotalActive')) el('coordStatTotalActive').textContent = formatThNumber(s.total_active);
        const withCoords = Number(s.with_coordinates_active || 0);
        const missingAddr = Number(s.missing_address_active || 0);
        const addressPct = withCoords > 0 ? Math.round(((withCoords - missingAddr) / withCoords) * 100) : 100;
        if (el('coordStatAddressPct')) el('coordStatAddressPct').textContent = addressPct + '%';
        if (el('coordStatFilledPctHeader')) el('coordStatFilledPctHeader').textContent = (s.filled_pct ?? 0) + '%';
        if (el('coordStatProgressFraction')) {
            el('coordStatProgressFraction').textContent =
                formatThNumber(s.with_coordinates_active) + '/' + formatThNumber(s.total_active);
        }
        if (el('coordStatProgressBar')) el('coordStatProgressBar').style.width = (s.filled_pct ?? 0) + '%';
        if (el('coordStatsSubtitle')) {
            const now = new Date().toLocaleString('th-TH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            el('coordStatsSubtitle').textContent = 'สถานะโรงที่ใช้งาน — อัปเดตล่าสุด ' + now;
        }
        coordStatsSnapshot = s;
        updateTargetCardCounts();
        updateRunSummary();
        return true;
    }

    function collectPayload(execute) {
        const limitRaw = document.getElementById('limit')?.value?.trim();
        return {
            provider: document.getElementById('provider')?.value || 'auto',
            target: document.getElementById('target')?.value || 'missing_address',
            limit: limitRaw ? parseInt(limitRaw, 10) : null,
            preview: parseInt(document.getElementById('preview')?.value || '30', 10),
            max_calls: parseInt(document.getElementById('max_calls')?.value || '200', 10),
            sleep: parseInt(document.getElementById('sleep')?.value || '250', 10),
            include_inactive: document.getElementById('includeInactive')?.checked ? 1 : 0,
            execute: execute ? 1 : 0,
            use_dry_run_cache: execute && dryRunReadyForSave ? 1 : 0,
        };
    }

    const targetHints = {
        missing_address: 'รอบถัดไปใช้โหมดเดิม — ระบบข้ามโรงที่มีที่อยู่แล้ว · ไม่ทับพิกัด',
        missing_coords: 'เฉพาะโรงที่ยังไม่มี latitude/longitude',
        overwrite_all: 'ทับพิกัดและที่อยู่ทั้งหมด — ใช้เมื่อต้องการ refresh',
    };

    function setTarget(value) {
        const select = document.getElementById('target');
        if (select) select.value = value;
        document.querySelectorAll('.target-card').forEach((card) => {
            const active = card.dataset.target === value;
            card.classList.toggle('border-primary-500', active);
            card.classList.toggle('bg-primary-50/80', active);
            card.classList.toggle('ring-1', active);
            card.classList.toggle('ring-primary-200', active);
            card.classList.toggle('border-gray-200', !active);
            card.classList.toggle('bg-white', !active);
        });
        const hintEl = document.getElementById('targetHint');
        if (hintEl) hintEl.textContent = targetHints[value] || '';
        updateRunSummary();
    }

    function updateTargetCardCounts() {
        const s = coordStatsSnapshot || {};
        document.querySelectorAll('.target-card-count').forEach((el) => {
            const key = el.dataset.countKey;
            if (key === 'missing_address') {
                el.textContent = `${formatThNumber(s.missing_address_active)} แห่ง · ไม่ทับพิกัด`;
            } else if (key === 'missing_coords') {
                el.textContent = `${formatThNumber(s.missing_active)} แห่ง`;
            }
        });
    }

    function updateBatchPresetHighlight() {
        const limitRaw = document.getElementById('limit')?.value?.trim();
        const current = limitRaw === '' ? null : parseInt(limitRaw, 10);
        document.querySelectorAll('.batch-preset').forEach((btn) => {
            const n = parseInt(btn.dataset.limit || '0', 10);
            const active = current === n;
            btn.classList.toggle('border-primary-500', active);
            btn.classList.toggle('bg-primary-50', active);
            btn.classList.toggle('text-primary-800', active);
            btn.classList.toggle('border-gray-300', !active);
            btn.classList.toggle('bg-white', !active);
            btn.classList.toggle('text-gray-700', !active);
        });
        const allBtn = document.getElementById('batchPresetAll');
        if (allBtn) {
            const allActive = limitRaw === '';
            allBtn.classList.toggle('border-primary-500', allActive);
            allBtn.classList.toggle('bg-primary-50', allActive);
            allBtn.classList.toggle('text-primary-800', allActive);
            allBtn.classList.toggle('border-dashed', !allActive);
            allBtn.classList.toggle('border-gray-300', !allActive);
        }
    }

    function updateRunSummary() {
        const target = document.getElementById('target')?.value || 'missing_address';
        const limitRaw = document.getElementById('limit')?.value?.trim();
        const limitLabel = limitRaw ? `${formatThNumber(limitRaw)} รายการ/รอบ` : 'ทั้งหมดในโหมดนี้';
        const text = `${targetShortLabels[target] || target} · ${limitLabel}`;
        ['runSummaryText', 'stickyRunSummary'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.textContent = text;
        });
    }

    function applyBatchLimit(limit) {
        const limitInput = document.getElementById('limit');
        if (limitInput) limitInput.value = limit === null ? '' : String(limit);
        updateBatchPresetHighlight();
        updateRunSummary();
    }

    document.querySelectorAll('.target-card').forEach((card) => {
        card.addEventListener('click', () => {
            setTarget(card.dataset.target);
            dryRunReadyForSave = false;
            sessionStorage.removeItem(dryRunSessionKey);
            updateDryRunCacheBanner(false, 0);
        });
    });

    document.querySelectorAll('.batch-preset').forEach((btn) => {
        btn.addEventListener('click', () => applyBatchLimit(parseInt(btn.dataset.limit || '50', 10)));
    });
    document.getElementById('batchPresetAll')?.addEventListener('click', () => applyBatchLimit(null));
    document.getElementById('limit')?.addEventListener('input', () => {
        updateBatchPresetHighlight();
        updateRunSummary();
    });

    setTarget(document.getElementById('target')?.value || 'missing_address');
    updateTargetCardCounts();
    applyBatchLimit(100);

    function updateStickyBar() {
        if (!stickyBar || !runPanel) return;
        const rect = runPanel.getBoundingClientRect();
        const show = rect.bottom < 72;
        stickyBar.classList.toggle('opacity-0', !show);
        stickyBar.classList.toggle('translate-y-full', !show);
        stickyBar.classList.toggle('pointer-events-none', !show);
    }
    window.addEventListener('scroll', updateStickyBar, { passive: true });
    window.addEventListener('resize', updateStickyBar);
    updateStickyBar();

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
        const init = await postJson(initUrl, collectPayload(execute));
        if (init.using_dry_run_cache) {
            setCoordProgress(0, init.message || 'ใช้ผล Dry run', `ทั้งหมด ${init.total ?? 0} รายการ · ไม่เรียก API`);
        } else {
            setCoordProgress(0, init.message || 'เริ่มงาน', `ทั้งหมด ${init.total ?? 0} รายการ`);
        }
        const jobId = init.job_id;
        while (true) {
            const step = await postJson(stepUrl, { job_id: jobId });
            setCoordProgress(step.progress ?? 0, step.message || 'กำลังดำเนินการ...', step.current_label || '');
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
        outputBadge.className = 'text-xs font-medium px-2 py-0.5 rounded-full bg-green-100 text-green-800';
        outputPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function setButtonsDisabled(disabled) {
        ['btnDryRun', 'btnExecute', 'btnDryRunSticky', 'btnExecuteSticky'].forEach((id) => {
            const btn = document.getElementById(id);
            if (btn) btn.disabled = disabled;
        });
    }

    async function runScript(execute) {
        if (execute) {
            const maxCalls = parseInt(document.getElementById('max_calls')?.value || '200', 10);
            const limitRaw = document.getElementById('limit')?.value?.trim();
            let cacheHint;
            if (dryRunReadyForSave && dryRunPreviewResolved > 0) {
                cacheHint = `บันทึก ${dryRunPreviewResolved.toLocaleString('th-TH')} รายการจาก Dry run (ไม่เรียก API)`;
            } else if (!limitRaw) {
                cacheHint = `ค้นหาและบันทึกจาก API (สูงสุด ${maxCalls.toLocaleString('th-TH')} รายการ/รอบ)`;
            } else {
                cacheHint = `ค้นหาและบันทึกไม่เกิน ${Math.min(parseInt(limitRaw, 10), maxCalls).toLocaleString('th-TH')} รายการ`;
            }
            const ok = await Swal.fire({
                title: 'ยืนยันบันทึก',
                text: cacheHint,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#2563eb',
                confirmButtonText: 'บันทึก',
                cancelButtonText: 'ยกเลิก',
            });
            if (!ok.isConfirmed) return;
        }

        setButtonsDisabled(true);
        const modeLabel = execute
            ? (dryRunReadyForSave ? 'กำลังบันทึกจาก Dry run' : 'กำลังค้นหาและบันทึก')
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
                    const addressFilled = step.stats?.address_filled ?? 0;
                    let resultText = !execute
                        ? 'ตรวจตัวอย่างแล้ว — กดบันทึกเมื่อพร้อม'
                        : addressFilled > 0
                            ? `บันทึก ${formatThNumber(updatedCount)} รายการ · ที่อยู่ ${formatThNumber(addressFilled)} รายการ`
                            : filledNewCount > 0
                                ? `เติมพิกัดใหม่ ${formatThNumber(filledNewCount)} รายการ`
                                : updatedCount > 0 ? `บันทึก ${formatThNumber(updatedCount)} รายการ` : 'ไม่มีรายการใหม่ที่บันทึก';
                    await Swal.fire({
                        icon: (updatedCount > 0 || !execute) ? 'success' : 'warning',
                        title: step.message || 'เสร็จสิ้น',
                        text: resultText,
                        timer: execute && updatedCount > 0 ? 3000 : undefined,
                        showConfirmButton: !execute || updatedCount === 0,
                    });
                } catch (e) {
                    Swal.close();
                    outputPanel.classList.remove('hidden');
                    outputText.textContent = e.message || 'เกิดข้อผิดพลาด';
                    outputBadge.textContent = 'ผิดพลาด';
                    outputBadge.className = 'text-xs font-medium px-2 py-0.5 rounded-full bg-red-100 text-red-800';
                    await Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: e.message || 'เกิดข้อผิดพลาด' });
                } finally {
                    setButtonsDisabled(false);
                }
            },
        });
    }

    const scheduleEnabled = document.getElementById('scheduleEnabled');
    const scheduleFields = document.getElementById('scheduleFields');
    const scheduleTimesList = document.getElementById('scheduleTimesList');

    function normalizeScheduleTimeInput(val) {
        if (typeof window.tesNormalizeTimeInput === 'function') return window.tesNormalizeTimeInput(val);
        const s = (val || '').trim();
        if (s === '') return '';
        let m = s.match(/^(\d{1,2})\s*:\s*(\d{2})$/);
        if (m) {
            const h = parseInt(m[1], 10), min = parseInt(m[2], 10);
            if (h >= 0 && h <= 23 && min >= 0 && min <= 59) return String(h).padStart(2, '0') + ':' + String(min).padStart(2, '0');
            return null;
        }
        m = s.match(/^(\d{2})(\d{2})$/);
        if (m) {
            const h = parseInt(m[1], 10), min = parseInt(m[2], 10);
            if (h >= 0 && h <= 23 && min >= 0 && min <= 59) return String(h).padStart(2, '0') + ':' + String(min).padStart(2, '0');
            return null;
        }
        return null;
    }

    function bindScheduleTimeInput(input) {
        if (!input || input.dataset.scheduleTimeBound) return;
        input.dataset.scheduleTimeBound = '1';
        input.addEventListener('blur', () => {
            const raw = input.value.trim();
            if (raw === '') { input.classList.remove('border-red-500'); return; }
            const normalized = normalizeScheduleTimeInput(raw);
            if (normalized === null) input.classList.add('border-red-500');
            else { input.value = normalized; input.classList.remove('border-red-500'); }
        });
    }

    function collectScheduleTimes() {
        const times = [];
        let hasInvalid = false;
        document.querySelectorAll('.schedule-time-input').forEach((el) => {
            const raw = el.value.trim();
            if (raw === '') return;
            const normalized = normalizeScheduleTimeInput(raw);
            if (normalized === null) { el.classList.add('border-red-500'); hasInvalid = true; }
            else { el.value = normalized; el.classList.remove('border-red-500'); times.push(normalized); }
        });
        if (hasInvalid) throw new Error('รูปแบบเวลาไม่ถูกต้อง — ใช้ 24 ชม. เช่น 09:00');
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
        input.type = 'text'; input.maxLength = 5; input.inputMode = 'numeric'; input.autocomplete = 'off';
        input.placeholder = '09:00'; input.value = value;
        input.className = 'schedule-time-input w-[4.5rem] border-0 bg-transparent p-1 font-mono text-sm focus:ring-0';
        const removeBtn = document.createElement('button');
        removeBtn.type = 'button'; removeBtn.className = 'schedule-time-remove text-gray-400 hover:text-red-600 px-1';
        removeBtn.title = 'ลบ'; removeBtn.innerHTML = '<i class="fas fa-times"></i>';
        row.appendChild(input); row.appendChild(removeBtn);
        scheduleTimesList.appendChild(row);
        bindScheduleTimeInput(input);
        bindScheduleTimeRemove(removeBtn);
    }

    document.querySelectorAll('.schedule-time-input').forEach(bindScheduleTimeInput);
    document.querySelectorAll('.schedule-time-remove').forEach(bindScheduleTimeRemove);
    document.getElementById('btnAddScheduleTime')?.addEventListener('click', () => addScheduleTimeRow());
    scheduleEnabled?.addEventListener('change', () => {
        if (scheduleFields) scheduleFields.classList.toggle('opacity-60', !scheduleEnabled.checked);
    });

    document.getElementById('btnSaveSchedule')?.addEventListener('click', async () => {
        const btn = document.getElementById('btnSaveSchedule');
        btn.disabled = true;
        try {
            const times = collectScheduleTimes();
            const res = await fetch(scheduleUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    enabled: scheduleEnabled?.checked ? 1 : 0,
                    times,
                    provider: document.getElementById('provider')?.value || 'auto',
                    limit_per_run: parseInt(document.getElementById('scheduleLimit')?.value || '30', 10),
                    max_calls: parseInt(document.getElementById('scheduleMaxCalls')?.value || '30', 10),
                    sleep_ms: parseInt(document.getElementById('scheduleSleep')?.value || '500', 10),
                    target: document.getElementById('scheduleTarget')?.value || 'missing_address',
                    include_inactive: document.getElementById('scheduleIncludeInactive')?.checked ? 1 : 0,
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success) throw new Error(data.message || 'บันทึกตารางไม่สำเร็จ');
            await Swal.fire({ icon: 'success', title: data.message || 'บันทึกแล้ว', timer: 2500, showConfirmButton: false });
        } catch (e) {
            await Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: e.message || 'เกิดข้อผิดพลาด' });
        } finally {
            btn.disabled = false;
        }
    });

    document.getElementById('btnDryRun')?.addEventListener('click', () => runScript(false));
    document.getElementById('btnExecute')?.addEventListener('click', () => runScript(true));
    document.getElementById('btnDryRunSticky')?.addEventListener('click', () => runScript(false));
    document.getElementById('btnExecuteSticky')?.addEventListener('click', () => runScript(true));

    if (dryRunReadyForSave && dryRunPreviewAvailable) {
        updateDryRunCacheBanner(true, dryRunPreviewResolved);
    } else if (dryRunPreviewAvailable && dryRunCacheBanner) {
        dryRunCacheBanner.classList.add('hidden');
    }
})();
</script>
@endpush
