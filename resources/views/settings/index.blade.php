@extends('layouts.app')

@section('title', 'ตั้งค่าระบบ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ตั้งค่าระบบ</h2>
                <p class="text-gray-600">จัดการการตั้งค่าระบบและข้อมูลสำคัญ</p>
            </div>
        </div>
    </div>

    <!-- Settings Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

        <!-- Backup Management -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-database text-green-600 text-xl"></i>
                </div>
                <span class="text-sm text-gray-500">สำรองข้อมูล</span>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">สำรองข้อมูล</h3>
            <p class="text-gray-600 text-sm mb-4">สร้างและจัดการไฟล์สำรองข้อมูลระบบ</p>
            <a href="{{ route('settings.backup') }}" class="inline-flex items-center text-green-600 hover:text-green-700 font-medium">
                ไปจัดการ
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>

        <!-- Audit Log -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clipboard-list text-blue-600 text-xl"></i>
                </div>
                <span class="text-sm text-gray-500">Audit Log</span>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Audit Log</h3>
            <p class="text-gray-600 text-sm mb-4">ดูประวัติการใช้งานและกิจกรรมในระบบ</p>
            <a href="{{ route('settings.audit-log') }}" class="inline-flex items-center text-blue-600 hover:text-blue-700 font-medium">
                ไปดู
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>

        <!-- Department Management -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-building text-orange-600 text-xl"></i>
                </div>
                <span class="text-sm text-gray-500">{{ $departments->count() }} แผนก</span>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">จัดการแผนก</h3>
            <p class="text-gray-600 text-sm mb-4">จัดการแผนกและตำแหน่งงานในองค์กร</p>
            <a href="#" class="inline-flex items-center text-orange-600 hover:text-orange-700 font-medium">
                ไปจัดการ
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>

        <!-- System Information -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-info-circle text-gray-600 text-xl"></i>
                </div>
                <span class="text-sm text-gray-500">ข้อมูลระบบ</span>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">ข้อมูลระบบ</h3>
            <p class="text-gray-600 text-sm mb-4">ดูข้อมูลเวอร์ชันและสถานะของระบบ</p>
            <a href="{{ route('settings.system-info') }}" class="inline-flex items-center text-gray-600 hover:text-gray-700 font-medium">
                ดูข้อมูล
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>

        <!-- Cache Management -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-sync-alt text-purple-600 text-xl"></i>
                </div>
                <span class="text-sm text-gray-500">Cache</span>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">จัดการ Cache</h3>
            <p class="text-gray-600 text-sm mb-4">ล้าง cache ระบบเพื่อเพิ่มประสิทธิภาพ</p>
            <button onclick="clearCache()" class="inline-flex items-center text-purple-600 hover:text-purple-700 font-medium">
                ล้าง Cache
                <i class="fas fa-trash-alt ml-2"></i>
            </button>
        </div>

        <!-- Maintenance -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-tools text-red-600 text-xl"></i>
                </div>
                <span class="text-sm text-gray-500">บำรุงรักษา</span>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">บำรุงรักษา</h3>
            <p class="text-gray-600 text-sm mb-4">เครื่องมือสำหรับบำรุงรักษาระบบ</p>
            <a href="{{ route('settings.maintenance') }}" class="inline-flex items-center text-red-600 hover:text-red-700 font-medium">
                ไปใช้
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="mt-8 bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">สถิติระบบ</h3>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="text-center">
                <div class="text-2xl font-bold text-purple-600">{{ \App\Models\User::where('user_level', '>=', 3)->count() }}</div>
                <div class="text-sm text-gray-500">ผู้ดูแลระบบ</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-blue-600">{{ $departments->count() }}</div>
                <div class="text-sm text-gray-500">แผนกทั้งหมด</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-green-600">{{ \App\Models\User::count() }}</div>
                <div class="text-sm text-gray-500">ผู้ใช้ทั้งหมด</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-orange-600">{{ \App\Models\User::where('inactive', 0)->count() }}</div>
                <div class="text-sm text-gray-500">ผู้ใช้ที่ใช้งาน</div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function clearCache() {
    Swal.fire({
        title: 'ยืนยันการล้าง Cache',
        text: 'คุณต้องการล้าง cache ระบบหรือไม่?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#7c3aed',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'ล้าง Cache',
        cancelButtonText: 'ยกเลิก',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            return fetch('{{ route("settings.clear-cache") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('เกิดข้อผิดพลาดในการล้าง cache');
                }
                return response.json();
            })
            .catch(error => {
                Swal.showValidationMessage(`เกิดข้อผิดพลาด: ${error.message}`);
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'สำเร็จ!',
                text: 'ล้าง cache เรียบร้อยแล้ว',
                icon: 'success',
                confirmButtonColor: '#7c3aed',
                timer: 3000,
                timerProgressBar: true
            });
        }
    });
}
</script>
@endpush
@endsection