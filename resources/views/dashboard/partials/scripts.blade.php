@php
    $buildChartSlice = function (string $period) use ($stats) {
        $slice = $stats[$period] ?? [];
        return [
            'completed' => (int) ($slice['completed'] ?? $stats['completed_'.$period] ?? ($period === 'today' ? ($stats['completed'] ?? 0) : 0)),
            'in_progress' => (int) ($slice['in_progress'] ?? $stats['in_progress_'.$period] ?? ($period === 'today' ? ($stats['in_progress'] ?? 0) : 0)),
            'pending_today' => (int) ($slice['pending'] ?? $stats['pending_'.$period] ?? ($period === 'today' ? ($stats['pending'] ?? $stats['pending_today'] ?? 0) : 0)),
            'overdue' => (int) ($slice['overdue'] ?? $stats['overdue_'.$period] ?? ($period === 'today' ? ($stats['overdue'] ?? 0) : 0)),
        ];
    };
    $chartDataJson = json_encode([
        'today' => $buildChartSlice('today'),
        'week' => $buildChartSlice('week'),
        'month' => $buildChartSlice('month'),
        'year' => $buildChartSlice('year'),
        'all' => $buildChartSlice('all'),
    ]);
    $weightTrendJson = json_encode(($executive['weight_trend'] ?? []));
    $revenueTrendJson = json_encode(($executive['revenue_trend'] ?? []));
    $hasTransportChart = in_array($dashboard->code ?? '', ['default', 'executive'], true);
    $hasWeightChart = ($dashboard->code ?? '') === 'executive' && !empty($executive['weight_trend']);
    $hasRevenueChart = ($dashboard->code ?? '') === 'executive'
        && !empty($executive['revenue_trend'])
        && collect($executive['revenue_trend'])->sum('net') > 0;
