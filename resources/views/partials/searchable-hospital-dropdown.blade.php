@php
    $prefix = $prefix ?? 'hospital';
    $hiddenName = $hiddenName ?? 'hospital_id';
    $hiddenId = $hiddenId ?? $hiddenName;
    $searchId = $prefix.'_search';
    $dropdownId = $prefix.'_dropdown';
    $suggestionsId = $prefix.'_suggestions';
    $clearId = $prefix.'_clear_choice';
    $selectedId = $selectedId ?? old($hiddenName, '');
    $hospitals = $hospitals ?? collect();
    $inputClass = $inputClass ?? 'w-full rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $labelClass = $labelClass ?? 'block text-sm font-medium text-gray-700 mb-2';
    $required = $required ?? false;
    $hintId = $hintId ?? null;
    $label = $label ?? 'โรงพยาบาล / สถานที่ตั้งถัง';
    $standalone = $standalone ?? false;
    $placeholder = $placeholder ?? ($standalone
        ? 'พิมพ์ค้นหาหรือคลิกเลือกโรงพยาบาล...'
        : 'พิมพ์ค้นหาหรือคลิกเลือกโรงพยาบาล...');
    $initialRow = $selectedId !== null && $selectedId !== ''
        ? collect($hospitals)->first(fn ($h) => (string) ($h['id'] ?? '') === (string) $selectedId)
        : null;
@endphp

<div>
    <label for="{{ $searchId }}" class="{{ $labelClass }}">
        {{ $label }} @if($required)<span class="text-red-500">*</span>@endif
    </label>
    <div class="relative">
        <input type="text" id="{{ $searchId }}" autocomplete="off"
               value="{{ $initialRow['hospital_name'] ?? '' }}"
               placeholder="{{ $placeholder }}"
               class="{{ $inputClass }} pr-9 @error($hiddenName) border-red-500 @enderror"
               @unless($standalone) disabled @endunless
               @if($required) aria-required="true" @endif>
        <input type="hidden" id="{{ $hiddenId }}" name="{{ $hiddenName }}"
               value="{{ $selectedId }}"
               @if($required) required @endif>
        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
            <i class="fas fa-search text-sm"></i>
        </span>
        <div id="{{ $dropdownId }}" class="absolute z-[60] mt-1 hidden max-h-80 w-full overflow-x-hidden overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
            <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-sm text-gray-600">
                <button type="button" id="{{ $clearId }}" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                    <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกโรงพยาบาล
                </button>
            </div>
            <div id="{{ $suggestionsId }}"></div>
        </div>
    </div>
    @if($hintId)
        <p id="{{ $hintId }}" class="mt-1 text-xs text-amber-700">เลือกสายงานก่อน จึงจะเลือกโรงพยาบาลได้</p>
    @elseif(isset($hint))
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
    @error($hiddenName)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
