@extends('layouts.app')

@section('title', 'โรงพยาบาล - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">โรงพยาบาล</h2>
                <p class="text-gray-600">จัดการข้อมูลโรงพยาบาลที่เข้าร่วมโครงการ</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('line-message-log.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
                    <i class="fab fa-line mr-2 text-green-600"></i>
                    ประวัติ LINE
                </a>
                <a href="{{ route('hospital-types.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
                    <i class="fas fa-tags mr-2 text-pink-500"></i>
                    ประเภทโรงพยาบาล
                </a>
                <a href="{{ route('hospitals.create', ['return_to' => url()->full()]) }}" class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-primary-700">
                    <i class="fas fa-plus mr-2"></i>
                    เพิ่มโรงพยาบาล
                </a>
            </div>
        </div>
    </div>

    @include('hospitals.partials.index-stats-cards', compact('stats'))

    @if(request('region_status') === 'missing')
        <div class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-amber-200/90 bg-amber-50/80 px-4 py-3 text-sm text-amber-950">
            <i class="fas fa-map-marked-alt text-amber-600"></i>
            <span>แสดงเฉพาะโรงพยาบาล<strong class="mx-1">ใช้งาน</strong>ที่<strong class="mx-1">ยังไม่ระบุภูมิภาค</strong></span>
            <a href="{{ route('hospitals.index', request()->except(['region_status', 'page'])) }}" class="ml-auto text-xs font-medium text-amber-800 hover:underline">ล้างตัวกรองนี้</a>
        </div>
    @elseif(request('region_status') === 'assigned')
        <div class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-emerald-200/90 bg-emerald-50/80 px-4 py-3 text-sm text-emerald-950">
            <i class="fas fa-check-circle text-emerald-600"></i>
            <span>แสดงเฉพาะโรงพยาบาล<strong class="mx-1">ใช้งาน</strong>ที่<strong class="mx-1">ระบุภูมิภาคแล้ว</strong></span>
            <a href="{{ route('hospitals.index', request()->except(['region_status', 'page'])) }}" class="ml-auto text-xs font-medium text-emerald-800 hover:underline">ล้างตัวกรองนี้</a>
        </div>
    @endif

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" action="{{ route('hospitals.index') }}">
            @if(request()->filled('region_status'))
                <input type="hidden" name="region_status" value="{{ request('region_status') }}">
            @endif
            <div class="flex flex-col xl:flex-row gap-4 items-end">
                <!-- Search Input -->
                <div class="flex-1 w-full">
                    <label class="block text-sm font-medium text-gray-700 mb-1">ค้นหา</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <input type="text" 
                               id="search-input"
                               name="search" 
                               value="{{ request('search') }}"
                               placeholder="ค้นหาโรงพยาบาล, รหัส, เบอร์โทร, อีเมล, ประเภท..." 
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                               autocomplete="off">
                        
                        <!-- Search Suggestions Dropdown -->
                        <div id="search-suggestions" class="absolute z-50 w-full mt-1 overflow-hidden bg-white border border-gray-300 rounded-lg shadow-lg hidden">
                            <div id="suggestions-list" class="max-h-60 overflow-x-hidden overflow-y-auto">
                                <!-- Suggestions will be populated here -->
                            </div>
                        </div>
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
                            <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>ระงับ</option>
                            <option value="new" {{ request('status') == 'new' ? 'selected' : '' }}>ใหม่</option>
                        </select>
                    </div>
                    
                    <!-- Zone Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">ภูมิภาค</label>
                        <select name="zone" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกภูมิภาค</option>
                            @foreach($parentZones as $zone)
                                <option value="{{ $zone->id }}" {{ request('zone') == $zone->id ? 'selected' : '' }}>
                                    {{ $zone->parent_zone_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    
                    <!-- Type Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">ประเภท</label>
                        <select name="type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกประเภท</option>
                            @foreach($hospitalTypes as $type)
                                <option value="{{ $type }}" {{ request('type') == $type ? 'selected' : '' }}>
                                    {{ $type }}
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
                        <a href="{{ route('hospitals.index') }}" class="flex-1 sm:flex-none px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-center">
                            <i class="fas fa-times mr-2"></i>
                            ล้าง
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Filter Status Indicator -->
            @if(request()->hasAny(['search', 'status', 'zone', 'type', 'region_status', 'schedule_strict', 'has_schedule', 'line_linked', 'line_notify', 'contract_expiring', 'line_no_coords', 'no_coords', 'no_route', 'strict_no_schedule']))
                <div class="mt-4 flex items-center text-sm text-primary-600">
                    <i class="fas fa-filter mr-1"></i>
                    <span>กรองข้อมูลแล้ว</span>
                </div>
            @endif
        </form>
    </div>

    <!-- Success Message -->
    @if(session('success'))
        <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
            <i class="fas fa-exclamation-circle mr-2"></i>
            {{ session('error') }}
        </div>
    @endif


    <!-- Hospitals Table -->
    @php
        $hospitalListFilterKeys = ['search', 'status', 'zone', 'type', 'region_status', 'schedule_strict', 'has_schedule', 'line_linked', 'line_notify', 'contract_expiring', 'line_no_coords', 'no_coords', 'no_route', 'strict_no_schedule'];
        $hospitalListExportQuery = request()->only($hospitalListFilterKeys);
    @endphp
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center flex-wrap gap-3">
                <h3 class="text-lg font-semibold text-gray-900">รายการโรงพยาบาลทั้งหมด</h3>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                    <a href="{{ route('hospitals.export-factory-mapping') }}"
                       class="px-3 py-1 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 inline-flex items-center"
                       title="ส่งออก Excel การผูกโรงพยาบาลกับโรงกำจัด">
                        <i class="fas fa-download mr-1"></i>
                        Export
                    </a>
                    <button type="button"
                            id="hospital-factory-import-open-btn"
                            class="px-3 py-1 text-sm border border-primary-200 text-primary-700 bg-primary-50 rounded-lg hover:bg-primary-100 inline-flex items-center"
                            title="นำเข้าโรงกำจัดจากไฟล์ Excel ที่ Export">
                        <i class="fas fa-file-import mr-1"></i>
                        Import
                    </button>
                    <form method="GET" action="{{ route('hospitals.index') }}" class="inline-flex items-center gap-2">
                        @foreach($hospitalListFilterKeys as $key)
                            @if(request()->filled($key))
                                <input type="hidden" name="{{ $key }}" value="{{ request($key) }}">
                            @endif
                        @endforeach
                        <span class="text-sm text-gray-600 whitespace-nowrap">แสดง</span>
                        <select name="per_page"
                                onchange="this.form.submit()"
                                class="px-2 py-1 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500 bg-white">
                            @foreach([10, 20, 40, 100] as $size)
                                <option value="{{ $size }}" {{ (int) request('per_page', 20) === (int) $size ? 'selected' : '' }}>
                                    {{ $size }}
                                </option>
                            @endforeach
                        </select>
                        <span class="text-sm text-gray-600 whitespace-nowrap">รายการ</span>
                    </form>
                </div>
            </div>
        </div>
        <x-list-bulk-bar :bulk-url="route('hospitals.bulk-action')" prefix="hospital" />
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">
                            <input type="checkbox" id="selectAllHospitals" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" title="เลือกทั้งหมดในหน้านี้">
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">โรงพยาบาล</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ภูมิภาค / สาย</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">โรงกำจัด</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ประเภท/สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($hospitals ?? [] as $hospital)
                    <x-list-row :href="route('hospitals.show', $hospital->id)">
                        <x-list-row-select
                            :value="$hospital->id"
                            checkbox-class="hospital-bulk-checkbox"
                            :inactive="$hospital->inactive"
                        />
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-hospital text-orange-600"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $hospital->hospital_name }}</div>
                                    @if(filled($hospital->hospital_code))
                                        <div class="text-xs text-gray-500">
                                            <span class="text-gray-400">รหัสลูกค้า:</span>
                                            <span class="font-medium text-gray-600">{{ $hospital->hospital_code }}</span>
                                        </div>
                                    @endif
                                    <div class="text-xs text-gray-500">
                                        <span class="text-gray-400">เบอร์ติดต่อ:</span>
                                        <span>{{ $hospital->tel ?? 'ไม่ระบุ' }}</span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @php $pz = $hospital->parentZone; @endphp
                            @if($pz && $pz->isRoute())
                                @php $pz->loadMissing(['parentZone', 'thailandProvinces']); @endphp
                                <div class="text-sm text-gray-900">{{ $pz->isAllRegionsRoute() ? 'ทุกภูมิภาค' : ($pz->parentZone->parent_zone_name ?? '—') }}</div>
                                <div class="text-sm text-gray-500">{{ $pz->routeHospitalDisplayLabel() }}</div>
                            @elseif($pz)
                                <div class="text-sm text-gray-900">{{ $pz->parent_zone_name }}</div>
                                <div class="text-sm text-gray-500">ผูกที่ภูมิภาค</div>
                            @else
                                <div class="text-sm text-gray-500">ไม่ระบุเขต</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 align-top">
                            @include('hospitals.partials.index-row-factory', [
                                'hospital' => $hospital,
                                'factoryDisplayByHospitalId' => $factoryDisplayByHospitalId ?? [],
                            ])
                        </td>
                        <td class="px-6 py-4 align-top">
                            @include('hospitals.partials.index-row-type-status', ['hospital' => $hospital])
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $hospital->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $hospital->inactive == 0 ? 'ใช้งาน' : 'ระงับ' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="tes-list-row-actions flex space-x-2">
                                <a href="{{ route('hospitals.show', $hospital->id) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('hospitals.edit', ['hospital' => $hospital->id, 'return_to' => url()->full()]) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button type="button"
                                    onclick="submitListDelete({ url: '{{ route('hospitals.destroy', $hospital->id) }}', confirmText: {{ $hospital->inactive == 0 ? "'ต้องการระงับโรงพยาบาลนี้หรือไม่?'" : "'ต้องการลบโรงพยาบาลนี้ออกจากระบบถาวรหรือไม่? (ลบได้เมื่อไม่มีธุรกรรมหรืออุปกรณ์ผูกอยู่)'" }} })"
                                    class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </x-list-row>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                            ไม่มีข้อมูลโรงพยาบาล
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <x-list-pagination :paginator="$hospitals" :query="request()->query()" />
    </div>
</div>
@endsection

@include('hospitals.partials.factory-import-modal')

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('hospitals.partials.factory-import-script')
@include('partials.list-bulk-scripts', [
    'bulkUrl' => route('hospitals.bulk-action'),
    'prefix' => 'hospital',
    'checkboxClass' => 'hospital-bulk-checkbox',
    'selectAllId' => 'selectAllHospitals',
])
<script>
    // AJAX Search Suggestions
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('search-input');
        const suggestionsDiv = document.getElementById('search-suggestions');
        const suggestionsList = document.getElementById('suggestions-list');
        let hospitalsSearchDebounceTimer;

        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            // Clear previous timeout
            clearTimeout(hospitalsSearchDebounceTimer);
            
            if (query.length < 2) {
                hideSuggestions();
                return;
            }

            // Debounce search requests
            hospitalsSearchDebounceTimer = setTimeout(() => {
                fetchSuggestions(query);
            }, 300);
        });

        // Hide suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !suggestionsDiv.contains(e.target)) {
                hideSuggestions();
            }
        });

        // Handle keyboard navigation
        searchInput.addEventListener('keydown', function(e) {
            const suggestions = suggestionsList.querySelectorAll('.suggestion-item');
            const activeSuggestion = suggestionsList.querySelector('.suggestion-item.active');
            
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (activeSuggestion) {
                    activeSuggestion.classList.remove('active');
                    const next = activeSuggestion.nextElementSibling;
                    if (next) {
                        next.classList.add('active');
                    } else {
                        suggestions[0]?.classList.add('active');
                    }
                } else {
                    suggestions[0]?.classList.add('active');
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (activeSuggestion) {
                    activeSuggestion.classList.remove('active');
                    const prev = activeSuggestion.previousElementSibling;
                    if (prev) {
                        prev.classList.add('active');
                    } else {
                        suggestions[suggestions.length - 1]?.classList.add('active');
                    }
                } else {
                    suggestions[suggestions.length - 1]?.classList.add('active');
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (activeSuggestion) {
                    const url = activeSuggestion.dataset.url;
                    window.location.href = url;
                } else {
                    // Submit the form
                    searchInput.closest('form').submit();
                }
            } else if (e.key === 'Escape') {
                hideSuggestions();
            }
        });

        function fetchSuggestions(query) {
            console.log('Fetching suggestions for:', query);
            
            // Show loading state
            showLoadingState();
            
            fetch(`{{ route('hospitals.search') }}?q=${encodeURIComponent(query)}`, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                }
            })
                .then(response => {
                    console.log('Response status:', response.status);
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Suggestions data:', data);
                    displaySuggestions(data);
                })
                .catch(error => {
                    console.error('Error fetching suggestions:', error);
                    showErrorState();
                });
        }

        function showLoadingState() {
            suggestionsList.innerHTML = `
                <div class="p-6 text-center text-gray-500">
                    <div class="w-8 h-8 border-2 border-primary-200 border-t-primary-600 rounded-full animate-spin mx-auto mb-3"></div>
                    <div class="text-sm">กำลังค้นหา...</div>
                </div>
            `;
            suggestionsDiv.classList.remove('hidden');
        }

        function showErrorState() {
            suggestionsList.innerHTML = `
                <div class="p-6 text-center text-red-500">
                    <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-exclamation-triangle text-red-400"></i>
                    </div>
                    <div class="text-sm font-medium mb-1">เกิดข้อผิดพลาด</div>
                    <div class="text-xs">ไม่สามารถค้นหาข้อมูลได้ในขณะนี้</div>
                </div>
            `;
            suggestionsDiv.classList.remove('hidden');
        }

        function displaySuggestions(suggestions) {
            if (suggestions.length === 0) {
                showNoResults();
                return;
            }

            suggestionsList.innerHTML = '';
            
            suggestions.forEach((suggestion, index) => {
                const item = document.createElement('div');
                item.className = 'suggestion-item p-4 hover:bg-blue-50 cursor-pointer border-b border-gray-200 last:border-b-0 transition-colors duration-150';
                item.dataset.url = suggestion.url;
                
                // Highlight search term in suggestion name
                const highlightedName = highlightSearchTerm(suggestion.name, searchInput.value);
                
                item.innerHTML = `
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0 mt-1">
                            <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-hospital text-orange-600 text-sm"></i>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-medium text-gray-900 mb-1 truncate">${highlightedName}</div>
                            <div class="flex flex-wrap gap-2 text-xs text-gray-500 mb-2">
                                ${suggestion.code ? `<span class="bg-gray-100 px-2 py-1 rounded-full">รหัส: ${suggestion.code}</span>` : ''}
                                ${suggestion.tel ? `<span class="bg-gray-100 px-2 py-1 rounded-full">${suggestion.tel}</span>` : ''}
                                ${suggestion.type ? `<span class="bg-blue-100 text-blue-700 px-2 py-1 rounded-full">${suggestion.type}</span>` : ''}
                            </div>
                            <div class="text-xs text-gray-400 flex items-center min-w-0">
                                <i class="fas fa-map-marker-alt mr-1 shrink-0"></i>
                                <span class="truncate">${suggestion.zone}</span>
                            </div>
                        </div>
                        <div class="flex-shrink-0 flex items-center">
                            <div class="text-gray-400 text-xs bg-gray-100 px-2 py-1 rounded-full">
                                ${index + 1}
                            </div>
                        </div>
                    </div>
                `;
                
                item.addEventListener('click', function() {
                    window.location.href = suggestion.url;
                });
                
                item.addEventListener('mouseenter', function() {
                    // Remove active class from all items
                    suggestionsList.querySelectorAll('.suggestion-item').forEach(el => {
                        el.classList.remove('active');
                    });
                    // Add active class to current item
                    this.classList.add('active');
                });
                
                suggestionsList.appendChild(item);
            });
            
            // Add footer with search info
            const footer = document.createElement('div');
            footer.className = 'p-3 bg-gray-50 border-t border-gray-200 text-xs text-gray-500 text-center';
            footer.innerHTML = `
                <div class="flex items-center justify-center space-x-4">
                    <span><i class="fas fa-keyboard mr-1"></i> ใช้ลูกศรขึ้น/ลงเพื่อเลือก</span>
                    <span><i class="fas fa-enter mr-1"></i> Enter เพื่อเปิด</span>
                    <span><i class="fas fa-times mr-1"></i> Esc เพื่อปิด</span>
                </div>
            `;
            suggestionsList.appendChild(footer);
            
            suggestionsDiv.classList.remove('hidden');
        }

        function highlightSearchTerm(text, searchTerm) {
            if (!searchTerm) return text;
            const regex = new RegExp(`(${searchTerm})`, 'gi');
            return text.replace(regex, '<mark class="bg-yellow-200 text-yellow-800 px-1 rounded">$1</mark>');
        }

        function showNoResults() {
            suggestionsList.innerHTML = `
                <div class="p-6 text-center text-gray-500">
                    <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                    <div class="text-sm font-medium mb-1">ไม่พบข้อมูลที่ค้นหา</div>
                    <div class="text-xs">ลองใช้คำค้นหาอื่น หรือตรวจสอบการสะกด</div>
                </div>
            `;
            suggestionsDiv.classList.remove('hidden');
        }

        function hideSuggestions() {
            suggestionsDiv.classList.add('hidden');
            suggestionsList.innerHTML = '';
        }
    });
</script>

<style>
    .suggestion-item.active {
        background-color: #dbeafe;
        box-shadow: inset 3px 0 0 #3b82f6;
    }
    
    .suggestion-item:hover {
        background-color: #f0f9ff;
    }
    
    .suggestion-item {
        transition: background-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    
    #search-suggestions {
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        margin-top: 4px;
    }
    
    #search-input:focus + #search-suggestions {
        border-color: #e5e7eb;
    }
    
    mark {
        background-color: #fef3c7;
        color: #92400e;
        padding: 1px 3px;
        border-radius: 3px;
        font-weight: 600;
    }
    
    .animate-spin {
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
</style>
@endpush
