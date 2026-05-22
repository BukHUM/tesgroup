@php
    $parentZoneRoutes = $parentZoneRoutes ?? collect();
    $selectedId = old('parent_zone_id', $selectedParentZoneId ?? '');
@endphp

<div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
    <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
        <i class="fas fa-route text-primary-600 mr-2"></i>
        สายงานที่ใช้งาน
    </h3>

    @include('partials.searchable-route-dropdown', [
        'prefix' => 'inverter_route',
        'hiddenName' => 'parent_zone_id',
        'hiddenId' => 'parent_zone_id',
        'routes' => $parentZoneRoutes,
        'selectedId' => $selectedId,
        'hint' => 'เลือกสายงานที่เครื่องแปลงไฟนี้ใช้งาน — จัดการสายงานได้ที่เมนูภูมิภาคและสายงาน',
    ])
</div>

@include('partials.bind-searchable-route-dropdown-script', [
    'prefix' => 'inverter_route',
    'hiddenId' => 'parent_zone_id',
    'routes' => $parentZoneRoutes,
])
