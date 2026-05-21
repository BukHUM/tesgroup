<p class="{{ $fh }} mb-5">เลือกโรงพยาบาลก่อน จากนั้นกำหนดเวลาเข้า–ออกและรอบทำซ้ำ (ถ้ามี)</p>

<div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
    <div class="min-w-0">
        <div class="{{ $flSlot }}">
            <label for="hospital_search" class="{{ $flInSlot }}">โรงพยาบาล <span class="text-red-500">*</span></label>
        </div>
        <div class="relative">
            <input type="text" id="hospital_search" name="hospital_search"
                   class="{{ $fc }} pr-9 @error('hospital_id') border-red-500 @enderror"
                   placeholder="พิมพ์ค้นหาหรือคลิกเลือกโรงพยาบาลในสาย..." autocomplete="off" disabled>
            <input type="hidden" id="hospital_id" name="hospital_id" value="{{ old('hospital_id') }}" required>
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
        <p id="hospital_route_hint" class="{{ $fh }} mt-1.5 hidden rounded-md border border-amber-300 bg-amber-100 px-3 py-2 text-amber-950">
            <i class="fas fa-info-circle mr-1"></i>กรุณาเลือกสายงานก่อน จึงจะค้นหาโรงพยาบาลในสายนั้นได้
        </p>
        @error('hospital_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex min-w-0 flex-col gap-5">
        <div>
            <div class="{{ $flSlot }}">
                <label for="factory_search" class="{{ $flInSlot }}">โรงกำจัด <span class="text-red-500">*</span></label>
            </div>
            <div class="relative">
                <input type="text" id="factory_search" name="factory_search"
                       class="{{ $fc }} pr-9 @error('factory_id') border-red-500 @enderror"
                       placeholder="พิมพ์ค้นหาหรือคลิกเลือกโรงกำจัดในภูมิภาค..." autocomplete="off" disabled>
                <input type="hidden" id="factory_id" name="factory_id" value="{{ old('factory_id') }}" required>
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
            <p id="factory_route_hint" class="{{ $fh }} mt-1.5 hidden rounded-md border border-amber-300 bg-amber-100 px-3 py-2 text-amber-950">
                <i class="fas fa-info-circle mr-1"></i>กรุณาเลือกสายงานก่อน จึงจะเลือกโรงกำจัดในภูมิภาคนั้นได้
            </p>
            @error('factory_id')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="{{ $flSlot }}">
                <label for="waste_type_id" class="{{ $flInSlot }}">ประเภทขยะ <span class="text-red-500">*</span></label>
            </div>
            <select id="waste_type_id" name="waste_type_id"
                    class="{{ $fc }} @error('waste_type_id') border-red-500 @enderror" required>
                <option value="">เลือกประเภทขยะ</option>
                @foreach($wasteTypes as $wasteType)
                    <option value="{{ $wasteType->id }}" {{ old('waste_type_id') == $wasteType->id ? 'selected' : '' }}>
                        {{ $wasteType->waste_name }}
                    </option>
                @endforeach
            </select>
            @error('waste_type_id')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>

<div id="hospital_workflow_block" class="mt-5 hidden space-y-5 rounded-lg border border-emerald-200 bg-white/60 p-4">
    <div id="hospital_contract_panel" class="hidden rounded-md border border-emerald-300 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-950">
        <div class="font-semibold text-emerald-900"><i class="fas fa-hospital mr-1"></i><span id="hospital_contract_name">—</span></div>
        <div id="hospital_contract_times_line" class="mt-1 text-emerald-800"></div>
        <div id="hospital_contract_period_line" class="mt-1 text-emerald-800"></div>
        <div id="hospital_contract_strict_line" class="mt-1 hidden text-xs font-semibold text-red-700"></div>
        <div id="hospital_contract_schedule_line" class="mt-1 whitespace-pre-wrap text-xs text-emerald-800"></div>
    </div>

    <div id="tx_round_times_block" class="border-t border-emerald-100 pt-4">
        <p class="{{ $fh }} mb-3"><i class="fas fa-clock mr-1"></i>เวลาเข้า–ออกเก็บขนรอบนี้ <span class="text-gray-500">(ดึงจากโรงพยาบาลอัตโนมัติถ้ามี)</span></p>
        @include('partials.form-time-fields', [
            'fc' => $fc,
            'fl' => $fl,
            'fh' => $fh,
            'fe' => $fe,
            'timeInLabel' => 'เวลาเข้าเก็บขน',
            'timeOutLabel' => 'เวลาออก',
            'timeInRequired' => true,
            'timeInValue' => old('time_in'),
            'timeOutValue' => old('time_out'),
        ])
        <p id="hospital_times_source_hint" class="{{ $fh }} mt-2 hidden text-emerald-800"></p>
    </div>

    <div id="recurrence_block" class="border-t border-emerald-100 pt-4">
        <div class="flex flex-wrap items-start gap-3">
            <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-800">
                <input type="checkbox" id="repeat_enabled" name="repeat_enabled" value="1"
                       class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                       {{ old('repeat_enabled') ? 'checked' : '' }}>
                สร้างรายการซ้ำล่วงหน้า (ถึงวันที่กำหนด)
            </label>
        </div>
        <p class="{{ $fh }} mt-1">ใช้เมื่อมีสัญญาเก็บขนต่อเนื่อง — ระบบจะสร้างรายการตามรอบที่เลือก ไม่เกินวันสิ้นสุดสัญญาของโรงพยาบาล</p>

        <div id="recurrence_fields" class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2 {{ old('repeat_enabled') ? '' : 'hidden' }}">
            <div>
                <div class="{{ $flSlot }}">
                    <label for="repeat_frequency" class="{{ $flInSlot }}">ความถี่</label>
                </div>
                <select id="repeat_frequency" name="repeat_frequency" class="{{ $fc }} @error('repeat_frequency') border-red-500 @enderror">
                    <option value="weekly" {{ old('repeat_frequency', 'weekly') === 'weekly' ? 'selected' : '' }}>ทุกสัปดาห์ (วันเดียวกับวันที่เข้าเก็บขน)</option>
                    <option value="biweekly" {{ old('repeat_frequency') === 'biweekly' ? 'selected' : '' }}>ทุก 2 สัปดาห์</option>
                    <option value="monthly" {{ old('repeat_frequency') === 'monthly' ? 'selected' : '' }}>ทุกเดือน (วันที่เดียวกัน)</option>
                    <option value="daily" {{ old('repeat_frequency') === 'daily' ? 'selected' : '' }}>ทุกวัน</option>
                    <option value="flexible" {{ old('repeat_frequency') === 'flexible' ? 'selected' : '' }}>การตั้งค่าแบบยืดหยุ่น (เลือกวัน–เวลาเอง)</option>
                </select>
                @error('repeat_frequency')
                    <p class="{{ $fe }}">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <div class="{{ $flSlot }}">
                    <label for="repeat_until" class="{{ $flInSlot }}">ทำซ้ำถึงวันที่</label>
                </div>
                <input type="date" id="repeat_until" name="repeat_until" value="{{ old('repeat_until') }}"
                       class="{{ $fc }} @error('repeat_until') border-red-500 @enderror">
                <p id="repeat_contract_cap" class="{{ $fh }} mt-1.5"></p>
                @error('repeat_until')
                    <p class="{{ $fe }}">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <div id="recurrence_flexible_panel" class="{{ old('repeat_frequency') === 'flexible' && old('repeat_enabled') ? '' : 'hidden' }}">
            @include('transactions.partials.recurrence-flexible-schedule')
        </div>
        <p id="recurrence_flexible_times_note" class="{{ $fh }} mt-2 hidden text-violet-800">
            <i class="fas fa-info-circle mr-1"></i>เมื่อใช้การตั้งค่าแบบยืดหยุ่น เวลาเข้า–ออกของแต่ละรายการจะมาจากตารางด้านล่าง (ช่องเวลาด้านบนใช้เมื่อไม่ทำซ้ำหรือความถี่อื่น)
        </p>
        <p id="repeat_preview" class="mt-2 hidden rounded-md border border-violet-200 bg-violet-50 px-3 py-2 text-sm text-violet-900"></p>
        @error('repeat_batch')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
