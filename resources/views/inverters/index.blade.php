@extends('layouts.app')

@section('title', 'ข้อมูลเครื่องแปลงไฟ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ข้อมูลเครื่องแปลงไฟ</h2>
                <p class="text-gray-600">จัดการข้อมูลเครื่องแปลงไฟและ QR Code</p>
            </div>
            <a href="{{ route('inverters.create') }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                <i class="fas fa-plus mr-2"></i>
                เพิ่มเครื่องแปลงไฟใหม่
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <!-- เครื่องแปลงไฟทั้งหมด -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">เครื่องแปลงไฟทั้งหมด</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">เครื่อง</p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-bolt text-yellow-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- เครื่องแปลงไฟที่ใช้งาน -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">เครื่องแปลงไฟที่ใช้งาน</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['active'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">เครื่อง</p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                </div>
            </div>
        </div>

        <!-- เครื่องแปลงไฟซ่อมบำรุง -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">เครื่องแปลงไฟซ่อมบำรุง</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['maintenance'] ?? 0 }}</p>
                    <p class="text-xs text-gray-500 mt-1">เครื่อง</p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-tools text-yellow-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form id="inverter-index-filter-form" method="GET" action="{{ route('inverters.index') }}">
            @php
                $filterInputClass = 'w-full h-10 px-3 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500';
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_9.5rem_auto] gap-4 items-end">
                <div class="min-w-0 sm:col-span-2 xl:col-span-1">
                    <label for="inverter-index-search" class="block text-sm font-medium text-gray-700 mb-1">ค้นหา</label>
                    <div class="relative" id="inverter-index-search-wrap">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none z-10">
                            <i class="fas fa-search text-gray-400 text-sm"></i>
                        </div>
                        <input type="text"
                               id="inverter-index-search"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="QR, รุ่น, ยี่ห้อ, ซีเรียล, สถานที่..."
                               title="พิมพ์อย่างน้อย 2 ตัวอักษรเพื่อดูคำแนะนำ"
                               class="{{ $filterInputClass }} pl-9 pr-3"
                               autocomplete="off"
                               aria-autocomplete="list"
                               aria-controls="inverter-index-search-results"
                               aria-expanded="false">
                        <div id="inverter-index-search-results"
                             class="hidden absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-lg border border-gray-200 z-50 max-h-96 overflow-y-auto">
                            <div id="inverter-index-search-loading" class="hidden p-4 text-center text-gray-500 text-sm">
                                <i class="fas fa-spinner fa-spin mr-2"></i>กำลังค้นหา...
                            </div>
                            <div id="inverter-index-search-content" class="py-2"></div>
                            <div id="inverter-index-search-footer" class="hidden p-3 bg-gray-50 border-t border-gray-200 text-center">
                                <button type="submit" class="text-sm text-primary-600 hover:text-primary-800 font-medium">
                                    <i class="fas fa-list mr-1"></i>ดูผลลัพธ์ทั้งหมดในรายการ
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="min-w-0 sm:col-span-2 xl:col-span-1">
                    @include('partials.searchable-route-dropdown', [
                        'prefix' => 'inverter_filter_route',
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
                    <label for="inverter-index-status" class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                    <select id="inverter-index-status" name="status" class="{{ $filterInputClass }}">
                        <option value="">ทุกสถานะ</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>ใช้งาน</option>
                        <option value="maintenance" {{ request('status') == 'maintenance' ? 'selected' : '' }}>ซ่อมบำรุง</option>
                        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
                    </select>
                </div>

                <div class="flex gap-2 shrink-0 sm:col-span-2 xl:col-span-1 justify-end">
                    <button type="submit" class="inline-flex h-10 items-center justify-center px-4 text-sm font-medium text-white bg-primary-600 rounded-lg hover:bg-primary-700 whitespace-nowrap">
                        <i class="fas fa-search mr-2"></i>ค้นหา
                    </button>
                    <a href="{{ route('inverters.index') }}" class="inline-flex h-10 items-center justify-center px-4 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 whitespace-nowrap">
                        <i class="fas fa-times mr-2"></i>ล้าง
                    </a>
                </div>
            </div>

            @if(request()->hasAny(['search', 'status', 'route_id']))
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
                <h3 class="text-lg font-semibold text-gray-900">รายการเครื่องแปลงไฟ</h3>
                <button type="button"
                        id="inverter-print-qr-open-btn"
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เครื่องแปลงไฟ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">QR Code</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สเปก</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">แรงดัน</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานที่</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($inverters as $inverter)
                    @php
                        $hospital = $inverter->hospital;
                        $routeLabel = $hospital?->workRouteDisplayLabel();
                        $locParts = array_filter([$inverter->department, $inverter->location_detail]);
                        $locLine = $locParts !== [] ? implode(' · ', $locParts) : null;
                        $voltageLine = ($inverter->input_voltage && $inverter->output_voltage)
                            ? number_format($inverter->input_voltage, 0).'V → '.number_format($inverter->output_voltage, 0).'V'
                            : null;
                        $inverterDisplayName = trim($inverter->brand_text.' '.$inverter->model);
                    @endphp
                    <x-list-row :href="route('inverters.show', $inverter)">
                        <td class="px-6 py-4 whitespace-nowrap">
                            @include('partials.equipment-photo-list-thumb', [
                                'photoPath' => $inverter->photo_path,
                                'fallbackIcon' => 'fa-bolt',
                                'fallbackBg' => 'bg-yellow-50',
                                'fallbackText' => 'text-yellow-500',
                            ])
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <div class="text-sm font-medium text-gray-900">{{ $inverterDisplayName }}</div>
                                <div class="text-sm text-gray-500">{{ $inverter->inverter_type_text }}</div>
                                <div class="text-xs text-gray-400">{{ $inverter->serial_number }}</div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($inverter->qr_code)
                                <div class="flex items-center cursor-pointer" data-no-row-nav onclick="showQRCodeModal(@js($inverter->qr_code), @js($inverterDisplayName))">
                                    <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center mr-2 hover:bg-indigo-200 transition-colors">
                                        <i class="fas fa-qrcode text-indigo-600 text-sm"></i>
                                    </div>
                                    <span class="text-sm text-gray-900 hover:text-indigo-600 transition-colors">{{ $inverter->qr_code }}</span>
                                </div>
                            @else
                                <span class="text-sm text-gray-400">ไม่มี QR Code</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $inverter->power_rating ? $inverter->power_rating_formatted : '—' }}</div>
                            <div class="text-sm text-gray-500">{{ $inverter->efficiency ? $inverter->efficiency_formatted : '—' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $voltageLine ?: '—' }}</div>
                            @if($inverter->frequency)<div class="text-sm text-gray-500">{{ number_format($inverter->frequency, 0) }} Hz</div>@endif
                        </td>
                        <td class="px-6 py-4">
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
                            @if($inverter->status === 'active')
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-success-100 text-success-800">
                                    ใช้งาน
                                </span>
                            @elseif($inverter->status === 'maintenance')
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-warning-100 text-warning-800">
                                    ซ่อมบำรุง
                                </span>
                            @else
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                    หยุดใช้งาน
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="tes-list-row-actions flex items-center gap-2">
                                <a href="{{ route('inverters.show', $inverter) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('inverters.edit', $inverter) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button type="button" onclick="deleteInverter({{ $inverter->id }})" class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </x-list-row>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-4 text-center text-gray-500">
                            ไม่มีข้อมูลเครื่องแปลงไฟ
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
                    แสดง <span class="font-medium">{{ $inverters->firstItem() ?? 0 }}</span> ถึง <span class="font-medium">{{ $inverters->lastItem() ?? 0 }}</span>
                    จากทั้งหมด <span class="font-medium">{{ $inverters->total() ?? 0 }}</span> รายการ
                </div>
                <div class="flex items-center space-x-2">
                    {{ $inverters->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- QR Code Modal -->
<div id="qrCodeModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-medium text-gray-900">QR Code</h3>
                <button type="button" onclick="closeQRCodeModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div class="text-center">
                <div class="mb-4">
                    <h4 class="text-sm font-medium text-gray-700 mb-2">รุ่น: <span id="modalInverterModel" class="text-primary-600"></span></h4>
                    <p class="text-xs text-gray-500">รหัส QR Code: <span id="modalQRCode"></span></p>
                </div>
                <div class="bg-white p-4 rounded-lg border border-gray-200 mb-4">
                    <div id="modalQRDisplay" class="inline-block"></div>
                </div>
                <div class="flex space-x-3 justify-center">
                    <button type="button" onclick="printQRCode()" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-print mr-2"></i>
                        พิมพ์ QR Code
                    </button>
                    <button type="button" onclick="closeQRCodeModal()" class="bg-white text-gray-700 px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">
                        <i class="fas fa-times mr-2"></i>
                        ปิด
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@include('inverters.partials.print-qr-modal')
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

@include('inverters.partials.index-search-script')
@include('partials.bind-searchable-route-dropdown-script', [
    'prefix' => 'inverter_filter_route',
    'hiddenId' => 'route_id',
    'routesWindowKey' => 'inverterFilterRoutes',
    'routes' => $parentZoneRoutes,
])

@push('scripts')
@include('inverters.partials.print-qr-script')
<script>
    let currentQRCode = '';
    let currentInverterModel = '';

    function showQRCodeModal(qrcode, scaleModel) {
        currentQRCode = qrcode;
        currentInverterModel = scaleModel;

        document.getElementById('modalInverterModel').textContent = scaleModel;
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
        if (!currentQRCode) {
            return;
        }
        const qrCodeURL = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' + encodeURIComponent(currentQRCode);
        const win = window.open('', '_blank');
        if (!win) {
            alert('กรุณาอนุญาต popup เพื่อพิมพ์ QR Code');
            return;
        }
        win.document.write(
            '<html><head><title>พิมพ์ QR Code</title></head><body style="text-align:center;font-family:sans-serif;padding:40px;">' +
            '<h2>' + currentInverterModel + '</h2>' +
            '<p>' + currentQRCode + '</p>' +
            '<img src="' + qrCodeURL + '" style="width:300px;height:300px;" onload="window.print();window.close();">' +
            '</body></html>'
        );
        win.document.close();
    }

    function deleteInverter(id) {
        if (confirm('คุณต้องการลบเครื่องแปลงไฟนี้หรือไม่?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '/inverters/' + id;

            const csrfToken = document.createElement('input');
            csrfToken.type = 'hidden';
            csrfToken.name = '_token';
            csrfToken.value = '{{ csrf_token() }}';
            form.appendChild(csrfToken);

            const methodField = document.createElement('input');
            methodField.type = 'hidden';
            methodField.name = '_method';
            methodField.value = 'DELETE';
            form.appendChild(methodField);

            document.body.appendChild(form);
            form.submit();
        }
    }
</script>
@endpush
