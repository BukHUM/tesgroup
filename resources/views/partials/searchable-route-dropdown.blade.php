@php
    $prefix = $prefix ?? 'route';
    $hiddenName = $hiddenName ?? 'parent_zone_id';
    $hiddenId = $hiddenId ?? $hiddenName;
    $searchId = $prefix.'_search';
    $dropdownId = $prefix.'_dropdown';
    $suggestionsId = $prefix.'_suggestions';
    $clearId = $prefix.'_clear_choice';
    $regionDisplayId = $prefix.'_region_display';
    $selectedId = $selectedId ?? old($hiddenName, '');
    $routes = $routes ?? collect();
    $inputClass = $inputClass ?? 'w-full rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-900 shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $showRegion = $showRegion ?? true;
    $showLabel = $showLabel ?? true;
    $required = $required ?? true;
    $labelClass = $labelClass ?? 'block text-sm font-medium text-gray-700 mb-2';
    $initialRow = $selectedId !== null && $selectedId !== ''
        ? $routes->first(fn ($r) => (string) ($r['id'] ?? '') === (string) $selectedId)
        : null;
@endphp

<div class="grid grid-cols-1 gap-6 {{ $showRegion ? 'md:grid-cols-2' : '' }}">
    <div>
        @if($showLabel)
        <label for="{{ $searchId }}" class="{{ $labelClass }}">
            สายงาน @if($required)<span class="text-red-500">*</span>@else<span class="text-gray-400 font-normal">(ไม่บังคับ)</span>@endif
        </label>
        @endif
        <div class="relative">
            <input type="text" id="{{ $searchId }}" autocomplete="off"
                   value="{{ $initialRow['label'] ?? '' }}"
                   placeholder="พิมพ์ค้นหาหรือคลิกเลือกสายงาน..."
                   class="{{ $inputClass }} pr-9 @error($hiddenName) border-red-500 @enderror"
                   @if($required) aria-required="true" @endif>
            <input type="hidden" id="{{ $hiddenId }}" name="{{ $hiddenName }}"
                   value="{{ $selectedId }}"
                   @if($initialRow)
                       data-region="{{ $initialRow['region_name'] }}"
                       data-parent="{{ $initialRow['parent_id'] }}"
                   @endif
                   @if($required) required @endif>
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                <i class="fas fa-search text-sm"></i>
            </span>
            <div id="{{ $dropdownId }}" class="absolute z-[60] mt-1 hidden max-h-80 w-full overflow-x-hidden overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-sm text-gray-600">
                    <button type="button" id="{{ $clearId }}" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                        <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกสายงาน
                    </button>
                </div>
                <div id="{{ $suggestionsId }}"></div>
            </div>
        </div>
        @error($hiddenName)
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
        @isset($hint)
            <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
        @endisset
    </div>

    @if($showRegion)
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">ภูมิภาค</label>
            <div id="{{ $regionDisplayId }}" class="{{ $inputClass }} flex min-h-[2.5rem] items-center border-gray-200 bg-gray-50 font-medium text-gray-800">
                {{ $initialRow['region_name'] ?? '—' }}
            </div>
            <p class="mt-1 text-xs text-gray-500">แสดงอัตโนมัติจากสายงานที่เลือก</p>
        </div>
    @endif
</div>
