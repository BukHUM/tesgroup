@extends('layouts.app')

@section('title', 'จัดการผู้ใช้ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">จัดการผู้ใช้</h2>
                <p class="text-gray-600">จัดการข้อมูลผู้ใช้งานในระบบ · บัตร QR ใช้รหัสพนักงาน</p>
            </div>
            @if(auth()->user()->hasWebPermission('users'))
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('users.mobile-devices') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        <i class="fas fa-mobile-alt mr-2 text-sky-600"></i>
                        สรุปโทรศัพท์มือถือ
                    </a>
                    <a href="{{ route('users.create') }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-plus mr-2"></i>
                        เพิ่มผู้ใช้
                    </a>
                </div>
            @endif
        </div>
    </div>

    @include('users.partials.index-stats-cards', compact('stats'))

    @include('users.partials.pending-device-requests')

    <!-- Search and Filter -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
        <form method="GET" action="{{ route('users.index') }}">
            <input type="hidden" name="per_page" value="{{ request('per_page', 20) }}">
            <div class="flex flex-col xl:flex-row gap-4 items-end">
                <!-- Search Input -->
                <div class="w-full xl:flex-[3] xl:min-w-0">
                    <label class="block text-sm font-medium text-gray-700 mb-1">ค้นหา</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <input type="text" 
                               id="search-input"
                               name="search" 
                               value="{{ request('search') }}"
                               placeholder="ค้นหาผู้ใช้, อีเมล, เบอร์โทร, รหัสพนักงาน..." 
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

                <!-- Work route filter (multiple) -->
                <div class="w-full xl:flex-[4] xl:min-w-[13.5rem] xl:max-w-[18rem]">
                    @include('partials.filter-multi-select', [
                        'name' => 'work_route_ids',
                        'fieldId' => 'users_work_route_ids',
                        'label' => 'สายงาน',
                        'placeholder' => 'ทุกสายงาน',
                        'searchPlaceholder' => 'พิมพ์ค้นหาสายงาน…',
                        'selected' => request()->input('work_route_ids', []),
                        'wrapperClass' => 'relative w-full min-w-0',
                        'options' => $routeZones->map(fn ($route) => [
                            'id' => $route->id,
                            'label' => $route->routeHospitalDisplayLabel(),
                        ])->all(),
                    ])
                </div>
                
                <!-- Filter Options -->
                <div class="flex flex-col sm:flex-row gap-2 w-full xl:w-auto">
                    <!-- Status Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">สถานะ</label>
                        <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกสถานะ</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>ใช้งาน</option>
                            <option value="new" {{ request('status') == 'new' ? 'selected' : '' }}>ผู้ใช้ใหม่ (1 เดือนล่าสุด)</option>
                            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>ระงับ</option>
                        </select>
                    </div>
                    
                    
                    <!-- Department Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-sm font-medium text-gray-700 mb-1">ตำแหน่ง/แผนก</label>
                        <select name="department" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">ทุกตำแหน่ง</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->dep_id }}" {{ request('department') == $department->dep_id ? 'selected' : '' }}>
                                    {{ $department->dep_id }} - {{ $department->dep_name }}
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
                        <a href="{{ route('users.index') }}" class="flex-1 sm:flex-none px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-center">
                            <i class="fas fa-times mr-2"></i>
                            ล้าง
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Filter Status Indicator -->
            @if(request()->hasAny(['search', 'status', 'department']) || filled(request('work_route_ids')))
                <div class="mt-4 flex items-center text-sm text-primary-600">
                    <i class="fas fa-filter mr-1"></i>
                    <span>กรองข้อมูลแล้ว</span>
                </div>
            @endif
        </form>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-900">รายการผู้ใช้ทั้งหมด</h3>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                    <form method="GET" action="{{ route('users.index') }}" class="inline-flex items-center gap-2">
                        @if(request()->filled('search'))
                            <input type="hidden" name="search" value="{{ request('search') }}">
                        @endif
                        @if(request()->filled('status'))
                            <input type="hidden" name="status" value="{{ request('status') }}">
                        @endif
                        @if(request()->filled('department'))
                            <input type="hidden" name="department" value="{{ request('department') }}">
                        @endif
                        @foreach((array) request('work_route_ids', []) as $workRouteId)
                            <input type="hidden" name="work_route_ids[]" value="{{ $workRouteId }}">
                        @endforeach
                        <span class="text-sm text-gray-600 whitespace-nowrap">แสดง</span>
                        <select name="per_page"
                                onchange="this.form.submit()"
                                class="px-2 py-1 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500 bg-white">
                            @foreach([20, 40, 100] as $size)
                                <option value="{{ $size }}" {{ (int) request('per_page', 20) === $size ? 'selected' : '' }}>
                                    {{ $size }}
                                </option>
                            @endforeach
                        </select>
                        <span class="text-sm text-gray-600 whitespace-nowrap">รายการ</span>
                    </form>
                    @php
                        $usersListExportQuery = request()->only(['search', 'status', 'department', 'work_route_ids']);
                    @endphp
                    <a href="{{ route('users.export', $usersListExportQuery) }}"
                       class="px-3 py-1 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 inline-flex items-center"
                       title="ส่งออกเป็น Excel ตามตัวกรองปัจจุบัน (รวมคอลัมน์สายงาน)">
                        <i class="fas fa-download mr-1"></i>
                        ส่งออก
                    </a>
                    @if(auth()->user()->hasWebPermission('users'))
                    <button type="button"
                            id="user-work-routes-import-open-btn"
                            class="px-3 py-1 text-sm border border-primary-200 text-primary-700 bg-primary-50 rounded-lg hover:bg-primary-100 inline-flex items-center"
                            title="นำเข้าจากไฟล์ Excel ที่ส่งออก">
                        <i class="fas fa-file-import mr-1"></i>
                        นำเข้า
                    </button>
                    <button type="button"
                            id="user-print-qr-open-btn"
                            class="inline-flex items-center px-3 py-1 text-sm font-medium text-white bg-primary-600 rounded-lg hover:bg-primary-700">
                        <i class="fas fa-qrcode mr-1"></i>
                        พิมพ์ QR Code
                    </button>
                    @endif
                </div>
            </div>
        </div>
        <div id="bulkActionBar" class="hidden px-6 py-3 bg-primary-50 border-b border-primary-100 flex flex-wrap items-center gap-3">
            <span class="text-sm text-primary-900">
                เลือกแล้ว <strong id="bulkSelectedCount">0</strong> รายการ
            </span>
            <button type="button" id="bulkSuspendBtn"
                    class="px-3 py-1.5 text-sm rounded-lg bg-amber-500 text-white hover:bg-amber-600">
                <i class="fas fa-user-slash mr-1"></i>ระงับที่เลือก
            </button>
            <button type="button" id="bulkActivateBtn"
                    class="px-3 py-1.5 text-sm rounded-lg bg-green-600 text-white hover:bg-green-700">
                <i class="fas fa-user-check mr-1"></i>เปิดใช้งานที่เลือก
            </button>
            <button type="button" id="bulkDeleteBtn"
                    class="px-3 py-1.5 text-sm rounded-lg bg-red-600 text-white hover:bg-red-700">
                <i class="fas fa-trash-alt mr-1"></i>ลบที่เลือก
            </button>
            <button type="button" id="bulkClearBtn"
                    class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-white">
                ยกเลิกการเลือก
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">
                            <input type="checkbox" id="selectAllUsers" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                   title="เลือกทั้งหมดในหน้านี้">
                        </th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-20">รูป</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ผู้ใช้</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">อีเมล</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ตำแหน่ง</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สายงานที่ดูแล</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เข้าสู่ระบบล่าสุด</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($users ?? [] as $user)
                    @php $canManage = auth()->user()->canWebManageWebUser($user); @endphp
                    <x-list-row :href="route('users.show', $user)" class="user-row" data-user-id="{{ $user->id }}" data-inactive="{{ $user->inactive }}">
                        <x-list-row-select
                            :value="$user->id"
                            checkbox-class="user-bulk-checkbox"
                            :inactive="$user->inactive"
                            :show="$canManage"
                        />
                        <td class="px-4 py-4 whitespace-nowrap text-center align-middle" data-no-row-nav>
                            <div class="inline-flex justify-center">
                                <x-user-avatar
                                    :user="$user"
                                    :size="40"
                                    shape="rounded-lg"
                                    lightbox
                                    :lightbox-title="$user->display_name"
                                />
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <div class="text-sm font-medium text-gray-900">{{ $user->display_name }}</div>
                                <div class="text-sm text-gray-500">{{ $user->user_code ? 'รหัส: ' . $user->user_code : $user->uname }}</div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $user->email }}</div>
                        </td>
                        <td class="px-6 py-4 align-top">
                            @php
                                $departmentLabels = $user->departments->isNotEmpty()
                                    ? $user->departments
                                        ->sortBy('dep_id')
                                        ->map(fn ($dept) => $dept->dep_id.' - '.$dept->dep_name)
                                        ->values()
                                    : ($user->department
                                        ? collect([$user->department->dep_id.' - '.$user->department->dep_name])
                                        : collect());
                                $samePersonCount = max(0, (int) (($sameUnameCounts[$user->uname] ?? 1)) - 1);
                            @endphp
                            @if($departmentLabels->isEmpty())
                                <span class="inline-flex items-center text-xs text-gray-500">
                                    <i class="fas fa-building mr-1 text-gray-400"></i>
                                    ไม่ระบุแผนก
                                </span>
                            @else
                                <x-compact-pill-list
                                    :items="$departmentLabels"
                                    :max-visible="1"
                                    icon="fas fa-building"
                                    icon-class="text-blue-500"
                                    pill-class="bg-blue-100 text-blue-800"
                                    overflow-class="bg-blue-50 text-blue-700 ring-1 ring-blue-200"
                                    max-width="max-w-[12rem]"
                                >
                                    @if($samePersonCount > 0)
                                        <span
                                            class="inline-flex items-center rounded-full bg-green-50 px-2 py-0.5 text-[11px] font-medium text-green-700 ring-1 ring-green-200"
                                            title="มี {{ $samePersonCount }} ตำแหน่งอื่นในบัญชีผู้ใช้แยก (uname เดียวกัน)"
                                        >
                                            <i class="fas fa-users mr-1 text-[10px]"></i>
                                            +{{ $samePersonCount }} บัญชี
                                        </span>
                                    @endif
                                </x-compact-pill-list>
                            @endif
                        </td>
                        <td class="px-6 py-4 align-top">
                            @php
                                $managedRouteCodes = $user->workRoutes
                                    ->sortBy(fn ($route) => $route->routeCodeLabel())
                                    ->map(fn ($route) => $route->routeCodeLabel())
                                    ->filter(fn ($label) => $label !== '—')
                                    ->unique()
                                    ->values();
                            @endphp
                            <x-compact-pill-list
                                :items="$managedRouteCodes"
                                :max-visible="2"
                                icon="fas fa-route"
                                icon-class="text-indigo-500"
                                pill-class="bg-indigo-100 text-indigo-800"
                                overflow-class="bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200"
                                max-width="max-w-[9rem]"
                            />
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-2 h-2 bg-{{ $user->status_color }}-500 rounded-full mr-2"></div>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $user->inactive == 0 ? 'bg-success-100 text-success-800' : 'bg-error-100 text-error-800' }}">
                                    {{ $user->status_text }}
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">@date($user->updated_at)</div>
                            <div class="text-sm text-gray-500">@time($user->updated_at)</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="tes-list-row-actions flex space-x-2">
                                <a href="{{ route('users.show', $user) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                @if($canManage)
                                <a href="{{ route('users.edit', $user) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                <button onclick="toggleUserStatus({{ $user->id }}, {{ $user->inactive == 0 ? 'true' : 'false' }})" class="text-warning-600 hover:text-warning-900">
                                    {{ $user->inactive == 0 ? 'ระงับ' : 'เปิดใช้งาน' }}
                                </button>
                                <button onclick="deleteUser({{ $user->id }})" class="text-error-600 hover:text-error-900">ลบ</button>
                                @endif
                            </div>
                        </td>
                    </x-list-row>
                    @empty
                    <tr>
                        <td colspan="9" class="px-6 py-4 text-center text-gray-500">
                            ไม่มีข้อมูลผู้ใช้
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <x-list-pagination :paginator="$users" :query="request()->query()" />
    </div>
