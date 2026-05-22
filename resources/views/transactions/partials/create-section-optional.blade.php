<button type="button" onclick="toggleOptionalInfo()"
        class="mb-4 flex w-full items-center justify-between rounded-lg border border-gray-200 bg-gray-50/80 px-3 py-2 text-left text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100">
    <span><i class="fas fa-chevron-down mr-2 text-gray-400" id="optional-info-icon-prefix"></i>แสดงฟิลด์เพิ่มเติม</span>
    <i id="optional-info-icon" class="fas fa-chevron-down text-gray-400 transition-transform duration-200"></i>
</button>

<div id="optional-info-content" class="hidden space-y-5">
    <x-transaction-form-field label="รหัสสัญญา" icon="fa-file-contract" for="contract_id">
        <input type="number" id="contract_id" name="contract_id" value="{{ old('contract_id') }}" min="0"
               class="{{ $fc }} @error('contract_id') border-red-500 @enderror">
        @error('contract_id')<p class="{{ $fe }}">{{ $message }}</p>@enderror
    </x-transaction-form-field>

    <x-transaction-form-field label="รหัสสัญญา TN" icon="fa-file-alt" for="tn_contract_id">
        <input type="number" id="tn_contract_id" name="tn_contract_id" value="{{ old('tn_contract_id') }}" min="0"
               class="{{ $fc }} @error('tn_contract_id') border-red-500 @enderror">
        @error('tn_contract_id')<p class="{{ $fe }}">{{ $message }}</p>@enderror
    </x-transaction-form-field>

    <x-transaction-form-field label="รหัสถัง" icon="fa-box" for="tank_ids">
        <input type="text" id="tank_ids" name="tank_ids" value="{{ old('tank_ids') }}"
               class="{{ $fc }} @error('tank_ids') border-red-500 @enderror">
        @error('tank_ids')<p class="{{ $fe }}">{{ $message }}</p>@enderror
    </x-transaction-form-field>

    <x-transaction-form-field label="หมายเหตุ" icon="fa-sticky-note" for="note" :colSpan="true">
        <textarea id="note" name="note" rows="3"
                  class="{{ $fc }} @error('note') border-red-500 @enderror"
                  placeholder="หมายเหตุ (ถ้ามี)">{{ old('note') }}</textarea>
        @error('note')<p class="{{ $fe }}">{{ $message }}</p>@enderror
    </x-transaction-form-field>
</div>
