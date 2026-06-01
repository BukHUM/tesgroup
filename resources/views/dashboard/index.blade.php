@extends('layouts.app')

@section('title', 'แดชบอร์ด - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <h2 class="text-2xl font-bold text-gray-900 mb-2">แดชบอร์ด</h2>
            <p class="text-gray-600">ระบบจัดการการขนส่งขยะติดเชื้อและขยะอันตราย</p>
        </div>
        <div class="tes-dashboard-clock tes-card flex w-full items-center gap-3 bg-white p-6 sm:w-auto sm:shrink-0 sm:self-start sm:p-4 sm:py-3" aria-live="polite" aria-atomic="true">
            <div class="tes-dashboard-clock__icon w-11 h-11 rounded-lg flex items-center justify-center shrink-0">
                <i class="fas fa-clock text-lg"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 mb-0.5">เวลาปัจจุบัน</p>
                <p id="dashboard-current-time" class="text-xl font-bold text-gray-900 tabular-nums leading-tight tracking-tight">{{ now()->format('H:i:s') }}</p>
                <p id="dashboard-current-date" class="text-xs text-gray-500 mt-0.5">@date(now())</p>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- ขยะที่จะต้องขนวันนี้ -->
        <div class="tes-card bg-white p-6 cursor-pointer stats-card" data-filter="pending">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ขยะที่จะต้องขนวันนี้</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['pending_today'] ?? 23 }}</p>
                    <p class="text-xs text-gray-500 mt-1">รายการ</p>
                </div>
                <div class="w-12 h-12 bg-warning-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-warning-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-warning-600">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                <span>รอการขนส่ง</span>
            </div>
        </div>

        <!-- ขยะที่ขนเสร็จแล้ว -->
        <div class="tes-card bg-white p-6 cursor-pointer stats-card" data-filter="completed">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ขยะที่ขนเสร็จแล้ว</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['completed'] ?? 18 }}</p>
                    <p class="text-xs text-gray-500 mt-1">รายการ</p>
                </div>
                <div class="w-12 h-12 bg-success-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-success-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-success-600">
                <i class="fas fa-arrow-up mr-1"></i>
                <span>{{ $stats['completion_rate'] ?? 78 }}% เสร็จสิ้น</span>
            </div>
        </div>

        <!-- ขยะที่กำลังขน -->
        <div class="tes-card bg-white p-6 cursor-pointer stats-card" data-filter="in_progress">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ขยะที่กำลังขน</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['in_progress'] ?? 5 }}</p>
                    <p class="text-xs text-gray-500 mt-1">รายการ</p>
                </div>
                <div class="w-12 h-12 bg-info-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-truck text-info-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-info-600">
                <i class="fas fa-spinner mr-1"></i>
                <span>กำลังดำเนินการ</span>
            </div>
        </div>

        <!-- ขยะคงค้างทั้งหมด -->
        <div class="tes-card bg-white p-6 cursor-pointer stats-card" data-filter="overdue">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ขยะคงค้างทั้งหมด</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['overdue'] ?? 7 }}</p>
                    <p class="text-xs text-gray-500 mt-1">รายการ</p>
                </div>
                <div class="w-12 h-12 bg-error-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-exclamation-circle text-error-600 text-xl"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-sm text-error-600">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                <span>ต้องเร่งดำเนินการ</span>
            </div>
        </div>
    </div>

    <!-- Charts and Quick Actions Section -->
    <div class="mb-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Pie Chart Section -->
            <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">สถานะการขนส่ง</h3>
                        <div class="flex space-x-2">
                            <button class="px-3 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800 hover:bg-blue-200 transition-colors period-btn active" data-period="today">
                                วันนี้
                            </button>
                            <button class="px-3 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors period-btn" data-period="week">
                                สัปดาห์นี้
                            </button>
                            <button class="px-3 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors period-btn" data-period="month">
                                เดือนนี้
                            </button>
                            <button class="px-3 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors period-btn" data-period="year">
                                ปีนี้
                            </button>
                            <button class="px-3 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors period-btn" data-period="all">
                                ทั้งหมด
                            </button>
                        </div>
                    </div>
                </div>
                <div class="p-6">
                    <!-- Pie Chart for Transport Status -->
                    <div>
                        <h4 class="text-sm font-medium text-gray-700 mb-3">สถิติการเก็บขน</h4>
                        <div class="relative h-80 chart-container chart-hover-effect">
                            <canvas id="transportStatusChart"></canvas>
                        </div>
                        <div id="transportStatusLegend" class="chart-html-legend mt-4" aria-live="polite"></div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions Section -->
            <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">การดำเนินการด่วน</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 gap-4">
                        <a href="{{ route('transactions.create') }}" class="dashboard-quick-action flex items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors">
                            <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-plus-circle text-green-600"></i>
                            </div>
                            <div>
                                <p class="font-medium text-gray-900">เพิ่มรายการเก็บขน</p>
                                <p class="text-sm text-gray-600">บันทึกรายการขนส่งใหม่</p>
                            </div>
                        </a>
                        
                        <a href="{{ route('tanks.create') }}" class="dashboard-quick-action flex items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors">
                            <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-drum text-purple-600"></i>
                            </div>
                            <div>
                                <p class="font-medium text-gray-900">เพิ่มถังขยะ</p>
                                <p class="text-sm text-gray-600">สร้างถังและ QR Code (BIN)</p>
                            </div>
                        </a>
                        
                        <a href="{{ route('users.create') }}" class="dashboard-quick-action flex items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-user-plus text-blue-600"></i>
                            </div>
                            <div>
                                <p class="font-medium text-gray-900">เพิ่มข้อมูลพนักงาน</p>
                                <p class="text-sm text-gray-600">เพิ่มพนักงานขับรถใหม่</p>
                            </div>
                        </a>
                        
                        <a href="{{ route('reports.index') }}" class="dashboard-quick-action flex items-center p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors">
                            <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-chart-bar text-orange-600"></i>
                            </div>
                            <div>
                                <p class="font-medium text-gray-900">ดูรายงาน</p>
                                <p class="text-sm text-gray-600">สถิติขยะติดเชื้อ</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity and Live Users -->
    <div class="mb-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Recent Activity -->
            <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">กิจกรรมล่าสุด</h3>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @forelse($recent_activities ?? [] as $activity)
                        <div class="flex items-start space-x-3">
                            <div class="w-8 h-8 bg-{{ $activity['color'] }}-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-{{ $activity['icon'] }} text-{{ $activity['color'] }}-600 text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm text-gray-900">{{ $activity['description'] }}</p>
                                <p class="text-xs text-gray-500">{{ $activity['details'] }}</p>
                            </div>
                        </div>
                        @empty
                        <div class="flex items-start space-x-3">
                            <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-check-circle text-green-600 text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm text-gray-900">ขนส่งขยะติดเชื้อจาก รพ.กรุงเทพ สำเร็จ</p>
                                <p class="text-xs text-gray-500">น้ำหนัก: 45 กก. • 2 ชั่วโมงที่แล้ว</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3">
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-truck text-blue-600 text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm text-gray-900">กำลังขนส่งขยะอันตรายจาก รพ.สมิติเวช</p>
                                <p class="text-xs text-gray-500">น้ำหนัก: 32 กก. • 4 ชั่วโมงที่แล้ว</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-3">
                            <div class="w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-exclamation-triangle text-yellow-600 text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm text-gray-900">แจ้งเตือน: ขยะติดเชื้อจาก รพ.บำรุงราษฎร์ รอการขนส่ง</p>
                                <p class="text-xs text-gray-500">น้ำหนัก: 28 กก. • 6 ชั่วโมงที่แล้ว</p>
                            </div>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Live Users Statistics -->
            @php
                $onlineDetailUrl = route('dashboard.online-users.detail');
            @endphp
            <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">ผู้ใช้งานออนไลน์</h3>
                        <div class="flex items-center space-x-2">
                            <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                            <span class="text-xs text-gray-500">Live</span>
                        </div>
                    </div>
                    <a href="{{ $onlineDetailUrl }}" class="mt-3 inline-flex items-center text-sm font-medium text-primary-600 hover:text-primary-800 hover:underline">
                        <i class="fas fa-list-ul mr-2"></i>ดูรายละเอียดผู้ใช้ออนไลน์
                    </a>
                </div>
                <div class="p-6">
                    <div class="space-y-6">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">ระบบพนักงาน (WTMS)</p>

                        <!-- Web Users -->
                        <a href="{{ $onlineDetailUrl }}?focus=web#section-web" class="flex items-center justify-between p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors group">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center group-hover:bg-blue-200">
                                    <i class="fas fa-desktop text-blue-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900">ผู้ใช้งานเว็บ</p>
                                    <p class="text-xs text-gray-500">เข้าสู่ระบบผ่านเว็บไซต์</p>
                                </div>
                            </div>
                            <div class="text-right flex items-center gap-3">
                                <div>
                                    <p class="text-2xl font-bold text-blue-600" id="web-users-count">{{ $live_stats['web_users'] ?? 0 }}</p>
                                    <p class="text-xs text-gray-500">คน</p>
                                </div>
                                <i class="fas fa-chevron-right text-blue-300 text-sm"></i>
                            </div>
                        </a>

                        <!-- Mobile Users -->
                        <a href="{{ $onlineDetailUrl }}?focus=mobile#section-mobile" class="flex items-center justify-between p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors group">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center group-hover:bg-green-200">
                                    <i class="fas fa-mobile-alt text-green-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900">ผู้ใช้งานมือถือ</p>
                                    <p class="text-xs text-gray-500">เข้าสู่ระบบผ่านแอปมือถือ</p>
                                </div>
                            </div>
                            <div class="text-right flex items-center gap-3">
                                <div>
                                    <p class="text-2xl font-bold text-green-600" id="mobile-users-count">{{ $live_stats['mobile_users'] ?? 0 }}</p>
                                    <p class="text-xs text-gray-500">คน</p>
                                </div>
                                <i class="fas fa-chevron-right text-green-300 text-sm"></i>
                            </div>
                        </a>

                        <!-- Total Users -->
                        <a href="{{ $onlineDetailUrl }}" class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors group">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center group-hover:bg-gray-200">
                                    <i class="fas fa-users text-gray-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900">รวมพนักงาน</p>
                                    <p class="text-xs text-gray-500">เว็บ + แอปมือถือ (อาจนับซ้ำถ้าใช้ทั้งสองช่องทาง)</p>
                                </div>
                            </div>
                            <div class="text-right flex items-center gap-3">
                                <div>
                                    <p class="text-2xl font-bold text-gray-700" id="total-users-count">{{ $live_stats['total_users'] ?? 0 }}</p>
                                    <p class="text-xs text-gray-500">คน</p>
                                </div>
                                <i class="fas fa-chevron-right text-gray-300 text-sm"></i>
                            </div>
                        </a>

                        <div class="border-t border-gray-200 pt-5 space-y-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">พอร์ทัลลูกค้า</p>
                                <p class="text-xs text-gray-500 mt-0.5">ลูกค้าโรงพยาบาล (LINE / อีเมล) — แยกจากบัญชีพนักงาน</p>
                            </div>

                            @if(!($live_stats['available'] ?? true))
                                <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                                    รัน <code class="bg-amber-100 px-1 rounded">php artisan migrate</code> เพื่อสร้างตารางติดตามพอร์ทัลลูกค้า
                                </p>
                            @endif

                            <a href="{{ $onlineDetailUrl }}?focus=portal#section-portal"
                               class="flex items-center justify-between p-4 bg-violet-50 rounded-lg hover:bg-violet-100 transition-colors group">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-violet-100 rounded-lg flex items-center justify-center group-hover:bg-violet-200">
                                        <i class="fab fa-line text-violet-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">ลูกค้าออนไลน์</p>
                                        <p class="text-xs text-gray-500">ใช้พอร์ทัล TES อยู่ขณะนี้</p>
                                    </div>
                                </div>
                                <div class="text-right flex items-center gap-3">
                                    <div>
                                        <p class="text-2xl font-bold text-violet-600" id="portal-customers-count">{{ $live_stats['portal_customers'] ?? 0 }}</p>
                                        <p class="text-xs text-gray-500">คน</p>
                                    </div>
                                    <i class="fas fa-chevron-right text-violet-300 text-sm"></i>
                                </div>
                            </a>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="p-3 rounded-lg bg-violet-50/60 border border-violet-100">
                                    <p class="text-xs text-gray-600">รพ. ที่มีผู้ใช้</p>
                                    <p class="text-xl font-bold text-violet-700 tabular-nums" id="portal-hospitals-count">{{ $live_stats['portal_hospitals'] ?? 0 }}</p>
                                </div>
                                <div class="p-3 rounded-lg bg-violet-50/60 border border-violet-100">
                                    <p class="text-xs text-gray-600">เซสชันพอร์ทัล</p>
                                    <p class="text-xl font-bold text-violet-700 tabular-nums" id="portal-sessions-count">{{ $live_stats['portal_sessions'] ?? 0 }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Last Updated -->
                        <div class="text-center">
                            <p class="text-xs text-gray-400">
                                <i class="fas fa-clock mr-1"></i>
                                อัปเดตล่าสุด: <span id="last-updated">{{ $live_stats['time_th'] ?? now()->format('H:i:s') }}</span>
                            </p>
                            <p class="text-xs text-gray-400 mt-1">คลิกการ์ดเพื่อดูรายชื่อ · พนักงาน = เว็บ/แอป · ลูกค้า = พอร์ทัล</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
    // Chart data for different periods
    const chartData = {
        today: {
            completed: {{ $stats['completed'] ?? 18 }},
            in_progress: {{ $stats['in_progress'] ?? 5 }},
            pending_today: {{ $stats['pending_today'] ?? 23 }},
            overdue: {{ $stats['overdue'] ?? 0 }}
        },
        week: {
            completed: {{ $stats['completed_week'] ?? 45 }},
            in_progress: {{ $stats['in_progress_week'] ?? 12 }},
            pending_today: {{ $stats['pending_week'] ?? 38 }},
            overdue: {{ $stats['overdue_week'] ?? 15 }}
        },
        month: {
            completed: {{ $stats['completed_month'] ?? 180 }},
            in_progress: {{ $stats['in_progress_month'] ?? 25 }},
            pending_today: {{ $stats['pending_month'] ?? 45 }},
            overdue: {{ $stats['overdue_month'] ?? 30 }}
        },
        year: {
            completed: {{ $stats['completed_year'] ?? 1200 }},
            in_progress: {{ $stats['in_progress_year'] ?? 80 }},
            pending_today: {{ $stats['pending_year'] ?? 120 }},
            overdue: {{ $stats['overdue_year'] ?? 95 }}
        },
        all: {
            completed: {{ $stats['completed_all'] ?? 2500 }},
            in_progress: {{ $stats['in_progress_all'] ?? 150 }},
            pending_today: {{ $stats['pending_all'] ?? 200 }},
            overdue: {{ $stats['overdue_all'] ?? 180 }}
        }
    };

    let currentChart = null;
    /* ===== CHARTS INITIALIZATION ===== */
    function initializeCharts() {
        createChart('today');
    }

    function isDarkMode() {
        return document.documentElement.classList.contains('dark');
    }

    function chartUiColors() {
        const dark = isDarkMode();
        return {
            legend: dark ? '#e0e0e0' : '#374151',
            arcBorder: dark ? '#1e1e1e' : '#ffffff',
        };
    }

    const chartLegendMeta = {
        labels: ['เสร็จสิ้น', 'กำลังขนส่ง', 'รอการขนส่ง', 'คงค้าง'],
        colors: ['#10b981', '#3b82f6', '#f59e0b', '#ef4444'],
        keys: ['completed', 'in_progress', 'pending_today', 'overdue'],
    };

    function renderHtmlLegend(period) {
        const el = document.getElementById('transportStatusLegend');
        if (!el) return;

        const data = chartData[period];
        const values = chartLegendMeta.keys.map((k) => data[k] ?? 0);
        const total = values.reduce((a, b) => a + b, 0);

        el.innerHTML = chartLegendMeta.labels.map((label, i) => {
            const value = values[i];
            const pct = total > 0 ? Math.round((value / total) * 100) : 0;
            const color = chartLegendMeta.colors[i];
            return (
                '<div class="chart-html-legend__item">' +
                `<span class="chart-html-legend__dot" style="background-color:${color}"></span>` +
                `<span class="chart-html-legend__text">${label}: ${value} รายการ (${pct}%)</span>` +
                '</div>'
            );
        }).join('');
    }

    function createChart(period) {
        const transportStatusCtx = document.getElementById('transportStatusChart').getContext('2d');
        const ui = chartUiColors();

        // บังคับสี default ของ Chart.js ให้ตรงธีม (legend อ่านค่านี้เมื่อใช้ generateLabels)
        if (typeof Chart !== 'undefined') {
            Chart.defaults.color = ui.legend;
            Chart.defaults.borderColor = ui.arcBorder;
        }

        // Destroy existing chart if it exists
        if (currentChart) {
            currentChart.destroy();
        }

        const data = chartData[period];
        currentChart = new Chart(transportStatusCtx, {
            type: 'pie',
            data: {
                labels: ['เสร็จสิ้น', 'กำลังขนส่ง', 'รอการขนส่ง', 'คงค้าง'],
                datasets: [{
                    data: [
                        data.completed,
                        data.in_progress,
                        data.pending_today,
                        data.overdue
                    ],
                    backgroundColor: [
                        '#10b981', // green-500
                        '#3b82f6', // blue-500
                        '#f59e0b', // yellow-500
                        '#ef4444'  // red-500
                    ],
                    hoverBackgroundColor: [
                        '#059669', // green-600 (darker on hover)
                        '#2563eb', // blue-600 (darker on hover)
                        '#d97706', // yellow-600 (darker on hover)
                        '#dc2626'  // red-600 (darker on hover)
                    ],
                    borderColor: ui.arcBorder,
                    borderWidth: 3,
                    hoverBorderWidth: 4,
                }]
            },
            options: {
                color: ui.legend,
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1200,
                    easing: 'easeInOutQuart',
                    animateRotate: true,
                    animateScale: true,
                },
                hover: {
                    animationDuration: 300,
                    onHover: (event, activeElements) => {
                        event.native.target.style.cursor = activeElements.length > 0 ? 'pointer' : 'default';
                    }
                },
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        backgroundColor: 'rgba(31, 41, 55, 0.95)',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff',
                        borderColor: '#374151',
                        borderWidth: 1,
                        cornerRadius: 8,
                        displayColors: true,
                        padding: 12,
                        titleFont: {
                            family: 'Prompt',
                            size: 14,
                            weight: '600'
                        },
                        bodyFont: {
                            family: 'Prompt',
                            size: 13
                        },
                        callbacks: {
                            title: function(context) {
                                return context[0].label;
                            },
                            label: function(context) {
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                return `${value} รายการ (${percentage}%)`;
                            },
                            afterLabel: function(context) {
                                const labels = ['เสร็จสิ้น', 'กำลังขนส่ง', 'รอการขนส่ง', 'คงค้าง'];
                                const descriptions = [
                                    'การขนส่งที่เสร็จสิ้นแล้ว',
                                    'การขนส่งที่กำลังดำเนินการ',
                                    'การขนส่งที่รอการดำเนินการ',
                                    'การขนส่งที่เกินกำหนด'
                                ];
                                return descriptions[context.dataIndex];
                            }
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'point'
                },
                elements: {
                    arc: {
                        borderWidth: 3,
                        borderColor: ui.arcBorder
                    }
                }
            }
        });

        renderHtmlLegend(period);
    }

    window.addEventListener('tes-theme-change', () => {
        const active = document.querySelector('.period-btn.active');
        const period = active ? active.getAttribute('data-period') : 'today';
        createChart(period);
    });

    /* ===== PERIOD SELECTION HANDLERS ===== */
    function initializePeriodButtons() {
        const periodButtons = document.querySelectorAll('.period-btn');
        
        periodButtons.forEach(button => {
            button.addEventListener('click', function() {
                const period = this.getAttribute('data-period');
                
                // Update active button
                periodButtons.forEach(btn => {
                    btn.classList.remove('active');
                    btn.classList.add('bg-gray-100', 'text-gray-600');
                    btn.classList.remove('bg-blue-100', 'text-blue-800');
                });
                
                this.classList.add('active');
                this.classList.remove('bg-gray-100', 'text-gray-600');
                this.classList.add('bg-blue-100', 'text-blue-800');
                
                // Update chart
                createChart(period);
            });
        });
    }

    /* ===== CHART INTERACTIVE EFFECTS ===== */
    function addChartInteractivity() {
        const chartContainer = document.querySelector('.chart-container');
        const canvas = document.getElementById('transportStatusChart');
        
        if (chartContainer && canvas) {
            // Add click effect
            canvas.addEventListener('click', function(event) {
                chartContainer.style.transform = 'translateY(-2px) scale(1.02)';
                setTimeout(() => {
                    chartContainer.style.transform = 'translateY(-2px)';
                }, 150);
            });
            
            // Add hover sound effect (optional)
            canvas.addEventListener('mouseenter', function() {
                chartContainer.classList.add('chart-hover-effect');
            });
            
            canvas.addEventListener('mouseleave', function() {
                chartContainer.classList.remove('chart-hover-effect');
            });
        }
    }

    /* ===== CHART ANIMATION ENHANCEMENTS ===== */
    function enhanceChartAnimations() {
        // Add staggered animation to chart bars
        const chartContainer = document.querySelector('.chart-container');
        if (chartContainer) {
            chartContainer.style.opacity = '0';
            chartContainer.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                chartContainer.style.transition = 'all 0.8s ease-out';
                chartContainer.style.opacity = '1';
                chartContainer.style.transform = 'translateY(0)';
            }, 300);
        }
    }

    /* ===== STATS CARDS CLICK HANDLERS ===== */
    function initializeStatsCards() {
        const statsCards = document.querySelectorAll('.stats-card');
        
        statsCards.forEach(card => {
            card.addEventListener('click', function() {
                const filter = this.getAttribute('data-filter');
                const today = new Date().toISOString().split('T')[0];
                
                // Build URL with appropriate filters
                let url = '/transactions';
                let params = new URLSearchParams();
                
                switch(filter) {
                    case 'pending':
                        params.set('start_date', today);
                        params.set('end_date', today);
                        params.set('status', 'pending');
                        break;
                    case 'in_progress':
                        params.set('start_date', today);
                        params.set('end_date', today);
                        params.set('status', 'in_progress');
                        break;
                    case 'completed':
                        params.set('start_date', today);
                        params.set('end_date', today);
                        params.set('status', 'completed');
                        break;
                    case 'overdue':
                        // For overdue, show all dates before today
                        params.set('start_date', '2020-01-01'); // Start from beginning
                        params.set('end_date', new Date(Date.now() - 24*60*60*1000).toISOString().split('T')[0]); // Yesterday
                        params.set('status', 'overdue');
                        break;
                }
                
                if (params.toString()) {
                    url += '?' + params.toString();
                }
                
                // Navigate to transactions page with filters
                window.location.href = url;
            });
            
            // Add hover effect
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
                this.style.boxShadow = '0 10px 25px rgba(0,0,0,0.1)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '';
            });
        });
    }

    const onlineUsersPollUrl = @json(route('dashboard.online-users'));

    /* ===== LIVE USERS UPDATE (ข้อมูลจริงจากเซิร์ฟเวอร์) ===== */
    async function updateLiveUsers() {
        const webEl = document.getElementById('web-users-count');
        const mobileEl = document.getElementById('mobile-users-count');
        const totalEl = document.getElementById('total-users-count');
        const timeEl = document.getElementById('last-updated');
        if (!webEl || !mobileEl || !totalEl || !timeEl) {
            return;
        }
        try {
            const res = await fetch(onlineUsersPollUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) {
                return;
            }
            const data = await res.json();
            webEl.textContent = data.web_users ?? 0;
            mobileEl.textContent = data.mobile_users ?? 0;
            totalEl.textContent = data.total_users ?? ((data.web_users ?? 0) + (data.mobile_users ?? 0));
            const portalCustomers = document.getElementById('portal-customers-count');
            const portalHospitals = document.getElementById('portal-hospitals-count');
            const portalSessions = document.getElementById('portal-sessions-count');
            if (portalCustomers) portalCustomers.textContent = data.portal_customers ?? 0;
            if (portalHospitals) portalHospitals.textContent = data.portal_hospitals ?? 0;
            if (portalSessions) portalSessions.textContent = data.portal_sessions ?? 0;
            if (data.time_th) {
                timeEl.textContent = data.time_th;
            }
        } catch (e) {
            /* เงียบไว้ — ไม่รบกวน UX ถ้าเครือข่ายขัดข้อง */
        }
    }

    function startLiveUpdates() {
        setInterval(updateLiveUsers, 30000);
        updateLiveUsers();
    }

    /* ===== DASHBOARD CLOCK (เวลาปัจจุบัน) ===== */
    const dashboardClockTimeZone = 'Asia/Bangkok';
    const dashboardTimeFormatter = new Intl.DateTimeFormat('th-TH', {
        timeZone: dashboardClockTimeZone,
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hourCycle: 'h23',
    });
    const dashboardDateFormatter = new Intl.DateTimeFormat('th-TH-u-ca-buddhist', {
        timeZone: dashboardClockTimeZone,
        weekday: 'long',
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });

    function updateDashboardClock() {
        const timeEl = document.getElementById('dashboard-current-time');
        const dateEl = document.getElementById('dashboard-current-date');
        if (!timeEl || !dateEl) {
            return;
        }
        const now = new Date();
        timeEl.textContent = dashboardTimeFormatter.format(now);
        dateEl.textContent = dashboardDateFormatter.format(now);
    }

    function startDashboardClock() {
        updateDashboardClock();
        setInterval(updateDashboardClock, 1000);
    }

    /* ===== PAGE INITIALIZATION ===== */
    document.addEventListener('DOMContentLoaded', function() {
        initializeCharts();
        addChartInteractivity();
        enhanceChartAnimations();
        initializeStatsCards();
        initializePeriodButtons();
        startDashboardClock();
        startLiveUpdates();
    });
</script>
@endpush
