@php
    $selRegion = $selRegion ?? old('region_id');
    $selRoute = $selRoute ?? old('route_id');
    $allRoutes = $allRoutes ?? [];
    $fc = $fc ?? 'w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fg = $fg ?? 'gap-5';
    $routeBtnClass = 'inline-flex shrink-0 items-center justify-center rounded-lg border border-primary-300 bg-primary-50 px-3 py-2.5 text-sm font-medium text-primary-700 transition hover:bg-primary-100';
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
    $searchRoutes = collect($allRoutes)->map(function ($routeRow) {
        return [
            'id' => $routeRow['id'],
            'label' => $routeRow['label'],
            'region_name' => $routeRow['region_name'] ?? '—',
            'parent_id' => $routeRow['region_id'] ?? null,
        ];
    })->values();
@endphp

<div class="grid grid-cols-1 {{ $fg }} lg:grid-cols-[minmax(0,1.55fr)_minmax(0,0.85fr)]">
    <div class="min-w-0">
        <label for="hospital_route_search" class="{{ $fl }}">สายงาน</label>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
            <div class="min-w-0 flex-1">
                @include('partials.searchable-route-dropdown', [
                    'prefix' => 'hospital_route',
                    'hiddenName' => 'route_id',
                    'hiddenId' => 'route_id',
                    'routes' => $searchRoutes,
                    'selectedId' => $selRoute,
                    'showRegion' => false,
                    'showLabel' => false,
                    'required' => false,
                    'inputClass' => $fc,
                ])
            </div>
            <button type="button" id="btn_add_route"
                    class="{{ $routeBtnClass }}"
                    title="เพิ่มสายงานใหม่">
                <i class="fas fa-plus mr-1.5"></i><span class="whitespace-nowrap">เพิ่มสายงาน</span>
            </button>
        </div>
        <p id="route_region_filter_hint" class="mt-1 text-xs text-gray-500">ไม่บังคับ — เลือกภายหลังได้</p>
        @error('route_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
    <div class="min-w-0">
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

@if(isset($allFactories))
    @include('hospitals.partials.factory-field', [
        'allFactories' => $allFactories,
        'selectedFactoryId' => $selectedFactoryId ?? old('default_factory_id'),
        'fc' => $fc,
        'fl' => $fl,
        'fe' => $fe,
    ])
@endif
