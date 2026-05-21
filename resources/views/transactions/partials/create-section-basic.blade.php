<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div class="min-w-0">
        <div class="{{ $flSlot }}">
            <label for="doc_date" class="{{ $flInSlot }}">วันที่เข้าเก็บขน <span class="text-red-500">*</span></label>
        </div>
        <div class="relative">
            <input type="text" id="doc_date_display" name="doc_date_display"
                   value="{{ old('doc_date') ? \Carbon\Carbon::parse(old('doc_date'))->format('d/m/Y') : date('d/m/Y') }}"
                   placeholder="dd/mm/yyyy"
                   class="{{ $fc }} pr-9 @error('doc_date') border-red-500 @enderror"
                   readonly>
            <input type="hidden" id="doc_date" name="doc_date" value="{{ old('doc_date', date('Y-m-d')) }}" required>
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                <i class="fas fa-calendar-alt text-sm"></i>
            </span>
        </div>
        @error('doc_date')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div class="min-w-0">
        <div class="{{ $flSlot }}">
            <label for="ref_no" class="{{ $flInSlot }}">รหัสอ้างอิง</label>
        </div>
        <input type="text" id="ref_no" name="ref_no" value="{{ old('ref_no') }}"
               class="{{ $fc }} @error('ref_no') border-red-500 @enderror"
               placeholder="รหัสอ้างอิง (ถ้ามี)">
        @error('ref_no')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
