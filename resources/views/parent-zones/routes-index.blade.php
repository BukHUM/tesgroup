@extends('layouts.app')

@section('title', 'สายงาน - TES Group')

@section('content')
<div class="p-6">
    <div class="mb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">สายงาน</h2>
                <p class="text-gray-600">จัดการรหัสสายและรายละเอียดสายงานภายใต้ภูมิภาค (รหัสสายไม่ซ้ำทั้งระบบ)</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('parent-zones.regions.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-100 text-sm transition-colors">
                    <i class="fas fa-globe mr-2 text-gray-500"></i>ภูมิภาค
                </a>
                <a href="{{ route('parent-zones.routes.create') }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-plus mr-2"></i>เพิ่มสายงาน
                </a>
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
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">รายการสายงาน</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สายงาน</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ภูมิภาค</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">โรงพยาบาล</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($routes as $route)
                    <tr class="hover:bg-gray-50">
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
                            <div class="flex space-x-2">
                                <a href="{{ route('parent-zones.show', $route) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('parent-zones.edit', $route) }}" class="text-green-600 hover:text-green-900">แก้ไข</a>
                                <button type="button" onclick="deleteParentZone({{ $route->id }})" class="text-red-600 hover:text-red-900">ลบ</button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    @foreach($orphanRoutes as $route)
                    <tr class="bg-amber-50 hover:bg-amber-100/80">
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
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500">ไม่มีข้อมูลสายงาน</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if($routes->hasPages())
        <div class="px-6 py-4 border-t border-gray-200">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-700">
                    แสดง <span class="font-medium">{{ $routes->firstItem() }}</span> ถึง <span class="font-medium">{{ $routes->lastItem() }}</span>
                    จากทั้งหมด <span class="font-medium">{{ $routes->total() }}</span> รายการ
                </div>
                <div>{{ $routes->appends(request()->query())->links() }}</div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function deleteParentZone(id) {
    Swal.fire({
        title: 'ยืนยันการลบ',
        text: 'ต้องการลบรายการนี้หรือไม่?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'ลบ',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '/parent-zones/' + id;
            const csrf = document.createElement('input');
            csrf.type = 'hidden';
            csrf.name = '_token';
            csrf.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const methodField = document.createElement('input');
            methodField.type = 'hidden';
            methodField.name = '_method';
            methodField.value = 'DELETE';
            form.appendChild(csrf);
            form.appendChild(methodField);
            document.body.appendChild(form);
            form.submit();
        }
    });
}
</script>
@endpush
