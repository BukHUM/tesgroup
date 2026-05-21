<button type="button" onclick="toggleOptionalInfo()" class="tx-optional-toggle -mx-1 mb-4 flex w-full items-center justify-between rounded-md px-1 py-1 text-left hover:bg-gray-100/80">
    <span class="text-base font-medium text-gray-700">แสดงฟิลด์เพิ่มเติม</span>
    <i id="optional-info-icon" class="fas fa-chevron-down text-gray-400 transition-transform duration-200"></i>
</button>

<div id="optional-info-content" class="space-y-5">
    <div class="grid grid-cols-1 gap-5">
        <div>
            <label for="contract_id" class="{{ $fl }}">รหัสสัญญา</label>
            <input type="number" id="contract_id" name="contract_id" value="{{ old('contract_id') }}" min="0"
                   class="{{ $fc }} @error('contract_id') border-red-500 @enderror">
            @error('contract_id')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="tn_contract_id" class="{{ $fl }}">รหัสสัญญา TN</label>
            <input type="number" id="tn_contract_id" name="tn_contract_id" value="{{ old('tn_contract_id') }}" min="0"
                   class="{{ $fc }} @error('tn_contract_id') border-red-500 @enderror">
            @error('tn_contract_id')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="tank_ids" class="{{ $fl }}">รหัสถัง</label>
            <input type="text" id="tank_ids" name="tank_ids" value="{{ old('tank_ids') }}"
                   class="{{ $fc }} @error('tank_ids') border-red-500 @enderror">
            @error('tank_ids')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="note" class="{{ $fl }}">หมายเหตุ</label>
            <textarea id="note" name="note" rows="3"
                      class="{{ $fc }} @error('note') border-red-500 @enderror"
                      placeholder="หมายเหตุ (ถ้ามี)">{{ old('note') }}</textarea>
            @error('note')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>
