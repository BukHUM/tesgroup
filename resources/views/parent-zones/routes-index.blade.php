@extends('layouts.app')

@section('title', 'สายงาน - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">สายงาน</h2>
                <p class="text-gray-600">จัดการรหัสสายและรายละเอียดสายงานภายใต้ภูมิภาค (รหัสสายไม่ซ้ำในภูมิภาคเดียวกัน)</p>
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider min-w-[12rem]">เจ้าหน้าที่</th>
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
                                    <div class="text-sm font-medium text-gray-900">{{ $route->routeListLabel() }}</div>
                                    @if($route->isAllRegionsRoute() && $route->hospitalTypeNamesText() !== '')
                                    <div class="text-xs text-violet-700 mt-0.5">ประเภท รพ.: {{ $route->hospitalTypeNamesText() }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $route->routeRegionLabel() }}</div>
                            <div class="text-sm text-gray-500">
                                @if($route->isAllRegionsRoute())
                                    ALL
                                @else
                                    {{ optional($route->parentZone)->parent_zone_code ?: '' }}
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $route->hospitals_count ?? 0 }}</td>
                        <td class="px-6 py-4 align-top">
                            @include('parent-zones.partials.route-staff-cell', ['route' => $route])
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $route->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $route->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="tes-list-row-actions flex items-center gap-2">
                                <a href="{{ route('parent-zones.show', $route) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <button type="button"
                                        class="text-success-600 hover:text-success-900 btn-edit-route"
                                        data-route='@json($route->route_form_payload ?? [])'>แก้ไข</button>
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
                                    <div class="text-sm font-medium text-amber-900">{{ $route->routeListLabel() }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-amber-900 font-medium">ไม่พบภูมิภาคหลัก</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $route->hospitals_count ?? 0 }}</td>
                        <td class="px-6 py-4 align-top">
                            @include('parent-zones.partials.route-staff-cell', ['route' => $route])
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $route->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $route->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <button type="button"
                                    class="text-green-600 hover:text-green-900 btn-edit-route"
                                    data-route='@json($route->route_form_payload ?? [])'>แก้ไขให้ผูกภูมิภาค</button>
                        </td>
                    </tr>
                    @endforeach
                    @if($routes->total() === 0 && $orphanRoutes->isEmpty())
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">ไม่มีข้อมูลสายงาน</td>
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

@include('parent-zones.partials.route-form-modals')
@include('parent-zones.partials.route-form-modals-script')
@endpush
