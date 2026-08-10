@extends('corporate.layouts.app')

@php use App\Support\CorporateSite; @endphp

@section('title', 'ภาพรวมปฏิบัติการ — '.($brand['short_name'] ?? 'TES'))

@section('content')
<div class="mx-auto max-w-6xl px-4 py-12 md:px-6">
    <nav class="text-sm text-[var(--color-outline)]">
        <a href="{{ CorporateSite::route('home') }}">หน้าแรก</a>
        <span class="mx-2">/</span>
        <span>ภาพรวมปฏิบัติการ</span>
    </nav>
    <div class="mt-4 flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-3xl font-bold">ภาพรวมปฏิบัติการ</h1>
        <p class="text-sm text-[var(--color-outline)]">{{ $dashboard['updatedAtLabel'] ?? '' }}</p>
    </div>
    <p class="mt-3 max-w-3xl text-sm text-[var(--color-corp-muted)]">{{ $dashboard['privacyNote'] ?? '' }}</p>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($dashboard['live'] ?? [] as $card)
            <div class="tes-corp-stat">
                <p class="text-3xl font-bold text-[var(--color-primary)]">
                    {{ number_format($card['value']) }}{{ $card['suffix'] ?? '' }}
                </p>
                <p class="mt-1 font-semibold">{{ $card['label'] }}</p>
                <p class="text-sm text-[var(--color-outline)]">{{ $card['hint'] ?? '' }}</p>
            </div>
        @endforeach
    </div>

    @if(!empty($dashboard['charts']['monthlyTrips']))
        @php $chart = $dashboard['charts']['monthlyTrips']; @endphp
        <div class="mt-10 rounded-xl border border-[var(--border-ui)] bg-white p-5">
            <h2 class="text-lg font-semibold">{{ $chart['title'] }}</h2>
            <p class="text-sm text-[var(--color-outline)]">{{ $chart['subtitle'] ?? '' }}</p>
            <div class="mt-4 h-64">
                <canvas id="corpTripsChart" data-needs-chart></canvas>
            </div>
        </div>
        @include('partials.chart-js')
        @push('scripts')
        <script>
        (function () {
            const labels = @json($chart['labels'] ?? []);
            const values = @json($chart['values'] ?? []);
            function boot() {
                if (typeof Chart === 'undefined') {
                    document.addEventListener('tes:chart-ready', boot, { once: true });
                    return;
                }
                const el = document.getElementById('corpTripsChart');
                if (!el) return;
                new Chart(el, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{ label: 'เที่ยว', data: values, backgroundColor: 'rgba(0,101,142,0.55)' }]
                    },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
                });
            }
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
            else boot();
        })();
        </script>
        @endpush
    @endif
</div>
@endsection
