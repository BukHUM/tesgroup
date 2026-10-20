<x-layouts.app title="ตรวจสอบระบบ - TES Group">
@php
    $healthTabs = [
        'overview' => 'ภาพรวม',
        'performance' => 'ประสิทธิภาพ',
        'queries' => 'คิวรีที่มีปัญหา',
        'database' => 'ฐานข้อมูล',
        'environment' => 'สภาพแวดล้อม',
    ];
    $tab = \App\Support\TabSelection::resolve($healthTabs, request('tab'));
@endphp
<div class="p-4 sm:p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-1">
                    <i class="fas fa-heartbeat text-error-600 mr-2"></i>
                    ตรวจสอบระบบ
                </h2>
                <p class="text-sm text-gray-600">ติดตามประสิทธิภาพและทรัพยากรของระบบ</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium {{ ($healthData['status'] ?? '') === 'healthy' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}" id="system-status-pill">
                    <i class="fas fa-circle mr-1.5 text-[8px] {{ ($healthData['status'] ?? '') === 'healthy' ? 'text-green-500' : 'text-red-500' }}"></i>
                    {{ ($healthData['status'] ?? '') === 'healthy' ? 'ปกติ' : ucfirst($healthData['status'] ?? 'Unknown') }}
                </span>
                @if(isset($healthData['uptime']))
                <span class="hidden text-xs text-gray-500 lg:inline">
                    <i class="fas fa-clock mr-1"></i>Uptime: {{ $healthData['uptime'] }}
                </span>
                @endif
                <span class="px-3 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-700 tabular-nums" id="last-update">
                    <i class="fas fa-clock mr-1"></i>
                    อัปเดตล่าสุด: {{ $healthData['timestamp'] ?? 'N/A' }}
                </span>
                <button class="px-3 py-1.5 text-sm font-medium text-primary-600 bg-primary-50 rounded-lg hover:bg-primary-100 transition-colors" onclick="handleRefresh()" id="refresh-btn">
                    <i class="fas fa-sync-alt mr-1.5"></i>รีเฟรช
                </button>
            </div>
        </div>
    </div>

    <div class="sticky top-[calc(var(--tes-header-h,4rem)+0.5rem)] z-30 mb-4 rounded-lg border border-gray-200 bg-white px-2 pt-2 shadow-sm">
        <x-ui.tabs :tabs="$healthTabs" :current="$tab" label="แท็บตรวจสอบระบบ" class="scrollbar-none" />
    </div>

    @if($tab === 'overview')
    <!-- KPI strip: ตัวเลขสำคัญแถวเดียว ไม่ต้องเลื่อน -->
    <div class="mb-4 grid grid-cols-2 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm lg:grid-cols-4">
        <div class="border-b border-r border-gray-100 px-4 py-3 lg:border-b-0">
            <p class="text-xs font-medium text-gray-500">เวลาตอบสนองเฉลี่ย</p>
            <p class="mt-0.5 text-xl font-bold tabular-nums text-gray-900" id="metric-avg-response">{{ $performanceMetrics['avg_response_time'] ?? 'N/A' }}</p>
            <p class="text-[11px] text-gray-400">มิลลิวินาที</p>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['tab' => 'queries']) }}"
           class="group border-b border-gray-100 px-4 py-3 transition-colors hover:bg-amber-50 lg:border-b-0 lg:border-r"
           title="ดูคิวรีที่มีปัญหา">
            <p class="flex items-center gap-1 text-xs font-medium text-gray-500">คิวรีช้า <i class="fas fa-arrow-right text-[9px] text-gray-300 group-hover:text-amber-500"></i></p>
            <p class="mt-0.5 text-xl font-bold tabular-nums {{ ($performanceMetrics['slow_queries_count'] ?? 0) > 0 ? 'text-amber-600' : 'text-gray-900' }}" id="metric-slow-queries">{{ $performanceMetrics['slow_queries_count'] ?? 0 }}</p>
            <p class="text-[11px] text-gray-400">คิวรี — คลิกดูรายละเอียด</p>
        </a>
        <div class="border-r border-gray-100 px-4 py-3">
            <p class="text-xs font-medium text-gray-500">อัตราแคชฮิต</p>
            <p class="mt-0.5 text-xl font-bold tabular-nums text-gray-900" id="metric-cache-hit">{{ $performanceMetrics['cache_hit_rate'] ?? 'N/A' }}</p>
            <p class="text-[11px] text-gray-400">ประสิทธิภาพแคช</p>
        </div>
        <div class="px-4 py-3">
            <p class="text-xs font-medium text-gray-500">ผู้ใช้ที่ออนไลน์</p>
            <p class="mt-0.5 text-xl font-bold tabular-nums text-gray-900" id="metric-active-users">{{ $healthData['active_users'] ?? 0 }}</p>
            <p class="text-[11px] text-gray-400">คน ใน 30 นาทีล่าสุด</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <!-- ทรัพยากร: Memory + Disk ในแถบเดียว -->
        <section class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm" aria-label="ทรัพยากรระบบ">
            <h3 class="mb-3 text-sm font-semibold text-gray-900"><i class="fas fa-server mr-2 text-primary-600"></i>ทรัพยากรระบบ</h3>
            <div class="space-y-4">
                <div>
                    <div class="mb-1 flex items-baseline justify-between gap-3">
                        <span class="text-sm text-gray-600"><i class="fas fa-memory mr-1.5 text-gray-400"></i>หน่วยความจำ</span>
                        @if(isset($healthData['memory_usage']) && !isset($healthData['memory_usage']['error']))
                            <span class="text-sm font-semibold tabular-nums text-gray-900">{{ $healthData['memory_usage']['current'] }} <span class="text-xs font-normal text-gray-400">/ {{ $healthData['memory_usage']['limit'] }} (สูงสุด {{ $healthData['memory_usage']['peak'] }})</span></span>
                        @endif
                    </div>
                    @if(isset($healthData['memory_usage']) && !isset($healthData['memory_usage']['error']))
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div id="system-health-memory-progress" class="bg-primary-600 h-2 rounded-full transition-all duration-300" style="width: {{ $healthData['memory_usage']['percentage'] }}%"></div>
                        </div>
                        <div id="system-health-memory-pct-label" class="text-xs text-gray-500 mt-1 tabular-nums">ใช้ไป {{ $healthData['memory_usage']['percentage'] }}%</div>
                    @else
                        <p class="text-sm text-gray-500">{{ $healthData['memory_usage']['error'] ?? 'ไม่สามารถเข้าถึงข้อมูลได้' }}</p>
                    @endif
                </div>
                <div>
                    <div class="mb-1 flex items-baseline justify-between gap-3">
                        <span class="text-sm text-gray-600"><i class="fas fa-hdd mr-1.5 text-gray-400"></i>พื้นที่ดิสก์</span>
                        @if(isset($healthData['disk_space']) && !isset($healthData['disk_space']['error']))
                            <span class="text-sm font-semibold tabular-nums text-gray-900">{{ $healthData['disk_space']['used'] }} <span class="text-xs font-normal text-gray-400">/ {{ $healthData['disk_space']['total'] }} (เหลือ {{ $healthData['disk_space']['free'] }})</span></span>
                        @endif
                    </div>
                    @if(isset($healthData['disk_space']) && !isset($healthData['disk_space']['error']))
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div id="system-health-disk-progress" class="bg-success-600 h-2 rounded-full transition-all duration-300" style="width: {{ $healthData['disk_space']['percentage'] }}%"></div>
                        </div>
                        <div id="system-health-disk-pct-label" class="text-xs text-gray-500 mt-1 tabular-nums">ใช้ไป {{ $healthData['disk_space']['percentage'] }}%</div>
                    @else
                        <p class="text-sm text-gray-500">{{ $healthData['disk_space']['error'] ?? 'ไม่สามารถเข้าถึงข้อมูลได้' }}</p>
                    @endif
                </div>
            </div>
        </section>

        <!-- สถานะบริการ: DB + Cache เป็นแถวในแผงเดียว -->
        <section class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm" aria-label="สถานะบริการ">
            <h3 class="mb-2 text-sm font-semibold text-gray-900"><i class="fas fa-circle-check mr-2 text-success-600"></i>สถานะบริการ</h3>
            <dl class="divide-y divide-gray-100 text-sm">
                <div class="flex items-center justify-between gap-4 py-2">
                    <dt class="text-gray-600"><i class="fas fa-database mr-1.5 text-gray-400"></i>ฐานข้อมูล</dt>
                    <dd class="flex items-center gap-3">
                        @if(isset($healthData['database_status']['response_time_ms']))
                            <span class="text-xs tabular-nums text-gray-500">{{ $healthData['database_status']['response_time_ms'] }} ms</span>
                        @endif
                        @if(isset($healthData['database_status']['connection_count']))
                            <span class="text-xs tabular-nums text-gray-500">{{ $healthData['database_status']['connection_count'] }} การเชื่อมต่อ</span>
                        @endif
                        @if(isset($healthData['database_status']))
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $healthData['database_status']['status'] === 'connected' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                <i class="fas fa-circle mr-1 text-[7px] {{ $healthData['database_status']['status'] === 'connected' ? 'text-green-500' : 'text-red-500' }}"></i>
                                {{ $healthData['database_status']['status'] === 'connected' ? 'เชื่อมต่อแล้ว' : ucfirst($healthData['database_status']['status']) }}
                            </span>
                        @else
                            <span class="text-gray-500">ไม่สามารถเข้าถึงข้อมูลได้</span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-2">
                    <dt class="text-gray-600"><i class="fas fa-memory mr-1.5 text-gray-400"></i>แคช</dt>
                    <dd class="flex items-center gap-3">
                        @if(isset($healthData['cache_status']['driver']))
                            <span class="text-xs text-gray-500">{{ ucfirst($healthData['cache_status']['driver']) }}</span>
                        @endif
                        @if(isset($healthData['cache_status']))
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $healthData['cache_status']['status'] === 'working' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                <i class="fas fa-circle mr-1 text-[7px] {{ $healthData['cache_status']['status'] === 'working' ? 'text-green-500' : 'text-red-500' }}"></i>
                                {{ $healthData['cache_status']['status'] === 'working' ? 'ใช้งานได้' : ucfirst($healthData['cache_status']['status']) }}
                            </span>
                        @else
                            <span class="text-gray-500">ไม่สามารถเข้าถึงข้อมูลได้</span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-2">
                    <dt class="text-gray-600"><i class="fas fa-clock mr-1.5 text-gray-400"></i>อัปไทม์</dt>
                    <dd class="text-right font-medium text-gray-900">{{ $healthData['uptime'] ?? '—' }}</dd>
                </div>
            </dl>
            <p class="mt-2 flex flex-wrap gap-x-3 gap-y-1 border-t border-gray-100 pt-3 text-xs">
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'performance']) }}" class="font-medium text-primary-600 hover:text-primary-800">ดูกราฟประสิทธิภาพ <i class="fas fa-arrow-right text-[9px]"></i></a>
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'database']) }}" class="font-medium text-primary-600 hover:text-primary-800">ดูสถิติฐานข้อมูล <i class="fas fa-arrow-right text-[9px]"></i></a>
                <a href="{{ request()->fullUrlWithQuery(['tab' => 'environment']) }}" class="font-medium text-primary-600 hover:text-primary-800">ดูสภาพแวดล้อม <i class="fas fa-arrow-right text-[9px]"></i></a>
            </p>
        </section>
    </div>
    @endif

    @if($tab === 'database')

    <!-- Database Statistics: ตารางเป็นแถวตัวเลข ไม่ใช่การ์ดใบใหญ่ -->
    @if(isset($databaseStats) && !empty($databaseStats))
    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-4 py-3">
            <h3 class="text-sm font-semibold text-gray-900">
                <i class="fas fa-table text-primary-600 mr-2"></i>
                สถิติฐานข้อมูล
            </h3>
        </div>
        @if(isset($databaseStats['tables']))
        <dl class="grid grid-cols-2 md:grid-cols-3">
            @foreach($databaseStats['tables'] as $table => $count)
            <div class="border-b border-r border-gray-100 px-4 py-3">
                <dt class="text-xs font-medium capitalize text-gray-500">{{ str_replace('tb_', '', $table) }}</dt>
                <dd class="mt-0.5 text-lg font-bold tabular-nums text-gray-900">{{ number_format($count) }} <span class="text-[11px] font-normal text-gray-400">รายการ</span></dd>
            </div>
            @endforeach
        </dl>
        @endif
        <div class="grid grid-cols-1 gap-px bg-gray-100 sm:grid-cols-2">
            <div class="flex items-center justify-between bg-green-50 px-4 py-3">
                <span class="text-sm text-gray-600">รายการเก็บขนใหม่ (24 ชม.)</span>
                <span class="text-lg font-bold tabular-nums text-green-700">{{ number_format($databaseStats['recent_transactions'] ?? 0) }}</span>
            </div>
            <div class="flex items-center justify-between bg-blue-50 px-4 py-3">
                <span class="text-sm text-gray-600">ผู้ใช้ที่ใช้งาน (24 ชม.)</span>
                <span class="text-lg font-bold tabular-nums text-blue-700">{{ number_format($databaseStats['recent_users'] ?? 0) }}</span>
            </div>
        </div>
    </div>
    @else
    <div class="rounded-lg border border-gray-200 bg-white p-6 text-center text-sm text-gray-500 shadow-sm">ไม่มีข้อมูลสถิติฐานข้อมูล</div>
    @endif
    @endif

    @if($tab === 'performance')
    <!-- Performance Trends -->
    <div class="mb-4">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="px-4 py-3 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-900">
                    <i class="fas fa-chart-line text-primary-600 mr-2"></i>
                    แนวโน้มประสิทธิภาพ (24 ชั่วโมงล่าสุด)
                </h3>
            </div>
            <div class="p-4">
                <div class="h-72">
                    <canvas id="performanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Database Performance -->
    <div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="px-4 py-3 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-900">
                    <i class="fas fa-database text-primary-600 mr-2"></i>
                    ประสิทธิภาพฐานข้อมูล
                </h3>
            </div>
            <div class="p-4">
                <div id="database-performance">
                    <div class="text-center py-8">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600 mx-auto"></div>
                        <p class="text-gray-500 mt-2">กำลังโหลด...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    @if($tab === 'queries')
    <!-- Slow & Duplicate Queries Table -->
    <div id="slow-queries-section">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="px-4 py-3 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-900">
                    <i class="fas fa-exclamation-triangle text-error-600 mr-2"></i>
                    คิวรีช้า ติดล็อก และซ้ำ
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">คิวรีที่มีปัญหาและควรตรวจดู</p>
            </div>
            <div class="p-4">
                <div id="slow-queries-table">
                    <div class="text-center py-8">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-error-600 mx-auto"></div>
                        <p class="text-gray-500 mt-2">Loading...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @endif

    @if($tab === 'environment')
    @include('monitoring.partials.system-environment', ['systemInfo' => $systemInfo])
    @endif
