@extends('layouts.app')

@section('title', 'รายงาน - TES Group')

@section('content')
@php
    $dash = $dashboard ?? [];
    $kpis = $dash['kpis'] ?? [];
    $tabActive = [
        'indigo' => 'bg-indigo-600 text-white border-indigo-600 shadow',
        'violet' => 'bg-violet-600 text-white border-violet-600 shadow',
        'fuchsia' => 'bg-fuchsia-600 text-white border-fuchsia-600 shadow',
        'sky' => 'bg-sky-600 text-white border-sky-600 shadow',
        'amber' => 'bg-amber-600 text-white border-amber-600 shadow',
        'blue' => 'bg-blue-600 text-white border-blue-600 shadow',
        'emerald' => 'bg-emerald-600 text-white border-emerald-600 shadow',
        'rose' => 'bg-rose-600 text-white border-rose-600 shadow',
        'purple' => 'bg-purple-600 text-white border-purple-600 shadow',
        'cyan' => 'bg-cyan-600 text-white border-cyan-600 shadow',
    ];
    $tabIdle = [
        'indigo' => 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-800',
        'violet' => 'bg-white text-slate-700 border-slate-200 hover:border-violet-300 hover:bg-violet-50 hover:text-violet-800',
        'fuchsia' => 'bg-white text-slate-700 border-slate-200 hover:border-fuchsia-300 hover:bg-fuchsia-50 hover:text-fuchsia-800',
        'sky' => 'bg-white text-slate-700 border-slate-200 hover:border-sky-300 hover:bg-sky-50 hover:text-sky-800',
        'amber' => 'bg-white text-slate-700 border-slate-200 hover:border-amber-300 hover:bg-amber-50 hover:text-amber-800',
        'blue' => 'bg-white text-slate-700 border-slate-200 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-800',
        'emerald' => 'bg-white text-slate-700 border-slate-200 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800',
        'rose' => 'bg-white text-slate-700 border-slate-200 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-800',
        'purple' => 'bg-white text-slate-700 border-slate-200 hover:border-purple-300 hover:bg-purple-50 hover:text-purple-800',
        'cyan' => 'bg-white text-slate-700 border-slate-200 hover:border-cyan-300 hover:bg-cyan-50 hover:text-cyan-800',
    ];
@endphp
<div class="p-6 space-y-8">
    <div class="tes-page-header flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-1">รายงาน</h2>
            <p class="text-gray-600 text-sm">เลือกประเภทรายงานจากแถบด้านล่าง หรือดูภาพรวมผู้บริหาร 30 วันล่าสุด</p>
        </div>
        <a href="#report-catalog" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            <i class="fas fa-list mr-2 text-gray-400"></i>ไปที่รายการรายงาน
        </a>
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

    {{-- Report bars (tab style) --}}
    <section id="report-catalog" class="scroll-mt-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">เลือกประเภทรายงาน</h3>
                <p class="text-sm text-gray-500">คลิกแถบรายงานเพื่อเปิด — ค้นหาหรือกรองตามหมวดได้</p>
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

        <div class="space-y-5" id="reportGroups">
            @foreach($categories as $cat)
                <div class="report-group bg-white rounded-xl border border-gray-200 shadow-sm p-4 sm:p-5" data-category="{{ $cat['key'] }}">
                    <h4 class="text-sm font-semibold text-gray-800 mb-1.5 flex items-center gap-2">
                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-primary-500"></span>
                        {{ $cat['name'] }}
                        <span class="text-xs font-normal text-gray-400">({{ count($cat['items']) }})</span>
                    </h4>
                    <p class="text-xs font-medium text-gray-500 mb-2">เลือกประเภทรายงาน</p>
                    <div class="inline-flex flex-wrap gap-1.5 p-1.5 rounded-xl bg-slate-100 border border-slate-200" role="tablist" aria-label="{{ $cat['name'] }}">
                        @foreach($cat['items'] as $item)
                            @php
                                $accent = $item['accent'] ?? 'blue';
                                $idle = $tabIdle[$accent] ?? $tabIdle['blue'];
                                $label = $item['short_title'] ?? $item['title'];
                            @endphp
                            <a href="{{ $item['href'] }}"
                               role="tab"
                               title="{{ $item['title'] }} — {{ $item['description'] }}"
                               class="report-tab inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-sm font-semibold border transition-all {{ $idle }}"
                               data-category="{{ $item['category_key'] }}"
                               data-search="{{ strtolower(($item['short_title'] ?? '').' '.$item['title'].' '.$item['description'].' '.$item['keywords']) }}">
                                <i class="fas {{ $item['icon'] }} text-xs opacity-80"></i>
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                    <ul class="mt-3 space-y-1 text-xs text-gray-500">
                        @foreach($cat['items'] as $item)
                            <li class="report-hint"
                                data-category="{{ $item['category_key'] }}"
                                data-search="{{ strtolower(($item['short_title'] ?? '').' '.$item['title'].' '.$item['description'].' '.$item['keywords']) }}">
                                <span class="font-medium text-gray-700">{{ $item['short_title'] ?? $item['title'] }}:</span>
                                {{ $item['description'] }}
                            </li>
                        @endforeach
                    </ul>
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
        if (typeof Chart !== 'undefined') {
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
        }

        const searchInput = document.getElementById('reportSearch');
        const catFilter = document.getElementById('reportCategoryFilter');
        const emptyEl = document.getElementById('reportEmpty');

        function filterReports() {
            const q = (searchInput.value || '').trim().toLowerCase();
            const cat = catFilter.value || '';
            let visibleTabs = 0;

            document.querySelectorAll('.report-group').forEach(function (group) {
                const groupCat = group.getAttribute('data-category') || '';
                let groupVisible = 0;

                group.querySelectorAll('.report-tab').forEach(function (tab) {
                    const hay = tab.getAttribute('data-search') || '';
                    const tabCat = tab.getAttribute('data-category') || '';
                    const show = (!q || hay.includes(q)) && (!cat || tabCat === cat || groupCat === cat);
                    tab.classList.toggle('hidden', !show);
                    if (show) groupVisible++;
                });

                group.querySelectorAll('.report-hint').forEach(function (hint) {
                    const hay = hint.getAttribute('data-search') || '';
                    const hintCat = hint.getAttribute('data-category') || '';
                    const show = (!q || hay.includes(q)) && (!cat || hintCat === cat || groupCat === cat);
                    hint.classList.toggle('hidden', !show);
                });

                group.classList.toggle('hidden', groupVisible === 0);
                visibleTabs += groupVisible;
            });

            emptyEl.classList.toggle('hidden', visibleTabs > 0);
        }

        searchInput.addEventListener('input', filterReports);
        catFilter.addEventListener('change', filterReports);
    });
})();
</script>
@endpush
