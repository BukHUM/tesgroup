@extends('layouts.app')

@section('title', 'ข้อมูลถังขยะ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ข้อมูลถังขยะ</h2>
                <p class="text-gray-600">จัดการข้อมูลถังขยะและ QR Code</p>
            </div>
            <a href="{{ route('tanks.create') }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                <i class="fas fa-plus mr-2"></i>
                เพิ่มถังใหม่
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- ถังทั้งหมด -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ถังทั้งหมด</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">ถัง</p>
                </div>
                <div class="w-12 h-12 bg-primary-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-drum text-primary-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- ถังที่ใช้งาน -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ถังที่ใช้งาน</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['active'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">ถัง</p>
                </div>
                <div class="w-12 h-12 bg-success-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-success-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- ถังซ่อมบำรุง -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ถังซ่อมบำรุง</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['maintenance'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">ถัง</p>
                </div>
                <div class="w-12 h-12 bg-warning-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-tools text-warning-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- ถังเสียหาย -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ถังเสียหาย</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['damaged'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">ถัง</p>
                </div>
                <div class="w-12 h-12 bg-error-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-error-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form id="tank-index-filter-form" method="GET" action="{{ route('tanks.index') }}">
            @php
                $filterInputClass = 'w-full h-10 px-3 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500';
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_9.5rem_auto] gap-4 items-end">
                <div class="min-w-0 sm:col-span-2 xl:col-span-1">
                    <label for="tank-index-search" class="block text-sm font-medium text-gray-700 mb-1">ค้นหา</label>
                    <div class="relative" id="tank-index-search-wrap">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none z-10">
                            <i class="fas fa-search text-gray-400 text-sm"></i>
                        </div>
                        <input type="text"
                               id="tank-index-search"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="รหัสถัง, QR, สถานที่..."
                               title="พิมพ์อย่างน้อย 2 ตัวอักษรเพื่อดูคำแนะนำ"
                               class="{{ $filterInputClass }} pl-9 pr-3"
                               autocomplete="off"
                               aria-autocomplete="list"
                               aria-controls="tank-index-search-results"
                               aria-expanded="false">
                        <div id="tank-index-search-results"
                             class="hidden absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-lg border border-gray-200 z-50 max-h-96 overflow-y-auto">
                            <div id="tank-index-search-loading" class="hidden p-4 text-center text-gray-500 text-sm">
                                <i class="fas fa-spinner fa-spin mr-2"></i>กำลังค้นหา...
                            </div>
                            <div id="tank-index-search-content" class="py-2"></div>
                            <div id="tank-index-search-footer" class="hidden p-3 bg-gray-50 border-t border-gray-200 text-center">
                                <button type="submit" class="text-sm text-primary-600 hover:text-primary-800 font-medium">
                                    <i class="fas fa-list mr-1"></i>ดูผลลัพธ์ทั้งหมดในรายการ
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="min-w-0 sm:col-span-2 xl:col-span-1">
                    @include('partials.searchable-route-dropdown', [
                        'prefix' => 'tank_filter_route',
                        'hiddenName' => 'route_id',
                        'hiddenId' => 'route_id',
                        'routes' => $parentZoneRoutes,
                        'selectedId' => request('route_id'),
                        'showRegion' => false,
                        'required' => false,
                        'labelClass' => 'block text-sm font-medium text-gray-700 mb-1',
                        'inputClass' => $filterInputClass . ' pr-9',
                    ])
                </div>

                <div class="min-w-0">
                    <label for="tank-index-status" class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                    <select id="tank-index-status" name="status" class="{{ $filterInputClass }}">
                        <option value="">ทุกสถานะ</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>ใช้งาน</option>
                        <option value="maintenance" {{ request('status') == 'maintenance' ? 'selected' : '' }}>ซ่อมบำรุง</option>
                        <option value="damaged" {{ request('status') == 'damaged' ? 'selected' : '' }}>เสียหาย</option>
                        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
                    </select>
                </div>

                <div class="flex gap-2 shrink-0 sm:col-span-2 xl:col-span-1 justify-end">
                    <button type="submit" class="inline-flex h-10 items-center justify-center px-4 text-sm font-medium text-white bg-primary-600 rounded-lg hover:bg-primary-700 whitespace-nowrap">
                        <i class="fas fa-search mr-2"></i>ค้นหา
                    </button>
                    <a href="{{ route('tanks.index') }}" class="inline-flex h-10 items-center justify-center px-4 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 whitespace-nowrap">
                        <i class="fas fa-times mr-2"></i>ล้าง
                    </a>
                </div>
            </div>
            
            <!-- Filter Status Indicator -->
            @if(request()->hasAny(['search', 'status', 'route_id']))
                <div class="mt-4 flex items-center text-sm text-primary-600">
                    <i class="fas fa-filter mr-1"></i>
                    <span>กรองข้อมูลแล้ว</span>
                </div>
            @endif
        </form>
    </div>

    <!-- Tanks Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-900">รายการถังขยะ</h3>
                <button type="button"
                        id="tank-print-qr-open-btn"
                        class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-white bg-primary-600 rounded-lg hover:bg-primary-700">
                    <i class="fas fa-qrcode mr-2"></i>
                    พิมพ์ QR Code
                </button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-16">รูป</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">รหัสถัง</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">QR Code</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ขนาด</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">น้ำหนัก</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานที่</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($tanks ?? [] as $tank)
                    <x-list-row :href="route('tanks.show', $tank)">
                        <td class="px-6 py-4 whitespace-nowrap">
                            @include('partials.equipment-photo-list-thumb', [
                                'photoPath' => $tank->photo_path,
                                'fallbackIcon' => 'fa-trash-alt',
                                'fallbackBg' => 'bg-blue-50',
                                'fallbackText' => 'text-blue-400',
                            ])
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center gap-3">
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $tank->tank_code }}</div>
                                    <div class="text-sm text-gray-500">{{ $tank->tank_name }}</div>
                                    <div class="text-xs text-gray-400">{{ $tank->resolvedMaterial() }} · {{ $tank->resolvedColor() }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($tank->qrcode)
                                <div class="flex items-center cursor-pointer" data-no-row-nav onclick="showQRCodeModal('{{ $tank->qrcode }}', '{{ $tank->tank_code }}')">
                                    <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center mr-2 hover:bg-indigo-200 transition-colors">
                                        <i class="fas fa-qrcode text-indigo-600 text-sm"></i>
                                    </div>
                                    <span class="text-sm text-gray-900 hover:text-indigo-600 transition-colors">{{ $tank->qrcode }}</span>
                                </div>
                            @else
                                <span class="text-sm text-gray-400">ไม่มี QR Code</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ number_format($tank->capacity, 0) }}L</div>
                            <div class="text-sm text-gray-500">
                                @if($tank->capacity <= 60)
                                    ขนาดเล็ก
                                @elseif($tank->capacity <= 150)
                                    ขนาดกลาง
                                @else
                                    ขนาดใหญ่
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">
                                {{ $tank->tank_weight !== null && $tank->tank_weight !== '' ? number_format((float) $tank->tank_weight, 2).' กก.' : '—' }}
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @php
                                $hospital = $tank->hospital;
                                $routeLabel = $hospital?->workRouteDisplayLabel();
                                $locLine = $tank->location_note ?: $tank->note;
                            @endphp
                            <div class="text-sm text-primary-700 font-medium max-w-xs truncate" title="{{ $routeLabel }}">
                                @if($routeLabel)
                                    <i class="fas fa-road mr-1 text-primary-500 text-xs" aria-hidden="true"></i>{{ $routeLabel }}
                                @else
                                    <span class="text-gray-400 font-normal">สายงาน: —</span>
                                @endif
                            </div>
                            <div class="text-sm text-gray-900 max-w-xs truncate" title="{{ $hospital?->hospital_name }}">
                                {{ $hospital?->hospital_name ?? '—' }}
                            </div>
                            @if($locLine)
                                <div class="text-xs text-gray-500 max-w-xs truncate mt-0.5" title="{{ $locLine }}">
                                    {{ \Illuminate\Support\Str::limit($locLine, 48) }}
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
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
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="tes-list-row-actions flex items-center gap-2">
                                <a href="{{ route('tanks.show', $tank) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('tanks.edit', $tank) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button type="button" onclick="deleteTank({{ $tank->id }})" class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </x-list-row>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-4 text-center text-gray-500">
                            ไม่มีข้อมูลถังขยะ
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div class="px-6 py-4 border-t border-gray-200">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-700">
                    แสดง <span class="font-medium">{{ $tanks->firstItem() ?? 0 }}</span> ถึง <span class="font-medium">{{ $tanks->lastItem() ?? 0 }}</span> 
                    จากทั้งหมด <span class="font-medium">{{ $tanks->total() ?? 0 }}</span> รายการ
                </div>
                <div class="flex items-center space-x-2">
                    {{ $tanks->links() }}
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
                    <h4 class="text-sm font-medium text-gray-700 mb-2">รหัสถัง: <span id="modalTankCode" class="text-primary-600"></span></h4>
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
            <h1 class="text-2xl font-bold text-gray-900 mb-2">QR Code ถังขยะ</h1>
            <p class="text-lg text-gray-600">TES Group</p>
        </div>
        
        <!-- QR Code Section -->
        <div class="text-center mb-8">
            <div class="inline-block bg-white p-8 border-2 border-gray-300 rounded-lg" style="background: white;">
                <div id="printQRDisplay" class="inline-block" style="background: white;"></div>
            </div>
        </div>
        
        <!-- Tank Information -->
        <div class="bg-gray-50 p-6 rounded-lg mb-8" style="background: #f9fafb;">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">ข้อมูลถังขยะ</h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-600">รหัสถัง:</p>
                    <p class="text-lg font-medium text-gray-900" id="printTankCode"></p>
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
            <p>เอกสารนี้สร้างโดยระบบจัดการถังขยะ TES Group</p>
            <p>สำหรับการติดตามและจัดการถังขยะ</p>
        </div>
    </div>