</div>

<!-- Chart.js CDN -->
<x-csp-script src="https://cdn.jsdelivr.net/npm/chart.js" />

<x-csp-script>
// Global variables
let refreshInterval;
let performanceChart;
let chartData = [];

// Initialize Chart.js
function initializeChart() {
    const canvas = document.getElementById('performanceChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    
    performanceChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [
                {
                    label: 'Requests',
                    data: [],
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.1
                },
                {
                    label: 'Avg Response Time (ms)',
                    data: [],
                    borderColor: 'rgb(255, 99, 132)',
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    tension: 0.1,
                    yAxisID: 'y1'
                },
                {
                    label: 'Slow Requests',
                    data: [],
                    borderColor: 'rgb(255, 205, 86)',
                    backgroundColor: 'rgba(255, 205, 86, 0.2)',
                    tension: 0.1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false,
                    },
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                },
                title: {
                    display: true,
                    text: 'Performance Metrics Over Time'
                }
            }
        }
    });
}

// Load performance chart data
function loadPerformanceChart() {
    if (!performanceChart) return Promise.resolve();
    return fetch('{{ route("system-health.performance-chart") }}')
        .then(response => response.json())
        .then(data => {
            if (data.chart_data) {
                updateChart(data.chart_data);
            }
        })
        .catch(error => {
            console.error('Error loading performance chart:', error);
        });
}

