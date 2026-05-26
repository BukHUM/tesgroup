@php
    $inverter = $inverter ?? null;
    $hospitals = $hospitals ?? collect();
    $parentZoneRoutes = $parentZoneRoutes ?? collect();
    $formRouteId = $formRouteId ?? old('route_parent_zone_id');
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fh = $fh ?? 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fStack = $fStack ?? 'space-y-4';
    $fc = $fc ?? 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm shadow-sm';
@endphp

<div class="{{ $fStack }}">
    @include('partials.searchable-route-dropdown', [
        'prefix' => 'inverter_route',
        'hiddenName' => 'route_parent_zone_id',
        'hiddenId' => 'route_parent_zone_id',
        'routes' => $parentZoneRoutes,
        'selectedId' => $formRouteId,
        'showRegion' => true,
        'required' => true,
        'inputClass' => $fc,
        'labelClass' => $fl,
        'hint' => 'เลือกสายงานที่ติดตั้งเครื่องแปลงไฟ — จากนั้นจึงเลือกโรงพยาบาลในสายงานได้',
    ])

    @include('partials.searchable-hospital-dropdown', [
        'prefix' => 'inverter_hospital',
        'hiddenName' => 'hospital_id',
        'hiddenId' => 'hospital_id',
        'hospitals' => $hospitals,
        'selectedId' => old('hospital_id', $inverter->hospital_id ?? ''),
        'inputClass' => $fc,
        'labelClass' => $fl,
        'hintId' => 'inverter-hospital-hint',
        'required' => true,
        'label' => 'โรงพยาบาล',
    ])

    @error('route_parent_zone_id')
        <p class="{{ $fe }}">{{ $message }}</p>
    @enderror

    <div>
        <label for="department" class="{{ $fl }}">แผนก/หน่วยงาน</label>
        <input type="text" name="department" id="department"
               value="{{ old('department', $inverter->department ?? '') }}"
               placeholder="เช่น ห้องเครื่องจักร, ห้องไฟฟ้า"
               class="{{ $fc }} @error('department') border-red-500 @enderror">
        @error('department')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="location_detail" class="{{ $fl }}">ตำแหน่ง / พื้นที่ติดตั้ง</label>
        <textarea name="location_detail" id="location_detail" rows="3"
                  class="{{ $fc }} @error('location_detail') border-red-500 @enderror"
                  placeholder="อาคาร ชั้น จุดติดตั้ง ฯลฯ">{{ old('location_detail', $inverter->location_detail ?? '') }}</textarea>
        @error('location_detail')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
