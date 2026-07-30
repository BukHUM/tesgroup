@extends('layouts.app')

@section('title', 'รายงาน - TES Group')

@section('content')
@php
    $dash = $dashboard ?? [];
    $kpis = $dash['kpis'] ?? [];
    $accentMap = [
        'indigo' => ['bg' => 'bg-indigo-50', 'icon' => 'text-indigo-600', 'btn' => 'bg-indigo-600 hover:bg-indigo-700', 'ring' => 'focus:ring-indigo-500', 'border' => 'border-indigo-100'],
        'violet' => ['bg' => 'bg-violet-50', 'icon' => 'text-violet-600', 'btn' => 'bg-violet-600 hover:bg-violet-700', 'ring' => 'focus:ring-violet-500', 'border' => 'border-violet-100'],
        'fuchsia' => ['bg' => 'bg-fuchsia-50', 'icon' => 'text-fuchsia-600', 'btn' => 'bg-fuchsia-600 hover:bg-fuchsia-700', 'ring' => 'focus:ring-fuchsia-500', 'border' => 'border-fuchsia-100'],
        'sky' => ['bg' => 'bg-sky-50', 'icon' => 'text-sky-600', 'btn' => 'bg-sky-600 hover:bg-sky-700', 'ring' => 'focus:ring-sky-500', 'border' => 'border-sky-100'],
        'amber' => ['bg' => 'bg-amber-50', 'icon' => 'text-amber-600', 'btn' => 'bg-amber-600 hover:bg-amber-700', 'ring' => 'focus:ring-amber-500', 'border' => 'border-amber-100'],
        'blue' => ['bg' => 'bg-blue-50', 'icon' => 'text-blue-600', 'btn' => 'bg-blue-600 hover:bg-blue-700', 'ring' => 'focus:ring-blue-500', 'border' => 'border-blue-100'],
        'emerald' => ['bg' => 'bg-emerald-50', 'icon' => 'text-emerald-600', 'btn' => 'bg-emerald-600 hover:bg-emerald-700', 'ring' => 'focus:ring-emerald-500', 'border' => 'border-emerald-100'],
        'rose' => ['bg' => 'bg-rose-50', 'icon' => 'text-rose-600', 'btn' => 'bg-rose-600 hover:bg-rose-700', 'ring' => 'focus:ring-rose-500', 'border' => 'border-rose-100'],
        'purple' => ['bg' => 'bg-purple-50', 'icon' => 'text-purple-600', 'btn' => 'bg-purple-600 hover:bg-purple-700', 'ring' => 'focus:ring-purple-500', 'border' => 'border-purple-100'],
        'cyan' => ['bg' => 'bg-cyan-50', 'icon' => 'text-cyan-600', 'btn' => 'bg-cyan-600 hover:bg-cyan-700', 'ring' => 'focus:ring-cyan-500', 'border' => 'border-cyan-100'],
    ];