</div>

@if(auth()->user()->hasWebPermission('users'))
    @include('users.partials.print-qr-modal', compact('departments'))
    @include('users.partials.work-routes-import-modal')
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('users.partials.user-qr-shared')
@if(auth()->user()->hasWebPermission('users'))
    @include('users.partials.print-qr-script')
    @include('users.partials.work-routes-import-script')
@endif
<script>
    // Show success message if exists
    @if(session('success'))
        Swal.fire({
            title: 'สำเร็จ!',
            text: '{{ session('success') }}',
            icon: 'success',
            confirmButtonText: 'ตกลง'
        });
    @endif

    @if(session('error'))
        Swal.fire({
            title: 'เกิดข้อผิดพลาด!',
            text: '{{ session('error') }}',
            icon: 'error',
            confirmButtonText: 'ตกลง'
        });
    @endif

    // AJAX Search Suggestions
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('search-input');
        const suggestionsDiv = document.getElementById('search-suggestions');
        const suggestionsList = document.getElementById('suggestions-list');
        let usersSearchDebounceTimer;

        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            // Clear previous timeout
            clearTimeout(usersSearchDebounceTimer);
            
            if (query.length < 2) {
                hideSuggestions();
                return;
            }

            // Debounce search requests
            usersSearchDebounceTimer = setTimeout(() => {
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
            
            fetch(`{{ route('users.search') }}?q=${encodeURIComponent(query)}`, {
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
                            <div class="w-8 h-8 bg-primary-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-user text-primary-600 text-sm"></i>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-medium text-gray-900 mb-1 truncate">${highlightedName}</div>
                            <div class="flex flex-wrap gap-2 text-xs text-gray-500 mb-2">
                                ${suggestion.email ? `<span class="bg-gray-100 px-2 py-1 rounded-full">${suggestion.email}</span>` : ''}
                                ${suggestion.user_code ? `<span class="bg-gray-100 px-2 py-1 rounded-full">รหัส: ${suggestion.user_code}</span>` : ''}
                                ${suggestion.department ? `<span class="bg-blue-100 px-2 py-1 rounded-full text-blue-800">${suggestion.department}</span>` : ''}
                                ${suggestion.other_positions_count > 0 ? `<span class="bg-green-100 px-2 py-1 rounded-full text-green-800">+${suggestion.other_positions_count} ตำแหน่งอื่น</span>` : ''}
                            </div>
                            <div class="text-xs text-gray-400 flex items-center">
                                <i class="fas fa-circle mr-1"></i>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full ${suggestion.status === 'ใช้งาน' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                                    ${suggestion.status}
                                </span>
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

    function toggleUserStatus(id, currentStatus) {
        const action = currentStatus === 'true' ? 'ระงับ' : 'เปิดใช้งาน';
        if (confirm(`คุณต้องการ${action}ผู้ใช้นี้หรือไม่?`)) {
            fetch(`/users/${id}/toggle-status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => response.json().then(data => ({ ok: response.ok, data })))
            .then(({ ok, data }) => {
                if (ok && data.success) {
                    Swal.fire({
                        title: 'สำเร็จ!',
                        text: data.message,
                        icon: 'success'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        title: 'ไม่สามารถดำเนินการ',
                        text: data.message || 'คุณอาจไม่มีสิทธิ์ดำเนินการกับผู้ใช้นี้',
                        icon: 'error'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'เกิดข้อผิดพลาด!',
                    text: 'ไม่สามารถดำเนินการได้',
                    icon: 'error'
                });
            });
        }
    }

    function deleteUser(id) {
        Swal.fire({
            title: 'ยืนยันการลบ',
            text: 'คุณแน่ใจหรือไม่ที่จะลบผู้ใช้นี้? การดำเนินการนี้ไม่สามารถย้อนกลับได้',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'ใช่, ลบเลย!',
            cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (!result.isConfirmed) return;

            const body = new FormData();
            body.append('_method', 'DELETE');
            body.append('return_to', window.location.href);
            new URLSearchParams(window.location.search).forEach((value, key) => {
                if (key !== 'return_to') body.append(key, value);
            });

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

            fetch(`/users/${id}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body,
                credentials: 'same-origin',
            })
            .then(async (response) => {
                const data = await response.json().catch(() => ({}));
                if (!response.ok || data.success === false) {
                    throw new Error(data.message || 'ไม่สามารถลบผู้ใช้ได้');
                }
                return data;
            })
            .then((data) => {
                Swal.fire({
                    title: 'สำเร็จ!',
                    text: data.message || 'ลบผู้ใช้เรียบร้อยแล้ว',
                    icon: 'success',
                    confirmButtonText: 'ตกลง',
                }).then(() => {
                    window.location.assign(data.redirect || window.location.href);
                });
            })
            .catch((error) => {
                Swal.fire({
                    title: 'เกิดข้อผิดพลาด!',
                    text: error.message || 'ไม่สามารถลบผู้ใช้ได้',
                    icon: 'error',
                });
            });
        });
    }

    const bulkActionUrl = @json(route('users.bulk-action'));
    const bulkBar = document.getElementById('bulkActionBar');
    const bulkCountEl = document.getElementById('bulkSelectedCount');
    const selectAllEl = document.getElementById('selectAllUsers');

    function getSelectableCheckboxes() {
        return [...document.querySelectorAll('.user-bulk-checkbox:not(:disabled)')];
    }

    function getSelectedIds() {
        return getSelectableCheckboxes()
            .filter(cb => cb.checked)
            .map(cb => parseInt(cb.value, 10));
    }

    function updateBulkBar() {
        const count = getSelectedIds().length;
        if (!bulkBar || !bulkCountEl) return;
        bulkCountEl.textContent = String(count);
        bulkBar.classList.toggle('hidden', count === 0);
        if (selectAllEl) {
            const boxes = getSelectableCheckboxes();
            selectAllEl.checked = boxes.length > 0 && boxes.every(cb => cb.checked);
            selectAllEl.indeterminate = count > 0 && !selectAllEl.checked;
        }
    }

    document.querySelectorAll('.user-bulk-checkbox').forEach(cb => {
        cb.addEventListener('change', updateBulkBar);
    });

    selectAllEl?.addEventListener('change', () => {
        const checked = selectAllEl.checked;
        getSelectableCheckboxes().forEach(cb => { cb.checked = checked; });
        updateBulkBar();
    });

    document.getElementById('bulkClearBtn')?.addEventListener('click', () => {
        getSelectableCheckboxes().forEach(cb => { cb.checked = false; });
        if (selectAllEl) {
            selectAllEl.checked = false;
            selectAllEl.indeterminate = false;
        }
        updateBulkBar();
    });

    async function runBulkAction(action) {
        const ids = getSelectedIds();
        if (!ids.length) {
            Swal.fire({ icon: 'warning', title: 'กรุณาเลือกรายการอย่างน้อย 1 รายการ' });
            return;
        }

        const labels = {
            suspend: { title: 'ยืนยันการระงับ', text: `ต้องการระงับพนักงานที่เลือก ${ids.length} รายการหรือไม่?`, btn: 'ระงับ', color: '#d97706' },
            activate: { title: 'ยืนยันการเปิดใช้งาน', text: `ต้องการเปิดใช้งานพนักงานที่เลือก ${ids.length} รายการหรือไม่?`, btn: 'เปิดใช้งาน', color: '#16a34a' },
            delete: { title: 'ยืนยันการลบ', text: `ต้องการลบพนักงานที่เลือก ${ids.length} รายการหรือไม่? การกระทำนี้ไม่สามารถย้อนกลับได้`, btn: 'ลบ', color: '#dc2626' },
        };
        const cfg = labels[action];
        const confirm = await Swal.fire({
            title: cfg.title,
            text: cfg.text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: cfg.color,
            cancelButtonColor: '#6b7280',
            confirmButtonText: cfg.btn,
            cancelButtonText: 'ยกเลิก',
        });
        if (!confirm.isConfirmed) return;

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        const params = new URLSearchParams(window.location.search);
        params.set('return_to', window.location.href);

        try {
            const res = await fetch(bulkActionUrl + '?' + params.toString(), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ action, ids }),
                credentials: 'same-origin',
            });
            const data = await res.json().catch(() => ({}));

            if (!res.ok || data.success === false) {
                throw new Error(data.message || 'ไม่สามารถดำเนินการได้');
            }

            let detail = data.message || 'ดำเนินการเรียบร้อยแล้ว';
            if (Array.isArray(data.skipped) && data.skipped.length) {
                const lines = data.skipped.slice(0, 5).map(s => `• ${s.name}: ${s.reason}`);
                if (data.skipped.length > 5) lines.push(`• ... และอีก ${data.skipped.length - 5} รายการ`);
                detail += '\n\n' + lines.join('\n');
            }

            Swal.fire({
                icon: 'success',
                title: 'สำเร็จ!',
                text: detail,
                confirmButtonText: 'ตกลง',
            }).then(() => {
                window.location.assign(data.redirect || window.location.href);
            });
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: e.message || 'ไม่สามารถดำเนินการได้' });
        }
    }

    document.getElementById('bulkSuspendBtn')?.addEventListener('click', () => runBulkAction('suspend'));
    document.getElementById('bulkActivateBtn')?.addEventListener('click', () => runBulkAction('activate'));
    document.getElementById('bulkDeleteBtn')?.addEventListener('click', () => runBulkAction('delete'));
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
