@extends('layouts.portal')

@section('title', 'สถิติ')

@section('header')
    @include('portal.partials.header', [
        'hospital' => $hospital,
        'displayName' => $displayName,
        'allowedHospitalCount' => $allowedHospitalCount,
        'currentRoute' => 'stats',
    ])
@endsection

@section('content')
@php
    $r = $report;
@endphp

<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <p class="text-xs text-gray-500">{{ $r['range_label'] }}</p>
    <div class="flex flex-wrap items-center gap-2">
    @if($csvExportEnabled ?? false)
        <a href="{{ route('portal.stats.export', ['months' => $months]) }}"
           class="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
            <i class="fas fa-download"></i> CSV
        </a>
    @endif
    <div class="flex gap-1 rounded-lg border border-gray-200 bg-white p-0.5 text-xs">
        @foreach([3 => '3 เดือน', 6 => '6 เดือน', 12 => '12 เดือน'] as $m => $label)
            <a href="{{ route('portal.stats', ['months' => $m]) }}"
               class="rounded-md px-2.5 py-1 {{ $months === $m ? 'bg-blue-700 font-medium text-white' : 'text-gray-600 hover:bg-gray-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>
    </div>
</div>

<div class="mb-4 grid grid-cols-2 gap-2">
    <div class="rounded-xl border border-gray-200 bg-white p-3">
        <p class="text-xs text-gray-500">งานทั้งหมด</p>
        <p class="mt-1 text-xl font-semibold tabular-nums">{{ number_format($r['total_jobs']) }}</p>
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-3">
        <p class="text-xs text-gray-500">เก็บเสร็จแล้ว</p>
        <p class="mt-1 text-xl font-semibold tabular-nums text-green-700">{{ number_format($r['completed']) }}</p>
        @if($r['completion_rate'] !== null)
            <p class="text-xs text-gray-500">{{ $r['completion_rate'] }}%</p>
        @endif
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-3">
        <p class="text-xs text-gray-500">ค้างเกินกำหนด</p>
        <p class="mt-1 text-xl font-semibold tabular-nums {{ $r['overdue_open'] > 0 ? 'text-red-600' : 'text-gray-900' }}">
            {{ number_format($r['overdue_open']) }}
        </p>
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-3">
        <p class="text-xs text-gray-500">ความพึงพอใจเฉลี่ย</p>
        @if($r['avg_score'] !== null)
            <p class="mt-1 text-xl font-semibold tabular-nums">{{ number_format($r['avg_score'], 1) }}<span class="text-sm font-normal text-gray-500">/5</span></p>
            <p class="text-xs text-gray-500">จาก {{ number_format($r['rated_count']) }} ครั้ง</p>
        @else
            <p class="mt-1 text-sm text-gray-400">ยังไม่มีข้อมูล</p>
        @endif
    </div>
</div>

<div class="rounded-xl border border-gray-200 bg-white p-4">
    <h2 class="mb-3 text-sm font-semibold text-gray-900">จำนวนงานรายเดือน</h2>
    <div class="h-48">
        <canvas id="portalJobsChart" aria-label="กราฟจำนวนงานรายเดือน"></canvas>
    </div>
</div>

@if(collect($r['chart_scores'])->filter()->isNotEmpty())
    <div class="mt-4 rounded-xl border border-gray-200 bg-white p-4">
        <h2 class="mb-3 text-sm font-semibold text-gray-900">ความพึงพอใจเฉลี่ยรายเดือน</h2>
        <div class="h-40">
            <canvas id="portalScoreChart" aria-label="กราฟความพึงพอใจรายเดือน"></canvas>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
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
                    { label: 'ทั้งหมด', data: total, backgroundColor: 'rgba(59, 130, 246, 0.35)' },
                    { label: 'เสร็จแล้ว', data: completed, backgroundColor: 'rgba(22, 163, 74, 0.75)' },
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
                    borderColor: 'rgb(234, 88, 12)',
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
