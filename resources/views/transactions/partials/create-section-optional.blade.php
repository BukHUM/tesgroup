<button type="button" onclick="toggleOptionalInfo()"
        class="mb-4 flex w-full items-center justify-between rounded-lg border border-gray-200 bg-gray-50/80 px-3 py-2 text-left text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100">
    <span><i class="fas fa-chevron-down mr-2 text-gray-400" id="optional-info-icon-prefix"></i>แสดงฟิลด์เพิ่มเติม</span>
    <i id="optional-info-icon" class="fas fa-chevron-down text-gray-400 transition-transform duration-200"></i>
</button>

<div id="optional-info-content" class="hidden space-y-5">
    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        <x-transaction-form-field label="รหัสแผน (plan_id)" icon="fa-hashtag" for="plan_id">
            <input type="number" id="plan_id" name="plan_id" value="{{ $txv('plan_id') }}" min="0"
                   class="{{ $fc }} @error('plan_id') border-red-500 @enderror">
            @error('plan_id')<p class="{{ $fe }}">{{ $message }}</p>@enderror
        </x-transaction-form-field>

        <x-transaction-form-field label="กลุ่มแผน (plan_group)" icon="fa-layer-group" for="plan_group">
            <input type="text" id="plan_group" name="plan_group" value="{{ $txv('plan_group') }}" maxlength="40"
                   class="{{ $fc }} @error('plan_group') border-red-500 @enderror"
                   placeholder="เช่น PLAN1, FREQ_DAILY">
            @error('plan_group')<p class="{{ $fe }}">{{ $message }}</p>@enderror
        </x-transaction-form-field>
    </div>

    <x-transaction-form-field label="รหัสสัญญา" icon="fa-file-contract" for="contract_id">
        <input type="number" id="contract_id" name="contract_id" value="{{ $txv('contract_id') }}" min="0"
               class="{{ $fc }} @error('contract_id') border-red-500 @enderror">
        @error('contract_id')<p class="{{ $fe }}">{{ $message }}</p>@enderror
    </x-transaction-form-field>

    <x-transaction-form-field label="รหัสสัญญา TN" icon="fa-file-alt" for="tn_contract_id">
        <input type="number" id="tn_contract_id" name="tn_contract_id" value="{{ $txv('tn_contract_id') }}" min="0"
               class="{{ $fc }} @error('tn_contract_id') border-red-500 @enderror">
        @error('tn_contract_id')<p class="{{ $fe }}">{{ $message }}</p>@enderror
    </x-transaction-form-field>

    <x-transaction-form-field label="หมายเหตุ" icon="fa-sticky-note" for="note" :colSpan="true">
        <textarea id="note" name="note" rows="3"
                  class="{{ $fc }} @error('note') border-red-500 @enderror"
                  placeholder="หมายเหตุ (ถ้ามี)">{{ $txv('note') }}</textarea>
        @error('note')<p class="{{ $fe }}">{{ $message }}</p>@enderror
    </x-transaction-form-field>

    <div class="rounded-lg border border-amber-200 bg-amber-50/60 px-4 py-3">
        <label class="flex items-start gap-3 cursor-pointer">
            <input type="hidden" name="allow_portal_defer" value="0">
            <input type="checkbox"
                   id="allow_portal_defer"
                   name="allow_portal_defer"
                   value="1"
                   class="mt-1 rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                   @checked((string) $txv('allow_portal_defer', '0') === '1' || (string) $txv('allow_portal_defer', '0') === 'true')>
            <span>
                <span class="block text-sm font-medium text-amber-950">
                    อนุญาตให้ยืนยันผ่านพอร์ทัลทีหลัง (ลูกค้าไม่อยู่หน้างาน)
                </span>
                <span class="mt-0.5 block text-xs text-amber-800/90">
                    เปิดสิทธิ์นี้เมื่อทราบล่วงหน้าว่าลูกค้าไม่อยู่ช่วงเก็บขน — พนักงานหน้างานจะเช็คเอาท์ไปงานถัดไปได้ โดยรายการค้างให้ลูกค้ายืนยันในพอร์ทัลทีหลัง
                </span>
            </span>
        </label>
        @error('allow_portal_defer')<p class="{{ $fe }} mt-2">{{ $message }}</p>@enderror
    </div>
</div>