// Update chart with new data
function updateChart(data) {
    const labels = data.map(item => item.hour);
    const requests = data.map(item => item.requests);
    const responseTimes = data.map(item => item.avg_response_time);
    const slowRequests = data.map(item => item.slow_requests);
    
    performanceChart.data.labels = labels;
    performanceChart.data.datasets[0].data = requests;
    performanceChart.data.datasets[1].data = responseTimes;
    performanceChart.data.datasets[2].data = slowRequests;
    performanceChart.update();
}

// Load database performance data
function loadDatabasePerformance() {
    if (!document.getElementById('database-performance')) return Promise.resolve();
    // Load both database performance and slow queries data
    return Promise.all([
        fetch('{{ route("system-health.database-performance") }}').then(r => r.json()),
        fetch('{{ route("system-health.slow-queries") }}').then(r => r.json())
    ])
    .then(([dbData, slowData]) => {
        // Merge the data
        const mergedData = {
            ...dbData,
            slow_queries: slowData.slow_count || 0,
            duplicate_queries_details: slowData.duplicate_queries_details || []
        };
        updateDatabasePerformance(mergedData);
    })
    .catch(error => {
        console.error('Error loading database performance:', error);
    });
}

// Update database performance display
function updateDatabasePerformance(data) {
    const container = document.getElementById('database-performance');
    
    let html = `
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Left Column: Stats Cards -->
            <div class="space-y-4">
                <h4 class="text-sm font-medium text-gray-700 mb-3">Performance Statistics</h4>
                
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs text-gray-500 mb-1">Total Queries</div>
                                <div class="text-xl font-bold text-blue-600">${data.total_queries}</div>
                            </div>
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-database text-blue-600 text-sm"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-warning-50 p-4 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs text-gray-500 mb-1">Slow Queries</div>
                                <div class="text-xl font-bold text-warning-600">${data.slow_queries}</div>
                            </div>
                            <div class="w-8 h-8 bg-warning-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-exclamation-triangle text-warning-600 text-sm"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-red-50 p-4 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs text-gray-500 mb-1">Duplicate Queries</div>
                                <div class="text-xl font-bold text-red-600">${data.duplicate_queries_details ? data.duplicate_queries_details.length : data.duplicate_queries}</div>
                            </div>
                            <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-copy text-red-600 text-sm"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs text-gray-500 mb-1">Avg Queries/Request</div>
                                <div class="text-xl font-bold text-gray-900">${data.avg_queries_per_request}</div>
                            </div>
                            <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-chart-bar text-gray-600 text-sm"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column: Top Tables -->
            <div class="space-y-4">
                <h4 class="text-sm font-medium text-gray-700 mb-3">Top Tables by Query Count</h4>
    `;
    
    if (data.top_tables && Object.keys(data.top_tables).length > 0) {
        html += `
            <div class="space-y-2">
        `;
        
        Object.entries(data.top_tables).slice(0, 5).forEach(([table, count], index) => {
            const isTop3 = index < 3;
            const bgColor = isTop3 ? 'bg-gradient-to-r from-primary-50 to-primary-100' : 'bg-gray-50';
            const textColor = isTop3 ? 'text-primary-800' : 'text-gray-600';
            const iconColor = isTop3 ? 'text-primary-600' : 'text-gray-500';
            
            html += `
                <div class="flex justify-between items-center p-3 ${bgColor} rounded-lg">
                    <div class="flex items-center">
                        <div class="w-6 h-6 bg-white rounded-full flex items-center justify-center mr-3">
                            <span class="text-xs font-semibold ${textColor}">${index + 1}</span>
                        </div>
                        <span class="text-sm ${textColor} font-medium capitalize">${table.replace('tb_', '')}</span>
                    </div>
                    <div class="flex items-center">
                        <span class="text-sm font-bold ${textColor} mr-2">${count}</span>
                        <i class="fas fa-chart-line ${iconColor} text-xs"></i>
                    </div>
                </div>
            `;
        });
        
        html += `
            </div>
        `;
    } else {
        html += `
            <div class="text-center py-8">
                <i class="fas fa-table text-gray-400 text-2xl mb-2"></i>
                <p class="text-sm text-gray-500">No table data available</p>
            </div>
        `;
    }
    
    html += `
            </div>
        </div>
    `;
    
    container.innerHTML = html;
}

