@extends('layouts.app')

@section('title', 'เพิ่มตัวแทนจำหน่าย - TES Group')

@push('styles')
@include('suppliers.components.supplier-styles')
@endpush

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
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">เพิ่มตัวแทนจำหน่าย</h2>
                    <p class="text-gray-600">เพิ่มตัวแทนจำหน่ายใหม่เข้าสู่ระบบ</p>
                </div>
            </div>
            <div class="flex space-x-3">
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

    <!-- Create Form -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 supplier-card">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                        <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-handshake text-green-600 text-lg"></i>
                        </div>
                        เพิ่มข้อมูลตัวแทนจำหน่าย
                    </h3>
                </div>
                <div class="p-6">
                    <form method="POST" action="{{ route('suppliers.store') }}" class="supplier-form">
                        @csrf
            @include('partials.form-return-to')
                        
                        @include('suppliers.components.supplier-form-fields', ['isEdit' => false])

                        @include('suppliers.components.supplier-action-buttons')
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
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
                            <span>ชื่อตัวแทนจำหน่ายเป็นข้อมูลที่จำเป็น</span>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-info text-blue-500 mr-2 mt-0.5"></i>
                            <span>ข้อมูลจะถูกบันทึกอัตโนมัติเมื่อกดปุ่มบันทึก</span>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-lightbulb text-purple-500 mr-2 mt-0.5"></i>
                            <span>สามารถแก้ไขข้อมูลได้ภายหลัง</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Preview -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                        <i class="fas fa-eye text-blue-600 mr-2"></i>
                        ตัวอย่างข้อมูล
                    </h3>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">รหัสตัวแทนจำหน่าย</label>
                            <div class="p-3 bg-gray-50 rounded-lg border">
                                <span class="text-sm text-gray-900" id="preview-code">-</span>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อตัวแทนจำหน่าย</label>
                            <div class="p-3 bg-gray-50 rounded-lg border">
                                <span class="text-sm text-gray-900" id="preview-name">-</span>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                            <div class="p-3 bg-gray-50 rounded-lg border">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800" id="preview-status">ใช้งาน</span>
                            </div>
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
                    <a href="{{ route('suppliers.index') }}" class="w-full bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center">
                        <i class="fas fa-list mr-2"></i>
                        ดูรายการทั้งหมด
                    </a>
                    
                    <button type="button" onclick="clearForm()" class="w-full bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors flex items-center justify-center">
                        <i class="fas fa-eraser mr-2"></i>
                        ล้างฟอร์ม
                    </button>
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

    // Form preview and validation
    const form = document.querySelector('form');
    const submitBtn = form.querySelector('button[type="submit"]');
    const supCodeInput = document.getElementById('sup_code');
    const supNameInput = document.getElementById('sup_name');
    const inactiveSelect = document.getElementById('inactive');
    
    // Preview elements
    const previewCode = document.getElementById('preview-code');
    const previewName = document.getElementById('preview-name');
    const previewStatus = document.getElementById('preview-status');
    
    // Update preview
    function updatePreview() {
        SupplierUtils.updatePreview(
            [supCodeInput, supNameInput, inactiveSelect],
            [previewCode, previewName, previewStatus]
        );
    }
    
    // Add event listeners
    [supCodeInput, supNameInput, inactiveSelect].forEach(input => {
        input.addEventListener('input', updatePreview);
    });
    
    // Form validation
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
    
    // Clear form function
    window.clearForm = function() {
        SupplierUtils.clearForm(form, ['sup_code', 'sup_name', 'inactive']);
    };
    
    // Initial preview update
    updatePreview();
});
</script>
@endpush
