@extends('layouts.app')

@section('title', 'รายละเอียดประเภทมูลฝอย - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">รายละเอียดประเภทมูลฝอย</h2>
                <p class="text-gray-600">ข้อมูลประเภทมูลฝอย: {{ $wasteType->waste_name }}</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('waste-types.edit', $wasteType->id) }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-edit mr-2"></i>
                    แก้ไข
                </a>
                <a href="{{ route('waste-types.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <!-- Waste Type Details -->
    <div class="max-w-4xl">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Main Information -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">ข้อมูลพื้นฐาน</h3>
                    </div>
                    <div class="p-6">
                        <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">ชื่อประเภทมูลฝอย</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $wasteType->waste_name }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">รหัส</dt>
                                <dd class="mt-1 text-sm text-gray-900">#{{ $wasteType->id }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">สถานะ</dt>
                                <dd class="mt-1">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $wasteType->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $wasteType->status_text }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">วันที่สร้าง</dt>
                                <dd class="mt-1 text-sm text-gray-900">@datetime($wasteType->created_at)</dd>
                            </div>
                        </dl>
                        
                        @if($wasteType->note)
                        <div class="mt-6">
                            <dt class="text-sm font-medium text-gray-500">หมายเหตุ</dt>
                            <dd class="mt-1 text-sm text-gray-900 bg-gray-50 p-3 rounded-lg">{{ $wasteType->note }}</dd>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Status and Actions -->
            <div class="space-y-6">
                <!-- Status Card -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">สถานะ</h3>
                        <div class="flex items-center">
                            <div class="w-12 h-12 {{ $wasteType->getIconClass() }} rounded-lg flex items-center justify-center mr-3">
                                <i class="{{ $wasteType->getIcon() }} text-xl"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $wasteType->status_text }}</p>
                                <p class="text-xs text-gray-500">
                                    {{ $wasteType->inactive == 0 ? 'สามารถใช้งานได้' : 'ไม่สามารถใช้งานได้' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Update Information -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">ข้อมูลการอัปเดต</h3>
                        <dl class="space-y-3">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">อัปเดตล่าสุด</dt>
                                <dd class="text-sm text-gray-900">@datetime($wasteType->updated_at)</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">โดย</dt>
                                <dd class="text-sm text-gray-900">{{ $wasteType->updater->name ?? 'ไม่ระบุ' }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Actions -->
                <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">การดำเนินการ</h3>
                        <div class="space-y-3">
                            <a href="{{ route('waste-types.edit', $wasteType->id) }}" 
                               class="w-full flex items-center justify-center px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                                <i class="fas fa-edit mr-2"></i>
                                แก้ไขข้อมูล
                            </a>
                            
                            <form method="POST" action="{{ route('waste-types.destroy', $wasteType->id) }}" 
                                  onsubmit="return confirm('คุณต้องการลบประเภทมูลฝอยนี้หรือไม่?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" 
                                        class="w-full flex items-center justify-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                                    <i class="fas fa-trash mr-2"></i>
                                    ลบข้อมูล
                                </button>
                            </form>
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
    // Show success message if exists
    @if(session('success'))
        Swal.fire({
            title: 'สำเร็จ!',
            text: '{{ session('success') }}',
            icon: 'success',
            confirmButtonText: 'ตกลง'
        });
    @endif

    @if(session('error'))
        Swal.fire({
            title: 'เกิดข้อผิดพลาด!',
            text: '{{ session('error') }}',
            icon: 'error',
            confirmButtonText: 'ตกลง'
        });
    @endif
</script>
@endpush