// Load slow queries
function loadSlowQueries() {
    if (!document.getElementById('slow-queries-table')) return Promise.resolve();
    return fetch('{{ route("system-health.slow-queries") }}')
        .then(response => response.json())
        .then(data => {
            updateSlowQueriesTable(data);
        })
        .catch(error => {
            console.error('Error loading slow queries:', error);
        });
}

// Update slow queries table
function updateSlowQueriesTable(data) {
    const container = document.getElementById('slow-queries-table');
    
    const slowQueries = data.slow_queries || [];
    const lockedQueries = data.locked_queries || [];
    const duplicateQueries = data.duplicate_queries_details || [];
    const totalQueries = slowQueries.length + lockedQueries.length + duplicateQueries.length;
    
    if (totalQueries === 0) {
        container.innerHTML = `
            <div class="text-center py-8">
                <i class="fas fa-check-circle text-green-500 text-3xl mb-3"></i>
                <p class="text-gray-600">No problematic queries found</p>
                <p class="text-sm text-gray-500 mt-1">All queries are performing well!</p>
            </div>
        `;
        return;
    }
    
    let html = `
        <div class="mb-4">
            <div class="flex items-center space-x-4">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-red-500 rounded-full mr-2"></div>
                    <span class="text-sm text-gray-600">Slow: ${slowQueries.length}</span>
                </div>
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-orange-500 rounded-full mr-2"></div>
                    <span class="text-sm text-gray-600">Locked: ${lockedQueries.length}</span>
                </div>
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-purple-500 rounded-full mr-2"></div>
                    <span class="text-sm text-gray-600">Duplicate: ${duplicateQueries.length}</span>
                </div>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-20">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Duration</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-48">User/Host</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Query</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
    `;
    
    // Add slow queries
    slowQueries.slice(0, 3).forEach(query => {
        html += `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                        Slow
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${query.timestamp}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                        ${query.time}ms
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900 truncate" title="${query.url}">${query.url}</td>
                <td class="px-6 py-4 text-sm text-gray-900 font-mono break-all" title="${query.sql}">${query.sql}</td>
            </tr>
        `;
    });
    
    // Add locked queries
    lockedQueries.slice(0, 3).forEach(query => {
        const stateInfo = query.state || 'Unknown';
        const userHost = `${query.user || 'Unknown'}@${query.host || 'Unknown'}`;
        
        html += `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                        Locked
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${query.timestamp}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                        ${query.time}s
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900 truncate" title="${userHost}">${userHost}</td>
                <td class="px-6 py-4 text-sm text-gray-900 font-mono break-all" title="${query.info || 'No query info'}">
                    ${query.info || 'No query info'}
                    ${stateInfo !== 'Unknown' ? `<br><small class="text-orange-600">State: ${stateInfo}</small>` : ''}
                </td>
            </tr>
        `;
    });
    
    // Add duplicate queries
    duplicateQueries.slice(0, 3).forEach(query => {
        const severityColors = {
            'critical': 'bg-red-100 text-red-800',
            'high': 'bg-orange-100 text-orange-800',
            'medium': 'bg-yellow-100 text-yellow-800',
            'low': 'bg-blue-100 text-blue-800',
            'minimal': 'bg-gray-100 text-gray-800'
        };
        
        const severityColor = severityColors[query.severity] || 'bg-gray-100 text-gray-800';
        
        html += `
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                        Duplicate
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${query.last_seen}</td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${severityColor}">
                        ${query.count}x
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900 truncate" title="Multiple endpoints">Multiple endpoints</td>
                <td class="px-6 py-4 text-sm text-gray-900 font-mono break-all" title="${query.sql}">
                    ${query.sql.length > 100 ? query.sql.substring(0, 100) + '...' : query.sql}
                    <br><small class="text-purple-600">Avg: ${query.avg_time}ms | Severity: ${query.severity.toUpperCase()}</small>
                </td>
            </tr>
        `;
    });
    
    html += `
                </tbody>
            </table>
        </div>
    `;
    
    container.innerHTML = html;
}

