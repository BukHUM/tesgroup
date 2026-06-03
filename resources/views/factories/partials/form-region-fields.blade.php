@php
    $parentZones = $parentZones ?? collect();
    $selectedRegionIds = $selectedRegionIds ?? [];
    $selectedIds = array_map('intval', (array) old('region_ids', $selectedRegionIds));
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
@endphp

<p class="mb-3 text-sm text-gray-600">
    เลือกได้หลายภูมิภาค — โรงที่ตั้งใกล้เขตแดงภาคสามารถรับขยะจากภูมิภาคใกล้เคียงได้ (เช่น โรงภาคกลางรับจากเหนือตอนล่าง)
</p>

@error('region_ids')
    <p class="{{ $fe }} mb-3">{{ $message }}</p>
@enderror
@error('region_ids.*')
    <p class="{{ $fe }} mb-3">{{ $message }}</p>
@enderror

<div class="grid grid-cols-1 gap-1 sm:grid-cols-2">
    @foreach($parentZones as $zone)
        @php $rid = (int) $zone->id; @endphp
        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-100 px-3 py-2.5 hover:bg-amber-50/60">
            <input type="checkbox"
                   name="region_ids[]"
                   value="{{ $zone->id }}"
                   class="mt-0.5 rounded border-gray-300 text-amber-600 focus:ring-amber-500"
                   @checked(in_array($rid, $selectedIds, true))>
            <span class="text-sm text-gray-900">
                {{ $zone->parent_zone_name }}
                @if(filled($zone->parent_zone_code))
                    <span class="text-gray-500">({{ $zone->parent_zone_code }})</span>
                @endif
            </span>
        </label>
    @endforeach
</div>
