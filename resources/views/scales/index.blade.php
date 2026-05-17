@extends('layouts.app')

@section('title', 'ข้อมูลเครื่องชั่งน้ำหนัก - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ข้อมูลเครื่องชั่งน้ำหนัก</h2>
                <p class="text-gray-600">จัดการข้อมูลเครื่องชั่งน้ำหนักและ QR Code</p>
            </div>
            <a href="{{ route('scales.create') }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                <i class="fas fa-plus mr-2"></i>
                เพิ่มเครื่องชั่งใหม่
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- เครื่องชั่งทั้งหมด -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">เครื่องชั่งทั้งหมด</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] ?? 8 }}</p>
                    <p class="text-xs text-gray-500 mt-1">เครื่อง</p>
                </div>
                <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-weight text-red-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- เครื่องชั่งที่ใช้งาน -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">เครื่องชั่งที่ใช้งาน</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['active'] ?? 7 }}</p>
                    <p class="text-xs text-gray-500 mt-1">เครื่อง</p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- เครื่องชั่งซ่อมบำรุง -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">เครื่องชั่งซ่อมบำรุง</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['maintenance'] ?? 1 }}</p>
                    <p class="text-xs text-gray-500 mt-1">เครื่อง</p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-tools text-yellow-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- เครื่องชั่งที่มี QR Code -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">เครื่องชั่งที่มี QR Code</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['with_qr'] ?? 6 }}</p>
                    <p class="text-xs text-gray-500 mt-1">เครื่อง</p>
                </div>
                <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-qrcode text-indigo-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" action="{{ route('scales.index') }}">
            <div class="flex flex-col xl:flex-row gap-4 items-end">
                <!-- Search Input -->
                <div class="flex-1 w-full">
                    <label class="block text-sm font-medium text-gray-700 mb-1">ค้นหา</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <input type="text" 
                               name="search" 
                               value="{{ request('search') }}"
                               placeholder="ค้นหารุ่น, ยี่ห้อ, หมายเลขซีเรียล..." 
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                               autocomplete="off">
                    </div>
                </div>
                
                <!-- Filter Options -->
                <div class="flex flex-col sm:flex-row gap-2 w-full xl:w-auto">
                    <!-- Status Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                        <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกสถานะ</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>ใช้งาน</option>
                            <option value="maintenance" {{ request('status') == 'maintenance' ? 'selected' : '' }}>ซ่อมบำรุง</option>
                            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
                        </select>
                    </div>
                    
                    <!-- Brand Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">ยี่ห้อ</label>
                        <select name="brand" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกยี่ห้อ</option>
                            <option value="tanita" {{ request('brand') == 'tanita' ? 'selected' : '' }}>Tanita</option>
                            <option value="omron" {{ request('brand') == 'omron' ? 'selected' : '' }}>Omron</option>
                            <option value="seca" {{ request('brand') == 'seca' ? 'selected' : '' }}>Seca</option>
                            <option value="kern" {{ request('brand') == 'kern' ? 'selected' : '' }}>Kern</option>
                        </select>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-2 w-full xl:w-auto">
                    <div class="flex gap-2 w-full sm:w-auto">
                        <button type="submit" class="flex-1 sm:flex-none px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                            <i class="fas fa-search mr-2"></i>
                            ค้นหา
                        </button>
                        <a href="{{ route('scales.index') }}" class="flex-1 sm:flex-none px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-center">
                            <i class="fas fa-times mr-2"></i>
                            ล้าง
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Filter Status Indicator -->
            @if(request()->hasAny(['search', 'status', 'brand']))
                <div class="mt-4 flex items-center text-sm text-primary-600">
                    <i class="fas fa-filter mr-1"></i>
                    <span>กรองข้อมูลแล้ว</span>
                </div>
            @endif
        </form>
    </div>

    <!-- Scales Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-900">รายการเครื่องชั่งน้ำหนัก</h3>
                <div class="flex space-x-2">
                    <button class="px-3 py-1 text-sm border border-gray-300 rounded-lg hover:bg-gray-50">
                        <i class="fas fa-download mr-1"></i>
                        ส่งออก
                    </button>
                    <button class="px-3 py-1 text-sm border border-gray-300 rounded-lg hover:bg-gray-50">
                        <i class="fas fa-qrcode mr-1"></i>
                        สร้าง QR Code
                    </button>
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">รุ่น/ยี่ห้อ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">QR Code</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ความจุสูงสุด</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">หมายเลขซีเรียล</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ตำแหน่งที่ตั้ง</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <!-- Sample Data -->
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-weight text-red-600"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">Tanita HD-350</div>
                                    <div class="text-sm text-gray-500">เครื่องชั่งดิจิทัล</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($scale->qr_code ?? 'QR-S001')
                                <div class="flex items-center cursor-pointer" onclick="showQRCodeModal('{{ $scale->qr_code ?? 'QR-S001' }}', '{{ $scale->brand ?? 'Tanita' }} {{ $scale->model ?? 'HD-350' }}')">
                                    <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center mr-2 hover:bg-indigo-200 transition-colors">
                                        <i class="fas fa-qrcode text-indigo-600 text-sm"></i>
                                    </div>
                                    <span class="text-sm text-gray-900 hover:text-indigo-600 transition-colors">{{ $scale->qr_code ?? 'QR-S001' }}</span>
                                </div>
                            @else
                                <span class="text-sm text-gray-400">ไม่มี QR Code</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">300 กก.</div>
                            <div class="text-sm text-gray-500">ความแม่นยำ ±0.1 กก.</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">TN350001</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">โรงพยาบาลกรุงเทพ</div>
                            <div class="text-sm text-gray-500">ห้องชั่งน้ำหนัก</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                ใช้งาน
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('scales.show', 1) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('scales.edit', 1) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button onclick="printQRCode('QR-S001')" class="text-red-600 hover:text-red-900">พิมพ์ QR</button>
                                <button type="button" onclick="deleteScale(1)" class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </tr>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-weight text-red-600"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">Omron HBF-375</div>
                                    <div class="text-sm text-gray-500">เครื่องชั่งน้ำหนักตัว</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($scale->qr_code ?? 'QR-S002')
                                <div class="flex items-center cursor-pointer" onclick="showQRCodeModal('{{ $scale->qr_code ?? 'QR-S002' }}', '{{ $scale->brand ?? 'Omron' }} {{ $scale->model ?? 'HBF-375' }}')">
                                    <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center mr-2 hover:bg-indigo-200 transition-colors">
                                        <i class="fas fa-qrcode text-indigo-600 text-sm"></i>
                                    </div>
                                    <span class="text-sm text-gray-900 hover:text-indigo-600 transition-colors">{{ $scale->qr_code ?? 'QR-S002' }}</span>
                                </div>
                            @else
                                <span class="text-sm text-gray-400">ไม่มี QR Code</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">150 กก.</div>
                            <div class="text-sm text-gray-500">ความแม่นยำ ±0.1 กก.</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">OM375002</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">โรงพยาบาลกรุงเทพ</div>
                            <div class="text-sm text-gray-500">ห้องตรวจสุขภาพ</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                ซ่อมบำรุง
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('scales.show', 2) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('scales.edit', 2) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button onclick="printQRCode('QR-S002')" class="text-red-600 hover:text-red-900">พิมพ์ QR</button>
                                <button type="button" onclick="deleteScale(2)" class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div class="px-6 py-4 border-t border-gray-200">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-700">
                    แสดง <span class="font-medium">1</span> ถึง <span class="font-medium">2</span> 
                    จากทั้งหมด <span class="font-medium">2</span> รายการ
                </div>
                <div class="flex items-center space-x-2">
                    <!-- Pagination links would go here -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- QR Code Modal -->
<div id="qrCodeModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <!-- Modal Header -->
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">QR Code เครื่องชั่งน้ำหนัก</h3>
                <button onclick="closeQRCodeModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <!-- QR Code Content -->
            <div class="text-center">
                <div class="mb-4">
                    <h4 class="text-sm font-medium text-gray-700 mb-2">รุ่น: <span id="modalScaleModel" class="text-primary-600"></span></h4>
                    <p class="text-xs text-gray-500">รหัส QR Code: <span id="modalQRCode"></span></p>
                </div>
                
                <!-- QR Code Display -->
                <div class="bg-white p-4 rounded-lg border border-gray-200 mb-4">
                    <div id="modalQRDisplay" class="inline-block"></div>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex space-x-3 justify-center">
                    <button onclick="printQRCode()" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-print mr-2"></i>
                        พิมพ์ QR Code
                    </button>
                    <button onclick="closeQRCodeModal()" class="bg-white text-gray-700 px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">
                        <i class="fas fa-times mr-2"></i>
                        ปิด
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- QR Code Modal -->
<div id="qrCodeModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <!-- Modal Header -->
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">QR Code</h3>
                <button onclick="closeQRCodeModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <!-- QR Code Content -->
            <div class="text-center">
                <div class="mb-4">
                    <h4 class="text-sm font-medium text-gray-700 mb-2">รุ่นเครื่องชั่ง: <span id="modalScaleModel" class="text-primary-600"></span></h4>
                    <p class="text-xs text-gray-500">รหัส QR Code: <span id="modalQRCode"></span></p>
                </div>
                
                <!-- QR Code Display -->
                <div class="bg-white p-4 rounded-lg border border-gray-200 mb-4">
                    <div id="modalQRDisplay" class="inline-block"></div>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex space-x-3 justify-center">
                    <button onclick="printQRCode()" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-print mr-2"></i>
                        พิมพ์ QR Code
                    </button>
                    <button onclick="closeQRCodeModal()" class="bg-white text-gray-700 px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">
                        <i class="fas fa-times mr-2"></i>
                        ปิด
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hidden Print Area -->
<div id="printArea" class="hidden">
    <div class="print-content" style="width: 210mm; height: 297mm; padding: 20mm; font-family: 'Prompt', sans-serif; background: white;">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-2xl font-bold text-gray-900 mb-2">QR Code เครื่องชั่งน้ำหนัก</h1>
            <p class="text-lg text-gray-600">TES Group</p>
        </div>
        
        <!-- QR Code Section -->
        <div class="text-center mb-8">
            <div class="inline-block bg-white p-8 border-2 border-gray-300 rounded-lg" style="background: white;">
                <div id="printQRDisplay" class="inline-block" style="background: white;"></div>
            </div>
        </div>
        
        <!-- Scale Information -->
        <div class="bg-gray-50 p-6 rounded-lg mb-8" style="background: #f9fafb;">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">ข้อมูลเครื่องชั่งน้ำหนัก</h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-600">รุ่นเครื่องชั่ง:</p>
                    <p class="text-lg font-medium text-gray-900" id="printScaleModel"></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">รหัส QR Code:</p>
                    <p class="text-lg font-medium text-gray-900" id="printQRCode"></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">วันที่พิมพ์:</p>
                    <p class="text-lg font-medium text-gray-900" id="printDate"></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">เวลาพิมพ์:</p>
                    <p class="text-lg font-medium text-gray-900" id="printTime"></p>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="text-center text-sm text-gray-500 mt-8">
            <p>เอกสารนี้สร้างโดยระบบจัดการเครื่องชั่งน้ำหนัก TES Group</p>
            <p>สำหรับการติดตามและจัดการเครื่องชั่งน้ำหนัก</p>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    @media print {
        body * {
            visibility: hidden;
        }
        
        #printArea, #printArea * {
            visibility: visible;
        }
        
        #printArea {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: white;
        }
        
        .print-content {
            margin: 0;
            padding: 20mm;
            box-sizing: border-box;
            background: white;
        }
        
        /* Ensure QR Code images are visible in print */
        #printArea img {
            visibility: visible !important;
            display: block !important;
            max-width: 100% !important;
            height: auto !important;
        }
        
        /* Hide modal when printing */
        #qrCodeModal {
            display: none !important;
        }
        
        /* Print-specific styles */
        @page {
            size: A4;
            margin: 20mm;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    let currentQRCode = '';
    let currentScaleModel = '';

    function showQRCodeModal(qrcode, scaleModel) {
        currentQRCode = qrcode;
        currentScaleModel = scaleModel;
        
        // Set modal content
        document.getElementById('modalScaleModel').textContent = scaleModel;
        document.getElementById('modalQRCode').textContent = qrcode;
        
        // Generate QR Code for modal
        const modalDisplay = document.getElementById('modalQRDisplay');
        modalDisplay.innerHTML = '';
        
        try {
            // Generate QR Code using QR Server API
            const qrCodeURL = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(qrcode)}`;
            
            // Create image element
            const img = document.createElement('img');
            img.src = qrCodeURL;
            img.alt = 'QR Code';
            img.style.width = '200px';
            img.style.height = '200px';
            img.style.border = '1px solid #ddd';
            img.style.borderRadius = '8px';
            
            // Handle image load error
            img.onerror = function() {
                // Fallback to alternative QR service
                img.src = `https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=${encodeURIComponent(qrcode)}`;
            };
            
            modalDisplay.appendChild(img);
            
            // Show modal
            document.getElementById('qrCodeModal').classList.remove('hidden');
        } catch (error) {
            console.error('QR Code generation error:', error);
            alert('เกิดข้อผิดพลาดในการสร้าง QR Code');
        }
    }

    function closeQRCodeModal() {
        document.getElementById('qrCodeModal').classList.add('hidden');
    }

    function printQRCode() {
        // Set print content
        document.getElementById('printScaleModel').textContent = currentScaleModel;
        document.getElementById('printQRCode').textContent = currentQRCode;
        
        // Set current date and time
        const now = new Date();
        const dateStr = now.toLocaleDateString('th-TH', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
        const timeStr = now.toLocaleTimeString('th-TH', {
            hour: '2-digit',
            minute: '2-digit'
        });
        
        document.getElementById('printDate').textContent = dateStr;
        document.getElementById('printTime').textContent = timeStr;
        
        // Show print area temporarily for testing
        document.getElementById('printArea').classList.remove('hidden');
        document.getElementById('printArea').style.position = 'fixed';
        document.getElementById('printArea').style.top = '50%';
        document.getElementById('printArea').style.left = '50%';
        document.getElementById('printArea').style.transform = 'translate(-50%, -50%)';
        document.getElementById('printArea').style.zIndex = '9999';
        document.getElementById('printArea').style.backgroundColor = 'white';
        document.getElementById('printArea').style.padding = '20px';
        document.getElementById('printArea').style.border = '2px solid #333';
        document.getElementById('printArea').style.borderRadius = '8px';
        document.getElementById('printArea').style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1)';
        
        // Generate QR Code for print
        const printDisplay = document.getElementById('printQRDisplay');
        printDisplay.innerHTML = '';
        
        try {
            // Generate QR Code using QR Server API (larger size for print)
            const qrCodeURL = `https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=${encodeURIComponent(currentQRCode)}`;
            
            // Create image element for print
            const img = document.createElement('img');
            img.src = qrCodeURL;
            img.alt = 'QR Code';
            img.style.width = '300px';
            img.style.height = '300px';
            img.style.border = '2px solid #333';
            img.style.borderRadius = '8px';
            img.style.display = 'block';
            img.style.margin = '0 auto';
            
            // Wait for image to load before printing
            img.onload = function() {
                printDisplay.appendChild(img);
                
                // Force layout update
                printDisplay.style.display = 'block';
                
                // Print after image loads and layout updates
                setTimeout(() => {
                    window.print();
                    
                    // Hide print area after printing
                    setTimeout(() => {
                        document.getElementById('printArea').classList.add('hidden');
                        document.getElementById('printArea').style.position = '';
                        document.getElementById('printArea').style.top = '';
                        document.getElementById('printArea').style.left = '';
                        document.getElementById('printArea').style.transform = '';
                        document.getElementById('printArea').style.zIndex = '';
                        document.getElementById('printArea').style.backgroundColor = '';
                        document.getElementById('printArea').style.padding = '';
                        document.getElementById('printArea').style.border = '';
                        document.getElementById('printArea').style.borderRadius = '';
                        document.getElementById('printArea').style.boxShadow = '';
                    }, 1000);
                }, 500);
            };
            
            img.onerror = function() {
                // Fallback to Google Charts API
                img.src = `https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=${encodeURIComponent(currentQRCode)}`;
                img.onload = function() {
                    printDisplay.appendChild(img);
                    printDisplay.style.display = 'block';
                    setTimeout(() => {
                        window.print();
                        
                        // Hide print area after printing
                        setTimeout(() => {
                            document.getElementById('printArea').classList.add('hidden');
                            document.getElementById('printArea').style.position = '';
                            document.getElementById('printArea').style.top = '';
                            document.getElementById('printArea').style.left = '';
                            document.getElementById('printArea').style.transform = '';
                            document.getElementById('printArea').style.zIndex = '';
                            document.getElementById('printArea').style.backgroundColor = '';
                            document.getElementById('printArea').style.padding = '';
                            document.getElementById('printArea').style.border = '';
                            document.getElementById('printArea').style.borderRadius = '';
                            document.getElementById('printArea').style.boxShadow = '';
                        }, 1000);
                    }, 500);
                };
            };
        } catch (error) {
            console.error('Print QR Code error:', error);
            alert('เกิดข้อผิดพลาดในการพิมพ์ QR Code');
        }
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
                Swal.fire({
                    title: 'ลบสำเร็จ!',
                    text: 'เครื่องชั่งน้ำหนักถูกลบเรียบร้อยแล้ว',
                    icon: 'success'
                });
            }
        });
    }
</script>
@endpush
