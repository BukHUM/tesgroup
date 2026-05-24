@extends('layouts.app')

@section('title', 'แก้ไขตัวแทนจำหน่าย - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <a href="{{ route('suppliers.show', $supplier->id) }}" class="p-2 rounded-lg hover:bg-gray-100 transition-colors">
                    <i class="fas fa-arrow-left text-gray-600"></i>
                </a>
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขตัวแทนจำหน่าย</h2>
                    <p class="text-gray-600">แก้ไขข้อมูลตัวแทนจำหน่าย</p>
                </div>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('suppliers.show', $supplier->id) }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-eye mr-2"></i>
                    ดูข้อมูล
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

    <!-- Edit Form -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                        <div class="w-10 h-10 {{ $supplier->getIconClass() }} rounded-lg flex items-center justify-center mr-3">
                            <i class="{{ $supplier->getIcon() }} text-lg"></i>
                        </div>
                        แก้ไขข้อมูลตัวแทนจำหน่าย
                    </h3>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('suppliers.update', $supplier->id) }}">
                        @csrf
            @include('partials.form-return-to')
                        @method('PUT')
                        
                        @include('suppliers.components.supplier-form-fields', ['supplier' => $supplier, 'isEdit' => true])

                        @include('suppliers.components.supplier-action-buttons', ['supplier' => $supplier])
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Current Information -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                        <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                        ข้อมูลปัจจุบัน
                    </h3>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">รหัสตัวแทนจำหน่าย</label>
                        <div class="p-3 bg-gray-50 rounded-lg border">
                            <span class="text-sm text-gray-900">{{ $supplier->sup_code ?? '-' }}</span>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อตัวแทนจำหน่าย</label>
                        <div class="p-3 bg-gray-50 rounded-lg border">
                            <span class="text-sm text-gray-900">{{ $supplier->sup_name }}</span>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                        <div class="p-3 bg-gray-50 rounded-lg border">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $supplier->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $supplier->status_text }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Help -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                        <i class="fas fa-question-circle text-green-600 mr-2"></i>
                        คำแนะนำ
                    </h3>
                </div>
                <div class="p-6">
                    <div class="space-y-3 text-sm text-gray-600">
                        <div class="flex items-start">
                            <i class="fas fa-check-circle text-green-500 mr-2 mt-0.5"></i>
                            <span>กรอกข้อมูลให้ครบถ้วนเพื่อความถูกต้อง</span>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-exclamation-triangle text-yellow-500 mr-2 mt-0.5"></i>
                            <span>การเปลี่ยนสถานะจะส่งผลต่อการใช้งานทันที</span>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-info text-blue-500 mr-2 mt-0.5"></i>
                            <span>ข้อมูลจะถูกบันทึกอัตโนมัติเมื่อกดปุ่มบันทึก</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                        <i class="fas fa-bolt text-yellow-600 mr-2"></i>
                        การดำเนินการด่วน
                    </h3>
                </div>
                <div class="p-6 space-y-3">
                    <a href="{{ route('suppliers.show', $supplier->id) }}" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center">
                        <i class="fas fa-eye mr-2"></i>
                        ดูข้อมูล
                    </a>
                    
                    <form method="POST" action="{{ route('suppliers.destroy', $supplier->id) }}" class="w-full">
                        @csrf
            @include('partials.form-return-to')
                        @method('DELETE')
                        <button type="submit" class="w-full bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center" onclick="return confirm('คุณต้องการลบตัวแทนจำหน่ายนี้หรือไม่?')">
                            <i class="fas fa-trash mr-2"></i>
                            ลบข้อมูล
                        </button>
                    </form>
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

    // Form validation
    const form = document.querySelector('form');
    const submitBtn = form.querySelector('button[type="submit"]');
    
    form.addEventListener('submit', function(e) {
        if (!SupplierUtils.validateForm(form)) {
            e.preventDefault();
            SupplierUtils.showMessage('warning', 'ข้อมูลไม่ครบถ้วน!', 'กรุณากรอกข้อมูลให้ครบถ้วน');
            return false;
        }
        
        // Show loading
        const hideLoading = SupplierUtils.showLoading(submitBtn);
        
        // Hide loading if form submission fails
        setTimeout(hideLoading, 10000);
    });
});
</script>
@endpush
