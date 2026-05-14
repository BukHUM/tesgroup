@extends('layouts.app')

@section('title', 'ดูข้อมูลถังขยะ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ข้อมูลถังขยะ</h2>
                <p class="text-gray-600">รหัสถัง: {{ $tank->tank_code }}</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('tanks.edit', $tank) }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-edit mr-2"></i>
                    แก้ไข
                </a>
                <a href="{{ route('tanks.index') }}" class="bg-white text-gray-700 px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <!-- Tank Details -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Basic Information -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-info-circle mr-2 text-blue-600"></i>
                ข้อมูลพื้นฐาน
            </h3>
            <div class="space-y-4">
                <div class="flex justify-between">
                    <span class="text-gray-600">รหัสถัง:</span>
                    <span class="font-medium">{{ $tank->tank_code }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">ชื่อถัง:</span>
                    <span class="font-medium">{{ $tank->tank_name }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">QR Code:</span>
                    <span class="font-medium">{{ $tank->qrcode }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">ความจุ:</span>
                    <span class="font-medium">{{ number_format($tank->capacity, 0) }}L</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">น้ำหนักถัง:</span>
                    <span class="font-medium">{{ $tank->tank_weight !== null && $tank->tank_weight !== '' ? number_format((float) $tank->tank_weight, 2).' กก.' : '—' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">วัสดุ:</span>
                    <span class="font-medium">{{ $tank->material }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">สี:</span>
                    <span class="font-medium">{{ $tank->color }}</span>
                </div>
            </div>
        </div>

        <!-- Location and Status -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">
                <i class="fas fa-map-marker-alt mr-2 text-green-600"></i>
                สถานที่และสถานะ
            </h3>
            <div class="space-y-4">
                <div class="flex justify-between">
                    <span class="text-gray-600 shrink-0 mr-2">โรงพยาบาล:</span>
                    <span class="font-medium text-right">{{ optional($tank->hospital)->hospital_name ?? '—' }}</span>
                </div>
                <div class="flex justify-between items-start">
                    <span class="text-gray-600 shrink-0 mr-2">ตำแหน่งตั้งถัง:</span>
                    <span class="font-medium text-right">{{ $tank->location_note ?: '—' }}</span>
                </div>
                @if($tank->latitude !== null && $tank->latitude !== '' && $tank->longitude !== null && $tank->longitude !== '')
                <div class="flex justify-between items-center">
                    <span class="text-gray-600">พิกัด:</span>
                    <a href="https://www.google.com/maps?q={{ $tank->latitude }},{{ $tank->longitude }}" target="_blank" rel="noopener" class="text-primary-600 hover:underline text-sm">
                        {{ $tank->latitude }}, {{ $tank->longitude }}
                    </a>
                </div>
                @endif
                <div class="flex justify-between">
                    <span class="text-gray-600">หมายเหตุ:</span>
                    <span class="font-medium">{{ $tank->note ?? '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">ขนาดถัง:</span>
                    <span class="font-medium">
                        @if($tank->capacity <= 60)
                            ขนาดเล็ก
                        @elseif($tank->capacity <= 150)
                            ขนาดกลาง
                        @else
                            ขนาดใหญ่
                        @endif
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">สถานะ:</span>
                    @if($tank->inactive == 0)
                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-success-100 text-success-800">
                            ใช้งาน
                        </span>
                    @elseif($tank->inactive == 1)
                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                            หยุดใช้งาน
                        </span>
                    @elseif($tank->inactive == 2)
                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-warning-100 text-warning-800">
                            ซ่อมบำรุง
                        </span>
                    @else
                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-error-100 text-error-800">
                            เสียหาย
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($tank->photo_path)
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <i class="fas fa-camera mr-2 text-blue-600"></i>
            รูปถัง
        </h3>
        <div class="flex justify-center">
            <img src="{{ asset('storage/' . $tank->photo_path) }}" alt="รูปถัง {{ $tank->tank_code }}" class="max-h-96 rounded-lg border border-gray-200 object-contain">
        </div>
    </div>
    @endif

    <!-- Additional Information -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <i class="fas fa-calendar-alt mr-2 text-indigo-600"></i>
            ข้อมูลเพิ่มเติม
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-4">
                <div class="flex justify-between">
                    <span class="text-gray-600">วันที่สร้าง:</span>
                    <span class="font-medium">{{ $tank->created_at->format('d/m/Y H:i') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">อัปเดตล่าสุด:</span>
                    <span class="font-medium">{{ $tank->updated_at->format('d/m/Y H:i') }}</span>
                </div>
            </div>
            <div class="space-y-4">
                <div class="flex justify-between">
                    <span class="text-gray-600">อัปเดตโดย:</span>
                    <span class="font-medium">ผู้ใช้ ID: {{ $tank->update_by }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">ID ถัง:</span>
                    <span class="font-medium">{{ $tank->id }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Usage History -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">
            <i class="fas fa-history mr-2 text-purple-600"></i>
            ประวัติการใช้งาน
        </h3>
        <div class="text-center text-gray-500 py-8">
            <i class="fas fa-history text-4xl mb-4"></i>
            <p>ยังไม่มีข้อมูลการใช้งาน</p>
        </div>
    </div>
</div>
@endsection
