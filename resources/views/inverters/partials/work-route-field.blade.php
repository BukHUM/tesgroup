@php
    $parentZoneRoutes = $parentZoneRoutes ?? collect();
    $selectedId = old('parent_zone_id', $selectedParentZoneId ?? '');
    $fc = $fc ?? '';
    $fl = $fl ?? '';
    $fe = $fe ?? '';
    $fh = $fh ?? '';
@endphp

@component('partials.show-section', [
    'id' => 'section-inverter-route',
    'title' => 'สายงานที่ใช้งาน',
    'icon' => 'fas fa-route',
    'accent' => 'emerald',
])
    @include('partials.searchable-route-dropdown', [
        'prefix' => 'inverter_route',
        'hiddenName' => 'parent_zone_id',
        'hiddenId' => 'parent_zone_id',
        'routes' => $parentZoneRoutes,
        'selectedId' => $selectedId,
        'inputClass' => $fc,
        'labelClass' => $fl,
        'hint' => 'เลือกสายงานที่เครื่องแปลงไฟนี้ใช้งาน — จัดการสายงานได้ที่เมนูภูมิภาคและสายงาน',
    ])
    @error('parent_zone_id')
        <p class="{{ $fe }}">{{ $message }}</p>
    @enderror
@endcomponent

@include('partials.bind-searchable-route-dropdown-script', [
    'prefix' => 'inverter_route',
    'hiddenId' => 'parent_zone_id',
    'routes' => $parentZoneRoutes,
])
