@php
    $selectedIds = array_map('intval', (array) old('route_zone_ids', $selectedRouteZoneIds ?? []));
    $requiresRoutes = $requiresWorkRoutes ?? false;
    $requiredDeptIds = $requiredDepartmentIds ?? config('user_work_routes.required_department_ids', ['101', '501']);
    $canChangeWorkRoutes = $canChangeWorkRoutes ?? true;
@endphp

@component('hospitals.partials.form-section', [
    'id' => 'section-work-routes',
    'title' => 'สายงานปฏิบัติ',
    'icon' => 'fas fa-route',
    'iconClass' => 'text-indigo-600',
    'tone' => 'zone',
])
    <p id="work-routes-required-hint" class="mb-3 text-sm text-amber-900 {{ $requiresRoutes ? '' : 'hidden' }}">
        <i class="fas fa-info-circle mr-1"></i>
        ตำแหน่ง <strong>พนักงานเก็บขน</strong> หรือ <strong>พนักงานขับรถ</strong> ต้องเลือกสายงานอย่างน้อยหนึ่งรายการ
        (เลือกได้หลายสาย)
    </p>
    <p id="work-routes-optional-hint" class="mb-3 text-sm text-gray-600 {{ $requiresRoutes ? 'hidden' : '' }}">
        กำหนดสายงานเพื่อใช้กรองรายการในแอปมือถือในอนาคต (รถเก็บขน, โรงพยาบาล ฯลฯ) — ไม่บังคับสำหรับตำแหน่งอื่น
    </p>

    <input type="search" id="work-route-search" autocomplete="off"
           class="{{ $fc }} mb-3 {{ ! $canChangeWorkRoutes ? 'bg-gray-50 cursor-not-allowed' : '' }}"
           placeholder="ค้นหาภูมิภาคหรือชื่อสายงาน…"
           @if(! $canChangeWorkRoutes) disabled @endif>

    <div id="work-route-list"
         class="max-h-64 overflow-y-auto rounded-md border border-gray-300 bg-white p-2 shadow-sm @error('route_zone_ids') border-red-500 @enderror @error('route_zone_ids.*') border-red-500 @enderror">
        @forelse($routeZones as $route)
            @php
                $pid = (int) $route->id;
                $regionName = $route->parentZone->parent_zone_name ?? '';
                $searchHay = strtolower(trim($regionName.' '.$route->parent_zone_name.' '.($route->parent_zone_code ?? '')));
            @endphp
            <label class="work-route-item flex items-start gap-2 rounded-md px-2 py-1.5 text-sm {{ $canChangeWorkRoutes ? 'cursor-pointer text-gray-800 hover:bg-gray-50' : 'cursor-not-allowed opacity-75 bg-gray-50 text-gray-700' }}"
                   data-search="{{ $searchHay }}">
                <input type="checkbox" name="route_zone_ids[]" value="{{ $route->id }}"
                       class="work-route-checkbox mt-0.5 rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-300 focus:ring focus:ring-primary-200 focus:ring-opacity-50"
                       {{ in_array($pid, $selectedIds, true) ? 'checked' : '' }}
                       @if(! $canChangeWorkRoutes) disabled @endif>
                @if(! $canChangeWorkRoutes && in_array($pid, $selectedIds, true))
                    <input type="hidden" name="route_zone_ids[]" value="{{ $route->id }}">
                @endif
                <x-parent-zone-route-label :route="$route" code-class="text-gray-500" />
            </label>
        @empty
            <p class="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                ยังไม่มีสายงาน —
                <a href="{{ route('parent-zones.routes.index') }}" class="font-medium underline">จัดการสายงาน</a>
            </p>
        @endforelse
    </div>

    @error('route_zone_ids')
        <p class="{{ $fe }}">{{ $message }}</p>
    @enderror
    @error('route_zone_ids.*')
        <p class="{{ $fe }}">{{ $message }}</p>
    @enderror
@endcomponent

@push('scripts')
<script>
(function () {
    var requiredDeptIds = @json(array_values($requiredDeptIds));

    function selectedDepartmentIds() {
        return Array.from(document.querySelectorAll('input[name="department_ids[]"]:checked'))
            .map(function (el) { return String(el.value); });
    }

    function departmentIdsRequireRoutes() {
        var selected = selectedDepartmentIds();
        return requiredDeptIds.some(function (id) {
            return selected.indexOf(id) !== -1;
        });
    }

    function updateWorkRouteHints() {
        var required = departmentIdsRequireRoutes();
        var reqHint = document.getElementById('work-routes-required-hint');
        var optHint = document.getElementById('work-routes-optional-hint');
        if (reqHint) {
            reqHint.classList.toggle('hidden', !required);
        }
        if (optHint) {
            optHint.classList.toggle('hidden', required);
        }
    }

    document.querySelectorAll('input[name="department_ids[]"]').forEach(function (el) {
        el.addEventListener('change', updateWorkRouteHints);
    });
    updateWorkRouteHints();

    var search = document.getElementById('work-route-search');
    if (search) {
        search.addEventListener('input', function () {
            var q = this.value.trim().toLowerCase();
            document.querySelectorAll('#work-route-list .work-route-item').forEach(function (row) {
                var hay = row.getAttribute('data-search') || '';
                row.classList.toggle('hidden', q !== '' && hay.indexOf(q) === -1);
            });
        });
    }

    window.userFormDepartmentIdsRequireWorkRoutes = departmentIdsRequireRoutes;
})();
</script>
@endpush