@endphp
<div class="p-6 space-y-8">
    <div class="tes-page-header flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-1">รายงาน</h2>
            <p class="text-gray-600 text-sm">เลือกประเภทรายงาน หรือดูภาพรวมผู้บริหาร 30 วันล่าสุด</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="#report-catalog" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-list mr-2 text-gray-400"></i>รายการรายงาน
            </a>
            <a href="{{ route('reports.collection-weights', ['report' => 'weight', 'mode' => 'summary']) }}" class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <i class="fas fa-bolt mr-2"></i>เปิดสรุปน้ำหนัก
            </a>
        </div>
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

    {{-- Catalog --}}
    <section id="report-catalog" class="scroll-mt-6">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">เลือกประเภทรายงาน</h3>
                <p class="text-sm text-gray-500">ค้นหาหรือกรองตามหมวด — มีรายงานหลายประเภท</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                <div class="relative flex-1 sm:w-72">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="search" id="reportSearch" placeholder="ค้นหารายงาน…"
                           class="w-full rounded-lg border border-gray-300 pl-9 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500"
                           autocomplete="off">
                </div>
                <select id="reportCategoryFilter" class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500">
                    <option value="">ทุกหมวด</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat['key'] }}">{{ $cat['name'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <p id="reportEmpty" class="hidden text-center text-sm text-gray-500 py-10 border border-dashed border-gray-300 rounded-xl bg-gray-50">
            ไม่พบรายงานที่ตรงกับคำค้น — ลองเปลี่ยนคำหรือหมวด
        </p>

        <div class="space-y-8" id="reportGroups">
            @foreach($categories as $cat)
                <div class="report-group" data-category="{{ $cat['key'] }}">
                    <h4 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-primary-500"></span>
                        {{ $cat['name'] }}
                        <span class="text-xs font-normal text-gray-400">({{ count($cat['items']) }})</span>
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        @foreach($cat['items'] as $item)
                            @php $a = $accentMap[$item['accent']] ?? $accentMap['blue']; @endphp
                            <article
                                class="report-card group bg-white rounded-xl border {{ $a['border'] }} shadow-sm hover:shadow-md transition-shadow flex flex-col"
                                data-category="{{ $item['category_key'] }}"
                                data-search="{{ strtolower($item['title'].' '.$item['description'].' '.$item['keywords']) }}"
                            >
                                <div class="p-5 flex-1">
                                    <div class="flex items-start gap-3 mb-3">
                                        <div class="w-11 h-11 rounded-lg {{ $a['bg'] }} flex items-center justify-center shrink-0">
                                            <i class="fas {{ $item['icon'] }} {{ $a['icon'] }} text-lg"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <h5 class="text-base font-semibold text-gray-900 leading-snug">{{ $item['title'] }}</h5>
                                            <p class="text-xs text-gray-500 mt-0.5">{{ $item['category'] }}</p>
                                        </div>
                                    </div>
                                    <p class="text-sm text-gray-600 leading-relaxed">{{ $item['description'] }}</p>
                                </div>
                                <div class="px-5 pb-5">
                                    <a href="{{ $item['href'] }}"
                                       class="w-full inline-flex items-center justify-center rounded-lg {{ $a['btn'] }} text-white py-2.5 px-4 text-sm font-medium transition-colors">
                                        เปิดรายงาน
                                        <i class="fas fa-arrow-right ml-2 text-xs opacity-80 group-hover:translate-x-0.5 transition-transform"></i>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const dashboard = @json($dash);
    const status = dashboard.status_chart || { labels: [], values: [], colors: [] };
    const waste = dashboard.waste_chart || { labels: [], values: [], colors: [] };
    const daily = dashboard.daily_chart || { labels: [], txn_counts: [], weights: [] };

    function emptyMsg(ctx, text) {
        const chart = ctx.canvas;
        const parent = chart.parentNode;
        if (!parent.querySelector('.chart-empty')) {
            const el = document.createElement('div');
            el.className = 'chart-empty absolute inset-0 flex items-center justify-center text-sm text-gray-400 pointer-events-none';
            el.textContent = text;
            parent.style.position = 'relative';
            parent.appendChild(el);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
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
                        datasets: [{
                            data: status.values,
                            backgroundColor: status.colors,
                            borderWidth: 2,
                            borderColor: '#fff'
                        }]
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
                        datasets: [{
                            data: waste.values,
                            backgroundColor: waste.colors,
                            borderWidth: 2,
                            borderColor: '#fff'
                        }]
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
                            backgroundColor: 'rgba(14, 165, 233, 0.15)',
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
                        y: { beginAtZero: true, position: 'left', ticks: { precision: 0 }, title: { display: false } },
                        y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: false } },
                        x: { ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10, font: { size: 10 } } }
                    }
                }
            });
        }

        const searchInput = document.getElementById('reportSearch');
        const catFilter = document.getElementById('reportCategoryFilter');
        const emptyEl = document.getElementById('reportEmpty');

        function filterReports() {
            const q = (searchInput.value || '').trim().toLowerCase();
            const cat = catFilter.value || '';
            let visibleCards = 0;

            document.querySelectorAll('.report-group').forEach(function (group) {
                const groupCat = group.getAttribute('data-category') || '';
                let groupVisible = 0;
                group.querySelectorAll('.report-card').forEach(function (card) {
                    const hay = card.getAttribute('data-search') || '';
                    const cardCat = card.getAttribute('data-category') || '';
                    const matchQ = !q || hay.includes(q);
                    const matchCat = !cat || cardCat === cat || groupCat === cat;
                    const show = matchQ && matchCat;
                    card.classList.toggle('hidden', !show);
                    if (show) groupVisible++;
                });
                group.classList.toggle('hidden', groupVisible === 0);
                visibleCards += groupVisible;
            });

            emptyEl.classList.toggle('hidden', visibleCards > 0);
        }

        searchInput.addEventListener('input', filterReports);
        catFilter.addEventListener('change', filterReports);
    });
})();
</script>
@endpush
