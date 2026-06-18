@php
    $selectedIds = array_map('intval', (array) old('factory_ids', $selectedFactoryIds ?? []));
    $requiresFactories = $requiresWorkRoutes ?? false;
    $requiredDeptIds = $requiredDepartmentIds ?? config('user_work_routes.required_department_ids', ['101', '501']);
    $canChangeWorkRoutes = $canChangeWorkRoutes ?? true;
@endphp

@component('hospitals.partials.form-section', [
    'id' => 'section-start-work-factories',
    'title' => 'โรงกำจัดขยะ (จุดเช็คอินเริ่มงาน)',
    'icon' => 'fas fa-industry',
    'iconClass' => 'text-emerald-600',
    'tone' => 'default',
])
    <p id="factory-assignment-required-hint" class="mb-3 text-sm text-amber-900 {{ $requiresFactories ? '' : 'hidden' }}">
        <i class="fas fa-info-circle mr-1"></i>
        ตำแหน่ง <strong>พนักงานเก็บขน</strong> หรือ <strong>พนักงานขับรถ</strong> ต้องเลือกโรงกำจัดอย่างน้อยหนึ่งแห่ง
        สำหรับเช็คอินเริ่มงานในแอปมือถือ (เลือกได้หลายโรง)
    </p>
    <p id="factory-assignment-optional-hint" class="mb-3 text-sm text-gray-600 {{ $requiresFactories ? 'hidden' : '' }}">
        กำหนดโรงกำจัดที่พนักงานควรเช็คอินก่อนเริ่มงาน — ไม่บังคับสำหรับตำแหน่งอื่น
    </p>

    <input type="search" id="factory-assignment-search" autocomplete="off"
           class="{{ $fc }} mb-3 {{ ! $canChangeWorkRoutes ? 'bg-gray-50 cursor-not-allowed' : '' }}"
           placeholder="ค้นหาชื่อโรงกำจัดหรือภูมิภาค…"
           @if(! $canChangeWorkRoutes) disabled @endif>

    <div id="factory-assignment-list"
         class="max-h-64 overflow-y-auto rounded-md border border-gray-300 bg-white p-2 shadow-sm @error('factory_ids') border-red-500 @enderror @error('factory_ids.*') border-red-500 @enderror">
        @forelse($factories as $factory)
            @php
                $fid = (int) $factory->id;
                $name = trim((string) ($factory->full_name ?: $factory->shot_name ?: $factory->id));
                $region = $factory->regionZoneName();
                $searchHay = strtolower(trim($name.' '.$region.' '.($factory->factory_code ?? '')));
            @endphp
            <label class="factory-assignment-item flex items-start gap-2 rounded-md px-2 py-1.5 text-sm {{ $canChangeWorkRoutes ? 'cursor-pointer text-gray-800 hover:bg-gray-50' : 'cursor-not-allowed opacity-75 bg-gray-50 text-gray-700' }}"
                   data-search="{{ $searchHay }}">
                <input type="checkbox" name="factory_ids[]" value="{{ $factory->id }}"
                       class="factory-assignment-checkbox mt-0.5 rounded border-gray-300 text-emerald-600 shadow-sm focus:border-emerald-300 focus:ring focus:ring-emerald-200 focus:ring-opacity-50"
                       {{ in_array($fid, $selectedIds, true) ? 'checked' : '' }}
                       @if(! $canChangeWorkRoutes) disabled @endif>
                @if(! $canChangeWorkRoutes && in_array($fid, $selectedIds, true))
                    <input type="hidden" name="factory_ids[]" value="{{ $factory->id }}">
                @endif
                <span class="min-w-0">
                    <span class="font-medium text-gray-900">{{ $name }}</span>
                    @if($region)
                        <span class="block text-xs text-gray-500">{{ $region }}</span>
                    @endif
                </span>
            </label>
        @empty
            <p class="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                ยังไม่มีโรงกำจัดในระบบ —
                <a href="{{ route('factories.index') }}" class="font-medium underline">จัดการโรงกำจัด</a>
            </p>
        @endforelse
    </div>

    @error('factory_ids')
        <p class="{{ $fe }}">{{ $message }}</p>
    @enderror
    @error('factory_ids.*')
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

    function departmentIdsRequireFactories() {
        var selected = selectedDepartmentIds();
        return requiredDeptIds.some(function (id) {
            return selected.indexOf(id) !== -1;
        });
    }

    function updateFactoryAssignmentHints() {
        var required = departmentIdsRequireFactories();
        var reqHint = document.getElementById('factory-assignment-required-hint');
        var optHint = document.getElementById('factory-assignment-optional-hint');
        if (reqHint) {
            reqHint.classList.toggle('hidden', !required);
        }
        if (optHint) {
            optHint.classList.toggle('hidden', required);
        }
    }

    document.querySelectorAll('input[name="department_ids[]"]').forEach(function (el) {
        el.addEventListener('change', updateFactoryAssignmentHints);
    });
    updateFactoryAssignmentHints();

    var search = document.getElementById('factory-assignment-search');
    if (search) {
        search.addEventListener('input', function () {
            var q = this.value.trim().toLowerCase();
            document.querySelectorAll('#factory-assignment-list .factory-assignment-item').forEach(function (row) {
                var hay = row.getAttribute('data-search') || '';
                row.classList.toggle('hidden', q !== '' && hay.indexOf(q) === -1);
            });
        });
    }
})();
</script>
@endpush
