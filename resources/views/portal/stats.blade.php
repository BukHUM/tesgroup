@extends('layouts.portal')

@section('title', 'สถิติ')

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'stats'])
@endsection

@section('content')
@php $r = $report; @endphp

<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <p class="text-xs text-gray-500">{{ $r['range_label'] }}</p>
    <div class="flex flex-wrap items-center gap-2">
        @if($csvExportEnabled ?? false)
            <a href="{{ route('portal.stats.export', ['months' => $months]) }}" class="portal-btn portal-btn--secondary !py-1.5 !px-2.5 text-xs">
                <i class="fas fa-download"></i> CSV
            </a>
        @endif
        <div class="portal-segment">
            @foreach([3 => '3 เดือน', 6 => '6 เดือน', 12 => '12 เดือน'] as $m => $label)
                <a href="{{ route('portal.stats', ['months' => $m]) }}"
                   class="portal-segment__item {{ $months === $m ? 'portal-segment__item--active' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>
</div>

<div class="portal-stat-grid">
    <div class="hospital-stat-card">
        <p>{{ number_format($r['total_jobs']) }}</p>
        <p>งานทั้งหมด</p>
    </div>
    <div class="hospital-stat-card hospital-stat-card--green">
        <p class="text-green-600">{{ number_format($r['completed']) }}</p>
        <p>ยืนยันเสร็จแล้ว @if($r['completion_rate'] !== null)<span class="block text-[10px] opacity-80">{{ $r['completion_rate'] }}%</span>@endif</p>
    </div>
    <div class="hospital-stat-card hospital-stat-card--red">
        <p class="{{ $r['overdue_open'] > 0 ? 'text-red-600' : '' }}">{{ number_format($r['overdue_open']) }}</p>
        <p>ค้างเกินกำหนด</p>
    </div>
    <div class="hospital-stat-card hospital-stat-card--amber">
        @if($r['avg_score'] !== null)
            <p class="text-amber-600">{{ number_format($r['avg_score'], 1) }}<span class="text-sm font-normal text-gray-500">/5</span></p>
            <p>ความพึงพอใจ · {{ number_format($r['rated_count']) }} ครั้ง</p>
        @else
            <p class="text-gray-400 text-base">—</p>
            <p>ความพึงพอใจ</p>
        @endif
    </div>
</div>

<div class="tes-card tes-card-static portal-card">
    <h2 class="portal-card__title"><i class="fas fa-chart-column"></i> จำนวนงานรายเดือน</h2>
    <div class="h-48 mt-2">
        <canvas id="portalJobsChart" aria-label="กราฟจำนวนงานรายเดือน"></canvas>
    </div>
</div>

@if(collect($r['chart_scores'])->filter()->isNotEmpty())
<div class="tes-card tes-card-static portal-card mt-4">
    <h2 class="portal-card__title"><i class="fas fa-star"></i> ความพึงพอใจเฉลี่ยรายเดือน</h2>
    <div class="h-40 mt-2">
        <canvas id="portalScoreChart" aria-label="กราฟความพึงพอใจรายเดือน"></canvas>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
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
                    { label: 'ทั้งหมด', data: total, backgroundColor: brandBlue },
                    { label: 'ยืนยันแล้ว', data: completed, backgroundColor: brandGreen },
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
    }
})();
</script>
@endpush
