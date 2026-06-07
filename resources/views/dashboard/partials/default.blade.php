@include('dashboard.partials.kpi-cards')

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
                </div>
            </div>
        </div>
    </div>
</div>
