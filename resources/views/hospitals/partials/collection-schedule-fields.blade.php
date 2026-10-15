@php
    use App\Support\HospitalCollectionSchedule;

    $hospital = $hospital ?? null;
    $flSm = $flSm ?? 'mb-2 block text-xs font-medium text-gray-600';
    $fh = $fh ?? 'mt-3 text-[11px] leading-relaxed text-gray-500';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $scheduleFromOld = HospitalCollectionSchedule::fromJsonString(old('collection_schedule_json'));
    $scheduleForForm = HospitalCollectionSchedule::forForm(
        $scheduleFromOld ?? (is_array($hospital->collection_schedule ?? null) ? $hospital->collection_schedule : null)
    );
    $scheduleStrict = (bool) old('collection_schedule_strict', $hospital->collection_schedule_strict ?? false);
@endphp

<div id="collection-schedule-builder" class="rounded-lg border border-violet-100 bg-white/70 p-4 sm:p-5">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-gray-800">
                เวลาเข้าเก็บขน <span class="font-normal text-gray-400">(ไม่บังคับ)</span>
            </p>
            <p class="mt-1 text-[11px] leading-relaxed text-gray-500">24 ชม. — กำหนดวันและช่วงเวลาแยกตามวัน</p>
        </div>
    </div>

    <div class="mb-4 rounded-lg border border-red-300 bg-red-50 px-3 py-3 shadow-sm ring-1 ring-red-200/80 sm:px-4">
        <input type="hidden" name="collection_schedule_strict" value="0">
        <label class="inline-flex cursor-pointer items-start gap-2.5">
            <input type="checkbox"
                   name="collection_schedule_strict"
                   value="1"
                   class="collection-schedule-strict mt-0.5 h-4 w-4 rounded border-red-400 text-red-600 focus:ring-red-500"
                   @checked($scheduleStrict)>
            <span class="min-w-0">
                <span class="flex items-center gap-1.5 text-sm font-semibold text-red-900">
                    <i class="fas fa-circle-exclamation text-red-600" aria-hidden="true"></i>
                    ต้องเข้าเก็บตามเวลาที่กำหนดเท่านั้น
                </span>
                <span class="mt-0.5 block text-[11px] leading-relaxed text-red-800/90">
                    เลือกได้เมื่อต้องการให้ทีมเข้าเก็บตามตารางด้านล่าง — ไม่บังคับต้องเลือก
                </span>
            </span>
        </label>
        <p id="collection_schedule_strict_hint"
           class="mt-2 hidden rounded-md border border-red-200 bg-white/70 px-2.5 py-2 text-[11px] leading-relaxed text-red-900">
            <i class="fas fa-info-circle mr-1 text-red-600"></i>
            เปิดตัวเลือกนี้แล้ว แต่ยังไม่ได้กำหนดตารางเวลา — แนะนำให้ระบุวันและช่วงเวลาด้านล่าง
        </p>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <span class="text-xs font-medium text-gray-600 w-full sm:w-auto">ตั้งค่าเร็ว:</span>
        <button type="button" data-schedule-preset="all"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
            ทุกวัน
        </button>
        <button type="button" data-schedule-preset="alternate"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
            วันเว้นวัน
        </button>
        <select id="collection_schedule_alternate_start"
                class="rounded-lg border border-gray-300 bg-white px-2 py-2 text-xs text-gray-700"
                title="เริ่มวันเว้นวันจาก">
            @foreach(HospitalCollectionSchedule::DAY_LABELS as $dayNum => $dayLabel)
                <option value="{{ $dayNum }}">เริ่ม {{ $dayLabel }}</option>
            @endforeach
        </select>
        <button type="button" data-schedule-preset="none"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
            ล้างการเลือกวัน
        </button>
    </div>

    <div class="space-y-3" id="collection_schedule_days">
        @foreach(HospitalCollectionSchedule::DAY_LABELS as $dayNum => $dayLabel)
            <div class="collection-schedule-day rounded-md border border-gray-200/90 bg-gray-50/50 px-3 py-3"
                 data-day="{{ $dayNum }}">
                <label class="collection-day-label inline-flex cursor-pointer items-center gap-1.5 text-sm font-medium text-gray-800">
                    <input type="checkbox"
                           class="collection-day-enabled rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                           data-day="{{ $dayNum }}">
                    <span>{{ $dayLabel }}</span>
                </label>
                <div class="collection-day-slots"></div>
                <button type="button"
                        class="collection-add-slot shrink-0 self-start rounded border border-dashed border-gray-300 px-2 py-1 text-[11px] font-medium text-gray-600 hover:border-primary-400 hover:text-primary-700 disabled:opacity-40"
                        data-day="{{ $dayNum }}"
                        disabled
                        title="เพิ่มช่วงเวลา">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        @endforeach
    </div>

    <p class="{{ $fh }}">
        รูปแบบ 24 ชม. — พิมพ์ตัวเลขอย่างเดียว (เช่น <span class="font-mono">0900</span>) ระบบค้าง <span class="font-mono">:</span> ให้อัตโนมัติ — บังคับเฉพาะ<strong>เวลาเข้า</strong>
    </p>

    <input type="hidden" name="collection_schedule_json" id="collection_schedule_json" value="">

    @error('collection_schedule')
        <div class="mt-4 space-y-2">
            @foreach($errors->get('collection_schedule') as $message)
                <p class="{{ $fe }}">{{ $message }}</p>
            @endforeach
        </div>
    @enderror
</div>

<x-csp-script type="application/json" id="collection_schedule_initial_data">@json($scheduleForForm)</x-csp-script>
