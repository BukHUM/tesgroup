{{-- Searchable filter dropdown (optional select with typeahead). --}}
@php
    $prefix = $prefix ?? 'filter';
    $hiddenName = $hiddenName ?? 'id';
    $hiddenId = $hiddenId ?? $hiddenName;
    $searchId = $prefix.'_search';
    $dropdownId = $prefix.'_dropdown';
    $suggestionsId = $prefix.'_suggestions';
    $clearId = $prefix.'_clear_choice';
    $selectedId = $selectedId ?? '';
    $items = collect($items ?? []);
    $label = $label ?? 'เลือก';
    $placeholder = $placeholder ?? 'พิมพ์ค้นหาหรือคลิกเลือก...';
    $clearLabel = $clearLabel ?? 'ล้างการเลือก (ทั้งหมด)';
    $icon = $icon ?? 'fa-search';
    $labelClass = $labelClass ?? 'block text-sm font-medium text-gray-700 mb-1';
    $inputClass = $inputClass ?? 'w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500';
    $initial = $selectedId !== null && $selectedId !== '' && (int) $selectedId > 0
        ? $items->first(fn ($row) => (string) ($row['id'] ?? '') === (string) $selectedId)
        : null;
@endphp
<div>
    <label for="{{ $searchId }}" class="{{ $labelClass }}">{{ $label }}</label>
    <div class="relative">
        <input type="text"
               id="{{ $searchId }}"
               autocomplete="off"
               value="{{ $initial['label'] ?? '' }}"
               placeholder="{{ $placeholder }}"
               class="{{ $inputClass }} pr-9">
        <input type="hidden" id="{{ $hiddenId }}" name="{{ $hiddenName }}" value="{{ $initial ? $selectedId : '' }}">
        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
            <i class="fas {{ $icon }} text-sm"></i>
        </span>
        <div id="{{ $dropdownId }}"
             class="absolute z-[60] mt-1 hidden max-h-80 w-full overflow-x-hidden overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
            <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-sm text-gray-600">
                <button type="button" id="{{ $clearId }}" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                    <i class="fas fa-times-circle mr-1 text-gray-500"></i>{{ $clearLabel }}
                </button>
            </div>
            <div id="{{ $suggestionsId }}"></div>
        </div>
    </div>
</div>