@endphp
<x-csp-script>
    const chartData = {!! $chartDataJson !!};
    const weightTrendData = {!! $weightTrendJson !!};
    const revenueTrendData = {!! $revenueTrendJson !!};
    const hasTransportChart = @json($hasTransportChart);
    const hasWeightChart = @json($hasWeightChart);
    const hasRevenueChart = @json($hasRevenueChart);
    const onlineUsersPollUrl = @json(route('dashboard.online-users'));

    let currentChart = null;
    let weightChart = null;
    let revenueChart = null;

    const chartLegendMeta = {
        labels: ['เสร็จสิ้น', 'กำลังดำเนินการ', 'รอดำเนินการ', 'คงค้าง'],
        colors: ['#10b981', '#3b82f6', '#f59e0b', '#ef4444'],
        keys: ['completed', 'in_progress', 'pending_today', 'overdue'],
    };

    function isDarkMode() {
        return document.documentElement.classList.contains('dark');
    }

    function chartUiColors() {
        const dark = isDarkMode();
        return { legend: dark ? '#e0e0e0' : '#374151', arcBorder: dark ? '#1e1e1e' : '#ffffff' };
    }

    function renderHtmlLegend(period) {
        const el = document.getElementById('transportStatusLegend');
        if (!el) return;
        const data = chartData[period] || chartData.today;
        const values = chartLegendMeta.keys.map((k) => data[k] ?? 0);
        const total = values.reduce((a, b) => a + b, 0);
        el.innerHTML = chartLegendMeta.labels.map((label, i) => {
            const value = values[i];
            const pct = total > 0 ? Math.round((value / total) * 100) : 0;
            const color = chartLegendMeta.colors[i];
            return `<div class="chart-html-legend__item"><span class="chart-html-legend__dot" style="background-color:${color}"></span><span class="chart-html-legend__text">${label}: ${value} รายการ (${pct}%)</span></div>`;
        }).join('');
    }

    function createChart(period) {
        const canvas = document.getElementById('transportStatusChart');
        if (!canvas || typeof Chart === 'undefined') return;
        const ui = chartUiColors();
        if (currentChart) currentChart.destroy();
        const data = chartData[period] || chartData.today;
        currentChart = new Chart(canvas.getContext('2d'), {
            type: 'pie',
            data: {
                labels: chartLegendMeta.labels,
                datasets: [{
                    data: chartLegendMeta.keys.map((k) => data[k] ?? 0),
                    backgroundColor: chartLegendMeta.colors,
                    borderColor: ui.arcBorder,
                    borderWidth: 2,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
            },
        });
        renderHtmlLegend(period);
    }

    function createRevenueChart() {
        const canvas = document.getElementById('executiveRevenueChart');
        if (!canvas || typeof Chart === 'undefined' || !revenueTrendData.length) return;
        if (revenueChart) revenueChart.destroy();
        revenueChart = new Chart(canvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: revenueTrendData.map((r) => r.date),
                datasets: [{
                    label: 'รายได้สุทธิ (บาท)',
                    data: revenueTrendData.map((r) => r.net),
                    borderColor: '#059669',
                    backgroundColor: 'rgba(5, 150, 105, 0.1)',
                    fill: true,
                    tension: 0.3,
                }],
            },
            options: { responsive: true, maintainAspectRatio: false },
        });
    }

    function createWeightChart() {
        const canvas = document.getElementById('executiveWeightChart');
        if (!canvas || typeof Chart === 'undefined' || !weightTrendData.length) return;
        if (weightChart) weightChart.destroy();
        weightChart = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: weightTrendData.map((r) => r.date),
                datasets: [{
                    label: 'น้ำหนัก (กก.)',
                    data: weightTrendData.map((r) => r.kg),
                    backgroundColor: '#3b82f6',
                }],
            },
            options: { responsive: true, maintainAspectRatio: false },
        });
    }

    function initializePeriodButtons() {
        document.querySelectorAll('.period-btn').forEach((button) => {
            button.addEventListener('click', function () {
                const period = this.getAttribute('data-period');
                document.querySelectorAll('.period-btn').forEach((btn) => {
                    btn.classList.remove('active', 'bg-blue-100', 'text-blue-800');
                    btn.classList.add('bg-gray-100', 'text-gray-600');
                });
                this.classList.add('active', 'bg-blue-100', 'text-blue-800');
                this.classList.remove('bg-gray-100', 'text-gray-600');
                createChart(period);
            });
        });
    }

    function initializeStatsCards() {
        document.querySelectorAll('.stats-card').forEach((card) => {
            card.addEventListener('click', function () {
                const filter = this.getAttribute('data-filter');
                const today = window.TesDate?.localTodayIso?.() || (function () {
                    const d = new Date();
                    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
                })();
                const params = new URLSearchParams();
                switch (filter) {
                    case 'pending':
                    case 'in_progress':
                    case 'completed':
                        params.set('start_date', today);
                        params.set('end_date', today);
                        params.set('status', filter === 'pending' ? 'pending' : filter);
                        break;
                    case 'overdue':
                        params.set('start_date', '2020-01-01');
                        params.set('end_date', window.TesDate?.localYesterdayIso?.() || (function () {
                            const d = new Date();
                            d.setDate(d.getDate() - 1);
                            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
                        })());
                        params.set('status', 'overdue');
                        break;
                    case 'vehicles_in_operation':
                        window.location.href = @json(route('factory-visits.index', ['date' => now()->format('Y-m-d')]));
                        return;
                }
                window.location.href = '/transactions' + (params.toString() ? '?' + params.toString() : '');
            });
        });
    }

    async function updateLiveUsers() {
        const webEl = document.getElementById('web-users-count');
        if (!webEl) return;
        try {
            const res = await fetch(onlineUsersPollUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const data = await res.json();
            const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val ?? 0; };
            set('web-users-count', data.web_users);
            set('mobile-users-count', data.mobile_users);
            set('total-users-count', data.total_users);
            set('portal-customers-count', data.portal_customers);
            set('portal-hospitals-count', data.portal_hospitals);
            set('portal-sessions-count', data.portal_sessions);
            set('last-updated', data.time_th);
        } catch (e) { /* ignore */ }
    }

    function startDashboardClock() {
        const tz = 'Asia/Bangkok';
        const timeFmt = new Intl.DateTimeFormat('th-TH', { timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' });
        const dateFmt = new Intl.DateTimeFormat('th-TH-u-ca-buddhist', { timeZone: tz, weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' });
        const tick = () => {
            const now = new Date();
            const t = document.getElementById('dashboard-current-time');
            const d = document.getElementById('dashboard-current-date');
            if (t) t.textContent = timeFmt.format(now);
            if (d) d.textContent = dateFmt.format(now);
        };
        tick();
        setInterval(tick, 1000);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const bootCharts = () => {
            if ((hasTransportChart || hasRevenueChart || hasWeightChart) && typeof Chart === 'undefined') {
                document.addEventListener('tes:chart-ready', bootCharts, { once: true });
                return;
            }
            if (hasTransportChart) {
                createChart(@json($period ?? 'today'));
                initializePeriodButtons();
            }
            if (hasRevenueChart) createRevenueChart();
            if (hasWeightChart) createWeightChart();
        };
        bootCharts();
        initializeStatsCards();
        startDashboardClock();
        if (document.getElementById('web-users-count')) {
            updateLiveUsers();
            setInterval(updateLiveUsers, 30000);
        }
    });
</x-csp-script>
