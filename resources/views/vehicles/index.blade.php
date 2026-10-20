<x-layouts.app title="ข้อมูลรถเก็บขน - TES Group">
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ข้อมูลรถเก็บขน</h2>
                <p class="text-gray-600">จัดการข้อมูลรถเก็บขนมูลฝอย</p>
            </div>
            <a href="{{ route('vehicles.create') }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                <i class="fas fa-plus mr-2"></i>
                เพิ่มรถใหม่
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8" id="stats-cards">
        <!-- รถทั้งหมด -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">รถทั้งหมด</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">คัน</p>
                </div>
                <div class="w-12 h-12 bg-primary-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-truck text-primary-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- รถที่ใช้งาน -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">รถที่ใช้งาน</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['active'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">คัน</p>
                </div>
                <div class="w-12 h-12 bg-success-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-success-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- รถหยุดใช้งาน -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">รถหยุดใช้งาน</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['inactive'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">คัน</p>
                </div>
                <div class="w-12 h-12 bg-error-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-ban text-error-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- รถซ่อมบำรุง -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">รถซ่อมบำรุง</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['maintenance'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">คัน</p>
                </div>
                <div class="w-12 h-12 bg-warning-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-tools text-warning-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" action="{{ route('vehicles.index') }}">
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
                               placeholder="ค้นหาป้ายทะเบียน, ยี่ห้อ, รุ่นรถ..." 
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500"
                               autocomplete="off">
                    </div>
                </div>
                
                <!-- Filter Options -->
                <div class="flex flex-col sm:flex-row gap-2 w-full xl:w-auto">
                    <!-- Vehicle Kind Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">ประเภทรถ</label>
                        <select name="vehicle_kind" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="">ทุกประเภท</option>
                            @foreach($vehicleKinds as $kind)
                                <option value="{{ $kind->value }}" {{ request('vehicle_kind') === $kind->value ? 'selected' : '' }}>{{ $kind->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Status Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                        <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="">ทุกสถานะ</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>ใช้งาน</option>
                            <option value="maintenance" {{ request('status') == 'maintenance' ? 'selected' : '' }}>ซ่อมบำรุง</option>
                            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
                        </select>
                    </div>
                    
                    <!-- Factory Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">โรงกำจัดมูลฝอย</label>
                        <select name="factory" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="">ทุกโรงกำจัด</option>
                            @foreach($factories as $factory)
                                <option value="{{ $factory->id }}" {{ request('factory') == $factory->id ? 'selected' : '' }}>
                                    {{ $factory->shot_name }}
                                </option>
                            @endforeach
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
                        <a href="{{ route('vehicles.index') }}" class="flex-1 sm:flex-none px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-center">
                            <i class="fas fa-times mr-2"></i>
                            ล้าง
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Filter Status Indicator -->
            @if(request()->hasAny(['search', 'status', 'factory', 'vehicle_kind']))
                <div class="mt-4 flex items-center text-sm text-primary-600">
                    <i class="fas fa-filter mr-1"></i>
                    <span>กรองข้อมูลแล้ว</span>
                </div>
            @endif
        </form>
    </div>

    @if(session('success'))
        <div class="mb-4 flex items-start gap-2 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="fas fa-check-circle mt-0.5 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i class="fas fa-exclamation-circle mt-0.5 shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Vehicles Table -->
    <form id="vehicle-bulk-kind-form" method="POST" action="{{ route('vehicles.bulk-vehicle-kind') }}">
        @csrf
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center gap-3">
                <h3 class="text-lg font-semibold text-gray-900">รายการรถเก็บขน</h3>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @php
                        $vehiclesListExportQuery = request()->only(['search', 'status', 'factory', 'vehicle_kind']);
                    @endphp
                    <a href="{{ route('vehicles.export', $vehiclesListExportQuery) }}"
                       class="px-3 py-1.5 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 inline-flex items-center"
                       title="ส่งออกเป็น Excel ตามตัวกรองปัจจุบัน (รวมคอลัมน์สายงาน)">
                        <i class="fas fa-download mr-1"></i>
                        ส่งออก
                    </a>
                    <button type="button"
                            id="vehicle-work-routes-import-open-btn"
                            class="px-3 py-1.5 text-sm border border-primary-200 text-primary-700 bg-primary-50 rounded-lg hover:bg-primary-100 inline-flex items-center"
                            title="นำเข้าสายงานจากไฟล์ Excel ที่ส่งออก">
                        <i class="fas fa-file-import mr-1"></i>
                        นำเข้า
                    </button>
                    <button type="button"
                            id="vehicle-print-qr-open-btn"
                            class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-white bg-primary-600 rounded-lg hover:bg-primary-700">
                        <i class="fas fa-qrcode mr-2"></i>
                        พิมพ์ QR Code
                    </button>
                </div>
            </div>
        </div>

        <!-- กำหนดประเภทรถหลายคันพร้อมกัน -->
        <div class="flex flex-wrap items-center gap-3 border-b border-gray-200 bg-gray-50 px-6 py-3">
            <span class="text-sm text-gray-700">
                <i class="fas fa-truck mr-1 text-gray-400"></i>
                ติ๊กรถที่ต้องการ แล้วกำหนดประเภทพร้อมกัน — <span id="vehicle-kind-selected-count" class="font-medium text-gray-900">เลือกแล้ว 0 คัน</span>
            </span>
            <div class="ml-auto flex flex-wrap items-center gap-2">
                <label class="sr-only" for="bulk_vehicle_kind">ประเภทรถที่จะกำหนด</label>
                <select id="bulk_vehicle_kind" name="vehicle_kind" class="px-3 py-1.5 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <option value="">— เลือกประเภทรถ —</option>
                    @foreach($vehicleKinds as $kind)
                        <option value="{{ $kind->value }}">{{ $kind->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" id="vehicle-kind-apply-btn" disabled
                        class="px-3 py-1.5 text-sm font-medium text-white bg-primary-600 rounded-lg hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-50">
                    กำหนดประเภทให้ที่เลือก
                </button>
            </div>
        </div>
        <div class="overflow-x-auto table-container">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left">
                            <span class="tes-list-row-actions inline-flex">
                                <input type="checkbox" id="vehicle-kind-select-all" class="h-4 w-4 rounded border-gray-300 accent-primary-600 focus:ring-2 focus:ring-primary-600" title="เลือกทั้งหมดในหน้านี้">
                            </span>
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ป้ายทะเบียน</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สายงาน</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ยี่ห้อ/รุ่นรถ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ประเภทรถ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">QR Code</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ใช้งานวันนี้</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ตำแหน่งสแกนล่าสุด</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($cars as $car)
                    <x-list-row :href="route('vehicles.show', $car)" class="vehicle-row">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="tes-list-row-actions inline-flex">
                                <input type="checkbox" name="car_ids[]" value="{{ $car->id }}" class="vehicle-kind-check h-4 w-4 rounded border-gray-300 accent-primary-600 focus:ring-2 focus:ring-primary-600" title="เลือก {{ $car->car_no }}">
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $car->car_no }}</div>
                            @if($car->note)
                                <div class="text-sm text-gray-500">{{ $car->note }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 align-top max-w-xs">
                            @if($car->parentZones->isEmpty())
                                <span class="text-sm text-gray-400">—</span>
                            @else
                                <ul class="text-xs text-gray-700 space-y-1">
                                    @foreach($car->parentZones as $z)
                                    <li>
                                        <span class="font-medium text-gray-800">{{ $z->parent_zone_name }}</span>
                                        @if($z->parent_zone_code)
                                            <span class="text-gray-500">({{ $z->parent_zone_code }})</span>
                                        @endif
                                    </li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">
                                {{ $car->brand ?? 'ไม่ระบุ' }}
                            </div>
                            <div class="text-sm text-gray-500">
                                {{ $car->model ?? 'ไม่ระบุ' }}
                            </div>
                            @if($car->mile_number)
                                <div class="text-sm text-gray-500">ไมล์: {{ number_format($car->mile_number) }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @php
                                $kindEnum = \App\Enums\VehicleKind::tryFromValue($car->vehicle_kind ?? null) ?? \App\Enums\VehicleKind::Truck;
                                $kindBadge = $kindEnum->countsAsHead()
                                    ? 'bg-sky-50 text-sky-800 ring-sky-200'
                                    : ($kindEnum->isTrailer() ? 'bg-violet-50 text-violet-800 ring-violet-200' : 'bg-gray-50 text-gray-700 ring-gray-200');
                            @endphp
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $kindBadge }}">{{ $kindEnum->label() }}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($car->qrcode)
                                <div class="flex items-center cursor-pointer" data-no-row-nav onclick="showQRCodeModal(@js($car->qrcode), @js($car->car_no))">
                                    <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center mr-2 hover:bg-indigo-200 transition-colors">
                                        <i class="fas fa-qrcode text-indigo-600 text-sm"></i>
                                    </div>
                                    <span class="text-sm text-gray-900 hover:text-indigo-600 transition-colors">{{ $car->qrcode }}</span>
                                </div>
                            @else
                                <span class="text-sm text-gray-500">ไม่มี QR Code</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 align-top max-w-[14rem]" data-no-row-nav>
                            @include('vehicles.partials.current-usage', [
                                'usage' => ($vehicleUsageByCarId ?? collect())->get($car->id),
                            ])
                        </td>
                        <td class="px-6 py-4 align-top max-w-xs">
                            @include('vehicles.partials.last-mobile-scan', ['car' => $car])
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $car->inactive ? 'bg-error-100 text-error-800' : 'bg-success-100 text-success-800' }}">
                                {{ $car->inactive ? 'หยุดใช้งาน' : 'ใช้งาน' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="tes-list-row-actions flex items-center gap-2">
                                <a href="{{ route('vehicles.show', $car) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('vehicles.edit', $car) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button onclick="toggleVehicleStatus({{ $car->id }}, {{ $car->inactive }})" class="text-warning-600 hover:text-warning-900">
                                    {{ $car->inactive ? 'เปิดใช้งาน' : 'ระงับ' }}
                                </button>
                                <button type="button" onclick="deleteVehicle({{ $car->id }})" class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </x-list-row>
                    @empty
                    <tr>
                        <td colspan="10" class="px-6 py-4 text-center text-gray-500">
                            ไม่มีข้อมูลรถ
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
                    แสดง <span class="font-medium">{{ $cars->firstItem() ?? 0 }}</span> ถึง <span class="font-medium">{{ $cars->lastItem() ?? 0 }}</span> 
                    จากทั้งหมด <span class="font-medium">{{ $cars->total() }}</span> รายการ
                </div>
                <div class="flex items-center space-x-2">
                    {{ $cars->links() }}
                </div>
            </div>
        </div>
    </div>
    </form>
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
                    <h4 class="text-sm font-medium text-gray-700 mb-2">ป้ายทะเบียน: <span id="modalCarNo" class="text-primary-600"></span></h4>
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
            <h1 class="text-2xl font-bold text-gray-900 mb-2">QR Code รถเก็บขนมูลฝอย</h1>
            <p class="text-lg text-gray-600">TES Group</p>
        </div>
        
        <!-- QR Code Section -->
        <div class="text-center mb-8">
            <div class="inline-block bg-white p-8 border-2 border-gray-300 rounded-lg" style="background: white;">
                <div id="printQRDisplay" class="inline-block" style="background: white;"></div>
            </div>
        </div>
        
        <!-- Vehicle Information -->
        <div class="bg-gray-50 p-6 rounded-lg mb-8" style="background: #f9fafb;">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">ข้อมูลรถ</h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-600">ป้ายทะเบียน:</p>
                    <p class="text-lg font-medium text-gray-900" id="printCarNo"></p>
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
            <p>เอกสารนี้สร้างโดยระบบจัดการรถเก็บขนมูลฝอย TES Group</p>
            <p>สำหรับการติดตามและจัดการรถเก็บขนมูลฝอย</p>
        </div>
    </div>
</div>

@include('vehicles.partials.print-qr-modal', compact('parentZoneRoutes'))
@include('vehicles.partials.work-routes-import-modal')


@push('styles')
<style>
/* Performance optimizations */
#stats-cards {
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.6s ease-out;
}

.vehicle-row {
    opacity: 0;
    transform: translateX(-20px);
    animation: slideInLeft 0.5s ease-out forwards;
}

@keyframes slideInLeft {
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Optimize table rendering */
.table-container {
    will-change: transform;
}

/* Lazy loading for images */
.lazy-load {
    opacity: 0;
    transition: opacity 0.3s ease;
}

.lazy-load.loaded {
    opacity: 1;
}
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
@include('vehicles.partials.print-qr-script', compact('parentZoneRoutes'))
@include('vehicles.partials.work-routes-import-script')
<x-csp-script>
    // กำหนดประเภทรถหลายคัน: เลือกทั้งหมด/นับจำนวนที่เลือก/เปิดปุ่มเมื่อพร้อม
    (function () {
        const form = document.getElementById('vehicle-bulk-kind-form');
        if (!form) return;
        const checks = Array.from(form.querySelectorAll('.vehicle-kind-check'));
        const selectAll = document.getElementById('vehicle-kind-select-all');
        const kindSelect = document.getElementById('bulk_vehicle_kind');
        const countEl = document.getElementById('vehicle-kind-selected-count');
        const applyBtn = document.getElementById('vehicle-kind-apply-btn');

        function refreshBulkKindBar() {
            const selected = checks.filter((c) => c.checked).length;
            if (countEl) countEl.textContent = 'เลือกแล้ว ' + selected + ' คัน';
            if (applyBtn) applyBtn.disabled = selected === 0 || !kindSelect || kindSelect.value === '';
            if (selectAll) {
                selectAll.checked = checks.length > 0 && selected === checks.length;
                selectAll.indeterminate = selected > 0 && selected < checks.length;
            }
        }

        checks.forEach((c) => c.addEventListener('change', refreshBulkKindBar));
        if (selectAll) {
            selectAll.addEventListener('change', function () {
                checks.forEach((c) => { c.checked = selectAll.checked; });
                refreshBulkKindBar();
            });
        }
        if (kindSelect) kindSelect.addEventListener('change', refreshBulkKindBar);
        form.addEventListener('submit', function (e) {
            if (checks.filter((c) => c.checked).length === 0 || !kindSelect || kindSelect.value === '') {
                e.preventDefault();
            }
        });
        refreshBulkKindBar();
    })();

    let currentQRCode = '';
    let currentCarNo = '';

    function showQRCodeModal(qrcode, carNo) {
        currentQRCode = qrcode;
        currentCarNo = carNo;
        
        // Set modal content
        document.getElementById('modalCarNo').textContent = carNo;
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
        document.getElementById('printCarNo').textContent = currentCarNo;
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
                img.onerror = function() {
                    Swal.fire({
                        title: 'เกิดข้อผิดพลาด',
                        text: 'เกิดข้อผิดพลาดในการโหลด QR Code สำหรับพิมพ์',
                        icon: 'error'
                    });
                };
            };
            
        } catch (error) {
            console.error('QR Code generation error:', error);
            Swal.fire({
                title: 'เกิดข้อผิดพลาด',
                text: 'เกิดข้อผิดพลาดในการสร้าง QR Code สำหรับพิมพ์',
                icon: 'error'
            });
        }
    }

    function deleteVehicle(id) {
        Swal.fire({
            title: 'ยืนยันการลบ',
            text: 'คุณต้องการลบรถคันนี้หรือไม่?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ลบ',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/vehicles/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Content-Type': 'application/json',
                    },
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            title: 'ลบสำเร็จ!',
                            text: 'รถถูกลบเรียบร้อยแล้ว',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            title: 'เกิดข้อผิดพลาด',
                            text: 'เกิดข้อผิดพลาดในการลบข้อมูล',
                            icon: 'error'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        title: 'เกิดข้อผิดพลาด',
                        text: 'เกิดข้อผิดพลาดในการลบข้อมูล',
                        icon: 'error'
                    });
                });
            }
        });
    }

    function toggleVehicleStatus(id, currentStatus) {
        const action = currentStatus ? 'เปิดใช้งาน' : 'ระงับ';
        const actionText = currentStatus ? 'เปิดใช้งาน' : 'ระงับ';
        
        Swal.fire({
            title: `ยืนยันการ${actionText}`,
            text: `คุณต้องการ${actionText}รถคันนี้หรือไม่?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: actionText,
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: currentStatus ? '#10b981' : '#f59e0b',
            cancelButtonColor: '#6b7280'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/vehicles/${id}/toggle-status`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Content-Type': 'application/json',
                    },
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            title: `${actionText}สำเร็จ!`,
                            text: `รถถูก${actionText}เรียบร้อยแล้ว`,
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            title: 'เกิดข้อผิดพลาด',
                            text: 'เกิดข้อผิดพลาดในการเปลี่ยนสถานะ',
                            icon: 'error'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        title: 'เกิดข้อผิดพลาด',
                        text: 'เกิดข้อผิดพลาดในการเปลี่ยนสถานะ',
                        icon: 'error'
                    });
                });
            }
        });
    }

    // Performance optimization
    document.addEventListener('DOMContentLoaded', function() {
        // Lazy load stats cards with animation
        const statsCards = document.getElementById('stats-cards');
        if (statsCards) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, { threshold: 0.1 });
            
            observer.observe(statsCards);
        }
        
        // Optimize table rendering
        const tableRows = document.querySelectorAll('.vehicle-row');
        tableRows.forEach((row, index) => {
            row.style.animationDelay = `${index * 0.05}s`;
        });
    });
</x-csp-script>
@endpush
</x-layouts.app>
