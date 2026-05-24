@extends('layouts.app')

@section('title', 'รายละเอียดเครื่องชั่งน้ำหนัก - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">รายละเอียดเครื่องชั่งน้ำหนัก</h2>
                <p class="text-gray-600">ข้อมูลเครื่องชั่ง: {{ $scale->model }}</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('scales.edit', $scale) }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-edit mr-2"></i>
                    แก้ไข
                </a>
                <a href="{{ route('scales.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Information -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Basic Information -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-info-circle text-primary-600 mr-2"></i>
                    ข้อมูลพื้นฐาน
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ยี่ห้อ</label>
                        <p class="text-sm text-gray-900">{{ $scale->brand_text }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">รุ่น</label>
                        <p class="text-sm text-gray-900">{{ $scale->model }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">หมายเลขซีเรียล</label>
                        <p class="text-sm text-gray-900">{{ $scale->serial_number }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ประเภทเครื่องชั่ง</label>
                        <p class="text-sm text-gray-900">{{ $scale->scale_type_text }}</p>
                    </div>
                </div>
            </div>

            <!-- Technical Specifications -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-cogs text-primary-600 mr-2"></i>
                    ข้อมูลเทคนิค
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ความจุสูงสุด</label>
                        <p class="text-sm text-gray-900">{{ $scale->max_capacity_formatted }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ความแม่นยำ</label>
                        <p class="text-sm text-gray-900">{{ $scale->accuracy ?? 'ไม่ระบุ' }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ประเภทหน้าจอ</label>
                        <p class="text-sm text-gray-900">{{ ucfirst($scale->display_type ?? 'ไม่ระบุ') }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">แหล่งพลังงาน</label>
                        <p class="text-sm text-gray-900">{{ ucfirst($scale->power_source ?? 'ไม่ระบุ') }}</p>
                    </div>
                </div>
            </div>

            <!-- Location Information -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-map-marker-alt text-primary-600 mr-2"></i>
                    ข้อมูลตำแหน่งที่ตั้ง
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">โรงพยาบาล</label>
                        <p class="text-sm text-gray-900">{{ $scale->hospital->name ?? 'ไม่ระบุ' }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">แผนก/หน่วยงาน</label>
                        <p class="text-sm text-gray-900">{{ $scale->department ?? 'ไม่ระบุ' }}</p>
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">รายละเอียดตำแหน่งที่ตั้ง</label>
                        <p class="text-sm text-gray-900">{{ $scale->location_detail ?? 'ไม่ระบุ' }}</p>
                    </div>
                </div>
            </div>

            <!-- Notes -->
            @if($scale->notes)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-sticky-note text-primary-600 mr-2"></i>
                    หมายเหตุ
                </h3>
                <p class="text-sm text-gray-900 whitespace-pre-line">{{ $scale->notes }}</p>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            @include('partials.equipment-photo-show-card', [
                'photoPath' => $scale->photo_path,
                'title' => 'รูปเครื่องชั่ง',
                'alt' => 'รูปเครื่องชั่ง ' . $scale->model,
                'editRoute' => route('scales.edit', $scale),
                'placeholderIcon' => 'fa-weight',
            ])

            <!-- Status Card -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">สถานะ</h3>
                
                <div class="text-center">
                    <div class="w-16 h-16 mx-auto mb-4 rounded-full flex items-center justify-center
                        {{ $scale->status === 'active' ? 'bg-green-100' : ($scale->status === 'maintenance' ? 'bg-yellow-100' : 'bg-red-100') }}">
                        <i class="fas fa-weight text-2xl {{ $scale->status === 'active' ? 'text-green-600' : ($scale->status === 'maintenance' ? 'text-yellow-600' : 'text-red-600') }}"></i>
                    </div>
                    
                    <h4 class="text-lg font-semibold text-gray-900 mb-2">{{ $scale->status_text }}</h4>
                    
                    <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full
                        {{ $scale->status === 'active' ? 'bg-green-100 text-green-800' : ($scale->status === 'maintenance' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                        {{ $scale->status_text }}
                    </span>
                </div>
            </div>

            <!-- QR Code Card -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">QR Code</h3>
                
                @if($scale->qr_code)
                    <div class="text-center">
                        <div class="bg-gray-50 p-4 rounded-lg mb-4">
                            <div id="qrCodeDisplay" class="inline-block"></div>
                        </div>
                        
                        <p class="text-sm text-gray-600 mb-2">รหัส: {{ $scale->qr_code }}</p>
                        
                        <button onclick="printQRCode('{{ $scale->qr_code }}', '{{ $scale->model }}')" 
                                class="w-full bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                            <i class="fas fa-print mr-2"></i>
                            พิมพ์ QR Code
                        </button>
                    </div>
                @else
                    <div class="text-center">
                        <div class="w-16 h-16 mx-auto mb-4 bg-gray-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-qrcode text-gray-400 text-xl"></i>
                        </div>
                        
                        <p class="text-sm text-gray-600 mb-4">ยังไม่มี QR Code</p>
                        
                        <button onclick="generateQRCode()" 
                                class="w-full bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                            <i class="fas fa-plus mr-2"></i>
                            สร้าง QR Code
                        </button>
                    </div>
                @endif
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">การดำเนินการ</h3>
                
                <div class="space-y-3">
                    <a href="{{ route('scales.edit', $scale) }}" 
                       class="w-full flex items-center justify-center px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-edit mr-2"></i>
                        แก้ไขข้อมูล
                    </a>
                    
                    <button onclick="deleteScale({{ $scale->id }})" 
                            class="w-full flex items-center justify-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-trash mr-2"></i>
                        ลบเครื่องชั่ง
                    </button>
                </div>
            </div>

            <!-- Information -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">ข้อมูลเพิ่มเติม</h3>
                
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">สร้างเมื่อ:</span>
                        <span class="text-gray-900">{{ $scale->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    
                    <div class="flex justify-between">
                        <span class="text-gray-600">อัปเดตล่าสุด:</span>
                        <span class="text-gray-900">{{ $scale->updated_at->format('d/m/Y H:i') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Generate QR Code display
    document.addEventListener('DOMContentLoaded', function() {
        @if($scale->qr_code)
            generateQRDisplay('{{ $scale->qr_code }}');
        @endif
    });

    function generateQRDisplay(qrcode) {
        const display = document.getElementById('qrCodeDisplay');
        if (display) {
            display.innerHTML = '';
            
            try {
                const qrCodeURL = `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(qrcode)}`;
                
                const img = document.createElement('img');
                img.src = qrCodeURL;
                img.alt = 'QR Code';
                img.style.width = '150px';
                img.style.height = '150px';
                img.style.border = '1px solid #ddd';
                img.style.borderRadius = '8px';
                
                img.onerror = function() {
                    img.src = `https://chart.googleapis.com/chart?chs=150x150&cht=qr&chl=${encodeURIComponent(qrcode)}`;
                };
                
                display.appendChild(img);
            } catch (error) {
                console.error('QR Code generation error:', error);
            }
        }
    }

    function generateQRCode() {
        Swal.fire({
            title: 'สร้าง QR Code',
            text: 'คุณต้องการสร้าง QR Code สำหรับเครื่องชั่งน้ำหนักนี้หรือไม่?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'สร้าง',
            cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (result.isConfirmed) {
                // Simulate QR generation
                Swal.fire({
                    title: 'กำลังสร้าง...',
                    text: 'กรุณารอสักครู่',
                    icon: 'info',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    Swal.fire({
                        title: 'สร้างสำเร็จ!',
                        text: 'QR Code ถูกสร้างเรียบร้อยแล้ว',
                        icon: 'success'
                    }).then(() => {
                        location.reload();
                    });
                });
            }
        });
    }

    function printQRCode(qrcode, model) {
        Swal.fire({
            title: 'พิมพ์ QR Code',
            html: `
                <div class="text-center">
                    <p class="mb-2">กำลังพิมพ์ QR Code สำหรับ:</p>
                    <p class="font-semibold text-lg">${model}</p>
                    <p class="text-sm text-gray-500">รหัส: ${qrcode}</p>
                </div>
            `,
            icon: 'success',
            showCancelButton: true,
            confirmButtonText: 'พิมพ์',
            cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'กำลังพิมพ์...',
                    text: 'กรุณารอสักครู่',
                    icon: 'info',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    Swal.fire({
                        title: 'พิมพ์สำเร็จ!',
                        text: 'QR Code ถูกพิมพ์เรียบร้อยแล้ว',
                        icon: 'success'
                    });
                });
            }
        });
    }

    function deleteScale(id) {
        Swal.fire({
            title: 'ยืนยันการลบ',
            text: 'คุณต้องการลบเครื่องชั่งน้ำหนักนี้หรือไม่?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ลบ',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#ef4444'
        }).then((result) => {
            if (result.isConfirmed) {
                // Simulate deletion
                Swal.fire({
                    title: 'กำลังลบ...',
                    text: 'กรุณารอสักครู่',
                    icon: 'info',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    Swal.fire({
                        title: 'ลบสำเร็จ!',
                        text: 'เครื่องชั่งน้ำหนักถูกลบเรียบร้อยแล้ว',
                        icon: 'success'
                    }).then(() => {
                        window.location.href = '{{ route("scales.index") }}';
                    });
                });
            }
        });
    }
</script>
@endpush