</div>

@include('tanks.partials.print-qr-modal')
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

@include('tanks.partials.index-search-script')
@include('partials.bind-searchable-route-dropdown-script', [
    'prefix' => 'tank_filter_route',
    'hiddenId' => 'route_id',
    'routesWindowKey' => 'tankFilterRoutes',
    'routes' => $parentZoneRoutes,
])

@push('scripts')
@include('tanks.partials.print-qr-script')
<script>
    let currentQRCode = '';
    let currentTankCode = '';

    function showQRCodeModal(qrcode, tankCode) {
        currentQRCode = qrcode;
        currentTankCode = tankCode;
        
        // Set modal content
        document.getElementById('modalTankCode').textContent = tankCode;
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
        document.getElementById('printTankCode').textContent = currentTankCode;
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

    function deleteTank(id) {
        if (confirm('คุณต้องการลบถังขยะนี้หรือไม่?')) {
            // Create a form to submit DELETE request
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `/tanks/${id}`;
            
            // Add CSRF token
            const csrfToken = document.createElement('input');
            csrfToken.type = 'hidden';
            csrfToken.name = '_token';
            csrfToken.value = '{{ csrf_token() }}';
            form.appendChild(csrfToken);
            
            // Add method override for DELETE
            const methodField = document.createElement('input');
            methodField.type = 'hidden';
            methodField.name = '_method';
            methodField.value = 'DELETE';
            form.appendChild(methodField);
            
            // Submit the form
            document.body.appendChild(form);
            form.submit();
        }
    }
</script>
@endpush
