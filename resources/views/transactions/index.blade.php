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
    <div class="tes-page-header mb-8">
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

    <!-- Stats Cards — แถวเดียวบนจอใหญ่ (เลื่อนแนวนอนบนจอเล็ก) -->
    <div class="tes-stats-cards-scroll mb-8 -mx-1 px-1 py-2">
        @php
            $stats = $indexStats['cards'] ?? [];
            $statsTotalForPct = $indexStats['total_for_percent'] ?? 0;
        @endphp
        <div class="flex gap-3 min-w-max 2xl:min-w-0 2xl:grid 2xl:grid-cols-6 2xl:gap-3">
        @foreach($stats as $stat)
        @php
            $isStatsCardActive = request('status') == $stat['filter_value'];
            $statsCardActiveTone = match ($stat['color'] ?? '') {
                'primary' => 'border-primary-500 bg-primary-50/70 shadow-[0_4px_14px_-2px_rgb(66_165_245/0.35)]',
                'purple' => 'border-purple-500 bg-purple-50/70 shadow-[0_4px_14px_-2px_rgb(168_85_247/0.3)]',
                'warning' => 'border-amber-500 bg-amber-50/70 shadow-[0_4px_14px_-2px_rgb(245_158_11/0.3)]',
                'orange' => 'border-orange-500 bg-orange-50/70 shadow-[0_4px_14px_-2px_rgb(249_115_22/0.35)]',
                'info' => 'border-blue-500 bg-blue-50/70 shadow-[0_4px_14px_-2px_rgb(59_130_246/0.3)]',
                'success' => 'border-emerald-500 bg-emerald-50/70 shadow-[0_4px_14px_-2px_rgb(16_185_129/0.3)]',
                default => 'border-gray-500 bg-gray-50/70 shadow-md',
            };
            $statsCardHoverBorder = match ($stat['color'] ?? '') {
                'primary' => 'hover:border-primary-300',
                'purple' => 'hover:border-purple-300',
                'warning' => 'hover:border-amber-300',
                'orange' => 'hover:border-orange-300',
                'info' => 'hover:border-blue-300',
                'success' => 'hover:border-emerald-300',
                default => 'hover:border-gray-300',
            };
        @endphp
        <div class="stats-card flex-shrink-0 w-[11.5rem] 2xl:w-auto overflow-hidden bg-white p-4 rounded-lg shadow-sm border-2 transition-all duration-200 group cursor-pointer {{ $isStatsCardActive ? $statsCardActiveTone.' is-active' : 'border-gray-200 '.$statsCardHoverBorder.' hover:shadow-md' }}"
             title="{{ $stat['description'] ?? '' }}"
             onclick="filterByStatus('{{ $stat['filter_value'] ?? '' }}')"
             data-filter="{{ $stat['filter_value'] ?? '' }}"
             data-stat-color="{{ $stat['color'] ?? '' }}">
            <div class="flex items-start justify-between gap-2 mb-2">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-600 group-hover:text-{{ $stat['color'] }}-600 transition-colors leading-tight">{{ $stat['title'] }}</p>
                    <p class="text-xl font-bold text-gray-900 group-hover:text-{{ $stat['color'] }}-700 transition-colors mt-0.5">{{ $stat['value'] }}</p>
                    <p class="text-[10px] text-gray-500">{{ $stat['subtitle'] }}</p>
                </div>
                <div class="w-9 h-9 shrink-0 bg-{{ $stat['color'] }}-100 rounded-lg flex items-center justify-center group-hover:bg-{{ $stat['color'] }}-200 transition-colors">
                    <i class="{{ $stat['icon'] }} text-{{ $stat['color'] }}-600 text-sm"></i>
                </div>
            </div>
            @if(isset($stat['description']))
            <div class="pt-2 border-t border-gray-100 group-hover:border-{{ $stat['color'] }}-200 transition-colors">
                <p class="text-[10px] text-gray-500 leading-snug line-clamp-2 group-hover:text-gray-600 transition-colors mb-1.5" title="{{ $stat['description'] }}">
                    {{ $stat['description'] }}
                </p>
                @if($stat['title'] !== 'รายการทั้งหมด')
                    @php
                        $total = $statsTotalForPct;
                        $isOverdueStatsCard = ($stat['filter_value'] ?? '') === 'overdue';
                        $rawPct = $total > 0 ? round(($stat['value'] / $total) * 100, 1) : 0;
                        $percentage = min(100, $rawPct);
                        $pctCapped = $rawPct > 100;
                    @endphp
                    <div class="w-full overflow-hidden bg-gray-200 rounded-full h-1">
                        <div class="bg-{{ $stat['color'] }}-500 h-1 max-w-full rounded-full transition-all duration-500 progress-bar"
                             style="width: {{ $percentage }}%; --progress-width: {{ $percentage }}%"></div>
                    </div>
                    <p class="text-[10px] text-gray-400 mt-0.5">
                        @if($isOverdueStatsCard && $pctCapped)
                            <span class="text-orange-600 font-medium">ค้าง {{ number_format($stat['value']) }} รายการ</span>
                            <span class="text-gray-400"> · นับทุกวันย้อนหลัง</span>
                        @elseif($isOverdueStatsCard)
                            {{ $percentage }}% · {{ number_format($stat['value']) }} รายการค้าง
                        @else
                            {{ $percentage }}% · {{ $total }}
                        @endif
                    </p>
                @endif
            </div>
            @endif
        </div>
        @endforeach
        </div>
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
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>รอการดำเนินการ (วันนี้)</option>
                            <option value="overdue" {{ request('status') == 'overdue' ? 'selected' : '' }}>เกินกำหนด (ย้อนหลัง ยังไม่เสร็จ)</option>
                            <option value="scheduled" {{ request('status') == 'scheduled' ? 'selected' : '' }}>รอถึงวันเก็บขน</option>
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
                            ['value' => 'pending', 'label' => 'รอวันนี้', 'icon' => 'fas fa-clock', 'color' => 'yellow'],
                            ['value' => 'overdue', 'label' => 'เกินกำหนด', 'icon' => 'fas fa-exclamation-triangle', 'color' => 'orange'],
                            ['value' => 'scheduled', 'label' => 'รอถึงวัน', 'icon' => 'fas fa-calendar-plus', 'color' => 'purple'],
                            ['value' => 'in_progress', 'label' => 'กำลังทำ', 'icon' => 'fas fa-truck', 'color' => 'blue'],
                            ['value' => 'completed', 'label' => 'เสร็จสิ้น', 'icon' => 'fas fa-check-circle', 'color' => 'green'],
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
                            'scheduled' => 'รอถึงวันเก็บขน',
                            'in_progress' => 'กำลังดำเนินการ',
                            'completed' => 'เสร็จสิ้น',
                            'overdue' => 'เกินกำหนด',
                            'cancelled' => 'ยกเลิก',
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เจ้าหน้าที่เก็บขน</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($transactions ?? [] as $transaction)
                    <x-list-row :href="route('transactions.show', $transaction->id)" class="transaction-row">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $transaction->ref_no ?? 'TN-' . str_pad($transaction->id, 6, '0', STR_PAD_LEFT) }}</div>
                            <div class="text-sm text-gray-500">ID: {{ $transaction->id }}
                                @if(!empty($transaction->is_archived))
                                    <span class="ml-1 text-xs text-slate-500">(Archive)</span>
                                @endif
                            </div>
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
                        <td class="px-6 py-4">
                            @php
                                $driverName = $transaction->driver
                                    ? ($transaction->driver->full_name ?: $transaction->driver->uname)
                                    : null;
                                $workerNames = ($transaction->collection_workers ?? collect())
                                    ->map(fn ($w) => $w->full_name ?: $w->uname)
                                    ->filter()
                                    ->values();
                            @endphp
                            <div class="text-sm text-gray-900">
                                <span class="text-gray-500">พนักงานขับรถ:</span>
                                {{ $driverName ?? 'ไม่ระบุ' }}
                            </div>
                            <div class="text-sm text-gray-500">
                                <span class="text-gray-400">เก็บขน:</span>
                                @if($workerNames->isNotEmpty())
                                    {{ $workerNames->join(', ') }}
                                @else
                                    <span class="text-gray-400">ไม่ระบุ</span>
                                @endif
                            </div>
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
                            @php
                                $listStatus = \App\Support\TransactionListStatus::resolve($transaction);
                                $seriesNote = \App\Support\TransactionListStatus::seriesBadge(
                                    $transaction->recurrence_series_id ?? null,
                                    (int) ($transaction->recurrence_index ?? 0)
                                );
                            @endphp
                            <span class="{{ $listStatus['badge_class'] }}">{{ $listStatus['label'] }}</span>
                            @if($seriesNote)
                                <div class="mt-1 text-xs text-violet-700" title="ชุดรายการล่วงหน้า">
                                    <i class="fas fa-layer-group mr-0.5"></i>{{ $seriesNote }}
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="tes-list-row-actions flex flex-wrap gap-x-2 gap-y-1 items-center">
                                @php
                                    $canEditRow = \App\Support\TransactionEditEligibility::canEdit($transaction, false);
                                    $canDeleteRow = \App\Support\TransactionEditEligibility::canDelete($transaction, false);
                                @endphp
                                <a href="{{ route('transactions.show', $transaction->id) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                @if(empty($transaction->is_archived))
                                    @if($canEditRow)
                                        <a href="{{ route('transactions.edit', $transaction->id) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                    @endif
                                    @if(\App\Support\TransactionListStatus::canMarkComplete($transaction))
                                        <form method="POST" action="{{ route('transactions.mark-complete', ['transaction' => $transaction->id], false) }}" class="inline"
                                              onsubmit="return confirm('บันทึกเสร็จสิ้นรายการนี้? (ทดสอบแทนเซ็นรับที่โรงกำจัด)')">
                                            @csrf
                                            @include('partials.form-return-to')
                                            <button type="submit" class="text-green-700 hover:text-green-900 font-medium">เสร็จสิ้น</button>
                                        </form>
                                    @endif
                                    @if($canDeleteRow)
                                        <button type="button"
                                                onclick="deleteTransaction({{ $transaction->id }}, {{ ! empty($transaction->recurrence_series_id) ? 'true' : 'false' }})"
                                                class="text-error-600 hover:text-error-900">ลบ</button>
                                    @endif
                                @else
                                    <span class="text-xs text-gray-400">Archive</span>
                                @endif
                            </div>
                        </td>
                    </x-list-row>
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

