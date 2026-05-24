@extends('layouts.app')

@section('title', 'รายละเอียดถังขยะ - TES Group')

@section('content')
@php
    $hospital = $tank->hospital;
    $sizeLabel = $tank->capacity <= 60 ? 'ขนาดเล็ก' : ($tank->capacity <= 150 ? 'ขนาดกลาง' : 'ขนาดใหญ่');

    [$statusLabel, $statusBadgeClass, $statusIconBg, $statusIconText] = match ((int) $tank->inactive) {
        1 => ['หยุดใช้งาน', 'bg-gray-100 text-gray-800', 'bg-gray-100', 'text-gray-600'],
        2 => ['ซ่อมบำรุง', 'bg-yellow-100 text-yellow-800', 'bg-yellow-100', 'text-yellow-600'],
        3 => ['เสียหาย', 'bg-red-100 text-red-800', 'bg-red-100', 'text-red-600'],
        default => ['ใช้งาน', 'bg-green-100 text-green-800', 'bg-green-100', 'text-green-600'],
    };

    $colorSwatch = match ($tank->color) {
        'แดง', 'สีแดง' => 'bg-red-500',
        'เหลือง', 'สีเหลือง' => 'bg-yellow-400',
        'เขียว', 'สีเขียว' => 'bg-green-500',
        'น้ำเงิน', 'สีน้ำเงิน' => 'bg-blue-500',
        'ส้ม', 'สีส้ม' => 'bg-orange-500',
        'ดำ', 'สีดำ' => 'bg-gray-800',
        'ขาว', 'สีขาว' => 'bg-white border-2 border-gray-300',
        default => 'bg-gray-300',
    };

    $hasCoordinates = $tank->latitude !== null && $tank->latitude !== ''
        && $tank->longitude !== null && $tank->longitude !== '';
@endphp

