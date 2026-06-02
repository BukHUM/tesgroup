@extends('layouts.app')

@section('title', 'ภูมิภาค - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ภูมิภาค</h2>
                <p class="text-gray-600">จัดการภูมิภาคระดับบนสุด และแยกสายงานภายใต้ภูมิภาค</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('parent-zones.routes.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 text-sm transition-colors">
                    <i class="fas fa-route mr-2 text-gray-500"></i>สายงาน
                </a>
                <a href="{{ route('parent-zones.regions.create') }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-plus mr-2"></i>เพิ่มภูมิภาค
                </a>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ภูมิภาคทั้งหมด</p>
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
                    <p class="text-sm font-medium text-gray-600">ภูมิภาคที่ใช้งาน</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['regions_active'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">รายการ</p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                </div>
            </div>
        </div>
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
                    <p class="text-sm font-medium text-gray-600">ภูมิภาคที่มีสายแล้ว</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['regions_with_routes'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">รายการ</p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-sitemap text-purple-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" action="{{ route('parent-zones.regions.index') }}">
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
                               placeholder="ชื่อภูมิภาค, รหัส..."
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                               autocomplete="off">
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 w-full xl:w-auto">
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                        <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกสถานะ</option>
                            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>ใช้งาน</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
                        </select>
                    </div>
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">มีสายงาน</label>
                        <select name="has_routes" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทั้งหมด</option>
                            <option value="yes" {{ request('has_routes') === 'yes' ? 'selected' : '' }}>มีสายแล้ว</option>
                            <option value="no" {{ request('has_routes') === 'no' ? 'selected' : '' }}>ยังไม่มีสาย</option>
                        </select>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 w-full xl:w-auto">
                    <div class="flex gap-2 w-full sm:w-auto">
                        <button type="submit" class="flex-1 sm:flex-none px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                            <i class="fas fa-search mr-2"></i>ค้นหา
                        </button>
                        <a href="{{ route('parent-zones.regions.index') }}" class="flex-1 sm:flex-none px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-center">
                            <i class="fas fa-times mr-2"></i>ล้าง
                        </a>
                    </div>
                </div>
            </div>
            @if(request()->hasAny(['search', 'status', 'has_routes']))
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
            title="รายการภูมิภาค"
            :index-route="route('parent-zones.regions.index')"
            :export-route="route('parent-zones.regions.export', request()->only(['search', 'status', 'has_routes']))"
            :filter-keys="['search', 'status', 'has_routes']"
            :default-per-page="20"
        />
        <x-list-bulk-bar :bulk-url="route('parent-zones.regions.bulk-action')" prefix="region" />
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">
                            <input type="checkbox" id="selectAllRegions" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" title="เลือกทั้งหมดในหน้านี้">
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ภูมิภาค</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">จำนวนสาย</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">โรงพยาบาล</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">โรงกำจัดมูลฝอย</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($regions as $region)
                    <x-list-row :href="route('parent-zones.show', $region)">
                        <x-list-row-select
                            :value="$region->id"
                            checkbox-class="region-bulk-checkbox"
                            :inactive="$region->inactive"
                        />
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center mr-3 shrink-0">
                                    <i class="fas fa-globe text-indigo-600"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $region->parent_zone_name }}</div>
                                    <div class="text-sm text-gray-500">รหัส: {{ $region->parent_zone_code ?: 'ไม่ระบุ' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $region->routes_count ?? 0 }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $region->hospitals_count ?? 0 }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $region->factories_count ?? 0 }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $region->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $region->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="tes-list-row-actions flex items-center gap-2">
                                <a href="{{ route('parent-zones.show', $region) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('parent-zones.edit', $region) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button type="button" onclick="deleteParentZone({{ $region->id }})" class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </x-list-row>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">ไม่มีข้อมูลภูมิภาค</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-list-pagination :paginator="$regions" :query="request()->query()" />
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('partials.list-bulk-scripts', [
    'bulkUrl' => route('parent-zones.regions.bulk-action'),
    'prefix' => 'region',
    'checkboxClass' => 'region-bulk-checkbox',
    'selectAllId' => 'selectAllRegions',
])
<script>
function deleteParentZone(id) {
    submitListDelete({
        url: '/parent-zones/' + id,
        confirmText: 'ต้องการลบรายการนี้หรือไม่?',
    });
}
</script>
@endpush
