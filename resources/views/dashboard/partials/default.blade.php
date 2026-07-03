@if(!empty($default_dashboard['show_route_filter']))
    <form method="GET"
          action="{{ route('dashboard') }}"
          class="mb-6 flex flex-wrap items-end gap-4 rounded-lg border border-gray-200 bg-white px-4 py-3 shadow-sm">
        @if(!empty($period))
            <input type="hidden" name="period" value="{{ $period }}">
        @endif
        <div class="min-w-[14rem] flex-1 max-w-md">
            <label for="dashboard_route_id" class="block text-sm font-medium text-gray-700 mb-1">สายงาน</label>
            <select id="dashboard_route_id"
                    name="route_id"
                    onchange="this.form.submit()"
                    class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                <option value="" @selected(empty($default_dashboard['selected_route_id']))>
                    ทุกสายงาน{{ auth()->user()?->isAdmin() ? '' : 'ที่ดูแล' }}
                </option>
                @foreach($default_dashboard['route_options'] ?? [] as $routeOption)
                    <option value="{{ $routeOption['id'] }}"
                            @selected((int) ($default_dashboard['selected_route_id'] ?? 0) === (int) $routeOption['id'])>
                        {{ $routeOption['full_label'] ?? $routeOption['label'] }}
                    </option>
                @endforeach
            </select>
        </div>
        @if(!empty($default_dashboard['selected_route_id']))
            <a href="{{ route('dashboard', array_filter(['period' => $period ?? null])) }}"
               class="inline-flex h-10 items-center px-3 text-sm text-gray-600 hover:text-gray-900">
                ล้างตัวกรองสายงาน
            </a>
        @endif
    </form>
@endif

@include('dashboard.partials.pending-device-registration')

@include('dashboard.partials.kpi-cards', [
    'default_dashboard' => $default_dashboard ?? null,
])

<div class="mb-8">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6 border-b border-gray-200">
                <div class="flex items-center justify-between flex-wrap gap-3">
                    <h3 class="text-lg font-semibold text-gray-900">สถานะการขนส่ง</h3>
                    <div class="flex flex-wrap gap-2">
                        @foreach(['today' => 'วันนี้', 'week' => 'สัปดาห์นี้', 'month' => 'เดือนนี้', 'year' => 'ปีนี้', 'all' => 'ทั้งหมด'] as $key => $label)
                            <button type="button" class="px-3 py-1 text-xs font-medium rounded-full transition-colors period-btn {{ ($period ?? 'today') === $key ? 'active bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}" data-period="{{ $key }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="p-6">
                <h4 class="text-sm font-medium text-gray-700 mb-3">สถิติการเก็บขน</h4>
                <div class="relative h-80 chart-container chart-hover-effect">
                    <canvas id="transportStatusChart"></canvas>
                </div>
                <div id="transportStatusLegend" class="chart-html-legend mt-4" aria-live="polite"></div>
            </div>
        </div>

        <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">การดำเนินการด่วน</h3>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 gap-4">
                    @if(auth()->user()?->hasWebPermission('transactions'))
                    <a href="{{ route('transactions.create') }}" class="dashboard-quick-action flex items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors">
                        <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-plus-circle text-green-600"></i>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">เพิ่มรายการเก็บขน</p>
                            <p class="text-sm text-gray-600">บันทึกรายการขนส่งใหม่</p>
                        </div>
                    </a>
                    @endif
                    @if(auth()->user()?->hasWebPermission('reports'))
                    <a href="{{ route('reports.index') }}" class="dashboard-quick-action flex items-center p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors">
                        <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-chart-bar text-orange-600"></i>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">ดูรายงาน</p>
                            <p class="text-sm text-gray-600">สถิติขยะติดเชื้อ</p>
                        </div>
                    </a>
                    @endif
                    @if(auth()->user()?->hasWebPermission('transactions'))
                    <a href="{{ route('factory-visits.index', array_filter([
                        'date' => now()->format('Y-m-d'),
                        'all_routes' => auth()->user()?->isAdmin() && empty($default_dashboard['selected_route_id'] ?? null) ? 1 : null,
                    ])) }}"
                       class="dashboard-quick-action flex items-center p-4 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-colors">
                        <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-truck-moving text-indigo-600"></i>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">รถที่กำลังปฏิบัติงาน</p>
                            <p class="text-sm text-gray-600">ดูรายละเอียดรถและจุดเก็บวันนี้</p>
                        </div>
                    </a>
                    @endif
                    @if(auth()->user()?->hasWebPermission('users') && !empty($pending_device_registration_count))
                    <a href="{{ route('users.device-registration-requests') }}"
                       class="dashboard-quick-action flex items-center p-4 bg-cyan-50 rounded-lg hover:bg-cyan-100 transition-colors">
                        <div class="w-10 h-10 bg-cyan-100 rounded-lg flex items-center justify-center mr-3 relative">
                            <i class="fas fa-mobile-screen-button text-cyan-700"></i>
                            <span class="absolute -top-1 -right-1 min-w-[1.1rem] rounded-full bg-red-500 px-1 text-[10px] font-bold leading-4 text-white text-center">
                                {{ $pending_device_registration_count }}
                            </span>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">คำขอลงทะเบียนเครื่อง</p>
                            <p class="text-sm text-gray-600">อนุมัติรหัสเครื่องจากแอป WTMS</p>
                        </div>
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