<div class="p-6">
    <!-- Page Header (สไตล์เดียวกับ hospitals/show) -->
    <div class="tes-page-header mb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">รายละเอียดถังขยะ</h2>
                <p class="text-gray-600">
                    รหัสถัง: <span class="font-medium text-gray-900">{{ $tank->tank_code }}</span>
                    @if($hospital)
                        <span class="text-gray-400 mx-1">·</span>
                        <a href="{{ route('hospitals.show', $hospital) }}" class="text-blue-600 hover:text-blue-800 hover:underline">
                            {{ $hospital->hospital_name }}
                        </a>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('tanks.edit', $tank) }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-edit mr-2"></i>
                    แก้ไขข้อมูล
                </a>
                <a href="{{ route('tanks.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main column -->
        <div class="lg:col-span-2">
            <!-- ข้อมูลพื้นฐาน -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">ข้อมูลพื้นฐาน</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-500 mb-1">ชื่อถัง</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $tank->tank_name }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">รหัสถัง</label>
                            <p class="text-gray-900 font-mono">{{ $tank->tank_code }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">สถานะ</label>
                            <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full {{ $statusBadgeClass }}">
                                {{ $statusLabel }}
                            </span>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">QR Code</label>
                            <p class="text-gray-900 font-mono">{{ $tank->qrcode ?: 'ไม่ระบุ' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">ขนาดถัง</label>
                            <p class="text-gray-900">{{ $sizeLabel }} ({{ number_format($tank->capacity, 0) }} ลิตร)</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">ความจุ</label>
                            <p class="text-gray-900">{{ number_format($tank->capacity, 0) }} ลิตร</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">น้ำหนักถัง (เปล่า)</label>
                            <p class="text-gray-900">
                                {{ $tank->tank_weight !== null && $tank->tank_weight !== '' ? number_format((float) $tank->tank_weight, 2).' กก.' : 'ไม่ระบุ' }}
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">วัสดุ</label>
                            <p class="text-gray-900">{{ $tank->material ?: 'ไม่ระบุ' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">สีถัง</label>
                            <div class="flex items-center gap-2">
                                <span class="inline-block h-5 w-5 rounded-full {{ $colorSwatch }} shadow-sm" title="{{ $tank->color }}"></span>
                                <p class="text-gray-900">{{ $tank->color ?: 'ไม่ระบุ' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- สถานที่ตั้งและโรงพยาบาล -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">สถานที่ตั้งและโรงพยาบาล</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-500 mb-1">โรงพยาบาล / สถานที่ตั้งถัง</label>
                            @if($hospital)
                                <p>
                                    <a href="{{ route('hospitals.show', $hospital) }}" class="text-lg font-semibold text-blue-600 hover:text-blue-800 hover:underline">
                                        {{ $hospital->hospital_name }}
                                    </a>
                                </p>
                                @if($hospital->hospital_code)
                                    <p class="text-sm text-gray-500 mt-1">รหัส: {{ $hospital->hospital_code }}</p>
                                @endif
                            @else
                                <p class="text-gray-500">ไม่ระบุโรงพยาบาล</p>
                            @endif
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-500 mb-1">ตำแหน่งตั้งถัง</label>
                            <p class="text-gray-900 whitespace-pre-wrap">{{ $tank->location_note ?: 'ไม่ระบุ' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-500 mb-1">พิกัด GPS</label>
                            @if($hasCoordinates)
                                <p class="text-gray-900 mb-2">{{ $tank->latitude }}, {{ $tank->longitude }}</p>
                                <a href="https://www.google.com/maps?q={{ $tank->latitude }},{{ $tank->longitude }}"
                                   target="_blank" rel="noopener"
                                   class="inline-flex items-center text-sm font-medium text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-map-marked-alt mr-2"></i>
                                    เปิดใน Google Maps
                                </a>
                            @else
                                <p class="text-gray-500">ไม่ระบุ</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @if($tank->note)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">หมายเหตุ</h3>
                </div>
                <div class="p-6">
                    <p class="text-gray-900 whitespace-pre-wrap">{{ $tank->note }}</p>
                </div>
            </div>
            @endif

            <!-- ประวัติการใช้งาน -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900">ประวัติการใช้งาน</h3>
                </div>
                <div class="p-8 text-center text-gray-500">
                    <i class="fas fa-history text-3xl text-gray-300 mb-3"></i>
                    <p class="text-sm">ยังไม่มีข้อมูลการใช้งานถังนี้</p>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- สรุปสถานะ -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">สรุปสถานะถัง</h3>
                </div>
                <div class="p-6 text-center">
                    <div class="w-16 h-16 mx-auto mb-4 rounded-full flex items-center justify-center {{ $statusIconBg }}">
                        <i class="fas fa-trash-alt text-2xl {{ $statusIconText }}"></i>
                    </div>
                    <p class="text-lg font-semibold text-gray-900 mb-2">{{ $tank->tank_name }}</p>
                    <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full {{ $statusBadgeClass }}">
                        {{ $statusLabel }}
                    </span>
                    <dl class="mt-6 space-y-3 text-left text-sm">
                        <div class="flex justify-between gap-2">
                            <dt class="text-gray-600">ความจุ</dt>
                            <dd class="font-medium text-gray-900">{{ number_format($tank->capacity, 0) }} ล.</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-gray-600">น้ำหนักถัง</dt>
                            <dd class="font-medium text-gray-900">
                                {{ $tank->tank_weight !== null && $tank->tank_weight !== '' ? number_format((float) $tank->tank_weight, 2).' กก.' : '—' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            @include('partials.equipment-photo-show-card', [
                'variant' => 'hospital',
                'photoPath' => $tank->photo_path,
                'title' => 'รูปถัง',
                'alt' => 'รูปถัง ' . $tank->tank_code,
                'editRoute' => route('tanks.edit', $tank),
                'placeholderIcon' => 'fa-trash-alt',
                'emptyHint' => 'ยังไม่มีรูปถัง — กดอัปโหลดรูปเพื่อบันทึก',
            ])

            @if($tank->qrcode)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">QR Code</h3>
                </div>
                <div class="p-6 text-center">
                    <div class="bg-gray-50 p-4 rounded-lg border border-gray-200 mb-3 inline-block">
                        <div id="tankQrDisplay"></div>
                    </div>
                    <p class="text-xs text-gray-500 mb-1">รหัส</p>
                    <p class="text-sm font-mono text-gray-900 break-all">{{ $tank->qrcode }}</p>
                </div>
            </div>
            @endif

            <!-- ข้อมูลระบบ -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">ข้อมูลระบบ</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-600">วันที่สร้าง</span>
                        <span class="font-medium text-gray-900">{{ $tank->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-600">อัปเดตล่าสุด</span>
                        <span class="font-medium text-gray-900">{{ $tank->updated_at->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-600">อัปเดตโดย</span>
                        <span class="font-medium text-gray-900">ผู้ใช้ ID: {{ $tank->update_by }}</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-600">ID ถัง (ระบบ)</span>
                        <span class="font-medium text-gray-900">{{ $tank->id }}</span>
                    </div>
                </div>
            </div>

            <!-- การดำเนินการด่วน -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">การดำเนินการด่วน</h3>
                </div>
                <div class="p-6 space-y-3">
                    <a href="{{ route('tanks.edit', $tank) }}" class="flex items-center p-3 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3 shrink-0">
                            <i class="fas fa-edit text-blue-600"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900">แก้ไขข้อมูลถัง</p>
                            <p class="text-sm text-gray-600">อัปเดตรายละเอียดและรูปถัง</p>
                        </div>
                    </a>

                    @if($hospital)
                    <a href="{{ route('hospitals.show', $hospital) }}" class="flex items-center p-3 bg-emerald-50 rounded-lg hover:bg-emerald-100 transition-colors">
                        <div class="w-8 h-8 bg-emerald-100 rounded-lg flex items-center justify-center mr-3 shrink-0">
                            <i class="fas fa-hospital text-emerald-600"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900">ดูโรงพยาบาล</p>
                            <p class="text-sm text-gray-600 truncate">{{ $hospital->hospital_name }}</p>
                        </div>
                    </a>
                    @endif

                    <a href="{{ route('tanks.index') }}" class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                        <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center mr-3 shrink-0">
                            <i class="fas fa-list text-gray-600"></i>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">รายการถังทั้งหมด</p>
                            <p class="text-sm text-gray-600">กลับไปหน้ารายการ</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@if($tank->qrcode)
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var display = document.getElementById('tankQrDisplay');
        if (!display) return;

        var qrcode = @json($tank->qrcode);
        var url = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' + encodeURIComponent(qrcode);
        var img = document.createElement('img');
        img.src = url;
        img.alt = 'QR Code';
        img.width = 150;
        img.height = 150;
        img.className = 'rounded-lg';
        img.onerror = function () {
            img.src = 'https://chart.googleapis.com/chart?chs=150x150&cht=qr&chl=' + encodeURIComponent(qrcode);
        };
        display.appendChild(img);
    });
</script>
@endpush
@endif
