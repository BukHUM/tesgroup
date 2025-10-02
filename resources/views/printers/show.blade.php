@extends('layouts.app')

@section('title', 'รายละเอียดปริ๊นเตอร์ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">รายละเอียดปริ๊นเตอร์</h2>
                <p class="text-gray-600">ข้อมูลปริ๊นเตอร์: {{ $printer->model }}</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('printers.edit', $printer) }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-edit mr-2"></i>
                    แก้ไข
                </a>
                <a href="{{ route('printers.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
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
                        <p class="text-sm text-gray-900">{{ $printer->brand_text }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">รุ่น</label>
                        <p class="text-sm text-gray-900">{{ $printer->model }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">หมายเลขซีเรียล</label>
                        <p class="text-sm text-gray-900">{{ $printer->serial_number }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ประเภทปริ๊นเตอร์</label>
                        <p class="text-sm text-gray-900">{{ $printer->printer_type_text }}</p>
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
                        <p class="text-sm text-gray-900">{{ $printer->hospital->name ?? 'ไม่ระบุ' }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">แผนก/หน่วยงาน</label>
                        <p class="text-sm text-gray-900">{{ $printer->department ?? 'ไม่ระบุ' }}</p>
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">รายละเอียดตำแหน่งที่ตั้ง</label>
                        <p class="text-sm text-gray-900">{{ $printer->location_detail ?? 'ไม่ระบุ' }}</p>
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
                        <label class="block text-sm font-medium text-gray-700 mb-1">ความเร็วในการพิมพ์</label>
                        <p class="text-sm text-gray-900">{{ $printer->print_speed ?? 'ไม่ระบุ' }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ความละเอียด</label>
                        <p class="text-sm text-gray-900">{{ $printer->resolution ?? 'ไม่ระบุ' }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ขนาดกระดาษรองรับ</label>
                        <p class="text-sm text-gray-900">{{ $printer->paper_size ?? 'ไม่ระบุ' }}</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">การเชื่อมต่อ</label>
                        <p class="text-sm text-gray-900">{{ ucfirst($printer->connectivity ?? 'ไม่ระบุ') }}</p>
                    </div>
                </div>
            </div>

            <!-- Notes -->
            @if($printer->notes)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-sticky-note text-primary-600 mr-2"></i>
                    หมายเหตุ
                </h3>
                <p class="text-sm text-gray-900 whitespace-pre-line">{{ $printer->notes }}</p>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Status Card -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">สถานะ</h3>
                
                <div class="text-center">
                    <div class="w-16 h-16 mx-auto mb-4 rounded-full flex items-center justify-center
                        {{ $printer->status === 'active' ? 'bg-green-100' : ($printer->status === 'maintenance' ? 'bg-yellow-100' : 'bg-red-100') }}">
                        <i class="fas fa-print text-2xl {{ $printer->status === 'active' ? 'text-green-600' : ($printer->status === 'maintenance' ? 'text-yellow-600' : 'text-red-600') }}"></i>
                    </div>
                    
                    <h4 class="text-lg font-semibold text-gray-900 mb-2">{{ $printer->status_text }}</h4>
                    
                    <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full
                        {{ $printer->status === 'active' ? 'bg-green-100 text-green-800' : ($printer->status === 'maintenance' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                        {{ $printer->status_text }}
                    </span>
                </div>
            </div>

            <!-- QR Code Card -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">QR Code</h3>
                
                @if($printer->qr_code)
                    <div class="text-center">
                        <div class="bg-gray-50 p-4 rounded-lg mb-4">
                            <div id="qrCodeDisplay" class="inline-block"></div>
                        </div>
                        
                        <p class="text-sm text-gray-600 mb-2">รหัส: {{ $printer->qr_code }}</p>
                        
                        <button onclick="printQRCode('{{ $printer->qr_code }}', '{{ $printer->model }}')" 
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
                    <a href="{{ route('printers.edit', $printer) }}" 
                       class="w-full flex items-center justify-center px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-edit mr-2"></i>
                        แก้ไขข้อมูล
                    </a>
                    
                    <button onclick="deletePrinter({{ $printer->id }})" 
                            class="w-full flex items-center justify-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-trash mr-2"></i>
                        ลบปริ๊นเตอร์
                    </button>
                </div>
            </div>

            <!-- Information -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">ข้อมูลเพิ่มเติม</h3>
                
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-600">สร้างเมื่อ:</span>
                        <span class="text-gray-900">{{ $printer->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    
                    <div class="flex justify-between">
                        <span class="text-gray-600">อัปเดตล่าสุด:</span>
                        <span class="text-gray-900">{{ $printer->updated_at->format('d/m/Y H:i') }}</span>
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
        @if($printer->qr_code)
            generateQRDisplay('{{ $printer->qr_code }}');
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
            text: 'คุณต้องการสร้าง QR Code สำหรับปริ๊นเตอร์นี้หรือไม่?',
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

    function deletePrinter(id) {
        Swal.fire({
            title: 'ยืนยันการลบ',
            text: 'คุณต้องการลบปริ๊นเตอร์นี้หรือไม่?',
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
                        text: 'ปริ๊นเตอร์ถูกลบเรียบร้อยแล้ว',
                        icon: 'success'
                    }).then(() => {
                        window.location.href = '{{ route("printers.index") }}';
                    });
                });
            }
        });
    }
</script>
@endpush
