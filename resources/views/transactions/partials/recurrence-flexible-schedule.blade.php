@php
    use App\Support\HospitalCollectionSchedule;

    $fh = $fh ?? 'mt-1.5 text-sm leading-snug text-gray-500';
    $fe = $fe ?? 'mt-1 text-base text-red-600';
    $scheduleFromOld = HospitalCollectionSchedule::fromJsonString(old('repeat_schedule_json'));
    $scheduleForForm = HospitalCollectionSchedule::forForm($scheduleFromOld);
@endphp

<div id="tx-recurrence-schedule-builder" class="rounded-lg border border-violet-100 bg-white/70 p-4 sm:p-5">
    <p class="mb-1 text-sm font-medium text-gray-800">
        เวลาเข้าเก็บขน <span class="font-normal text-gray-400">(ตารางรายสัปดาห์)</span>
    </p>
    <p class="{{ $fh }} mb-4">24 ชม. — พิมพ์ตัวเลขอย่างเดียว (เช่น 0900 → 09:00) กำหนดวันและช่วงเวลาแยกตามวัน ระบบจะสร้างรายการซ้ำตามตารางนี้จนถึงวันสิ้นสุดที่กำหนด</p>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <span class="w-full text-xs font-medium text-gray-600 sm:w-auto">ตั้งค่าเร็ว:</span>
        <button type="button" data-tx-schedule-preset="all"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
            ทุกวัน
        </button>
        <button type="button" data-tx-schedule-preset="alternate"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
            วันเว้นวัน
        </button>
        <select id="tx_recurrence_schedule_alternate_start"
                class="rounded-lg border border-gray-300 bg-white px-2 py-2 text-xs text-gray-700"
                title="เริ่มวันเว้นวันจาก">
            @foreach(HospitalCollectionSchedule::DAY_LABELS as $dayNum => $dayLabel)
                <option value="{{ $dayNum }}">เริ่ม {{ $dayLabel }}</option>
            @endforeach
        </select>
        <button type="button" data-tx-schedule-preset="none"
                class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
            ล้างการเลือกวัน
        </button>
    </div>

    <div class="space-y-3" id="tx_recurrence_schedule_days">
        @foreach(HospitalCollectionSchedule::DAY_LABELS as $dayNum => $dayLabel)
            <div class="tx-collection-schedule-day collection-schedule-day rounded-md border border-gray-200/90 bg-gray-50/50 px-3 py-3"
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

    <p class="{{ $fh }} mt-3">
        รูปแบบ 24 ชม. — พิมพ์ตัวเลขอย่างเดียว (เช่น <span class="font-mono">0900</span>) ระบบค้าง <span class="font-mono">:</span> ให้อัตโนมัติ — บังคับเฉพาะ<strong>เวลาเข้า</strong>
    </p>

    <input type="hidden" name="repeat_schedule_json" id="repeat_schedule_json" value="">

    @error('repeat_schedule')
        <div class="mt-3 space-y-1">
            @foreach($errors->get('repeat_schedule') as $message)
                <p class="{{ $fe }}">{{ $message }}</p>
            @endforeach
        </div>
    @enderror
</div>

<x-csp-script type="application/json" id="tx_recurrence_schedule_initial_data">@json($scheduleForForm)</x-csp-script>
