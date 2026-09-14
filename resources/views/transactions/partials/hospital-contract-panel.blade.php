<div id="hospital_contract_panel" class="hidden rounded-xl border border-emerald-200/90 bg-gradient-to-br from-emerald-50/90 via-white to-white px-4 py-4 text-sm shadow-sm ring-1 ring-emerald-100/80">
    @php
        $allowPortalDeferRaw = old(
            'allow_portal_defer',
            isset($txv) && is_callable($txv) ? $txv('allow_portal_defer', 0) : 0
        );
        $allowPortalDeferChecked = in_array((string) $allowPortalDeferRaw, ['1', 'true'], true)
            || $allowPortalDeferRaw === true
            || $allowPortalDeferRaw === 1;
    @endphp
    <div class="flex flex-wrap items-start justify-between gap-2">
        <p class="min-w-0 font-semibold text-emerald-950">
            <i class="fas fa-hospital mr-1.5 text-emerald-700" aria-hidden="true"></i>
            <span id="hospital_contract_name">—</span>
        </p>
        <div class="flex flex-wrap items-center justify-end gap-2">
            <span id="hospital_contract_strict_badge"
                  class="hidden shrink-0 rounded-full border border-red-300 bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-800">
                <span class="inline-flex items-center">
                    <i class="fas fa-circle-exclamation mr-1 text-red-600" aria-hidden="true"></i>เข้าตามเวลาที่กำหนดเท่านั้น
                </span>
            </span>
            <div id="hospital_contract_strict_choice"
                 class="hidden shrink-0 rounded-full border border-red-200 bg-red-50/90 px-2.5 py-1">
                <input type="hidden" name="collection_schedule_strict" value="0" disabled id="hospital_contract_strict_hidden">
                <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-red-900">
                    <input type="checkbox"
                           name="collection_schedule_strict"
                           value="1"
                           id="hospital_contract_strict_checkbox"
                           class="h-3.5 w-3.5 rounded border-red-400 text-red-600 focus:ring-red-500"
                           disabled
                           @checked(old('collection_schedule_strict'))>
                    <i class="fas fa-circle-exclamation text-red-600" aria-hidden="true"></i>
                    <span>เข้าตามเวลาที่กำหนดเท่านั้น</span>
                </label>
            </div>
            <div class="shrink-0 rounded-full border border-amber-200 bg-amber-50/90 px-2.5 py-1">
                <input type="hidden" name="allow_portal_defer" value="0">
                <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-amber-950"
                       title="พนักงานหน้างานเช็คเอาท์ไปงานถัดไปได้ โดยลูกค้ามายืนยันในพอร์ทัลทีหลัง">
                    <input type="checkbox"
                           id="allow_portal_defer"
                           name="allow_portal_defer"
                           value="1"
                           class="h-3.5 w-3.5 rounded border-amber-400 text-amber-600 focus:ring-amber-500"
                           @checked($allowPortalDeferChecked)>
                    <i class="fas fa-clock text-amber-700" aria-hidden="true"></i>
                    <span>อนุญาตให้ยืนยันผ่านพอร์ทัลทีหลัง</span>
                </label>
            </div>
        </div>
    </div>
    @error('allow_portal_defer')
        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
    @enderror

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
