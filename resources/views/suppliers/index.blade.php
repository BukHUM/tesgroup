@extends('layouts.app')

@section('title', 'ตัวแทนจำหน่าย - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ตัวแทนจำหน่าย</h2>
                <p class="text-gray-600">จัดการข้อมูลตัวแทนจำหน่ายและผู้ให้บริการ</p>
            </div>
            <a href="{{ route('suppliers.create') }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                <i class="fas fa-plus mr-2"></i>
                เพิ่มตัวแทนจำหน่าย
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="hidden grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- ตัวแทนทั้งหมด -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ตัวแทนทั้งหมด</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">รายการ</p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-handshake text-green-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- ใช้งาน -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ใช้งาน</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['active'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">รายการ</p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- หยุดใช้งาน -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">หยุดใช้งาน</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['inactive'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">รายการ</p>
                </div>
                <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-pause-circle text-red-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- เพิ่มใหม่ -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">เพิ่มใหม่</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['new'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">เดือนนี้</p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-plus-circle text-purple-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="hidden bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" action="{{ route('suppliers.index') }}">
            <div class="flex flex-col xl:flex-row gap-4 items-end">
                <!-- Search Input -->
                <div class="flex-1 w-full">
                    <label class="block text-sm font-medium text-gray-700 mb-1">ค้นหา</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <input type="text" 
                               id="search-input"
                               name="search" 
                               value="{{ request('search') }}"
                               placeholder="ค้นหาตัวแทนจำหน่าย..." 
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                               autocomplete="off">
                    </div>
                </div>
                
                <!-- Filter Options -->
                <div class="flex flex-col sm:flex-row gap-2 w-full xl:w-auto">
                    <!-- Status Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                        <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                            <option value="">ทุกสถานะ</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>ใช้งาน</option>
                            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
                        </select>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-2 w-full xl:w-auto">
                    <div class="flex gap-2 w-full sm:w-auto">
                        <button type="submit" class="flex-1 sm:flex-none px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                            <i class="fas fa-search mr-2"></i>
                            ค้นหา
                        </button>
                        <a href="{{ route('suppliers.index') }}" class="flex-1 sm:flex-none px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-center">
                            <i class="fas fa-times mr-2"></i>
                            ล้าง
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Filter Status Indicator -->
            @if(request()->hasAny(['search', 'status']))
                <div class="mt-4 flex items-center text-sm text-primary-600">
                    <i class="fas fa-filter mr-1"></i>
                    <span>กรองข้อมูลแล้ว</span>
                </div>
            @endif
        </form>
    </div>

    <!-- Success Message -->
    @if(session('success'))
        <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
            <i class="fas fa-exclamation-circle mr-2"></i>
            {{ session('error') }}
        </div>
    @endif

    <!-- Suppliers Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <x-list-index-toolbar
            title="รายการตัวแทนจำหน่ายทั้งหมด"
            :index-route="route('suppliers.index')"
            :export-route="route('suppliers.export', request()->only(['search', 'status']))"
            :filter-keys="['search', 'status']"
            :default-per-page="20"
        />
        <x-list-bulk-bar :bulk-url="route('suppliers.bulk-action')" prefix="supplier" />
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">
                            <input type="checkbox" id="selectAllSuppliers" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" title="เลือกทั้งหมดในหน้านี้">
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">รหัส</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อตัวแทนจำหน่าย</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($suppliers ?? [] as $supplier)
                    <x-list-row :href="route('suppliers.show', $supplier->id)">
                        <td class="px-4 py-4 text-center align-middle">
                            <input type="checkbox" class="supplier-bulk-checkbox rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                   value="{{ $supplier->id }}" data-inactive="{{ $supplier->inactive }}">
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $supplier->sup_code ?? '-' }}</div>
                            <div class="text-sm text-gray-500">ID: {{ $supplier->id }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 {{ $supplier->getIconClass() }} rounded-lg flex items-center justify-center mr-3">
                                    <i class="{{ $supplier->getIcon() }} text-lg"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $supplier->sup_name }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $supplier->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $supplier->status_text }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="tes-list-row-actions flex space-x-2">
                                <a href="{{ route('suppliers.show', $supplier->id) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('suppliers.edit', $supplier->id) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button type="button"
                                    onclick="submitListDelete({ url: '{{ route('suppliers.destroy', $supplier->id) }}', confirmText: 'คุณต้องการลบตัวแทนจำหน่ายนี้หรือไม่?' })"
                                    class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </x-list-row>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-center text-gray-500">
                            <div class="py-12">
                                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i class="fas fa-handshake text-gray-400 text-2xl"></i>
                                </div>
                                <h3 class="text-lg font-medium text-gray-900 mb-2">ไม่มีข้อมูลตัวแทนจำหน่าย</h3>
                                <p class="text-gray-500 mb-4">เริ่มต้นด้วยการเพิ่มตัวแทนจำหน่ายใหม่</p>
                                <a href="{{ route('suppliers.create') }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                                    <i class="fas fa-plus mr-2"></i>
                                    เพิ่มตัวแทนจำหน่าย
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <x-list-pagination :paginator="$suppliers" :query="request()->query()" />
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('partials.list-bulk-scripts', [
    'bulkUrl' => route('suppliers.bulk-action'),
    'prefix' => 'supplier',
    'checkboxClass' => 'supplier-bulk-checkbox',
    'selectAllId' => 'selectAllSuppliers',
])
@include('suppliers.components.supplier-scripts')

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show session messages
    @if(session('success'))
        SupplierUtils.showMessage('success', 'สำเร็จ!', '{{ session('success') }}');
    @endif

    @if(session('error'))
        SupplierUtils.showMessage('error', 'เกิดข้อผิดพลาด!', '{{ session('error') }}');
    @endif
});
</script>
@endpush
