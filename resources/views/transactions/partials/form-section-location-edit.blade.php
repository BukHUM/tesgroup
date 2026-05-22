<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <x-transaction-form-field label="โรงพยาบาล" icon="fa-hospital" :required="true" for="hospital_search">
        <div class="relative">
            <input type="text" id="hospital_search" name="hospital_search"
                   class="{{ $fc }} pr-9 @error('hospital_id') border-red-500 @enderror"
                   placeholder="พิมพ์ค้นหาหรือคลิกเลือกโรงพยาบาลในสาย..." autocomplete="off" disabled>
            <input type="hidden" id="hospital_id" name="hospital_id" value="{{ $txv('hospital_id') }}" required>
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                <i class="fas fa-search text-sm"></i>
            </span>
            <div id="hospital_dropdown" class="absolute z-50 mt-1 hidden max-h-80 w-full overflow-x-hidden overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-sm text-gray-600">
                    <button type="button" id="hospital_clear_choice" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                        <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกโรงพยาบาล
                    </button>
                </div>
                <div id="hospital_suggestions"></div>
            </div>
        </div>
        <p id="hospital_route_hint" class="{{ $fh }} mt-1.5 hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-amber-950">
            <i class="fas fa-info-circle mr-1"></i>กรุณาเลือกสายงานก่อน
        </p>
        @error('hospital_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </x-transaction-form-field>

    <x-transaction-form-field label="โรงกำจัดมูลฝอย" icon="fa-industry" :required="true" for="factory_search">
        <div class="relative">
            <input type="text" id="factory_search" name="factory_search"
                   class="{{ $fc }} pr-9 @error('factory_id') border-red-500 @enderror"
                   placeholder="พิมพ์ค้นหาหรือคลิกเลือกโรงกำจัดในภูมิภาค..." autocomplete="off" disabled>
            <input type="hidden" id="factory_id" name="factory_id" value="{{ $txv('factory_id') }}" required>
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                <i class="fas fa-search text-sm"></i>
            </span>
            <div id="factory_dropdown" class="absolute z-50 mt-1 hidden max-h-80 w-full overflow-x-hidden overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-sm text-gray-600">
                    <button type="button" id="factory_clear_choice" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                        <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกโรงกำจัด
                    </button>
                </div>
                <div id="factory_suggestions"></div>
            </div>
        </div>
        <p id="factory_route_hint" class="{{ $fh }} mt-1.5 hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-amber-950">
            <i class="fas fa-info-circle mr-1"></i>กรุณาเลือกสายงานก่อน (เพื่อระบุภูมิภาคสำหรับโรงกำจัด)
        </p>
        @error('factory_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </x-transaction-form-field>
</div>

<div id="hospital_workflow_block" class="mt-6 hidden space-y-6">
    <div id="hospital_contract_panel" class="hidden rounded-lg border border-emerald-100 bg-emerald-50/60 px-4 py-3 text-sm text-emerald-950">
        <div class="font-semibold text-emerald-900"><i class="fas fa-hospital mr-1"></i><span id="hospital_contract_name">—</span></div>
        <div id="hospital_contract_times_line" class="mt-1 text-emerald-800"></div>
        <div id="hospital_contract_period_line" class="mt-1 text-emerald-800"></div>
        <div id="hospital_contract_strict_line" class="mt-1 hidden text-xs font-semibold text-red-700"></div>
        <div id="hospital_contract_schedule_line" class="mt-1 whitespace-pre-wrap text-xs text-emerald-800"></div>
        <button type="button" id="btn_apply_hospital_times" class="mt-3 inline-flex items-center rounded-md bg-emerald-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-800">
            <i class="fas fa-arrow-down mr-1"></i>นำเวลาเข้า–ออกจากข้อมูลโรงพยาบาล
        </button>
    </div>

    <div id="tx_round_times_block" class="rounded-lg border border-gray-100 bg-gray-50/50 p-4">
        <p class="mb-4 flex items-center gap-1.5 text-sm font-medium text-emerald-800">
            <i class="fas fa-clock text-xs"></i>เวลาตามแผน / เช็คอินจริง (รอบนี้)
        </p>
        @include('partials.form-time-fields', [
            'fc' => $fc,
            'fl' => 'mb-1.5 block text-sm font-medium text-gray-500',
            'fh' => $fh,
            'fe' => $fe,
            'fg' => 'gap-6',
            'timeInLabel' => 'เวลาเข้าเก็บขน',
            'timeOutLabel' => 'เวลาออก',
            'timeInRequired' => true,
            'timeInValue' => $txv('time_in'),
            'timeOutValue' => $txv('time_out'),
        ])
        <p id="hospital_times_source_hint" class="{{ $fh }} mt-2 hidden text-emerald-800"></p>
    </div>
</div>
