@php
    $r = $collectionReport;
    $m = $dashboardMetrics;
    $totals = $r['totals'];
    $isDaily = ($r['view'] ?? 'month') === 'day';
    $periodLabel = $isDaily ? 'วันที่' : 'เดือน';
    $displayRows = $isDaily
        ? array_values(array_filter($r['rows'], fn ($row) => $row['total_jobs'] > 0
            || $row['tank_weight'] > 0
            || $row['waste_weight'] > 0
            || $row['total_weight'] > 0))
        : $r['rows'];
    $hasWeightData = $totals['total_weight'] > 0 || $totals['waste_weight'] > 0;

    $chartLabels = array_column($displayRows, 'label');
    $chartJobs = array_column($displayRows, 'total_jobs');
    $chartCompleted = array_column($displayRows, 'completed_jobs');
    $chartWaste = array_column($displayRows, 'waste_weight');
    $chartTotalWeight = array_column($displayRows, 'total_weight');

    $kpis = [
        [
            'label' => 'งานทั้งหมด',
            'value' => number_format($totals['total_jobs']),
            'sub' => $r['range_label'],
            'icon' => 'fas fa-clipboard-list',
            'tone' => 'border-primary-200 bg-primary-50/50',
            'iconTone' => 'bg-primary-100 text-primary-600',
            'valueTone' => 'text-gray-900',
        ],
        [
            'label' => 'เสร็จแล้ว',
            'value' => number_format($totals['completed_jobs']),
            'sub' => $m['completion_rate'] !== null ? $m['completion_rate'].'% อัตราเสร็จ' : '—',
            'icon' => 'fas fa-check-circle',
            'tone' => 'border-emerald-200 bg-emerald-50/50',
            'iconTone' => 'bg-emerald-100 text-emerald-600',
            'valueTone' => 'text-emerald-700',
        ],
        [
            'label' => 'รอดำเนินการ',
            'value' => number_format($m['open_jobs']),
            'sub' => $m['scheduled_future'] > 0 ? 'ตั้งล่วงหน้า '.$m['scheduled_future'].' งาน' : 'ในช่วงที่เลือก',
            'icon' => 'fas fa-hourglass-half',
            'tone' => 'border-amber-200 bg-amber-50/50',
            'iconTone' => 'bg-amber-100 text-amber-600',
            'valueTone' => 'text-amber-700',
        ],
        [
            'label' => 'ค้างเกินกำหนด',
            'value' => number_format($m['overdue_open']),
            'sub' => 'งานที่เลยวันนัดและยังไม่เสร็จ',
            'icon' => 'fas fa-exclamation-circle',
            'tone' => $m['overdue_open'] > 0 ? 'border-red-200 bg-red-50/50' : 'border-gray-200 bg-gray-50/50',
            'iconTone' => $m['overdue_open'] > 0 ? 'bg-red-100 text-red-600' : 'bg-gray-100 text-gray-500',
            'valueTone' => $m['overdue_open'] > 0 ? 'text-red-600' : 'text-gray-700',
        ],
        [
            'label' => 'น้ำหนักมูลฝอย',
            'value' => $totals['waste_weight'] > 0 ? number_format($totals['waste_weight'], 1) : '—',
            'sub' => $totals['waste_weight'] > 0 ? 'กก. · รวมทั้งหมด '.number_format($totals['total_weight'], 1).' กก.' : 'รอบันทึกจากมือถือ',
            'icon' => 'fas fa-weight-hanging',
            'tone' => 'border-violet-200 bg-violet-50/50',
            'iconTone' => 'bg-violet-100 text-violet-600',
            'valueTone' => 'text-violet-700',
        ],
        [
            'label' => 'ความพึงพอใจ',
            'value' => $m['avg_score'] !== null ? number_format($m['avg_score'], 1).'/5' : '—',
            'sub' => $m['rated_count'] > 0 ? number_format($m['rated_count']).' ครั้งที่ประเมิน' : 'ยังไม่มีการประเมิน',
            'icon' => 'fas fa-star',
            'tone' => 'border-amber-200 bg-amber-50/40',
            'iconTone' => 'bg-amber-100 text-amber-600',
            'valueTone' => 'text-amber-700',
        ],
    ];
@endphp

