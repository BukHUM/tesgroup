@php
    $lockedHospitalName = $transaction->hospital->hospital_name ?? 'ไม่ระบุโรงพยาบาล';
    $deliveryMode = old('delivery_mode', $transaction->delivery_mode ?? 'direct');
    $transferFactoryId = old('transfer_factory_id', $transaction->transfer_factory_id ?? '');
@endphp
@if (\App\Support\SchemaCache::hasColumn('tb_transaction', 'delivery_mode'))
<div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2">
    <x-transaction-form-field label="วิธีส่งของ" icon="fa-route" :required="true" for="delivery_mode">
        <select id="delivery_mode" name="delivery_mode" class="{{ $fc }}">
            <option value="direct" @selected($deliveryMode === 'direct')>ส่งตรงโรงกำจัด</option>
            <option value="via_transfer" @selected($deliveryMode === 'via_transfer')>พักที่ศูนย์ขนถ่าย</option>
        </select>
        <p class="{{ $fh }} mt-1.5">ทีมงานถัดไป (ทีมลาก) เลือกตอนสร้างเที่ยวส่งต่อที่เมนู "คิวศูนย์พัก/ขนถ่าย"</p>
    </x-transaction-form-field>
    @include('transactions.partials.transfer-factory-picker')
</div>
@endif
<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <x-transaction-form-field label="โรงพยาบาล" icon="fa-hospital" :required="true" for="hospital_search">
        <div class="relative">
            <input type="text" id="hospital_search"
                   value="{{ $lockedHospitalName }}"
                   readonly
                   tabindex="-1"
                   aria-readonly="true"
                   class="{{ $fc }} cursor-not-allowed border-gray-200 bg-gray-50 pr-9 text-gray-800"
                   autocomplete="off">
            <input type="hidden" id="hospital_id" name="hospital_id" value="{{ $txv('hospital_id') }}" required>
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                <i class="fas fa-lock text-sm" title="ไม่สามารถเปลี่ยนโรงพยาบาลได้"></i>
            </span>
        </div>
        <p class="{{ $fh }} mt-1.5 text-gray-500">
            <i class="fas fa-info-circle mr-1"></i>ไม่สามารถเปลี่ยนโรงพยาบาลได้เมื่อแก้ไขรายการ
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
    @include('transactions.partials.hospital-contract-panel', ['showApplyTimesButton' => true])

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
            'timeInRequired' => (bool) old(
                'collection_schedule_strict',
                $transaction->hospital->collection_schedule_strict ?? false
            ),
            'timeInValue' => $txv('time_in'),
            'timeOutValue' => $txv('time_out'),
        ])
        <p id="hospital_times_source_hint" class="{{ $fh }} mt-2 hidden text-emerald-800"></p>
    </div>
</div>
