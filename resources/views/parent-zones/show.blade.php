@extends('layouts.app')

@section('title', 'รายละเอียดภูมิภาค - TES Group')

@section('content')
<div class="p-6">
    <!-- Success Message -->
    @if(session('success'))
        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif

    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">รายละเอียดภูมิภาค</h2>
                <p class="text-gray-600">ข้อมูลภูมิภาค: {{ $parentZone->parent_zone_name }}</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('parent-zones.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
                <a href="{{ route('parent-zones.edit', $parentZone) }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-edit mr-2"></i>
                    แก้ไข
                </a>
            </div>
        </div>
    </div>

    <!-- Parent Zone Details -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Information -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">ข้อมูลภูมิภาค</h3>
                </div>
                <div class="p-6">
                    <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">รหัสเขต</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ $parentZone->parent_zone_code ?: 'ไม่ระบุ' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">ชื่อเขต</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $parentZone->parent_zone_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">สถานะ</dt>
                            <dd class="mt-1">
                                @if($parentZone->inactive == 0)
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        ใช้งาน
                                    </span>
                                @else
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                        <i class="fas fa-times-circle mr-1"></i>
                                        หยุดใช้งาน
                                    </span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">ผู้แก้ไขล่าสุด</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ $parentZone->update_by ? 'ID: ' . $parentZone->update_by : 'ไม่ระบุ' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">วันที่สร้าง</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ \Carbon\Carbon::parse($parentZone->created_at)->format('d/m/Y H:i') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">วันที่แก้ไขล่าสุด</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ \Carbon\Carbon::parse($parentZone->updated_at)->format('d/m/Y H:i') }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Actions & Status -->
        <div class="space-y-6">
            <!-- Status Card -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">สถานะ</h3>
                    <div class="flex items-center justify-center">
                        @if($parentZone->inactive == 0)
                            <div class="text-center">
                                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                                </div>
                                <p class="text-sm font-medium text-green-800">ใช้งานอยู่</p>
                            </div>
                        @else
                            <div class="text-center">
                                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-times-circle text-red-600 text-2xl"></i>
                                </div>
                                <p class="text-sm font-medium text-red-800">หยุดใช้งาน</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">การดำเนินการ</h3>
                    <div class="space-y-3">
                        <a href="{{ route('parent-zones.edit', $parentZone) }}" class="w-full bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors flex items-center justify-center">
                            <i class="fas fa-edit mr-2"></i>
                            แก้ไขข้อมูล
                        </a>
                        <button onclick="deleteParentZone({{ $parentZone->id }})" class="w-full bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors flex items-center justify-center">
                            <i class="fas fa-trash mr-2"></i>
                            ลบภูมิภาค
                        </button>
                    </div>
                </div>
            </div>

            <!-- Information -->
            <div class="bg-blue-50 rounded-lg border border-blue-200 p-4">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-600"></i>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800">ข้อมูลเพิ่มเติม</h3>
                        <div class="mt-2 text-sm text-blue-700">
                            <p>ภูมิภาคนี้ใช้สำหรับจัดกลุ่มพื้นที่การทำงานและสายงานต่างๆ ในระบบ</p>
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
<script>
// Delete Parent Zone Function
function deleteParentZone(id) {
    Swal.fire({
        title: 'ยืนยันการลบ',
        text: 'คุณต้องการลบภูมิภาคนี้หรือไม่?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'ลบ',
        cancelButtonText: 'ยกเลิก'
    }).then((result) => {
        if (result.isConfirmed) {
            showDeleteLoading();
            submitDeleteForm(id);
        }
    });
}

function showDeleteLoading() {
    Swal.fire({
        title: 'กำลังลบ...',
        text: 'กรุณารอสักครู่',
        allowOutsideClick: false,
        showConfirmButton: false,
        willOpen: () => Swal.showLoading()
    });
}

function submitDeleteForm(id) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `/parent-zones/${id}`;
    
    // Add CSRF token
    const csrfToken = document.createElement('input');
    csrfToken.type = 'hidden';
    csrfToken.name = '_token';
    csrfToken.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    
    // Add method spoofing for DELETE
    const methodField = document.createElement('input');
    methodField.type = 'hidden';
    methodField.name = '_method';
    methodField.value = 'DELETE';
    
    form.appendChild(csrfToken);
    form.appendChild(methodField);
    document.body.appendChild(form);
    form.submit();
}
</script>
@endpush