@include('transactions.partials.delete-series-script', [
    'dynamic' => true,
    'transaction' => null,
])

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

/* Stats Cards — แถวเดียวบน 2xl, เลื่อนแนวนอนบนจอเล็ก */
.tes-stats-cards-scroll {
    overflow-x: auto;
    overflow-y: visible;
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 transparent;
}

.tes-stats-cards-scroll::-webkit-scrollbar {
    height: 6px;
}

.tes-stats-cards-scroll::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 9999px;
}

/* Stats Cards Enhancements */
.stats-card {
    position: relative;
    overflow: hidden;
    box-sizing: border-box;
    isolation: isolate;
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
    border-radius: inherit;
    pointer-events: none;
    overflow: hidden;
}

.stats-card:not(.is-active):hover::before {
    left: 100%;
}

.stats-card:not(.is-active):hover {
    transform: translateY(-1px);
}

.stats-card.is-active:hover {
    transform: none;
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
let transactionsSearchDebounceTimer;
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
        
        clearTimeout(transactionsSearchDebounceTimer);
        searchSuggestions.innerHTML = '';
        
        if (searchTerm.length === 0) return;
        
        showLoadingState();
        transactionsSearchDebounceTimer = setTimeout(() => performSearch(searchTerm), 300);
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


    function deleteTransaction(id, hasSeries) {
        if (typeof openTxDeleteModal === 'function') {
            openTxDeleteModal({
                destroyUrl: '/transactions/' + id,
                hasSeries: !!hasSeries,
            });
            return;
        }
        submitListDelete({
            url: '/transactions/' + id,
            confirmText: 'คุณต้องการลบรายการนี้หรือไม่?',
        });
    }
</script>
@endpush

