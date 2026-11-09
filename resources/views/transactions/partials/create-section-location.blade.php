@php
    $txModel = $transaction ?? null;
    $deliveryMode = old('delivery_mode', $txModel->delivery_mode ?? 'direct');
    $transferFactoryId = old('transfer_factory_id', $txModel->transfer_factory_id ?? '');
@endphp
@if (\App\Support\SchemaCache::hasColumn('tb_transaction', 'delivery_mode'))
<div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2">
    <x-transaction-form-field label="วิธีส่งของ" icon="fa-route" :required="true" for="delivery_mode">
        <select id="delivery_mode" name="delivery_mode" class="{{ $fc }}">
            <option value="direct" @selected($deliveryMode === 'direct')>ส่งตรงโรงกำจัด</option>
            <option value="via_transfer" @selected($deliveryMode === 'via_transfer')>พักที่ศูนย์ขนถ่าย</option>
        </select>
        <p class="{{ $fh }} mt-1.5">พักศูนย์ = ลงของที่ศูนย์โดยไม่ชั่ง แล้วรวมขึ้นพ่วงส่งโรงอื่น (มักคนละวัน) · ทีมงานถัดไป (ทีมลาก) ไม่ได้เลือกในหน้านี้ — เลือกตอนสร้างเที่ยวส่งต่อที่เมนู "คิวศูนย์พัก/ขนถ่าย"</p>
    </x-transaction-form-field>
    @include('transactions.partials.transfer-factory-picker')
