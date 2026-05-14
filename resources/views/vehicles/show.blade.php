@extends('layouts.app')

@section('title', 'ดูข้อมูลรถ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ข้อมูลรถเก็บขน</h2>
                <p class="text-gray-600">ป้ายทะเบียน: {{ $car->car_no }}</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('vehicles.edit', $car) }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-edit mr-2"></i>
                    แก้ไข
                </a>
                <a href="{{ route('vehicles.index') }}" class="bg-white text-gray-700 px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <!-- Vehicle Details -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Basic Information -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-info-circle mr-2 text-blue-600"></i>
                ข้อมูลพื้นฐาน
            </h3>
            <div class="space-y-4">
                <div class="flex justify-between">
                    <span class="text-gray-600">ป้ายทะเบียน:</span>
                    <span class="font-medium">{{ $car->car_no }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">ยี่ห้อรถ:</span>
                    <span class="font-medium">{{ $car->brand ?? 'ไม่ระบุ' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">รุ่นรถ:</span>
                    <span class="font-medium">{{ $car->model ?? 'ไม่ระบุ' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">รุ่น/ล็อต:</span>
                    <span class="font-medium">{{ $car->gen_lot ?? 'ไม่ระบุ' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">QR Code:</span>
                    <div class="text-right">
                        <span class="font-medium">{{ $car->qrcode ?? 'ไม่มี' }}</span>
                        @if($car->qrcode)
                            <div class="mt-2">
                                <div id="qr-code-display" class="inline-block"></div>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">รหัสซื้อ:</span>
                    <span class="font-medium">{{ $car->buy_id ?? 'ไม่ระบุ' }}</span>
                </div>
                @if($car->note)
                <div class="flex justify-between">
                    <span class="text-gray-600">หมายเหตุ:</span>
                    <span class="font-medium">{{ $car->note }}</span>
                </div>
                @endif
            </div>
        </div>

        <!-- Specifications -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-cogs mr-2 text-green-600"></i>
                ข้อมูลเทคนิค
            </h3>
            <div class="space-y-4">
                <div class="flex justify-between">
                    <span class="text-gray-600">ไมล์:</span>
                    <span class="font-medium">{{ $car->mile_number ? number_format($car->mile_number) . ' ไมล์' : 'ไม่ระบุ' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">ลำดับ:</span>
                    <span class="font-medium">{{ $car->seq ?? 'ไม่ระบุ' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">สถานะ:</span>
                    <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $car->inactive ? 'bg-error-100 text-error-800' : 'bg-success-100 text-success-800' }}">
                        {{ $car->inactive ? 'หยุดใช้งาน' : 'ใช้งาน' }}
                    </span>
                </div>
                @if($car->car_approve_id)
                <div class="flex justify-between">
                    <span class="text-gray-600">รหัสอนุมัติ:</span>
                    <span class="font-medium">{{ $car->car_approve_id }}</span>
                </div>
                @endif
            </div>
        </div>

        <!-- Last Checkout Information -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-industry mr-2 text-orange-600"></i>
                สถานที่จอดล่าสุด
            </h3>
            <div class="space-y-4">
                @if($car->lastCheckoutTransaction && $car->lastCheckoutTransaction->factory)
                    <div class="flex justify-between">
                        <span class="text-gray-600">โรงกำจัดมูลฝอย:</span>
                        <span class="font-medium">{{ $car->lastCheckoutTransaction->factory->shot_name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">เวลา Checkout:</span>
                        <span class="font-medium">
                            {{ $car->lastCheckoutTransaction->time_out ? \Carbon\Carbon::parse($car->lastCheckoutTransaction->time_out)->format('d/m/Y H:i') : 'ไม่ระบุเวลา' }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">ที่อยู่:</span>
                        <span class="font-medium text-sm">{{ $car->lastCheckoutTransaction->factory->address ?? 'ไม่ระบุ' }}</span>
                    </div>
                @else
                    <div class="text-center text-gray-500 py-4">
                        <i class="fas fa-question-circle text-2xl mb-2"></i>
                        <p>ยังไม่มีการ checkout</p>
                        <p class="text-sm">หรือไม่มีข้อมูล</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <i class="fas fa-route mr-2 text-indigo-600"></i>
            สายงานที่รถรับผิดชอบ
        </h3>
        @if($car->parentZones->isEmpty())
            <p class="text-sm text-gray-500">ยังไม่ได้ผูกสายงาน — แก้ไขรถแล้วเลือกสายได้</p>
        @else
            <ul class="divide-y divide-gray-200">
                @foreach($car->parentZones as $z)
                <li class="py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                    <span class="text-gray-900">
                        <span class="font-medium">{{ $z->parentZone->parent_zone_name ?? '—' }}</span>
                        <span class="text-gray-400 mx-1">→</span>
                        {{ $z->parent_zone_name }}
                        @if($z->parent_zone_code)
                            <span class="text-gray-500">({{ $z->parent_zone_code }})</span>
                        @endif
                    </span>
                    <a href="{{ route('parent-zones.show', $z) }}" class="text-primary-600 hover:text-primary-900 shrink-0">ดูสาย</a>
                </li>
                @endforeach
            </ul>
        @endif
    </div>

    <!-- Maintenance History -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <i class="fas fa-tools mr-2 text-orange-600"></i>
            ประวัติการซ่อมบำรุง
        </h3>
        <div class="text-center text-gray-500 py-8">
            <i class="fas fa-tools text-4xl mb-4"></i>
            <p>ยังไม่มีข้อมูลการซ่อมบำรุง</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Load QR code on page load
    document.addEventListener('DOMContentLoaded', function() {
        const qrcodeValue = '{{ $car->qrcode }}';
        if (qrcodeValue) {
            const qrDisplay = document.getElementById('qr-code-display');
            
            try {
                // Generate QR Code using QR Server API
                const qrCodeURL = `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(qrcodeValue)}`;
                
                // Create image element
                const img = document.createElement('img');
                img.src = qrCodeURL;
                img.alt = 'QR Code';
                img.style.width = '150px';
                img.style.height = '150px';
                img.style.border = '1px solid #ddd';
                img.style.borderRadius = '8px';
                
                // Handle image load error
                img.onerror = function() {
                    // Fallback to alternative QR service
                    img.src = `https://chart.googleapis.com/chart?chs=150x150&cht=qr&chl=${encodeURIComponent(qrcodeValue)}`;
                };
                
                qrDisplay.appendChild(img);
            } catch (error) {
                console.error('QR Code display error:', error);
                Swal.fire({
                    title: 'เกิดข้อผิดพลาด',
                    text: 'เกิดข้อผิดพลาดในการแสดง QR Code',
                    icon: 'error'
                });
            }
        }
    });
</script>
@endpush