// โหลดเฉพาะส่วนที่แท็บปัจจุบันแสดงอยู่
function refreshVisibleData() {
    const jobs = [refreshData()];
    if (document.getElementById('performanceChart')) jobs.push(loadPerformanceChart());
    if (document.getElementById('database-performance')) jobs.push(loadDatabasePerformance());
    if (document.getElementById('slow-queries-table')) jobs.push(loadSlowQueries());
    return Promise.all(jobs);
}

// Handle refresh button click
function handleRefresh() {
    const refreshBtn = document.getElementById('refresh-btn');
    if (!refreshBtn) {
        console.error('Refresh button not found!');
        return;
    }
    
    const icon = refreshBtn.querySelector('i');
    if (!icon) {
        console.error('Refresh icon not found!');
        return;
    }
    
    // Add loading state
    refreshBtn.disabled = true;
    refreshBtn.classList.add('opacity-50', 'cursor-not-allowed');
    icon.classList.add('animate-spin');
    
    // Call refresh functions
    refreshVisibleData().finally(() => {
        // Remove loading state
        refreshBtn.disabled = false;
        refreshBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        icon.classList.remove('animate-spin');
    });
}

// Main refresh function
function refreshData() {
    return fetch('{{ route("system-health.data") }}')
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            // Update timestamp
            const lastUpdateElement = document.getElementById('last-update');
            if (lastUpdateElement) {
                lastUpdateElement.innerHTML = '<i class="fas fa-clock mr-1"></i>อัปเดตล่าสุด: ' + data.timestamp;
            }

            // Update system status
            const statusElement = document.getElementById('system-status-pill');
            if (statusElement) {
                const healthy = data.health.status === 'healthy';
                statusElement.innerHTML = `<i class="fas fa-circle mr-1.5 text-[8px] ${healthy ? 'text-green-500' : 'text-red-500'}"></i>${healthy ? 'ปกติ' : data.health.status}`;
                statusElement.className = `inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium ${healthy ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;
            }

            // Update performance metrics
            updateMetric('metric-avg-response', data.performance.avg_response_time);
            updateMetric('metric-slow-queries', data.performance.slow_queries_count);
            updateMetric('metric-cache-hit', data.performance.cache_hit_rate);
            updateMetric('metric-active-users', data.health.active_users);
            
            // Update memory usage progress bar
            if (data.health.memory_usage && !data.health.memory_usage.error) {
                updateProgressBar('memory', data.health.memory_usage.percentage, data.health.memory_usage.current);
            }
            
            // Update disk space progress bar
            if (data.health.disk_space && !data.health.disk_space.error) {
                updateProgressBar('disk', data.health.disk_space.percentage, data.health.disk_space.used);
            }
        })
        .catch(error => {
            console.error('Error refreshing data:', error);
            // Show error message to user
            const lastUpdateElement = document.getElementById('last-update');
            if (lastUpdateElement) {
                lastUpdateElement.textContent = 'Error: ' + error.message;
                lastUpdateElement.className = 'px-3 py-1 text-sm font-medium rounded-full bg-red-100 text-red-800';
            }
        });
}

function updateMetric(elementId, value) {
    const element = document.getElementById(elementId);
    if (element) {
        element.textContent = value ?? 'N/A';
    }
}

function updateProgressBar(type, percentage, value) {
    const fillId = type === 'memory' ? 'system-health-memory-progress' : 'system-health-disk-progress';
    const labelId = type === 'memory' ? 'system-health-memory-pct-label' : 'system-health-disk-pct-label';
    const fill = document.getElementById(fillId);
    const label = document.getElementById(labelId);
    if (fill) {
        fill.style.width = percentage + '%';
    }
    if (label) {
        label.textContent = 'ใช้ไป ' + percentage + '%';
    }
}

// ลิงก์เก่า #environment / #deploy-source ให้เปิดแท็บสภาพแวดล้อม
if (['#environment', '#deploy-source'].includes(window.location.hash)
    && !new URLSearchParams(window.location.search).has('tab')) {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', 'environment');
    window.location.replace(url.toString());
}

// Initialize everything when page loads
document.addEventListener('DOMContentLoaded', function() {
    try {
        initializeChart();
    } catch (error) {
        console.error('Error initializing chart:', error);
    }

    // Load initial data เฉพาะแท็บที่แสดงอยู่
    refreshVisibleData().catch(error => console.error('Error loading initial data:', error));

    // Start auto-refresh
    refreshInterval = setInterval(refreshVisibleData, 30000); // 30 seconds
});

// Stop auto-refresh when page is hidden
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        clearInterval(refreshInterval);
    } else {
        refreshInterval = setInterval(refreshVisibleData, 30000);
    }
});
</x-csp-script>
</x-layouts.app>