</div>
@endif

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <x-transaction-form-field label="โรงพยาบาล" icon="fa-hospital" :required="true" for="hospital_search">
        <div class="relative">
            <input type="text" id="hospital_search" name="hospital_search"
                   class="{{ $fc }} pr-9 @error('hospital_id') border-red-500 @enderror"
                   placeholder="พิมพ์ค้นหาหรือคลิกเลือกโรงพยาบาลในสาย..." autocomplete="off" disabled>
            <input type="hidden" id="hospital_id" name="hospital_id" value="{{ old('hospital_id', $prefillHospitalId ?? '') }}" required>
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

    <div>
    <div id="destination_factory_block">
    <x-transaction-form-field label="โรงกำจัดมูลฝอย" icon="fa-industry" :required="true" for="factory_search">
        <div class="relative">
            <input type="text" id="factory_search" name="factory_search"
                   class="{{ $fc }} pr-9 @error('factory_id') border-red-500 @enderror"
                   placeholder="พิมพ์ค้นหาหรือคลิกเลือกโรงกำจัด..." autocomplete="off" disabled>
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
        <p id="factory_route_hint" class="{{ $fh }} mt-1.5 hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-amber-950">
            <i class="fas fa-info-circle mr-1"></i>กรุณาเลือกโรงพยาบาลก่อน
        </p>
        @error('factory_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </x-transaction-form-field>
    </div>
    <p id="destination_factory_deferred" class="mt-7 hidden rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-sm text-sky-950">
        <i class="fas fa-info-circle mr-1"></i>โหมดพักศูนย์ขนถ่ายไม่ได้เลือกโรงกำจัดปลายทางตรงนี้ — ระบุตอนสร้างรายการส่งต่อ
    </p>
    </div>
</div>

<div id="hospital_workflow_block" class="mt-6 hidden space-y-6">
    @include('transactions.partials.hospital-contract-panel')

    <div id="tx_round_times_block" class="rounded-lg border border-gray-100 bg-gray-50/50 p-4">
        <div class="mb-4">
            <p class="flex items-center gap-1.5 text-sm font-medium text-emerald-800">
                <i class="fas fa-clock text-xs" aria-hidden="true"></i>เวลาตามแผน (รอบนี้)
            </p>
            <p class="{{ $fh }} mt-1">เวลาเข้า–ออกตามแผนงาน ไม่ใช่เวลาเช็คอินจริงจากหน้างาน (รายงานใช้เวลาที่พนักงานเช็คอินจริง)</p>
        </div>
        @include('partials.form-time-fields', [
            'fc' => $fc,
            'fl' => 'mb-1.5 block text-sm font-medium text-gray-500',
            'fh' => $fh,
            'fe' => $fe,
            'fg' => 'gap-6',
            'timeInLabel' => 'เวลาเข้าเก็บขน',
            'timeOutLabel' => 'เวลาออก',
            'timeInRequired' => (bool) old('collection_schedule_strict'),
            'timeInValue' => old('time_in'),
            'timeOutValue' => old('time_out'),
        ])
        <p id="hospital_times_source_hint" class="{{ $fh }} mt-2 hidden text-emerald-800"></p>
    </div>

    <div id="recurrence_block" class="rounded-lg border border-gray-100 bg-gray-50/50 p-4">
        <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-800">
            <input type="checkbox" id="repeat_enabled" name="repeat_enabled" value="1"
                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                   {{ old('repeat_enabled') ? 'checked' : '' }}>
            สร้างรายการซ้ำล่วงหน้า
        </label>
        <p class="{{ $fh }} mt-1">สร้างหลายรายการตามความถี่ ไม่เกินวันสิ้นสุดสัญญาโรงพยาบาล</p>

        <div id="recurrence_fields" class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2 {{ old('repeat_enabled') ? '' : 'hidden' }}">
            <x-transaction-form-field label="ความถี่" icon="fa-redo" for="repeat_frequency">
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
            </x-transaction-form-field>

            <x-transaction-form-field label="ทำซ้ำถึงวันที่" icon="fa-calendar-check" for="repeat_until_display">
                @php
                    $repeatUntilIso = old('repeat_until');
                    $repeatUntilDisplay = $repeatUntilIso
                        ? \Carbon\Carbon::parse($repeatUntilIso)->format('d/m/Y')
                        : '';
                @endphp
                <div class="relative">
                    <input type="text" id="repeat_until_display" value="{{ $repeatUntilDisplay }}"
                           autocomplete="off" placeholder="เลือกวันที่"
                           class="{{ $fc }} pr-9 @error('repeat_until') border-red-500 @enderror">
                    <input type="hidden" id="repeat_until" name="repeat_until" value="{{ $repeatUntilIso }}">
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 text-xs">
                        <i class="fas fa-calendar-alt"></i>
                    </span>
                </div>
                <p id="repeat_contract_cap" class="{{ $fh }}"></p>
                @error('repeat_until')
                    <p class="{{ $fe }}">{{ $message }}</p>
                @enderror
            </x-transaction-form-field>
        </div>

        <div id="recurrence_flexible_panel" class="{{ old('repeat_frequency') === 'flexible' && old('repeat_enabled') ? 'mt-4' : 'hidden' }}">
            <p id="hospital_recurrence_schedule_note" class="{{ $fh }} mb-3 hidden rounded-lg border border-emerald-200 bg-emerald-50/90 px-3 py-2 text-emerald-950">
                <i class="fas fa-hospital mr-1 text-emerald-700"></i>
                <span id="hospital_recurrence_schedule_note_text">ดึงตารางเข้าเก็บจากข้อมูลโรงพยาบาลแล้ว — ปรับได้ก่อนสร้างรายการซ้ำ</span>
            </p>
            @include('transactions.partials.recurrence-flexible-schedule')
        </div>
        <p id="recurrence_flexible_times_note" class="{{ $fh }} mt-2 hidden rounded-lg border border-violet-100 bg-violet-50/80 px-3 py-2 text-violet-900">
            <i class="fas fa-info-circle mr-1"></i>เวลาแต่ละรายการมาจากตารางวัน–เวลาด้านล่าง (เลือกความถี่ «แบบยืดหยุ่น»)
        </p>
        <p id="repeat_preview" class="mt-2 hidden rounded-lg border border-violet-200 bg-violet-50 px-3 py-2 text-sm text-violet-900"></p>
        @error('repeat_batch')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
