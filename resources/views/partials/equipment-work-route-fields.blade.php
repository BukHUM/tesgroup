@php
    $routeZones = $routeZones ?? collect();
    $selectedRouteZoneIds = $selectedRouteZoneIds ?? [];
    $selectedIds = array_map('intval', (array) old('route_zone_ids', $selectedRouteZoneIds));
    $fl = $fl ?? 'mb-2 block text-[11px] font-semibold uppercase tracking-wider text-gray-500';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
@endphp

<p class="mb-3 text-sm text-gray-600">เลือกได้หลายสาย — เฉพาะรายการระดับ «สายงาน» (สร้างสายใต้ภาคได้ที่เมนูภูมิภาค)</p>

@error('route_zone_ids')
    <p class="{{ $fe }} mb-3">{{ $message }}</p>
@enderror

@forelse($routeZones as $route)
    @php $pid = (int) $route->id; @endphp
    <label class="-mx-1 flex cursor-pointer items-start gap-3 rounded-lg border-b border-gray-100 px-1 py-2.5 last:border-0 hover:bg-slate-50/80">
        <input type="checkbox" name="route_zone_ids[]" value="{{ $route->id }}"
               class="mt-1 rounded border-gray-300 text-primary-600 focus:ring-primary-500"
               @checked(in_array($pid, $selectedIds, true))>
        <x-parent-zone-route-label :route="$route" class="text-sm text-gray-800" code-class="text-gray-500" />
    </label>
@empty
    <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
        ยังไม่มีสายงาน — ไปที่
        <a href="{{ route('parent-zones.routes.index', ['open' => 'create']) }}" class="font-medium text-amber-900 underline">เพิ่มสายงาน</a>
    </div>
@endforelse
