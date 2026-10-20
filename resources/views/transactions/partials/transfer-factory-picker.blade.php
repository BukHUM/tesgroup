{{--
    ศูนย์พัก / ขนถ่าย — ใช้ลิสต์เดียวกับโรงกำจัดมูลฝอย ($factories → allFactories)
    และตรรกะกรองเดียวกัน: แสดงเฉพาะโรงของสายงาน/ภูมิภาค (ตามโรงพยาบาลที่เลือก)
    ตัวควบคุมค้นหา/กรองอยู่ที่ create-scripts.blade.php (type: transfer_factory)
--}}
<x-transaction-form-field label="ศูนย์พัก / ขนถ่าย" icon="fa-warehouse" for="transfer_factory_search">
    <div class="relative">
        <input type="text" id="transfer_factory_search" name="transfer_factory_search"
               class="{{ $fc }} pr-9 @error('transfer_factory_id') border-red-500 @enderror"
               placeholder="พิมพ์ค้นหาหรือคลิกเลือกศูนย์พัก..." autocomplete="off" disabled>
        <input type="hidden" id="transfer_factory_id" name="transfer_factory_id" value="{{ $transferFactoryId ?? '' }}">
        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
            <i class="fas fa-search text-sm"></i>
        </span>
        <div id="transfer_factory_dropdown" class="absolute z-50 mt-1 hidden max-h-80 w-full overflow-x-hidden overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
            <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-sm text-gray-600">
                <button type="button" id="transfer_factory_clear_choice" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                    <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกศูนย์พัก
                </button>
            </div>
            <div id="transfer_factory_suggestions"></div>
        </div>
    </div>
    <p id="transfer_factory_route_hint" class="{{ $fh }} mt-1.5 hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-amber-950">
        <i class="fas fa-info-circle mr-1"></i>กรุณาเลือกโรงพยาบาลก่อน
    </p>
    <p class="{{ $fh }} mt-1.5">ลิสต์เดียวกับโรงกำจัดมูลฝอย — แสดงเฉพาะโรงในสายงาน/ภูมิภาคของโรงพยาบาลที่เลือก</p>
    @error('transfer_factory_id')
        <p class="{{ $fe }}">{{ $message }}</p>
    @enderror
</x-transaction-form-field>
