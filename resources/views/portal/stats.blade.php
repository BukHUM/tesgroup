@extends('layouts.portal')

@section('title', 'สถิติ')

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'stats'])
@endsection

@section('content')
@php
    $r = $report;
    $links = $r['stat_links'] ?? [];
@endphp

<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <p class="text-xs text-gray-500">{{ $r['range_label'] }}</p>
    <div class="flex flex-wrap items-center gap-2">
        <div class="portal-segment">
            @foreach([3 => '3 เดือน', 6 => '6 เดือน', 12 => '12 เดือน'] as $m => $label)
                <a href="{{ route('portal.stats', ['months' => $m]) }}"
                   class="portal-segment__item {{ $months === $m ? 'portal-segment__item--active' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        @if($csvExportEnabled ?? false)
            <a href="{{ route('portal.stats.export', ['months' => $months]) }}"
               class="portal-btn portal-btn--secondary portal-btn--compact text-xs">
                <i class="fas fa-file-csv" aria-hidden="true"></i>
                ดาวน์โหลด CSV
            </a>
        @endif
    </div>
</div>

<div class="portal-stat-grid portal-stat-grid--rich">
    <a href="{{ $links['today'] ?? '#' }}" class="portal-stat-card hospital-stat-card hospital-stat-card--blue">
        <span class="hospital-stat-card__icon"><i class="fas fa-clipboard-list" aria-hidden="true"></i></span>
        <span class="portal-stat-card__body">
            <span class="portal-stat-card__value">{{ number_format($r['today_jobs'] ?? 0) }}</span>
            <span class="portal-stat-card__label">งานวันนี้</span>
        </span>
    </a>
    <a href="{{ $links['completed'] ?? '#' }}" class="portal-stat-card hospital-stat-card hospital-stat-card--green">
        <span class="hospital-stat-card__icon"><i class="fas fa-circle-check" aria-hidden="true"></i></span>
        <span class="portal-stat-card__body">
            <span class="portal-stat-card__value portal-stat-card__value--green">{{ number_format($r['completed']) }}</span>
            <span class="portal-stat-card__label">
                เก็บขนเสร็จแล้ว
                @if($r['completion_rate'] !== null)
                    <span class="portal-stat-card__sub">{{ $r['completion_rate'] }}%</span>
                @endif
            </span>
        </span>
    </a>
    <a href="{{ $links['overdue'] ?? '#' }}" class="portal-stat-card hospital-stat-card hospital-stat-card--red">
        <span class="hospital-stat-card__icon"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i></span>
        <span class="portal-stat-card__body">
            <span class="portal-stat-card__value {{ $r['overdue_open'] > 0 ? 'portal-stat-card__value--red' : '' }}">{{ number_format($r['overdue_open']) }}</span>
            <span class="portal-stat-card__label">ค้างเกินกำหนด</span>
        </span>
    </a>
    @if(($r['scheduled_ahead'] ?? 0) > 0)
        <a href="{{ $links['upcoming'] ?? '#' }}" class="portal-stat-card hospital-stat-card hospital-stat-card--violet">
            <span class="hospital-stat-card__icon"><i class="fas fa-calendar-check" aria-hidden="true"></i></span>
            <span class="portal-stat-card__body">
                <span class="portal-stat-card__value portal-stat-card__value--violet">{{ number_format($r['scheduled_ahead']) }}</span>
                <span class="portal-stat-card__label">นัดล่วงหน้า <span class="portal-stat-card__sub">ภายใน {{ $r['scheduled_ahead_months'] ?? $months }} เดือน</span></span>
            </span>
        </a>
    @else
        @include('portal.partials.satisfaction-stat', ['report' => $r])
    @endif
</div>

@if(($r['scheduled_ahead'] ?? 0) > 0)
<div class="portal-stat-grid portal-stat-grid--rich portal-stat-grid--single mb-4">
    @include('portal.partials.satisfaction-stat', ['report' => $r])
</div>
@endif

<div class="tes-card tes-card-static portal-card">
    <h2 class="portal-card__title"><i class="fas fa-chart-column"></i> จำนวนงานรายเดือน</h2>
    <p class="text-xs text-gray-500 mt-1">นับเฉพาะงานที่ถึงกำหนดแล้ว (ไม่รวมนัดล่วงหน้าในเดือนนั้น)</p>
    <div class="portal-chart-wrap h-48 mt-2">
        <div class="portal-chart-skeleton" aria-hidden="true"></div>
        <canvas id="portalJobsChart" aria-label="กราฟจำนวนงานรายเดือน"></canvas>
    </div>
</div>

@if(collect($r['chart_scores'])->filter()->isNotEmpty())
<div class="tes-card tes-card-static portal-card mt-4">
    <h2 class="portal-card__title"><i class="fas fa-star"></i> ความพึงพอใจเฉลี่ยรายเดือน</h2>
    <div class="portal-chart-wrap h-40 mt-2">
        <div class="portal-chart-skeleton" aria-hidden="true"></div>
        <canvas id="portalScoreChart" aria-label="กราฟความพึงพอใจรายเดือน"></canvas>
    </div>
</div>
@endif
@endsection

@push('scripts')
<x-csp-script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" />
<x-csp-script>
(function () {
    function hideSkeleton(canvas) {
        const wrap = canvas && canvas.closest('.portal-chart-wrap');
        if (wrap) wrap.classList.add('portal-chart-wrap--ready');
    }

    const brandBlue = 'rgba(30, 136, 229, 0.35)';
    const brandGreen = 'rgba(46, 125, 50, 0.8)';
    const brandOrange = 'rgb(234, 88, 12)';
    const labels = @json($r['chart_labels']);
    const completed = @json($r['chart_completed']);
    const total = @json($r['chart_total']);
    const scores = @json($r['chart_scores']);

    const jobsCtx = document.getElementById('portalJobsChart');
    if (jobsCtx) {
        new Chart(jobsCtx, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'ถึงกำหนด', data: total, backgroundColor: brandBlue },
                    { label: 'เก็บขนเสร็จแล้ว', data: completed, backgroundColor: brandGreen },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                scales: {
                    x: { ticks: { font: { size: 10 }, maxRotation: 45 } },
                    y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } } },
                },
            },
        });
        hideSkeleton(jobsCtx);
    }

    const scoreCtx = document.getElementById('portalScoreChart');
    if (scoreCtx) {
        new Chart(scoreCtx, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'คะแนนเฉลี่ย',
                    data: scores,
                    borderColor: brandOrange,
                    backgroundColor: 'rgba(234, 88, 12, 0.1)',
                    spanGaps: true,
                    tension: 0.25,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { font: { size: 10 }, maxRotation: 45 } },
                    y: { min: 0, max: 5, ticks: { stepSize: 1, font: { size: 10 } } },
                },
            },
        });
        hideSkeleton(scoreCtx);
    }
})();
</x-csp-script>
@endpush
