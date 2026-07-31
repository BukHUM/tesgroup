@extends('layouts.app')

@section('title', 'รายงาน - TES Group')

@section('content')
@php
    $dash = $dashboard ?? [];
    $kpis = $dash['kpis'] ?? [];
    $catalog = $catalog ?? [];
@endphp
<div class="p-6 space-y-8">
    <div class="tes-page-header">
        <h2 class="text-2xl font-bold text-gray-900 mb-1">รายงาน</h2>
        <p class="text-gray-600 text-sm mb-3">เลือกประเภทรายงาน หรือดูภาพรวมผู้บริหาร 30 วันล่าสุด</p>
        @include('partials.reports-nav-bar', [
            'catalog' => $catalog,
            'activeReportId' => null,
        ])
    </div>

    {{-- Executive KPIs --}}
    <section aria-labelledby="exec-heading">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h3 id="exec-heading" class="text-lg font-semibold text-gray-900">แดชบอร์ดผู้บริหาร</h3>
            <span class="text-xs text-gray-500">ช่วง {{ $dash['period_label'] ?? '—' }}</span>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500 mb-1">รายการเก็บขน</p>
                <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ number_format((int) ($kpis['transactions'] ?? 0)) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500 mb-1">น้ำหนักมูลฝอย (กก.)</p>
                <p class="text-2xl font-bold text-indigo-700 tabular-nums">{{ number_format((float) ($kpis['waste_kg'] ?? 0), 1) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500 mb-1">จำนวนถัง</p>
                <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ number_format((int) ($kpis['tanks'] ?? 0)) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500 mb-1">โรงพยาบาล</p>
                <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ number_format((int) ($kpis['hospitals'] ?? 0)) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500 mb-1">ยืนยันลูกค้าแล้ว</p>
                <p class="text-2xl font-bold text-emerald-700 tabular-nums">{{ number_format((int) ($kpis['confirmed'] ?? 0)) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500 mb-1">อัตราเสร็จสิ้น</p>
                <p class="text-2xl font-bold text-blue-700 tabular-nums">{{ number_format((float) ($kpis['completion_pct'] ?? 0), 1) }}%</p>
            </div>
        </div>
    </section>

    {{-- Charts --}}
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-4" aria-label="กราฟสรุป">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 lg:col-span-1">
            <div class="px-5 py-3 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-900">สถานะการเก็บขน</h3>
                <p class="text-xs text-gray-500">สัดส่วนรายการในช่วง 30 วัน</p>
            </div>
            <div class="p-4 h-64 relative">
                <canvas id="hubStatusChart" aria-label="กราฟสถานะ"></canvas>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 lg:col-span-1">
            <div class="px-5 py-3 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-900">น้ำหนักตามประเภทมูลฝอย</h3>
                <p class="text-xs text-gray-500">กิโลกรัม (Top ประเภท)</p>
            </div>
            <div class="p-4 h-64 relative">
                <canvas id="hubWasteChart" aria-label="กราฟประเภทมูลฝอย"></canvas>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 lg:col-span-1">
            <div class="px-5 py-3 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-900">แนวโน้มรายวัน</h3>
                <p class="text-xs text-gray-500">จำนวนรายการ vs น้ำหนัก (กก.)</p>
            </div>
            <div class="p-4 h-64 relative">
                <canvas id="hubDailyChart" aria-label="กราฟแนวโน้มรายวัน"></canvas>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
@include('partials.chart-js')
<script>
(function () {
    const dashboard = @json($dash);
    const status = dashboard.status_chart || { labels: [], values: [], colors: [] };
    const waste = dashboard.waste_chart || { labels: [], values: [], colors: [] };
    const daily = dashboard.daily_chart || { labels: [], txn_counts: [], weights: [] };

    function emptyMsg(ctx, text) {
        const parent = ctx.canvas.parentNode;
        if (!parent.querySelector('.chart-empty')) {
            const el = document.createElement('div');
            el.className = 'chart-empty absolute inset-0 flex items-center justify-center text-sm text-gray-400 pointer-events-none';
            el.textContent = text;
            parent.style.position = 'relative';
            parent.appendChild(el);
        }
    }

    function whenChartReady(fn) {
        if (typeof Chart !== 'undefined') {
            fn();
            return;
        }
        document.addEventListener('tes:chart-ready', fn, { once: true });
    }

    document.addEventListener('DOMContentLoaded', function () {
        whenChartReady(function () {
        if (typeof Chart === 'undefined') return;

        const statusSum = (status.values || []).reduce((a, b) => a + Number(b), 0);
        const statusCtx = document.getElementById('hubStatusChart');
        if (statusCtx) {
            if (statusSum <= 0) {
                emptyMsg(statusCtx.getContext('2d'), 'ยังไม่มีข้อมูลในช่วงนี้');
            } else {
                new Chart(statusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: status.labels,
                        datasets: [{ data: status.values, backgroundColor: status.colors, borderWidth: 2, borderColor: '#fff' }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
                    }
                });
            }
        }

        const wasteCtx = document.getElementById('hubWasteChart');
        if (wasteCtx) {
            if (!(waste.values || []).length) {
                emptyMsg(wasteCtx.getContext('2d'), 'ยังไม่มีข้อมูลน้ำหนัก');
            } else {
                new Chart(wasteCtx, {
                    type: 'pie',
                    data: {
                        labels: waste.labels,
                        datasets: [{ data: waste.values, backgroundColor: waste.colors, borderWidth: 2, borderColor: '#fff' }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                            tooltip: {
                                callbacks: {
                                    label: (c) => `${c.label}: ${Number(c.raw).toLocaleString('th-TH', { maximumFractionDigits: 1 })} กก.`
                                }
                            }
                        }
                    }
                });
            }
        }

        const dailyCtx = document.getElementById('hubDailyChart');
        if (dailyCtx) {
            new Chart(dailyCtx, {
                type: 'bar',
                data: {
                    labels: daily.labels,
                    datasets: [
                        {
                            type: 'bar',
                            label: 'รายการ',
                            data: daily.txn_counts,
                            backgroundColor: 'rgba(99, 102, 241, 0.55)',
                            borderRadius: 3,
                            yAxisID: 'y',
                            order: 2
                        },
                        {
                            type: 'line',
                            label: 'น้ำหนัก (กก.)',
                            data: daily.weights,
                            borderColor: '#0ea5e9',
                            tension: 0.3,
                            fill: false,
                            yAxisID: 'y1',
                            order: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                    scales: {
                        y: { beginAtZero: true, position: 'left', ticks: { precision: 0 } },
                        y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } },
                        x: { ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10, font: { size: 10 } } }
                    }
                }
            });
        }
        });
    });
})();
</script>
@endpush
