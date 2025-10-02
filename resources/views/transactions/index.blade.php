@extends('layouts.app')

@section('title', 'บันทึกรายการ - TES Group')

@section('content')
<div class="p-6">
    <!-- Success Message -->
    @if(session('success'))
        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">บันทึกรายการ</h2>
                <p class="text-gray-600">จัดการรายการขนส่งและเก็บรวบรวมมูลฝอย</p>
            </div>
            <a href="{{ route('transactions.create') }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                <i class="fas fa-plus mr-2"></i>
                เพิ่มรายการใหม่
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        @php
            // Create base query for stats (without status filter)
            $statsQuery = \App\Models\Transaction::query()
                ->where('doc_date', '>=', $startDate)
                ->where('doc_date', '<=', $endDate);
            
            // Apply search filter if exists
            if ($request->filled('search')) {
                $searchTerm = $request->search;
                $statsQuery->where(function($query) use ($searchTerm) {
                    $query->where('ref_no', 'like', "%{$searchTerm}%")
                          ->orWhereHas('hospital', function($q) use ($searchTerm) {
                              $q->where('hospital_name', 'like', "%{$searchTerm}%");
                          })
                          ->orWhereHas('factory', function($q) use ($searchTerm) {
                              $q->where('full_name', 'like', "%{$searchTerm}%");
                          })
                          ->orWhereHas('driver', function($q) use ($searchTerm) {
                              $q->where('full_name', 'like', "%{$searchTerm}%");
                          });
                });
            }
            
            // Apply other filters except status
            if ($request->filled('hospital_id')) {
                $statsQuery->where('hospital_id', $request->hospital_id);
            }
            if ($request->filled('factory_id')) {
                $statsQuery->where('factory_id', $request->factory_id);
            }
            if ($request->filled('driver_id')) {
                $statsQuery->where('driver_id', $request->driver_id);
            }
            if ($request->filled('waste_type_id')) {
                $statsQuery->where('waste_type_id', $request->waste_type_id);
            }
            
            $stats = [
                [
                    'title' => 'รายการทั้งหมด',
                    'value' => $statsQuery->where('inactive', 0)->count(),
                    'icon' => 'fas fa-clipboard-list',
                    'color' => 'primary',
                    'subtitle' => $startDate == $endDate ? 
                        \Carbon\Carbon::parse($startDate)->format('d/m/Y') : 
                        \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' - ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y'),
                    'description' => 'รายการขนส่งมูลฝอยทั้งหมดในระบบ',
                    'filter_value' => ''
                ],
                [
                    'title' => 'รอการดำเนินการ',
                    'value' => $statsQuery->where('inactive', 0)->whereNull('time_in')->count(),
                    'icon' => 'fas fa-clock',
                    'color' => 'warning',
                    'subtitle' => 'รายการ',
                    'description' => 'ยังไม่ได้เช็คอินที่โรงพยาบาล • รอพนักงานขับรถเริ่มงาน',
                    'filter_value' => 'pending'
                ],
                [
                    'title' => 'กำลังดำเนินการ',
                    'value' => $statsQuery->where('inactive', 0)->whereNotNull('time_in')->whereNull('time_out')->count(),
                    'icon' => 'fas fa-truck',
                    'color' => 'info',
                    'subtitle' => 'รายการ',
                    'description' => 'เช็คอินแล้ว • กำลังลงถัง/เก็บขน/สแกน QR Code',
                    'filter_value' => 'in_progress'
                ],
                [
                    'title' => 'เสร็จสิ้น',
                    'value' => $statsQuery->where('inactive', 0)->whereNotNull('time_out')->count(),
                    'icon' => 'fas fa-check-circle',
                    'color' => 'success',
                    'subtitle' => 'รายการ',
                    'description' => 'ลงลายเซ็นแล้ว หรือ Admin บันทึกเวลาออกแล้ว',
                    'filter_value' => 'completed'
                ]
            ];
        @endphp
        
        @foreach($stats as $stat)
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-all duration-200 group cursor-pointer stats-card {{ request('status') == $stat['filter_value'] ? 'ring-2 ring-blue-500 ring-opacity-50' : '' }}" 
             title="{{ $stat['description'] ?? '' }}"
             onclick="filterByStatus('{{ $stat['filter_value'] ?? '' }}')"
             data-filter="{{ $stat['filter_value'] ?? '' }}">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <p class="text-sm font-medium text-gray-600 group-hover:text-{{ $stat['color'] }}-600 transition-colors">{{ $stat['title'] }}</p>
                    <p class="text-2xl font-bold text-gray-900 group-hover:text-{{ $stat['color'] }}-700 transition-colors">{{ $stat['value'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">{{ $stat['subtitle'] }}</p>
                </div>
                <div class="w-12 h-12 bg-{{ $stat['color'] }}-100 rounded-lg flex items-center justify-center group-hover:bg-{{ $stat['color'] }}-200 transition-colors">
                    <i class="{{ $stat['icon'] }} text-{{ $stat['color'] }}-600 text-xl group-hover:scale-110 transition-transform"></i>
                </div>
            </div>
            @if(isset($stat['description']))
            <div class="pt-3 border-t border-gray-100 group-hover:border-{{ $stat['color'] }}-200 transition-colors">
                <p class="text-xs text-gray-500 leading-relaxed group-hover:text-gray-600 transition-colors mb-2">
                    <i class="fas fa-info-circle mr-1 text-{{ $stat['color'] }}-500"></i>
                    {{ $stat['description'] }}
                </p>
                @if($stat['title'] !== 'รายการทั้งหมด')
                <div class="w-full bg-gray-200 rounded-full h-1.5">
                    @php
                        $total = $statsQuery->where('inactive', 0)->count();
                        $percentage = $total > 0 ? round(($stat['value'] / $total) * 100, 1) : 0;
                    @endphp
                    <div class="bg-{{ $stat['color'] }}-500 h-1.5 rounded-full transition-all duration-500 progress-bar" 
                         style="width: {{ $percentage }}%; --progress-width: {{ $percentage }}%"></div>
                </div>
                <div class="flex justify-between items-center mt-1">
                    <span class="text-xs text-gray-400">{{ $percentage }}%</span>
                    <span class="text-xs text-gray-400">จาก {{ $total }} รายการ</span>
                </div>
                @endif
            </div>
            @endif
        </div>
        @endforeach
    </div>

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
        <form method="GET" action="{{ route('transactions.index') }}" id="filterForm">
            <!-- Main Filter Bar -->
            <div class="p-4 border-b border-gray-100">
                <!-- First Row: Search and Date Filters -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end mb-3">
                     <!-- Search Filter -->
                     <div class="sm:col-span-2 lg:col-span-2">
                         <label class="block text-sm font-medium text-gray-700 mb-1">คำค้นหา</label>
                         <div class="relative">
                             <input type="text" 
                                    id="search_input" 
                                    placeholder="ค้นหารหัสรายการ, โรงพยาบาล, ประเภทขยะ..." 
                                    class="w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    autocomplete="off"
                                    value="{{ request('search') }}">
                             <input type="hidden" name="search" id="search_hidden" value="{{ request('search') }}">
                             <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                 <i class="fas fa-search text-gray-400"></i>
                             </div>
                             <div id="search_dropdown" class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg hidden max-h-60 overflow-y-auto">
                                 <div class="p-3 text-sm text-gray-600 border-b border-gray-100 bg-gray-50">
                                     <button type="button" class="w-full text-left hover:bg-blue-50 p-2 rounded transition-colors" data-search-value="" data-search-text="ทุกรายการ">
                                         <i class="fas fa-list mr-2 text-blue-500"></i>ทุกรายการ
                                     </button>
                                 </div>
                                 <div id="search_suggestions">
                                     <!-- Suggestions will be populated here when user types -->
                                 </div>
                             </div>
                         </div>
                     </div>
                     
                     <!-- Date From Filter -->
                     <div class="lg:col-span-1">
                         <label class="block text-sm font-medium text-gray-700 mb-1">วันที่เริ่มต้น</label>
                         <div class="relative">
                             <input type="text" 
                                    name="start_date_display" 
                                    id="start_date_display" 
                                    value="{{ request('start_date') ? \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') : '' }}"
                                    placeholder="dd/mm/yyyy"
                                    class="w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    readonly>
                             <input type="hidden" name="start_date" id="start_date_hidden" value="{{ request('start_date', $startDate) }}">
                             <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                 <i class="fas fa-calendar-alt text-gray-400"></i>
                             </div>
                         </div>
                     </div>
                     
                     <!-- Date To Filter -->
                     <div class="lg:col-span-1">
                         <label class="block text-sm font-medium text-gray-700 mb-1">วันที่สิ้นสุด</label>
                         <div class="relative">
                             <input type="text" 
                                    name="end_date_display" 
                                    id="end_date_display" 
                                    value="{{ request('end_date') ? \Carbon\Carbon::parse(request('end_date'))->format('d/m/Y') : '' }}"
                                    placeholder="dd/mm/yyyy"
                                    class="w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    readonly>
                             <input type="hidden" name="end_date" id="end_date_hidden" value="{{ request('end_date', $endDate) }}">
                             <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                 <i class="fas fa-calendar-alt text-gray-400"></i>
                             </div>
                         </div>
                     </div>
                    
                    <!-- Status Filter -->
                    <div class="lg:col-span-1">
                        <label class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                        <select name="status" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกสถานะ</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>รอการดำเนินการ</option>
                            <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>กำลังดำเนินการ</option>
                            <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>เสร็จสิ้น</option>
                            <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>ยกเลิก</option>
                        </select>
                    </div>
                    </div>
                    
                <!-- Second Row: Action Buttons -->
                <div class="flex justify-end gap-2">
                        <button type="button" onclick="toggleAdvancedFilters()" class="px-3 py-2 bg-gray-100 text-gray-700 text-sm rounded-lg hover:bg-gray-200 transition-colors">
                            <i class="fas fa-filter mr-1"></i>
                            <span class="hidden sm:inline">ตัวกรอง</span>
                        </button>
                    <button type="submit" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-search mr-2"></i>
                        ค้นหา
                    </button>
                    <a href="{{ route('transactions.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                        <i class="fas fa-times mr-2"></i>
                        ล้างตัวกรอง
                    </a>
                </div>
            </div>
            
            <!-- Advanced Filters (Collapsible) -->
            <div id="advancedFilters" class="hidden p-4 bg-gray-50 border-t border-primary-200">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Hospital Filter -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">โรงพยาบาล</label>
                        <select name="hospital_id" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกโรงพยาบาล</option>
                            @foreach($hospitals as $hospital)
                                <option value="{{ $hospital['id'] }}" {{ request('hospital_id') == $hospital['id'] ? 'selected' : '' }}>
                                    {{ $hospital['hospital_name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <!-- Factory Filter -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">โรงงาน</label>
                        <select name="factory_id" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกโรงงาน</option>
                            @foreach($factories as $factory)
                                <option value="{{ $factory['id'] }}" {{ request('factory_id') == $factory['id'] ? 'selected' : '' }}>
                                    {{ $factory['full_name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <!-- Waste Type Filter -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">ประเภทขยะ</label>
                        <select name="waste_type" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกประเภท</option>
                            @foreach($wasteTypes as $wasteType)
                                <option value="{{ $wasteType['id'] }}" {{ request('waste_type') == $wasteType['id'] ? 'selected' : '' }}>
                                    {{ $wasteType['waste_name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Quick Filter Pills -->
            <div class="px-4 py-3 bg-gray-50 border-t border-primary-200">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-medium text-gray-600">ตัวกรองด่วน:</span>
                    
                    @php
                        $quickFilters = [
                            [
                                'label' => 'วันนี้',
                                'start' => now()->format('Y-m-d'),
                                'end' => now()->format('Y-m-d'),
                                'icon' => 'fas fa-calendar-day',
                                'iconColor' => 'text-blue-600'
                            ],
                            [
                                'label' => 'เมื่อวาน',
                                'start' => now()->subDay()->format('Y-m-d'),
                                'end' => now()->subDay()->format('Y-m-d'),
                                'icon' => 'fas fa-calendar-minus',
                                'iconColor' => 'text-orange-600'
                            ],
                            [
                                'label' => 'สัปดาห์นี้',
                                'start' => now()->startOfWeek()->format('Y-m-d'),
                                'end' => now()->endOfWeek()->format('Y-m-d'),
                                'icon' => 'fas fa-calendar-week',
                                'iconColor' => 'text-purple-600'
                            ],
                            [
                                'label' => 'เดือนนี้',
                                'start' => now()->startOfMonth()->format('Y-m-d'),
                                'end' => now()->endOfMonth()->format('Y-m-d'),
                                'icon' => 'fas fa-calendar',
                                'iconColor' => 'text-indigo-600'
                            ],
                            [
                                'label' => 'ปีนี้',
                                'start' => now()->startOfYear()->format('Y-m-d'),
                                'end' => now()->endOfYear()->format('Y-m-d'),
                                'icon' => 'fas fa-calendar-alt',
                                'iconColor' => 'text-emerald-600'
                            ]
                        ];
                        
                        $statusFilters = [
                            ['value' => 'pending', 'label' => 'รอการดำเนินการ', 'icon' => 'fas fa-clock', 'color' => 'yellow'],
                            ['value' => 'in_progress', 'label' => 'กำลังดำเนินการ', 'icon' => 'fas fa-truck', 'color' => 'blue'],
                            ['value' => 'completed', 'label' => 'เสร็จสิ้น', 'icon' => 'fas fa-check-circle', 'color' => 'green']
                        ];
                    @endphp
                    
                    @foreach($quickFilters as $filter)
                        @php
                            $isActive = request('start_date') == $filter['start'] && request('end_date') == $filter['end'];
                        @endphp
                        <button onclick="setDateRangeFilter('{{ $filter['start'] }}', '{{ $filter['end'] }}')" 
                                class="px-3 py-1 text-xs bg-white border border-gray-300 rounded-full hover:bg-gray-50 transition-colors {{ $isActive ? 'bg-primary-100 border-primary-300 text-primary-700' : 'text-gray-700' }}">
                            <i class="{{ $filter['icon'] }} mr-1 {{ $isActive ? 'text-primary-600' : $filter['iconColor'] }}"></i>
                            {{ $filter['label'] }}
                     </button>
                    @endforeach
                    
                    @foreach($statusFilters as $filter)
                        @php
                            $isActive = request('status') == $filter['value'];
                        @endphp
                        <button onclick="setStatusFilter('{{ $filter['value'] }}')" 
                                class="px-3 py-1 text-xs bg-white border border-gray-300 rounded-full hover:bg-gray-50 transition-colors {{ $isActive ? "bg-{$filter['color']}-100 border-{$filter['color']}-300 text-{$filter['color']}-700" : 'text-gray-700' }}">
                            <i class="{{ $filter['icon'] }} mr-1 {{ $isActive ? "text-{$filter['color']}-600" : "text-{$filter['color']}-600" }}"></i>
                            {{ $filter['label'] }}
                     </button>
                    @endforeach
                    
                     @if(request()->hasAny(['search', 'status', 'waste_type', 'hospital_id', 'factory_id']) || request('start_date') != now()->format('Y-m-d') || request('end_date') != now()->format('Y-m-d'))
                         <button onclick="clearAllFilters()" class="px-3 py-1 text-xs bg-red-100 border border-red-300 text-red-700 rounded-full hover:bg-red-200 transition-colors">
                             <i class="fas fa-times mr-1 text-red-600"></i>
                             ล้างทั้งหมด
                         </button>
                     @endif
                </div>
                
                 <!-- Active Filters Summary -->
                 @if(request()->hasAny(['search', 'status', 'waste_type', 'hospital_id', 'factory_id']) || request('start_date') != now()->format('Y-m-d') || request('end_date') != now()->format('Y-m-d'))
                     <div class="mt-2 text-xs text-gray-600">
                         <i class="fas fa-info-circle mr-1"></i>
                         แสดงผล: {{ $transactions->total() }} รายการ 
                        @if(request('start_date') && request('end_date'))
                            @if(request('start_date') == request('end_date'))
                                สำหรับวันที่ {{ \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') }}
                            @else
                                สำหรับช่วงวันที่ {{ \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') }} - {{ \Carbon\Carbon::parse(request('end_date'))->format('d/m/Y') }}
                            @endif
                        @endif
                     </div>
                 @endif
            </div>
        </form>
    </div>

    <!-- Transactions Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-900">รายการขนส่งมูลฝอย</h3>
                @if(request('status'))
                    @php
                        $statusLabels = [
                            'pending' => 'รอการดำเนินการ',
                            'in_progress' => 'กำลังดำเนินการ', 
                            'completed' => 'เสร็จสิ้น',
                            'cancelled' => 'ยกเลิก'
                        ];
                        $currentStatus = $statusLabels[request('status')] ?? request('status');
                    @endphp
                    <div class="flex items-center space-x-2">
                        <span class="text-sm text-gray-600">แสดงเฉพาะ:</span>
                        <span class="px-3 py-1 bg-blue-100 text-blue-800 text-sm font-medium rounded-full">
                            {{ $currentStatus }}
                        </span>
                        <button onclick="clearStatusFilter()" class="text-gray-400 hover:text-gray-600 transition-colors">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endif
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">รหัสรายการ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">โรงพยาบาล</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ประเภทขยะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">น้ำหนัก</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($transactions ?? [] as $transaction)
                    <tr class="hover:bg-gray-50 transaction-row">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $transaction->ref_no ?? 'TN-' . str_pad($transaction->id, 6, '0', STR_PAD_LEFT) }}</div>
                            <div class="text-sm text-gray-500">ID: {{ $transaction->id }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $transaction->hospital->hospital_name ?? 'ไม่ระบุโรงพยาบาล' }}</div>
                            <div class="text-sm text-gray-500">{{ $transaction->factory->full_name ?? 'ไม่ระบุโรงงาน' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                @if($transaction->wasteType)
                                    <div class="w-8 h-8 {{ $transaction->wasteType->getIconClass() }} rounded-lg flex items-center justify-center mr-2">
                                        <i class="{{ $transaction->wasteType->getIcon() }} text-sm"></i>
                                    </div>
                                @else
                                    <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center mr-2">
                                        <i class="fas fa-question text-gray-600 text-sm"></i>
                                    </div>
                                @endif
                                <div class="text-sm text-gray-900">{{ $transaction->wasteType->waste_name ?? 'ไม่ระบุประเภทขยะ' }}</div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @php
                                // ดึงน้ำหนักจาก details ถ้ามี ไม่งั้นใช้ค่าเริ่มต้น
                                $totalWeight = $transaction->details->where('inactive', 0)->sum('tank_waste_weight');
                                if ($totalWeight == 0) {
                                    // ถ้าไม่มี details ให้แสดง "ยังไม่ระบุ"
                                    $totalWeight = null;
                                }
                                
                                // ดึงจำนวนรายการ
                                $qty = $transaction->qty ?? 0;
                            @endphp
                            <div class="text-sm text-gray-900">
                                @if($totalWeight !== null)
                                    {{ number_format($totalWeight, 2) }} กก.
                                @else
                                    <span class="text-gray-400">ยังไม่ระบุ</span>
                                @endif
                            </div>
                            <div class="text-sm text-gray-500">{{ $qty }} รายการ</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ \Carbon\Carbon::parse($transaction->doc_date)->format('d/m/Y') }}</div>
                            <div class="text-sm text-gray-500">
                                @if($transaction->time_in)
                                    เข้า: {{ $transaction->time_in }}
                                @endif
                                @if($transaction->time_out)
                                    ออก: {{ $transaction->time_out }}
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($transaction->inactive == 1)
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-error-100 text-error-800">
                                    ถูกยกเลิก
                                </span>
                            @elseif($transaction->time_out)
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-success-100 text-success-800">
                                    เสร็จสิ้น
                                </span>
                            @elseif($transaction->time_in)
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-info-100 text-info-800">
                                    กำลังดำเนินการ
                                </span>
                            @else
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-warning-100 text-warning-800">
                                    รอการดำเนินการ
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                <a href="{{ route('transactions.show', $transaction->id) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('transactions.edit', $transaction->id) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button onclick="deleteTransaction({{ $transaction->id }})" class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                            ไม่มีข้อมูลรายการขนส่ง
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        @if($transactions->hasPages())
        <div class="px-6 py-4 border-t border-gray-200">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-700">
                    แสดง <span class="font-medium">{{ $transactions->firstItem() }}</span> ถึง <span class="font-medium">{{ $transactions->lastItem() }}</span> 
                    จากทั้งหมด <span class="font-medium">{{ $transactions->total() }}</span> รายการ
                </div>
                <div class="flex items-center space-x-2">
                    {{ $transactions->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
/* Performance optimizations */
.transaction-row {
    will-change: transform;
}

.transaction-row:hover {
    transform: translateY(-1px);
}

/* Stats Cards Enhancements */
.stats-card {
    position: relative;
    overflow: hidden;
}

.stats-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.stats-card:hover::before {
    left: 100%;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

/* Active state for stats cards */
.stats-card.active {
    border-color: rgb(59 130 246);
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
}

.stats-card.active:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04), 0 0 0 2px rgba(59, 130, 246, 0.3);
}

/* Progress Bar Animation */
.progress-bar {
    animation: fillProgress 1.5s ease-out;
}

@keyframes fillProgress {
    from { width: 0%; }
    to { width: var(--progress-width); }
}

/* Lazy loading for images */
.lazy-load {
    opacity: 0;
    transition: opacity 0.3s ease;
}

.lazy-load.loaded {
    opacity: 1;
}
/* Search Dropdown Styles */
#search_dropdown {
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    margin-top: 4px;
}

#search_dropdown div[data-search-value] {
    transition: all 0.2s ease-in-out;
}

#search_dropdown div[data-search-value]:hover {
    background-color: #f0f9ff;
    transform: translateX(2px);
}

#search_dropdown mark {
    background-color: #fef3c7 !important;
    color: #92400e !important;
    padding: 1px 3px !important;
    border-radius: 3px !important;
    font-weight: 600 !important;
}

/* Flatpickr Customization */
.flatpickr-input { cursor: pointer; }
.flatpickr-calendar {
    font-family: inherit;
    border-radius: 0.5rem;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}
.flatpickr-day.selected { background: #3b82f6; border-color: #3b82f6; }
.flatpickr-day.today { border-color: #3b82f6; }
.flatpickr-day.today:hover { background: #3b82f6; color: white; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// Global variables for better performance
let searchTimeout;
let searchData = null;
let isInitialized = false;

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    if (isInitialized) return;
    isInitialized = true;
    
    // Use requestIdleCallback for better performance
    if ('requestIdleCallback' in window) {
        requestIdleCallback(() => {
            initializeDatePickers();
            initializeSearchSystem();
            initializeFilters();
        });
                } else {
        setTimeout(() => {
            initializeDatePickers();
            initializeSearchSystem();
            initializeFilters();
        }, 0);
    }
});

// Initialize date pickers
function initializeDatePickers() {
    const dateConfig = {
            dateFormat: "d/m/Y",
            altInput: false,
            allowInput: true,
            clickOpens: true,
            onChange: function(selectedDates, dateStr, instance) {
            const hiddenInput = instance.element.nextElementSibling;
            hiddenInput.value = selectedDates.length > 0 ? selectedDates[0].toISOString().split('T')[0] : '';
        }
    };

    // Initialize both date pickers
    const startDateInput = document.getElementById('start_date_display');
    const endDateInput = document.getElementById('end_date_display');
    
    if (startDateInput) flatpickr(startDateInput, dateConfig);
    if (endDateInput) flatpickr(endDateInput, dateConfig);
}

// Initialize search system
function initializeSearchSystem() {
    const searchInput = document.getElementById('search_input');
    const searchDropdown = document.getElementById('search_dropdown');
    const searchHidden = document.getElementById('search_hidden');
    const searchSuggestions = document.getElementById('search_suggestions');
    
    if (!searchInput || !searchDropdown || !searchHidden || !searchSuggestions) return;
    
    // Cache search data for better performance
    searchData = {
        hospitals: {!! json_encode($hospitals->map(function($hospital) {
            return [
                'id' => $hospital['id'],
                'name' => $hospital['hospital_name'],
                'type' => 'hospital'
            ];
        })) !!},
        factories: {!! json_encode($factories->map(function($factory) {
            return [
                'id' => $factory['id'],
                'name' => $factory['full_name'],
                'type' => 'factory'
            ];
        })) !!},
        wasteTypes: {!! json_encode($wasteTypes->map(function($wasteType) {
            return [
                'id' => $wasteType['id'],
                'name' => $wasteType['waste_name'],
                'type' => 'waste_type'
            ];
        })) !!}
    };
    
    // Event listeners
    searchInput.addEventListener('click', () => searchDropdown.classList.remove('hidden'));
    
    // Hide dropdown when clicking outside
    document.addEventListener('click', (event) => {
        if (!searchInput.contains(event.target) && !searchDropdown.contains(event.target)) {
            searchDropdown.classList.add('hidden');
            searchSuggestions.innerHTML = '';
        }
    });

    // Search input handler with debouncing and throttling
    let lastSearchTerm = '';
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();
        
        // Skip if same as last search
        if (searchTerm === lastSearchTerm) return;
        lastSearchTerm = searchTerm;
        
        clearTimeout(searchTimeout);
        searchSuggestions.innerHTML = '';
        
        if (searchTerm.length === 0) return;
        
        showLoadingState();
        searchTimeout = setTimeout(() => performSearch(searchTerm), 300);
    });
    
    // Helper functions
    function showLoadingState() {
        const loadingDiv = document.createElement('div');
        loadingDiv.className = 'p-6 text-center text-gray-500';
        loadingDiv.innerHTML = `
            <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                <i class="fas fa-spinner fa-spin text-gray-400"></i>
            </div>
            <div class="text-sm font-medium mb-1">กำลังค้นหา...</div>
            <div class="text-xs">กรุณารอสักครู่</div>
        `;
        searchSuggestions.appendChild(loadingDiv);
    }
    
    function highlightKeyword(text, keyword) {
        if (!keyword) return text;
        const regex = new RegExp(`(${keyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
        return text.replace(regex, '<mark class="bg-yellow-200 text-yellow-800 px-1 rounded">$1</mark>');
    }
    
    function createSuggestionElement(suggestion, searchTerm) {
        const suggestionDiv = document.createElement('div');
        suggestionDiv.className = 'p-3 hover:bg-blue-50 cursor-pointer border-b border-gray-50 last:border-b-0 transition-colors';
        suggestionDiv.setAttribute('data-search-value', suggestion.searchValue || suggestion.name || suggestion.ref_no);
        suggestionDiv.setAttribute('data-search-text', suggestion.displayText);
        
        const iconClass = suggestion.type === 'hospital' ? 'hospital' : 
                         suggestion.type === 'factory' ? 'industry' : 
                         suggestion.type === 'transaction' ? 'receipt' : 'trash';
        
        suggestionDiv.innerHTML = `
            <div class="flex items-center">
                <div class="w-9 h-9 bg-gradient-to-br from-blue-100 to-blue-200 rounded-full flex items-center justify-center mr-3 shadow-sm">
                    <i class="fas fa-${iconClass} text-blue-600 text-sm"></i>
                </div>
                <div>
                    <div class="font-medium text-gray-800">${highlightKeyword(suggestion.displayText, searchTerm)}</div>
                    <div class="text-xs text-gray-500">${suggestion.category}</div>
                </div>
            </div>
        `;
        
        suggestionDiv.addEventListener('click', () => selectSuggestion(suggestion));
        return suggestionDiv;
    }
    
    function selectSuggestion(suggestion) {
        const searchInput = document.getElementById('search_input');
        const searchHidden = document.getElementById('search_hidden');
        const searchDropdown = document.getElementById('search_dropdown');
        const searchSuggestions = document.getElementById('search_suggestions');
        
        searchHidden.value = suggestion.searchValue || suggestion.name || suggestion.ref_no;
        searchInput.value = suggestion.displayText;
        
        // Clear date filters
        document.getElementById('start_date_hidden').value = '';
        document.getElementById('end_date_hidden').value = '';
        document.getElementById('start_date_display').value = '';
        document.getElementById('end_date_display').value = '';
        
        // Clear status filter
        document.querySelector('select[name="status"]').value = '';
        
        // Hide dropdown
        searchDropdown.classList.add('hidden');
        searchSuggestions.innerHTML = '';
        
        // Submit form
        document.getElementById('filterForm').submit();
    }
    
    // Search function
    async function performSearch(searchTerm) {
        try {
            const allSuggestions = [];
            
            // Search local data first (faster)
            const localData = [
                { data: searchData.hospitals, category: 'โรงพยาบาล' },
                { data: searchData.factories, category: 'โรงงาน' },
                { data: searchData.wasteTypes, category: 'ประเภทขยะ' }
            ];
            
            localData.forEach(({ data, category }) => {
                data.forEach(item => {
                    if (item.name.toLowerCase().includes(searchTerm)) {
                    allSuggestions.push({
                            ...item,
                            displayText: item.name,
                            category
                        });
                    }
                });
            });
            
            // Search transactions from API (only if search term is long enough)
            if (searchTerm.length >= 2) {
                try {
                    const response = await fetch(`/transactions/search?q=${encodeURIComponent(searchTerm)}&limit=20`);
                    const result = await response.json();
                    
                    if (result.fnsuccess === 'true' && result.data) {
                        result.data.forEach(transaction => {
                            allSuggestions.push({
                                ...transaction,
                                displayText: transaction.display_ref_no,
                                category: 'รหัสรายการ',
                                name: transaction.display_ref_no,
                                searchValue: transaction.display_ref_no
                            });
                        });
                    }
                } catch (error) {
                    console.error('Error searching transactions:', error);
                }
            }
            
            // Clear loading and display results
            searchSuggestions.innerHTML = '';
            
            if (allSuggestions.length > 0) {
                allSuggestions.slice(0, 15).forEach(suggestion => {
                    searchSuggestions.appendChild(createSuggestionElement(suggestion, searchTerm));
                });
            } else {
                showNoResults();
            }
            
        } catch (error) {
            console.error('Search error:', error);
            showError();
        }
    }
    
    function showNoResults() {
                const noResultsDiv = document.createElement('div');
                noResultsDiv.className = 'p-6 text-center text-gray-500';
                noResultsDiv.innerHTML = `
                    <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                    <div class="text-sm font-medium mb-1">ไม่พบผลลัพธ์ที่ค้นหา</div>
                    <div class="text-xs">ลองใช้คำค้นหาอื่น</div>
                `;
                searchSuggestions.appendChild(noResultsDiv);
            }
            
    function showError() {
            searchSuggestions.innerHTML = '';
            const errorDiv = document.createElement('div');
            errorDiv.className = 'p-6 text-center text-red-500';
            errorDiv.innerHTML = `
                <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-exclamation-triangle text-red-400"></i>
                </div>
                <div class="text-sm font-medium mb-1">เกิดข้อผิดพลาด</div>
                <div class="text-xs">กรุณาลองใหม่อีกครั้ง</div>
            `;
            searchSuggestions.appendChild(errorDiv);
    }

    // Handle "All Items" selection
    const allItemsBtn = document.querySelector('[data-search-value=""]');
    if (allItemsBtn) {
        allItemsBtn.addEventListener('click', () => {
        searchHidden.value = '';
        searchInput.value = 'ทุกรายการ';
        searchDropdown.classList.add('hidden');
        searchSuggestions.innerHTML = '';
        document.getElementById('filterForm').submit();
    });
    }

    // Set initial value if exists
    const currentSearchValue = searchHidden.value;
    if (currentSearchValue) {
        searchInput.value = currentSearchValue;
    }
}

// Initialize filters
function initializeFilters() {
    // Show advanced filters if any advanced filter is selected
    const hasAdvancedFilters = document.querySelector('select[name="hospital_id"]').value || 
                              document.querySelector('select[name="factory_id"]').value || 
                              document.querySelector('select[name="waste_type"]').value;
    
    if (hasAdvancedFilters) {
        toggleAdvancedFilters();
    }

    // Auto-submit on filter change
    const selects = document.querySelectorAll('select[name="status"], select[name="hospital_id"], select[name="factory_id"], select[name="waste_type"]');
    selects.forEach(select => {
        select.addEventListener('change', function() {
            setTimeout(() => {
                document.getElementById('filterForm').submit();
            }, 300);
        });
    });
}

    // Toggle Advanced Filters
    function toggleAdvancedFilters() {
        const advancedFilters = document.getElementById('advancedFilters');
        const toggleButton = document.querySelector('[onclick="toggleAdvancedFilters()"]');
        const icon = toggleButton.querySelector('i');
        
        if (advancedFilters.classList.contains('hidden')) {
            advancedFilters.classList.remove('hidden');
            icon.classList.remove('fa-filter');
            icon.classList.add('fa-filter-circle-xmark');
            toggleButton.classList.remove('bg-gray-100');
            toggleButton.classList.add('bg-primary-100', 'text-primary-700');
        } else {
            advancedFilters.classList.add('hidden');
            icon.classList.remove('fa-filter-circle-xmark');
            icon.classList.add('fa-filter');
            toggleButton.classList.remove('bg-primary-100', 'text-primary-700');
            toggleButton.classList.add('bg-gray-100');
        }
    }

    // Set Date Range Filter
    function setDateRangeFilter(startDate, endDate) {
        // Update hidden inputs
        document.getElementById('start_date_hidden').value = startDate;
        document.getElementById('end_date_hidden').value = endDate;
        
        // Update display inputs
        const startDateObj = new Date(startDate);
        const endDateObj = new Date(endDate);
        
        document.getElementById('start_date_display').value = startDateObj.toLocaleDateString('th-TH', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
        
        document.getElementById('end_date_display').value = endDateObj.toLocaleDateString('th-TH', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
        
        // Clear status filter
        document.querySelector('select[name="status"]').value = '';
        
        // Submit form
        document.getElementById('filterForm').submit();
    }

    // Set Status Filter
    function setStatusFilter(status) {
        document.querySelector('select[name="status"]').value = status;
        document.getElementById('filterForm').submit();
    }

    // Filter by Status from Stats Cards
    function filterByStatus(status) {
        // Clear other filters first
        document.getElementById('search_hidden').value = '';
        document.getElementById('search_input').value = '';
        
        // Set status filter
        document.querySelector('select[name="status"]').value = status;
        
        // Show loading state
        showFilterLoading();
        
        // Submit form
        document.getElementById('filterForm').submit();
    }

    // Show loading state when filtering
    function showFilterLoading() {
        // Add loading overlay to stats cards
        const statsCards = document.querySelectorAll('.stats-card');
        statsCards.forEach(card => {
            card.style.opacity = '0.7';
            card.style.pointerEvents = 'none';
        });
        
        // Show loading message
        const loadingDiv = document.createElement('div');
        loadingDiv.id = 'filterLoading';
        loadingDiv.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
        loadingDiv.innerHTML = `
            <div class="bg-white p-6 rounded-lg shadow-lg text-center">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-spinner fa-spin text-blue-600 text-2xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">กำลังกรองข้อมูล</h3>
                <p class="text-gray-600">กรุณารอสักครู่...</p>
            </div>
        `;
        document.body.appendChild(loadingDiv);
    }

    // Clear Status Filter
    function clearStatusFilter() {
        // Clear status filter
        document.querySelector('select[name="status"]').value = '';
        
        // Submit form
        document.getElementById('filterForm').submit();
    }

    // Clear All Filters
    function clearAllFilters() {
        // Reset form to default values
        document.getElementById('filterForm').reset();
        
        // Clear search input
        document.getElementById('search_input').value = '';
        document.getElementById('search_hidden').value = '';
        
        // Set date range to today
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('start_date_hidden').value = today;
        document.getElementById('end_date_hidden').value = today;
        
        // Update display inputs
        const todayObj = new Date(today);
        const todayFormatted = todayObj.toLocaleDateString('th-TH', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
        
        document.getElementById('start_date_display').value = todayFormatted;
        document.getElementById('end_date_display').value = todayFormatted;
        
        // Submit form to reload with default values
        document.getElementById('filterForm').submit();
    }


    // Delete Transaction Function
    function deleteTransaction(id) {
        Swal.fire({
            title: 'ยืนยันการลบ',
            text: 'คุณต้องการลบรายการนี้หรือไม่?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'ลบ',
            cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (result.isConfirmed) {
            showDeleteLoading();
            submitDeleteForm(id);
        }
    });
}

function showDeleteLoading() {
                Swal.fire({
                    title: 'กำลังลบ...',
                    text: 'กรุณารอสักครู่',
                    allowOutsideClick: false,
                    showConfirmButton: false,
        willOpen: () => Swal.showLoading()
                });
}
                
function submitDeleteForm(id) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/transactions/${id}`;
                
                // Add CSRF token
                const csrfToken = document.createElement('input');
                csrfToken.type = 'hidden';
                csrfToken.name = '_token';
                csrfToken.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                
                // Add method spoofing for DELETE
                const methodField = document.createElement('input');
                methodField.type = 'hidden';
                methodField.name = '_method';
                methodField.value = 'DELETE';
                
                form.appendChild(csrfToken);
                form.appendChild(methodField);
                document.body.appendChild(form);
                form.submit();
    }
</script>
@endpush

