@extends('layouts.app')

@section('title', 'รายละเอียดตัวแทนจำหน่าย - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <a href="{{ route('suppliers.index') }}" class="p-2 rounded-lg hover:bg-gray-100 transition-colors">
                    <i class="fas fa-arrow-left text-gray-600"></i>
                </a>
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">รายละเอียดตัวแทนจำหน่าย</h2>
                    <p class="text-gray-600">ข้อมูลครบถ้วนของตัวแทนจำหน่าย</p>
                </div>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('suppliers.edit', $supplier->id) }}" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                    <i class="fas fa-edit mr-2"></i>
                    แก้ไข
                </a>
                <a href="{{ route('suppliers.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-list mr-2"></i>
                    กลับไปรายการ
                </a>
            </div>
        </div>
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

    <!-- Supplier Details -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Information -->
        <div class="lg:col-span-2">
            @include('suppliers.components.supplier-info-card', ['supplier' => $supplier])

            <!-- Additional Information -->
            <div class="mt-6 bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                        <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                        ข้อมูลเพิ่มเติม
                    </h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Created At -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-3">
                                <i class="fas fa-calendar-plus mr-2 text-blue-600"></i>
                                วันที่สร้าง
                            </label>
                            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                                <span class="text-sm text-gray-900">{{ $supplier->created_at ? $supplier->created_at->format('d/m/Y H:i') : '-' }}</span>
                            </div>
                        </div>

                        <!-- Updated At -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-3">
                                <i class="fas fa-calendar-check mr-2 text-blue-600"></i>
                                วันที่แก้ไขล่าสุด
                            </label>
                            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                                <span class="text-sm text-gray-900">{{ $supplier->updated_at ? $supplier->updated_at->format('d/m/Y H:i') : '-' }}</span>
                            </div>
                        </div>

                        <!-- Updated By -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-3">
                                <i class="fas fa-user-edit mr-2 text-blue-600"></i>
                                ผู้แก้ไขล่าสุด
                            </label>
                            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                                <span class="text-sm text-gray-900">{{ $supplier->update_by ?? '-' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                        <i class="fas fa-bolt text-yellow-600 mr-2"></i>
                        การดำเนินการด่วน
                    </h3>
                </div>
                <div class="p-6 space-y-3">
                    <a href="{{ route('suppliers.edit', $supplier->id) }}" class="w-full bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center justify-center">
                        <i class="fas fa-edit mr-2"></i>
                        แก้ไขข้อมูล
                    </a>
                    
                    @if($supplier->inactive == 0)
                        <form method="POST" action="{{ route('suppliers.destroy', $supplier->id) }}" class="w-full">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center" onclick="return confirm('คุณต้องการลบตัวแทนจำหน่ายนี้หรือไม่?')">
                                <i class="fas fa-trash mr-2"></i>
                                ลบข้อมูล
                            </button>
                        </form>
                    @else
                        <button class="w-full bg-gray-300 text-gray-500 px-4 py-2 rounded-lg cursor-not-allowed flex items-center justify-center" disabled>
                            <i class="fas fa-ban mr-2"></i>
                            ไม่สามารถลบได้
                        </button>
                    @endif
                </div>
            </div>

            <!-- Status Card -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                        <i class="fas fa-chart-pie text-purple-600 mr-2"></i>
                        สถานะปัจจุบัน
                    </h3>
                </div>
                <div class="p-6">
                    <div class="text-center">
                        <div class="w-16 h-16 {{ $supplier->inactive == 0 ? 'bg-green-100' : 'bg-red-100' }} rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="{{ $supplier->inactive == 0 ? 'fas fa-check-circle text-green-600' : 'fas fa-pause-circle text-red-600' }} text-2xl"></i>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-900 mb-2">{{ $supplier->status_text }}</h4>
                        <p class="text-sm text-gray-600">
                            {{ $supplier->inactive == 0 ? 'ตัวแทนจำหน่ายนี้กำลังใช้งานอยู่' : 'ตัวแทนจำหน่ายนี้หยุดใช้งานแล้ว' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Related Information -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                        <i class="fas fa-link text-indigo-600 mr-2"></i>
                        ข้อมูลที่เกี่ยวข้อง
                    </h3>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <!-- Transactions -->
                        <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-clipboard-list text-blue-600 mr-2"></i>
                                <span class="text-sm font-medium text-gray-900">รายการขนส่ง</span>
                            </div>
                            <span class="text-sm text-gray-600">-</span>
                        </div>

                        <!-- Contracts -->
                        <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-file-contract text-green-600 mr-2"></i>
                                <span class="text-sm font-medium text-gray-900">สัญญา</span>
                            </div>
                            <span class="text-sm text-gray-600">-</span>
                        </div>

                        <!-- Reports -->
                        <div class="flex items-center justify-between p-3 bg-purple-50 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-chart-bar text-purple-600 mr-2"></i>
                                <span class="text-sm font-medium text-gray-900">รายงาน</span>
                            </div>
                            <span class="text-sm text-gray-600">-</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
