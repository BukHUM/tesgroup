@extends('layouts.app')

@section('title', ($dashboard->name ?? 'แดชบอร์ด').' - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0 flex-1">
            <h2 class="text-2xl font-bold text-gray-900 mb-2">{{ $dashboard->name ?? 'แดชบอร์ด' }}</h2>
            @if($dashboard->description)
                <p class="text-gray-600">{{ $dashboard->description }}</p>
            @else
                <p class="text-gray-600">ระบบจัดการการขนส่งขยะติดเชื้อและขยะอันตราย</p>
            @endif
            <div class="mt-4">
                @include('dashboard.partials.view-switcher')
            </div>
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

    @include($dashboard->viewPartial())
</div>
@endsection

@push('scripts')
@include('partials.chart-js')
@include('dashboard.partials.scripts')
@endpush