@component('partials.show-section', [
    'id' => 'show-collection-stats',
    'title' => 'สถิติการเก็บขน',
    'icon' => 'fas fa-chart-pie',
    'accent' => 'primary',
    'collapsible' => true,
    'defaultOpen' => false,
])
    @include('hospitals.partials.show-stats-filter', compact('hospital', 'statsFilter'))

    <p class="mt-4 text-xs text-gray-500">{{ $r['range_label'] }} · ถังที่ผูกกับ รพ. {{ $linkedTanks['label'] }}</p>

    {{-- KPI สำหรับผู้บริหาร --}}
    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
        @foreach($kpis as $kpi)
            <div class="rounded-xl border p-4 {{ $kpi['tone'] }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-gray-500">{{ $kpi['label'] }}</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums {{ $kpi['valueTone'] }}">{{ $kpi['value'] }}</p>
                        <p class="mt-1 text-[11px] leading-snug text-gray-500">{{ $kpi['sub'] }}</p>
                    </div>
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $kpi['iconTone'] }}">
                        <i class="{{ $kpi['icon'] }} text-sm"></i>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- กราฟ --}}
    <div class="mt-5 grid grid-cols-1 gap-4 {{ $hasWeightData ? 'xl:grid-cols-2' : '' }}">
        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <h4 class="mb-3 flex items-center gap-2 text-sm font-semibold text-gray-800">
                <i class="fas fa-chart-column text-primary-600"></i>
                จำนวนงาน{{ $isDaily ? 'รายวัน' : 'รายเดือน' }}
            </h4>
            <div class="h-52">
                <canvas id="hospitalJobsChart" aria-label="กราฟจำนวนงาน"></canvas>
            </div>
        </div>
        @if($hasWeightData)
            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <h4 class="mb-3 flex items-center gap-2 text-sm font-semibold text-gray-800">
                    <i class="fas fa-weight-hanging text-violet-600"></i>
                    น้ำหนักมูลฝอย{{ $isDaily ? 'รายวัน' : 'รายเดือน' }} (กก.)
                </h4>
                <div class="h-52">
                    <canvas id="hospitalWeightChart" aria-label="กราฟน้ำหนัก"></canvas>
                </div>
            </div>
        @else
            <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50/50 p-4 xl:col-span-1">
                <h4 class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-700">
                    <i class="fas fa-weight-hanging text-gray-400"></i>
                    น้ำหนักมูลฝอย
                </h4>
                <p class="text-sm text-gray-500">ยังไม่มีน้ำหนักบันทึกจากมือถือในช่วงนี้ — กราฟจะแสดงเมื่อพนักงานปฏิบัติงานเสร็จ</p>
            </div>
        @endif
    </div>

    @if($totals['total_jobs'] > 0)
        <div class="mt-4 rounded-xl border border-gray-200 bg-white p-4">
            <h4 class="mb-3 text-sm font-semibold text-gray-800">สัดส่วนสถานะงานในช่วงที่เลือก</h4>
            <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-start">
                <div class="h-40 w-40 shrink-0">
                    <canvas id="hospitalStatusChart" aria-label="กราฟสัดส่วนสถานะงาน"></canvas>
                </div>
                <ul class="grid flex-1 grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                    <li class="flex items-center justify-between rounded-lg bg-emerald-50 px-3 py-2">
                        <span class="text-gray-600">เสร็จแล้ว</span>
                        <span class="font-semibold text-emerald-700">{{ number_format($totals['completed_jobs']) }}</span>
                    </li>
                    <li class="flex items-center justify-between rounded-lg bg-amber-50 px-3 py-2">
                        <span class="text-gray-600">รอดำเนินการ</span>
                        <span class="font-semibold text-amber-700">{{ number_format($m['open_jobs']) }}</span>
                    </li>
                    <li class="flex items-center justify-between rounded-lg bg-violet-50 px-3 py-2">
                        <span class="text-gray-600">ตั้งล่วงหน้า (ทั้งหมด)</span>
                        <span class="font-semibold text-violet-700">{{ number_format($m['scheduled_future']) }}</span>
                    </li>
                    <li class="flex items-center justify-between rounded-lg {{ $m['overdue_open'] > 0 ? 'bg-red-50' : 'bg-gray-50' }} px-3 py-2">
                        <span class="text-gray-600">ค้างเกินกำหนด (ทั้งหมด)</span>
                        <span class="font-semibold {{ $m['overdue_open'] > 0 ? 'text-red-600' : 'text-gray-700' }}">{{ number_format($m['overdue_open']) }}</span>
                    </li>
                </ul>
            </div>
        </div>
    @endif

    {{-- ตารางรายละเอียด (ย่อไว้) --}}
    <details class="group mt-5 rounded-xl border border-gray-200 bg-gray-50/30">
        <summary class="cursor-pointer list-none px-4 py-3 text-sm font-medium text-gray-700 hover:text-gray-900">
            <i class="fas fa-chevron-right mr-2 text-xs transition-transform group-open:rotate-90"></i>
            ดูตารางรายละเอียด{{ $isDaily ? 'รายวัน' : 'รายเดือน' }}
        </summary>
        <div class="border-t border-gray-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $periodLabel }}</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">งาน</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">เสร็จแล้ว</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">น้ำหนักถัง</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">น้ำหนักมูลฝอย</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">รวม</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($displayRows as $row)
                            <tr class="hover:bg-gray-50/80">
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">{{ $row['label'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ number_format($row['total_jobs']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-emerald-700">{{ number_format($row['completed_jobs']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $row['tank_weight'] > 0 ? number_format($row['tank_weight'], 2) : '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $row['waste_weight'] > 0 ? number_format($row['waste_weight'], 2) : '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums font-medium">{{ $row['total_weight'] > 0 ? number_format($row['total_weight'], 2) : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">ยังไม่มีข้อมูลในช่วงที่เลือก</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(count($displayRows) > 0 && $totals['total_jobs'] > 0)
                        <tfoot class="bg-gray-50 font-semibold">
                            <tr>
                                <td class="px-4 py-3">รวม</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ number_format($totals['total_jobs']) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-emerald-700">{{ number_format($totals['completed_jobs']) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $totals['tank_weight'] > 0 ? number_format($totals['tank_weight'], 2) : '—' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $totals['waste_weight'] > 0 ? number_format($totals['waste_weight'], 2) : '—' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $totals['total_weight'] > 0 ? number_format($totals['total_weight'], 2) : '—' }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </details>
@endcomponent

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endpush

@push('scripts')
<x-csp-script src="https://cdn.jsdelivr.net/npm/flatpickr" />
<x-csp-script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" />
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const statsDetails = document.getElementById('show-collection-stats-details');
    if (statsDetails) {
        const params = new URLSearchParams(window.location.search);
        const shouldOpen = window.location.hash === '#show-collection-stats'
            || params.has('period')
            || params.has('view')
            || params.has('start_date')
            || params.has('end_date');
        if (shouldOpen) {
            statsDetails.open = true;
        }
    }

    const dateConfig = {
        dateFormat: 'd/m/Y',
        allowInput: true,
        clickOpens: true,
        onChange: function (selectedDates, dateStr, instance) {
            const hidden = instance.element.nextElementSibling;
            if (hidden) {
                hidden.value = selectedDates.length > 0
                    ? instance.formatDate(selectedDates[0], 'Y-m-d')
                    : '';
            }
        },
    };

    const startEl = document.getElementById('hospital_stats_start_display');
    const endEl = document.getElementById('hospital_stats_end_display');
    if (startEl) flatpickr(startEl, dateConfig);
    if (endEl) flatpickr(endEl, dateConfig);

    const labels = @json($chartLabels);
    const jobs = @json($chartJobs);
    const completed = @json($chartCompleted);
    const waste = @json($chartWaste);
    const hasWeight = @json($hasWeightData);
    const statusData = {
        completed: {{ (int) $totals['completed_jobs'] }},
        open: {{ (int) $m['open_jobs'] }},
    };

    const chartDefaults = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
        },
    };

    let chartsInitialized = false;
    function initHospitalStatsCharts() {
        if (chartsInitialized) {
            return;
        }
        chartsInitialized = true;

    const jobsCtx = document.getElementById('hospitalJobsChart');
    if (jobsCtx && labels.length) {
        new Chart(jobsCtx, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'งานทั้งหมด', data: jobs, backgroundColor: 'rgba(59, 130, 246, 0.35)', borderRadius: 4 },
                    { label: 'เสร็จแล้ว', data: completed, backgroundColor: 'rgba(16, 185, 129, 0.75)', borderRadius: 4 },
                ],
            },
            options: {
                ...chartDefaults,
                scales: {
                    x: { ticks: { font: { size: 10 }, maxRotation: 45 } },
                    y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } } },
                },
            },
        });
    }

    if (hasWeight) {
        const weightCtx = document.getElementById('hospitalWeightChart');
        if (weightCtx && labels.length) {
            new Chart(weightCtx, {
                type: 'line',
                data: {
                    labels,
                    datasets: [{
                        label: 'น้ำหนักมูลฝอย (กก.)',
                        data: waste,
                        borderColor: 'rgb(124, 58, 237)',
                        backgroundColor: 'rgba(124, 58, 237, 0.1)',
                        fill: true,
                        tension: 0.3,
                    }],
                },
                options: {
                    ...chartDefaults,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { font: { size: 10 }, maxRotation: 45 } },
                        y: { beginAtZero: true, ticks: { font: { size: 10 } } },
                    },
                },
            });
        }
    }

    const statusCtx = document.getElementById('hospitalStatusChart');
    if (statusCtx && (statusData.completed > 0 || statusData.open > 0)) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['เสร็จแล้ว', 'รอดำเนินการ'],
                datasets: [{
                    data: [statusData.completed, statusData.open],
                    backgroundColor: ['rgba(16, 185, 129, 0.85)', 'rgba(245, 158, 11, 0.75)'],
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                cutout: '62%',
                plugins: { legend: { display: false } },
            },
        });
    }
    }

    function ensureHospitalStatsCharts() {
        if (statsDetails && !statsDetails.open) {
            return;
        }
        initHospitalStatsCharts();
    }

    if (statsDetails) {
        statsDetails.addEventListener('toggle', ensureHospitalStatsCharts);
        ensureHospitalStatsCharts();
    } else {
        initHospitalStatsCharts();
    }
});
</x-csp-script>
@endpush
