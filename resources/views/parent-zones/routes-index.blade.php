@extends('layouts.app')

@section('title', 'สายงาน - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">สายงาน</h2>
                <p class="text-gray-600">จัดการรหัสสายและรายละเอียดสายงานภายใต้ภูมิภาค (รหัสสายไม่ซ้ำทั้งระบบ)</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('parent-zones.regions.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 text-sm transition-colors">
                    <i class="fas fa-globe mr-2 text-gray-500"></i>ภูมิภาค
                </a>
                <button type="button" id="btnOpenCreateRouteModal" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-plus mr-2"></i>เพิ่มสายงาน
                </button>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">สายงานทั้งหมด</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['routes'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">สาย</p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-route text-blue-600 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">สายที่ใช้งาน</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['routes_active'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">สาย</p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ภูมิภาค</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['regions'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">รายการ</p>
                </div>
                <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-globe text-indigo-600 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">รพ. ผูกสาย</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['hospitals_on_routes'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">แห่ง</p>
                </div>
                <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-hospital text-orange-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" action="{{ route('parent-zones.routes.index') }}">
            <div class="flex flex-col xl:flex-row gap-4 items-end">
                <div class="flex-1 w-full">
                    <label class="block text-sm font-medium text-gray-700 mb-1">ค้นหา</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="รหัสสาย, ชื่อสาย, ชื่อภูมิภาค..."
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                               autocomplete="off">
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 w-full xl:w-auto">
                    <div class="w-full sm:w-auto min-w-[10rem]">
                        <label class="block text-sm font-medium text-gray-700 mb-1">ภูมิภาค</label>
                        <select name="region" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกภูมิภาค</option>
                            @foreach($regionOptions as $opt)
                                <option value="{{ $opt->id }}" {{ (string) request('region') === (string) $opt->id ? 'selected' : '' }}>
                                    {{ $opt->parent_zone_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                        <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกสถานะ</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>ใช้งาน</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
                        </select>
                    </div>
                </div>
                <div class="flex gap-2 w-full xl:w-auto">
                    <button type="submit" class="flex-1 sm:flex-none px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-search mr-2"></i>ค้นหา
                    </button>
                    <a href="{{ route('parent-zones.routes.index') }}" class="flex-1 sm:flex-none px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-center">
                        <i class="fas fa-times mr-2"></i>ล้าง
                    </a>
                </div>
            </div>
            @if(request()->hasAny(['search', 'status', 'region']))
                <div class="mt-4 flex items-center text-sm text-primary-600">
                    <i class="fas fa-filter mr-1"></i>
                    <span>กรองข้อมูลแล้ว</span>
                </div>
            @endif
        </form>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
            <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <x-list-index-toolbar
            title="รายการสายงาน"
            :index-route="route('parent-zones.routes.index')"
            :export-route="route('parent-zones.routes.export', request()->only(['search', 'status', 'region']))"
            :filter-keys="['search', 'status', 'region']"
            :default-per-page="20"
        />
        <x-list-bulk-bar :bulk-url="route('parent-zones.routes.bulk-action')" prefix="route" />
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">
                            <input type="checkbox" id="selectAllRoutes" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" title="เลือกทั้งหมดในหน้านี้">
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สายงาน</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ภูมิภาค</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">โรงพยาบาล</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($routes as $route)
                    <x-list-row :href="route('parent-zones.show', $route)">
                        <x-list-row-select
                            :value="$route->id"
                            checkbox-class="route-bulk-checkbox"
                            :inactive="$route->inactive"
                        />
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3 shrink-0">
                                    <i class="fas fa-route text-blue-600"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $route->parent_zone_name }}</div>
                                    <div class="text-sm text-gray-500">รหัสสาย: {{ $route->parent_zone_code }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ optional($route->parentZone)->parent_zone_name ?? '—' }}</div>
                            <div class="text-sm text-gray-500">{{ optional($route->parentZone)->parent_zone_code ?: '' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $route->hospitals_count ?? 0 }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $route->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $route->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="tes-list-row-actions flex items-center gap-2">
                                <a href="{{ route('parent-zones.show', $route) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('parent-zones.edit', $route) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button type="button" onclick="deleteParentZone({{ $route->id }})" class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </x-list-row>
                    @endforeach
                    @foreach($orphanRoutes as $route)
                    <tr class="bg-amber-50 hover:bg-amber-100/80">
                        <td class="px-4 py-4"></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center mr-3 shrink-0">
                                    <i class="fas fa-exclamation-triangle text-amber-700"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-amber-900">{{ $route->parent_zone_name }}</div>
                                    <div class="text-sm text-amber-800">รหัส: {{ $route->parent_zone_code ?: '—' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-amber-900 font-medium">ไม่พบภูมิภาคหลัก</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $route->hospitals_count ?? 0 }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $route->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $route->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <a href="{{ route('parent-zones.edit', $route) }}" class="text-green-600 hover:text-green-900">แก้ไขให้ผูกภูมิภาค</a>
                        </td>
                    </tr>
                    @endforeach
                    @if($routes->total() === 0 && $orphanRoutes->isEmpty())
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">ไม่มีข้อมูลสายงาน</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>
        <x-list-pagination :paginator="$routes" :query="request()->query()" />
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('partials.list-bulk-scripts', [
    'bulkUrl' => route('parent-zones.routes.bulk-action'),
    'prefix' => 'route',
    'checkboxClass' => 'route-bulk-checkbox',
    'selectAllId' => 'selectAllRoutes',
])
<script>
function deleteParentZone(id) {
    submitListDelete({
        url: '/parent-zones/' + id,
        confirmText: 'ต้องการลบรายการนี้หรือไม่?',
    });
}
</script>

{{-- Create Route Modal --}}
<div id="createRouteModal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
    <div class="absolute inset-0 bg-black/50"></div>
    <div class="relative mx-auto mt-16 w-full max-w-xl px-4">
        <div class="rounded-xl bg-white shadow-xl border border-gray-200 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 bg-slate-50">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">เพิ่มสายงาน</h3>
                    <p class="text-xs text-gray-500 mt-0.5">ลำดับการกรอก: รหัสสาย → ภูมิภาค → รายละเอียดสายงาน</p>
                </div>
                <button type="button" id="btnCloseCreateRouteModal" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="createRouteForm" action="{{ route('parent-zones.routes.store') }}" method="POST" class="p-5">
                @csrf

                <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <p class="font-medium mb-1"><i class="fas fa-info-circle mr-1"></i> รหัสสายงาน (เช่น 001, 002, 003)</p>
                    <p class="text-xs text-amber-900/90">รหัสสายต้องไม่ซ้ำทั้งระบบ — แต่ละสายเป็นย่อยของภูมิภาคที่เลือก</p>
                </div>

                {{-- 1) Code --}}
                <div class="mb-4">
                    <label for="modal_parent_zone_code" class="block text-sm font-medium text-gray-700 mb-2">รหัสสาย <span class="text-red-500">*</span></label>
                    <input type="text" id="modal_parent_zone_code" name="parent_zone_code" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           maxlength="50" placeholder="เช่น 001, LINE-A">
                    <p class="mt-1 text-xs text-gray-500">แนะนำ: ใช้เลขต่อเนื่องตามข้อมูลเดิม</p>
                </div>

                {{-- 2) Region --}}
                <div class="mb-4">
                    <label for="modal_parent_id" class="block text-sm font-medium text-gray-700 mb-2">ภูมิภาค <span class="text-red-500">*</span></label>
                    <select name="parent_id" id="modal_parent_id" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">— เลือกภูมิภาค —</option>
                        @foreach($regionOptions as $r)
                            <option value="{{ $r->id }}">{{ $r->parent_zone_name }}@if($r->parent_zone_code) ({{ $r->parent_zone_code }})@endif</option>
                        @endforeach
                    </select>
                </div>

                {{-- 3) Name --}}
                <div class="mb-4">
                    <label for="modal_parent_zone_name" class="block text-sm font-medium text-gray-700 mb-2">รายละเอียดสายงาน <span class="text-red-500">*</span></label>
                    <input type="text" id="modal_parent_zone_name" name="parent_zone_name" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           maxlength="255" placeholder="เช่น สายเก็บกลางเมือง">
                </div>

                <div class="mb-5">
                    <span class="block text-sm font-medium text-gray-700 mb-2">สถานะ</span>
                    <div class="flex items-center space-x-4">
                        <label class="flex items-center">
                            <input type="radio" name="inactive" value="0" checked class="h-4 w-4 text-primary-600 border-gray-300">
                            <span class="ml-2 text-sm text-gray-700">ใช้งาน</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="inactive" value="1" class="h-4 w-4 text-primary-600 border-gray-300">
                            <span class="ml-2 text-sm text-gray-700">หยุดใช้งาน</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" id="btnCancelCreateRouteModal" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">ยกเลิก</button>
                    <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                        <i class="fas fa-save mr-2"></i>บันทึก
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const openBtn = document.getElementById('btnOpenCreateRouteModal');
    const modal = document.getElementById('createRouteModal');
    const closeBtn = document.getElementById('btnCloseCreateRouteModal');
    const cancelBtn = document.getElementById('btnCancelCreateRouteModal');
    const firstInput = document.getElementById('modal_parent_zone_code');

    function openModal() {
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        setTimeout(() => firstInput?.focus(), 50);
        document.body.classList.add('overflow-hidden');
    }
    function closeModal() {
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
    }

    openBtn?.addEventListener('click', openModal);
    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => {
        if (e.target === modal || e.target === modal.querySelector('.absolute')) closeModal();
    });
    document.addEventListener('keydown', (e) => {
        if (!modal.classList.contains('hidden') && e.key === 'Escape') closeModal();
    });
})();
</script>
@endpush
