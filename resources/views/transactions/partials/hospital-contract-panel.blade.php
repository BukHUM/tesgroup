<div id="hospital_contract_panel" class="hidden rounded-xl border border-emerald-200/90 bg-gradient-to-br from-emerald-50/90 via-white to-white px-4 py-4 text-sm shadow-sm ring-1 ring-emerald-100/80">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <p class="min-w-0 font-semibold text-emerald-950">
            <i class="fas fa-hospital mr-1.5 text-emerald-700" aria-hidden="true"></i>
            <span id="hospital_contract_name">—</span>
        </p>
        <span id="hospital_contract_strict_badge"
              class="hidden inline-flex shrink-0 items-center rounded-full border border-red-300 bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-800">
            <i class="fas fa-circle-exclamation mr-1 text-red-600" aria-hidden="true"></i>เข้าตามเวลาที่กำหนดเท่านั้น
        </span>
    </div>

    <p id="hospital_contract_period_line" class="mt-2 flex flex-wrap items-center gap-1.5 text-xs text-gray-600"></p>

    <div id="hospital_contract_legacy_times" class="mt-2 hidden rounded-lg border border-emerald-100 bg-white/80 px-3 py-2">
        <p class="text-xs font-medium text-gray-500">เวลาเข้า–ออกในข้อมูลลูกค้า (ทุกวัน)</p>
        <p id="hospital_contract_legacy_times_text" class="mt-0.5 font-mono text-sm font-semibold text-emerald-900"></p>
    </div>

    <div id="hospital_contract_schedule_area" class="mt-3 hidden">
        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-emerald-800/90">ตารางเข้าเก็บขน</p>
        <div id="hospital_contract_schedule_content"></div>
    </div>

    <p id="hospital_contract_empty_schedule" class="mt-2 hidden text-xs text-gray-500">
        <i class="fas fa-clock mr-1 text-gray-400"></i>ไม่ได้กำหนดตารางเวลาเข้าเก็บขน
    </p>

    @isset($showApplyTimesButton)
        @if($showApplyTimesButton)
            <button type="button" id="btn_apply_hospital_times"
                    class="mt-3 inline-flex items-center rounded-md bg-emerald-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-800">
                <i class="fas fa-arrow-down mr-1"></i>นำเวลาเข้า–ออกจากข้อมูลโรงพยาบาล
            </button>
        @endif
    @endisset
</div>
