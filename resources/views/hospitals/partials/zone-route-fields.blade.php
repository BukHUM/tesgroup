@php
    $selRegion = $selRegion ?? old('region_id');
    $selRoute = $selRoute ?? old('route_id');
    $allRoutes = $allRoutes ?? [];
    $fc = $fc ?? 'w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fg = $fg ?? 'gap-5';
    $regionDisplayName = '';
    if ($selRoute && $allRoutes !== []) {
        foreach ($allRoutes as $routeRow) {
            if ((string) ($routeRow['id'] ?? '') === (string) $selRoute) {
                $regionDisplayName = $routeRow['region_name'] ?? '';
                $selRegion = $selRegion ?: ($routeRow['region_id'] ?? null);
                break;
            }
        }
    }
    if ($regionDisplayName === '' && $selRegion) {
        foreach ($regions as $region) {
            if ((string) $region->id === (string) $selRegion) {
                $regionDisplayName = $region->parent_zone_name;
                break;
            }
        }
    }
    $regionReadonlyClass = 'w-full cursor-not-allowed rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-700 shadow-sm';
@endphp

<div class="grid grid-cols-1 {{ $fg }} lg:grid-cols-3">
    <div class="lg:col-span-2">
        <label for="route_id" class="{{ $fl }}">
            สายงาน <span class="text-red-500">*</span>
        </label>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
            <select id="route_id" name="route_id" required
                    class="{{ $fc }} flex-1 min-w-0 @error('route_id') border-red-500 @enderror">
                <option value="">-- เลือกสายงาน --</option>
                @foreach($allRoutes as $routeRow)
                    <option value="{{ $routeRow['id'] }}"
                            data-region-id="{{ $routeRow['region_id'] }}"
                            data-region-name="{{ $routeRow['region_name'] }}"
                            {{ (string) $selRoute === (string) $routeRow['id'] ? 'selected' : '' }}>
                        {{ $routeRow['label'] }}{{ $routeRow['code'] ? ' (' . $routeRow['code'] . ')' : '' }}
                    </option>
                @endforeach
            </select>
            <button type="button" id="btn_add_route"
                    class="inline-flex shrink-0 items-center justify-center rounded-lg border border-primary-300 bg-primary-50 px-3 py-2.5 text-sm font-medium text-primary-700 transition hover:bg-primary-100 disabled:cursor-not-allowed disabled:opacity-50"
                    disabled
                    title="เลือกสายงานก่อน (หรือเลือกสายงานเพื่อกำหนดภูมิภาค)">
                <i class="fas fa-plus mr-1.5"></i>เพิ่มสายงาน
            </button>
        </div>
        @error('route_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
    <div class="lg:col-span-1">
        <label for="region_display" class="{{ $fl }}">ภูมิภาค</label>
        <input type="text" id="region_display" value="{{ $regionDisplayName }}"
               readonly tabindex="-1" aria-readonly="true"
               placeholder="เลือกสายงานเพื่อแสดงภูมิภาค"
               class="{{ $regionReadonlyClass }}">
        <input type="hidden" id="region_id" name="region_id" value="{{ $selRegion }}">
        @error('region_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
