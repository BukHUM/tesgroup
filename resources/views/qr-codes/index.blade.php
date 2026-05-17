@extends('layouts.app')

@section('title', 'QR Code - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">QR Code</h2>
                <p class="text-gray-600">สร้างและจัดการ QR Code สำหรับติดตามมูลฝอย</p>
            </div>
            <a href="{{ route('qr-codes.create') }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                <i class="fas fa-plus mr-2"></i>
                สร้าง QR Code ใหม่
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <!-- QR Code ทั้งหมด -->
        <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow cursor-pointer" onclick="window.location.href='{{ route('qr-codes.index') }}'">
            <div class="flex flex-col items-center text-center">
                <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center mb-2">
                    <i class="fas fa-qrcode text-indigo-600 text-lg"></i>
                </div>
                <p class="text-xs font-medium text-gray-600 mb-1">QR Code ทั้งหมด</p>
                <p class="text-xl font-bold text-gray-900">{{ $stats['total'] ?? 0 }}</p>
                <p class="text-xs text-gray-500">รหัส</p>
            </div>
        </div>

        <!-- รถเก็บขน -->
        <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow cursor-pointer" onclick="window.location.href='{{ route('vehicles.index') }}'">
            <div class="flex flex-col items-center text-center">
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mb-2">
                    <i class="fas fa-truck text-green-600 text-lg"></i>
                </div>
                <p class="text-xs font-medium text-gray-600 mb-1">รถเก็บขน</p>
                <p class="text-xl font-bold text-gray-900">{{ $stats['vehicles'] ?? 0 }}</p>
                <p class="text-xs text-gray-500">คัน</p>
            </div>
        </div>

        <!-- ถังขยะ -->
        <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow cursor-pointer" onclick="window.location.href='{{ route('tanks.index') }}'">
            <div class="flex flex-col items-center text-center">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mb-2">
                    <i class="fas fa-drum text-blue-600 text-lg"></i>
                </div>
                <p class="text-xs font-medium text-gray-600 mb-1">ถังขยะ</p>
                <p class="text-xl font-bold text-gray-900">{{ $stats['tanks'] ?? 0 }}</p>
                <p class="text-xs text-gray-500">ถัง</p>
            </div>
        </div>

        <!-- ปริ๊นเตอร์ -->
        <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow cursor-pointer" onclick="window.location.href='{{ route('printers.index') }}'">
            <div class="flex flex-col items-center text-center">
                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mb-2">
                    <i class="fas fa-print text-purple-600 text-lg"></i>
                </div>
                <p class="text-xs font-medium text-gray-600 mb-1">ปริ๊นเตอร์</p>
                <p class="text-xl font-bold text-gray-900">{{ $stats['printers'] ?? 0 }}</p>
                <p class="text-xs text-gray-500">เครื่อง</p>
            </div>
        </div>

        <!-- เครื่องชั่งน้ำหนัก -->
        <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow cursor-pointer" onclick="window.location.href='{{ route('scales.index') }}'">
            <div class="flex flex-col items-center text-center">
                <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center mb-2">
                    <i class="fas fa-weight text-orange-600 text-lg"></i>
                </div>
                <p class="text-xs font-medium text-gray-600 mb-1">เครื่องชั่งน้ำหนัก</p>
                <p class="text-xl font-bold text-gray-900">{{ $stats['scales'] ?? 0 }}</p>
                <p class="text-xs text-gray-500">เครื่อง</p>
            </div>
        </div>

        <!-- เครื่องแปลงไฟ -->
        <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow cursor-pointer" onclick="window.location.href='{{ route('inverters.index') }}'">
            <div class="flex flex-col items-center text-center">
                <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center mb-2">
                    <i class="fas fa-bolt text-yellow-600 text-lg"></i>
                </div>
                <p class="text-xs font-medium text-gray-600 mb-1">เครื่องแปลงไฟ</p>
                <p class="text-xl font-bold text-gray-900">{{ $stats['inverters'] ?? 0 }}</p>
                <p class="text-xs text-gray-500">เครื่อง</p>
            </div>
        </div>
    </div>


    <!-- QR Codes Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <x-list-index-toolbar
            title="รายการ QR Code ทั้งหมด"
            :index-route="route('qr-codes.index')"
            :export-route="route('qr-codes.export')"
            :filter-keys="[]"
            :default-per-page="20"
        />
        <x-list-bulk-bar :bulk-url="route('qr-codes.bulk-action')" prefix="qr" />
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">
                            <input type="checkbox" id="selectAllQrCodes" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" title="เลือกทั้งหมดในหน้านี้">
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">QR Code</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ประเภทอุปกรณ์</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ข้อมูลอุปกรณ์</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่สร้าง</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($qrCodes as $qrCode)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-4 text-center align-middle">
                            <input type="checkbox" class="qr-bulk-checkbox rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                   value="{{ $qrCode['bulk_key'] }}">
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-qrcode text-gray-600"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $qrCode['qr_code'] }}</div>
                                    <div class="text-sm text-gray-500">{{ $qrCode['equipment_name'] }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-{{ $qrCode['color'] }}-100 rounded-lg flex items-center justify-center mr-2">
                                    <i class="{{ $qrCode['icon'] }} text-{{ $qrCode['color'] }}-600 text-sm"></i>
                                </div>
                                <div class="text-sm text-gray-900">{{ $qrCode['equipment_name'] }}</div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $qrCode['equipment_info'] }}</div>
                            <div class="text-sm text-gray-500">{{ $qrCode['equipment_type'] }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $qrCode['created_at']->format('d/m/Y') }}</div>
                            <div class="text-sm text-gray-500">{{ $qrCode['created_at']->format('H:i') }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($qrCode['status'] === 'active')
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                    ใช้งาน
                                </span>
                            @else
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                    หยุดใช้งาน
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="viewQRCode('{{ $qrCode['qr_code'] }}')" class="text-primary-600 hover:text-primary-900">ดู</button>
                                <button onclick="printQRCode('{{ $qrCode['qr_code'] }}')" class="text-green-600 hover:text-green-900">พิมพ์</button>
                                <button type="button" onclick="deleteQRCode('{{ $qrCode['qr_code'] }}')" class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                            ไม่มีข้อมูล QR Code
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-list-pagination :paginator="$qrCodes" :query="request()->query()" />
    </div>
</div>
@endsection

@push('styles')
<style>
.stats-grid {
    display: grid;
    gap: 1rem;
    margin-bottom: 2rem;
}

@media (max-width: 640px) {
    .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 641px) and (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (min-width: 769px) {
    .stats-grid {
        grid-template-columns: repeat(6, minmax(0, 1fr));
    }
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('partials.qr-bulk-scripts', ['bulkUrl' => route('qr-codes.bulk-action'), 'prefix' => 'qr'])
<script>

    function viewQRCode(code) {
        // Determine equipment type based on QR code prefix
        let equipmentType = '';
        let equipmentIcon = '';
        let equipmentColor = '';
        
        if (code.startsWith('QR-V')) {
            equipmentType = 'รถเก็บขน';
            equipmentIcon = 'fas fa-truck';
            equipmentColor = 'green';
        } else if (code.startsWith('QR-T')) {
            equipmentType = 'ถังขยะ';
            equipmentIcon = 'fas fa-drum';
            equipmentColor = 'blue';
        } else if (code.startsWith('QR-P')) {
            equipmentType = 'ปริ๊นเตอร์';
            equipmentIcon = 'fas fa-print';
            equipmentColor = 'purple';
        } else if (code.startsWith('QR-S')) {
            equipmentType = 'เครื่องชั่งน้ำหนัก';
            equipmentIcon = 'fas fa-weight';
            equipmentColor = 'orange';
        } else if (code.startsWith('QR-I')) {
            equipmentType = 'เครื่องแปลงไฟ';
            equipmentIcon = 'fas fa-bolt';
            equipmentColor = 'yellow';
        }

        Swal.fire({
            title: 'ข้อมูล QR Code',
            html: `
                <div class="text-center">
                    <div class="mb-4">
                        <div class="w-16 h-16 bg-${equipmentColor}-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                            <i class="${equipmentIcon} text-${equipmentColor}-600 text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900">${equipmentType}</h3>
                        <p class="text-sm text-gray-500">รหัส: ${code}</p>
                    </div>
                    <div class="text-left space-y-2">
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">ประเภทอุปกรณ์:</span>
                            <span class="text-sm font-medium">${equipmentType}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">รหัส QR Code:</span>
                            <span class="text-sm font-medium">${code}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">สถานะ:</span>
                            <span class="text-sm font-medium text-green-600">ใช้งาน</span>
                        </div>
                    </div>
                </div>
            `,
            icon: 'info',
            confirmButtonText: 'ตกลง'
        });
    }

    function printQRCode(code) {
        // Determine equipment type for print
        let equipmentType = '';
        if (code.startsWith('QR-V')) {
            equipmentType = 'รถเก็บขน';
        } else if (code.startsWith('QR-T')) {
            equipmentType = 'ถังขยะ';
        } else if (code.startsWith('QR-P')) {
            equipmentType = 'ปริ๊นเตอร์';
        } else if (code.startsWith('QR-S')) {
            equipmentType = 'เครื่องชั่งน้ำหนัก';
        } else if (code.startsWith('QR-I')) {
            equipmentType = 'เครื่องแปลงไฟ';
        }

        Swal.fire({
            title: 'พิมพ์ QR Code',
            html: `
                <div class="text-center">
                    <p class="mb-2">กำลังพิมพ์ QR Code สำหรับ:</p>
                    <p class="font-semibold text-lg">${equipmentType}</p>
                    <p class="text-sm text-gray-500">รหัส: ${code}</p>
                </div>
            `,
            icon: 'success',
            showCancelButton: true,
            confirmButtonText: 'พิมพ์',
            cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (result.isConfirmed) {
                // Simulate printing process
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

    function deleteQRCode(code) {
        let equipmentType = '';
        if (code.startsWith('QR-V')) {
            equipmentType = 'รถเก็บขน';
        } else if (code.startsWith('QR-T')) {
            equipmentType = 'ถังขยะ';
        } else if (code.startsWith('QR-P')) {
            equipmentType = 'ปริ๊นเตอร์';
        } else if (code.startsWith('QR-S')) {
            equipmentType = 'เครื่องชั่งน้ำหนัก';
        } else if (code.startsWith('QR-I')) {
            equipmentType = 'เครื่องแปลงไฟ';
        }

        const confirmText = equipmentType
            ? 'คุณต้องการลบ QR Code (' + equipmentType + ') รหัส ' + code + ' หรือไม่?'
            : 'คุณต้องการลบ QR Code รหัส ' + code + ' หรือไม่?';

        submitListDelete({
            url: '{{ url('qr-codes') }}/' + encodeURIComponent(code),
            confirmText: confirmText,
        });
    }
</script>
@endpush
