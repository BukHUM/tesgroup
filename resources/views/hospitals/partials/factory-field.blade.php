@php
    $fc = $fc ?? 'w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $selectedFactoryId = old('default_factory_id', $selectedFactoryId ?? '');
    $allFactories = $allFactories ?? [];
    $initialFactory = $selectedFactoryId !== '' && $selectedFactoryId !== null
        ? collect($allFactories)->first(fn ($row) => (string) ($row['id'] ?? '') === (string) $selectedFactoryId)
        : null;
@endphp

<div class="mt-5 border-t border-amber-100 pt-5">
    <label for="hospital_factory_search" class="{{ $fl }}">
        โรงกำจัดมูลฝอย
    </label>
    <div class="relative">
        <input type="text" id="hospital_factory_search" autocomplete="off"
               value="{{ $initialFactory['full_name'] ?? '' }}"
               placeholder="พิมพ์ค้นหาหรือคลิกเลือกโรงกำจัด..."
               class="{{ $fc }} pr-9 @error('default_factory_id') border-red-500 @enderror">
        <input type="hidden" id="default_factory_id" name="default_factory_id" value="{{ $selectedFactoryId }}">
        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
            <i class="fas fa-search text-sm"></i>
        </span>
        <div id="hospital_factory_dropdown" class="absolute z-[60] mt-1 hidden max-h-80 w-full overflow-x-hidden overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
            <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-sm text-gray-600">
                <button type="button" id="hospital_factory_clear_choice" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                    <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกโรงกำจัด
                </button>
            </div>
            <div id="hospital_factory_suggestions"></div>
        </div>
    </div>
    <p id="hospital_factory_route_hint" class="mt-1 text-xs text-gray-500">
        ไม่บังคับ — เลือกโรงกำจัดที่รับมอบมูลฝอยจากโรงพยาบาลนี้ (กรองตามสายงาน/ภูมิภาค)
    </p>
    @error('default_factory_id')
        <p class="{{ $fe }}">{{ $message }}</p>
    @enderror
</div>
