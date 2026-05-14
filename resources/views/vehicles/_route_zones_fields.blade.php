@php
    $selectedIds = array_map('intval', (array) old('route_zone_ids', $selectedRouteZoneIds ?? []));
@endphp
<div class="border border-gray-200 rounded-xl p-4 bg-gray-50/50">
    <h4 class="text-sm font-semibold text-gray-800 mb-2">
        <i class="fas fa-route mr-2 text-indigo-600"></i>สายงานที่รถรับผิดชอบ
    </h4>
    <p class="text-xs text-gray-600 mb-3">เลือกได้หลายสาย — เฉพาะรายการระดับ «สายงาน» (สร้างสายใต้ภาคได้ที่เมนูภูมิภาค)</p>
    @error('route_zone_ids')
        <p class="text-sm text-red-600 mb-2">{{ $message }}</p>
    @enderror
    @forelse($routeZones as $route)
        @php $pid = (int) $route->id; @endphp
        <label class="flex items-start gap-3 py-2 border-b border-gray-100 last:border-0 cursor-pointer hover:bg-white/80 rounded px-1 -mx-1">
            <input type="checkbox" name="route_zone_ids[]" value="{{ $route->id }}" class="mt-1 rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                   @checked(in_array($pid, $selectedIds, true))>
            <span class="text-sm text-gray-800">
                <span class="font-medium">{{ $route->parentZone->parent_zone_name ?? '—' }}</span>
                <span class="text-gray-400 mx-1">→</span>
                {{ $route->parent_zone_name }}
                @if($route->parent_zone_code)
                    <span class="text-gray-500">({{ $route->parent_zone_code }})</span>
                @endif
            </span>
        </label>
    @empty
        <p class="text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-3">
            ยังไม่มีสายงาน — ไปที่ <a href="{{ route('parent-zones.routes.create') }}" class="underline font-medium text-amber-900">เพิ่มสายงาน</a>
        </p>
    @endforelse
</div>
