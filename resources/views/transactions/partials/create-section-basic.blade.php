<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <x-transaction-form-field label="วันที่เข้าเก็บขน" icon="fa-calendar-day" :required="true" for="doc_date_display">
        <div class="relative">
            <input type="text" id="doc_date_display" name="doc_date_display"
                   value="{{ $txv('doc_date') ? \Carbon\Carbon::parse($txv('doc_date'))->format('d/m/Y') : date('d/m/Y') }}"
                   autocomplete="off" placeholder="เลือกวันที่"
                   class="{{ $fc }} pr-9 @error('doc_date') border-red-500 @enderror">
            <input type="hidden" id="doc_date" name="doc_date" value="{{ $txv('doc_date', date('Y-m-d')) }}" required>
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 text-xs">
                <i class="fas fa-calendar-alt"></i>
            </span>
        </div>
        @error('doc_date')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </x-transaction-form-field>

    <x-transaction-form-field label="รหัสอ้างอิง" icon="fa-hashtag" for="ref_no">
        <input type="text" id="ref_no" name="ref_no" value="{{ $txv('ref_no') }}"
               class="{{ $fc }} @error('ref_no') border-red-500 @enderror"
               placeholder="ว่างไว้ให้ระบบสร้างอัตโนมัติ">
        @error('ref_no')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </x-transaction-form-field>

    <x-transaction-form-field label="ประเภทขยะ" icon="fa-trash-alt" :required="true" for="waste_type_id">
        <select id="waste_type_id" name="waste_type_id"
                class="{{ $fc }} @error('waste_type_id') border-red-500 @enderror" required>
            <option value="">เลือกประเภทขยะ</option>
            @foreach($wasteTypes as $wasteType)
                <option value="{{ $wasteType->id }}" {{ (string) $txv('waste_type_id') === (string) $wasteType->id ? 'selected' : '' }}>
                    {{ $wasteType->waste_name }}
                </option>
            @endforeach
        </select>
        @error('waste_type_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </x-transaction-form-field>
</div>
