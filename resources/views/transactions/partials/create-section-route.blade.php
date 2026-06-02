@php
    $initialRouteId = $txv('route_parent_zone_id', $formRouteId ?? '');
    $initialRouteRow = $initialRouteId !== null && $initialRouteId !== ''
        ? $parentZoneRoutes->first(fn ($r) => (string) ($r['id'] ?? '') === (string) $initialRouteId)
        : null;
@endphp

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <x-transaction-form-field label="สายงาน" icon="fa-road" :required="true" for="route_search">
        <div class="relative">
            <input type="text" id="route_search" name="route_search" autocomplete="off"
                   value="{{ $initialRouteRow['label'] ?? '' }}"
                   placeholder="พิมพ์ค้นหาหรือคลิกเลือกสายงาน..."
                   class="{{ $fc }} pr-9 @error('route_parent_zone_id') border-red-500 @enderror">
            <input type="hidden" id="route_parent_zone_id" name="route_parent_zone_id"
                   value="{{ $initialRouteId }}"
                   @if($initialRouteRow)
                       data-region="{{ $initialRouteRow['region_name'] }}"
                       data-parent="{{ $initialRouteRow['parent_id'] }}"
                       data-all-regions="{{ !empty($initialRouteRow['applies_all_regions']) ? '1' : '0' }}"
                   @endif
                   required>
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                <i class="fas fa-search text-sm"></i>
            </span>
            <div id="route_dropdown" class="absolute z-[60] mt-1 hidden max-h-80 w-full overflow-x-hidden overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-sm text-gray-600">
                    <button type="button" id="route_clear_choice" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                        <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกสายงาน
                    </button>
                </div>
                <div id="route_suggestions"></div>
            </div>
        </div>
        @error('route_parent_zone_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </x-transaction-form-field>

    <x-transaction-form-field label="ภูมิภาค" icon="fa-globe-asia">
        <div id="route_region_display" class="{{ $fc }} flex min-h-[2.5rem] items-center border-gray-200 bg-gray-50 font-medium text-gray-800">—</div>
        <p class="{{ $fh }}">แสดงอัตโนมัติจากสายงานที่เลือก</p>
    </x-transaction-form-field>
</div>
