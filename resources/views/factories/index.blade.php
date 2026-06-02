@extends('layouts.app')

@section('title', 'โรงกำจัดมูลฝอย - TES Group')

@section('content')
<div class="p-6">
    @include('factories.partials.save-success-alert')
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">โรงกำจัดมูลฝอย</h2>
                <p class="text-gray-600">จัดการข้อมูลโรงกำจัดมูลฝอยในระบบ</p>
            </div>
            <a href="{{ route('factories.create', ['return_to' => url()->full()]) }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                <i class="fas fa-plus mr-2"></i>
                เพิ่มโรงกำจัดมูลฝอย
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- โรงทั้งหมด -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">โรงทั้งหมด</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] ?? 12 }}</p>
                    <p class="text-xs text-gray-500 mt-1">แห่ง</p>
                </div>
                <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-industry text-orange-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-orange-600">
                <i class="fas fa-arrow-up mr-1"></i>
                <span>เพิ่มขึ้น 2 แห่ง</span>
            </div>
        </div>

        <!-- โรงที่ใช้งาน -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">โรงที่ใช้งาน</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['active'] ?? 10 }}</p>
                    <p class="text-xs text-gray-500 mt-1">แห่ง</p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-green-600">
                <i class="fas fa-arrow-up mr-1"></i>
                <span>83% ใช้งานอยู่</span>
            </div>
        </div>

        <!-- โรงกำลังดำเนินการ -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">โรงกำลังดำเนินการ</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['operating'] ?? 8 }}</p>
                    <p class="text-xs text-gray-500 mt-1">แห่ง</p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-cogs text-blue-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-blue-600">
                <i class="fas fa-spinner mr-1"></i>
                <span>กำลังดำเนินการ</span>
            </div>
        </div>

        <!-- โรงหยุดดำเนินการ -->
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">โรงหยุดดำเนินการ</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['stopped'] ?? 2 }}</p>
                    <p class="text-xs text-gray-500 mt-1">แห่ง</p>
                </div>
                <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-pause-circle text-red-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-red-600">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                <span>ต้องตรวจสอบ</span>
            </div>
        </div>
    </div>

    @if(request('region_status') === 'missing')
        <div class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-amber-200/90 bg-amber-50/80 px-4 py-3 text-sm text-amber-950">
            <i class="fas fa-map-marked-alt text-amber-600"></i>
            <span>แสดงเฉพาะโรงกำจัด<strong class="mx-1">ใช้งาน</strong>ที่<strong class="mx-1">ยังไม่ระบุภูมิภาค</strong></span>
            <a href="{{ route('factories.index', request()->except(['region_status', 'page'])) }}" class="ml-auto text-xs font-medium text-amber-800 hover:underline">ล้างตัวกรองนี้</a>
        </div>
    @elseif(request('region_status') === 'assigned')
        <div class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-emerald-200/90 bg-emerald-50/80 px-4 py-3 text-sm text-emerald-950">
            <i class="fas fa-check-circle text-emerald-600"></i>
            <span>แสดงเฉพาะโรงกำจัด<strong class="mx-1">ใช้งาน</strong>ที่<strong class="mx-1">ระบุภูมิภาคแล้ว</strong></span>
            <a href="{{ route('factories.index', request()->except(['region_status', 'page'])) }}" class="ml-auto text-xs font-medium text-emerald-800 hover:underline">ล้างตัวกรองนี้</a>
        </div>
    @endif

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" action="{{ route('factories.index') }}">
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
                               placeholder="ค้นหาโรงกำจัดมูลฝอย, รหัส, เบอร์โทร, ที่อยู่..." 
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
                            <option value="operating" {{ request('status') == 'operating' ? 'selected' : '' }}>กำลังดำเนินการ</option>
                            <option value="stopped" {{ request('status') == 'stopped' ? 'selected' : '' }}>หยุดดำเนินการ</option>
                        </select>
                    </div>
                    
                    <!-- Region Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">ภูมิภาค</label>
                        <select name="zone" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกภูมิภาค</option>
                            @foreach($regions as $region)
                                <option value="{{ $region->id }}" {{ (string) request('zone') === (string) $region->id ? 'selected' : '' }}>
                                    {{ $region->parent_zone_name }}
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
                        <a href="{{ route('factories.index') }}" class="flex-1 sm:flex-none px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-center">
                            <i class="fas fa-times mr-2"></i>
                            ล้าง
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Filter Status Indicator -->
            @if(request()->hasAny(['search', 'status', 'zone']))
                <div class="mt-4 flex items-center text-sm text-primary-600">
                    <i class="fas fa-filter mr-1"></i>
                    <span>กรองข้อมูลแล้ว</span>
                </div>
            @endif
        </form>
    </div>


    <!-- Factories Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <x-list-index-toolbar
            title="รายการโรงกำจัดมูลฝอยทั้งหมด"
            :index-route="route('factories.index')"
            :export-route="route('factories.export', request()->only(['search', 'status', 'zone', 'region_status']))"
            :filter-keys="['search', 'status', 'zone', 'region_status']"
            :default-per-page="20"
        />
        <x-list-bulk-bar :bulk-url="route('factories.bulk-action')" prefix="factory" />
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">
                            <input type="checkbox" id="selectAllFactories" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" title="เลือกทั้งหมดในหน้านี้">
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">โรงกำจัดมูลฝอย</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ที่อยู่</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อเต็ม</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ติดต่อ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($factories as $factory)
                    <x-list-row :href="route('factories.show', $factory->id)">
                        <x-list-row-select
                            :value="$factory->id"
                            checkbox-class="factory-bulk-checkbox"
                            :inactive="$factory->inactive"
                        />
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-industry text-orange-600"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-900">{{ $factory->shot_name }}</div>
                                    <div class="text-sm text-gray-500">{{ $factory->factory_code ?? 'ไม่ระบุรหัส' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 align-top max-w-xs">
                            <div class="space-y-1.5">
                                @if(filled($factory->address))
                                    <p class="text-sm leading-snug text-gray-900">{{ $factory->address }}</p>
                                @else
                                    <p class="text-sm text-gray-400">—</p>
                                @endif
                                @php($regionName = $factory->regionZoneName())
                                @if($regionName)
                                    <span class="inline-flex max-w-full items-center gap-1 rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-900 ring-1 ring-sky-100">
                                        <i class="fas fa-globe-asia shrink-0 text-[10px] text-sky-600" aria-hidden="true"></i>
                                        <span class="truncate">{{ $regionName }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-md border border-gray-200 bg-gray-50 px-2 py-0.5 text-xs font-medium text-gray-500">
                                        <i class="fas fa-globe-asia shrink-0 text-[10px] text-gray-400" aria-hidden="true"></i>
                                        ไม่ระบุภูมิภาค
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $factory->full_name }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $factory->phone ?? 'ไม่ระบุเบอร์โทร' }}</div>
                            <div class="text-sm text-gray-500">{{ $factory->fax ?? 'ไม่ระบุแฟกซ์' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $factory->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $factory->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="tes-list-row-actions flex space-x-2">
                                <a href="{{ route('factories.show', $factory->id) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                <a href="{{ route('factories.edit', ['factory' => $factory->id, 'return_to' => url()->full()]) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button type="button"
                                    onclick="submitListDelete({ url: '{{ route('factories.destroy', $factory->id) }}', confirmText: 'คุณต้องการลบโรงกำจัดมูลฝอยนี้หรือไม่?' })"
                                    class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </x-list-row>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                            ไม่มีข้อมูลโรงกำจัดมูลฝอย
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <x-list-pagination :paginator="$factories" :query="request()->query()" />
    </div>
</div>
@endsection

@push('scripts')
@include('partials.list-bulk-scripts', [
    'bulkUrl' => route('factories.bulk-action'),
    'prefix' => 'factory',
    'checkboxClass' => 'factory-bulk-checkbox',
    'selectAllId' => 'selectAllFactories',
])
<script>
    // AJAX Search Suggestions
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('search-input');
        const suggestionsDiv = document.getElementById('search-suggestions');
        const suggestionsList = document.getElementById('suggestions-list');
        let factoriesSearchDebounceTimer;

        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            // Clear previous timeout
            clearTimeout(factoriesSearchDebounceTimer);
            
            if (query.length < 2) {
                hideSuggestions();
                return;
            }

            // Debounce search requests
            factoriesSearchDebounceTimer = setTimeout(() => {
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
            
            fetch(`{{ route('factories.search') }}?q=${encodeURIComponent(query)}`, {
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
                                <i class="fas fa-industry text-orange-600 text-sm"></i>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-medium text-gray-900 mb-1 truncate">${highlightedName}</div>
                            <div class="flex flex-wrap gap-2 text-xs text-gray-500 mb-2">
                                ${suggestion.code ? `<span class="bg-gray-100 px-2 py-1 rounded-full">รหัส: ${suggestion.code}</span>` : ''}
                                ${suggestion.phone ? `<span class="bg-gray-100 px-2 py-1 rounded-full">${suggestion.phone}</span>` : ''}
                                ${suggestion.status ? `<span class="bg-blue-100 text-blue-700 px-2 py-1 rounded-full">${suggestion.status}</span>` : ''}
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

