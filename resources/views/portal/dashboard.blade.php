@extends('layouts.portal')

@section('title', $hospital->hospital_name)

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'dashboard'])
@endsection

@section('content')
<div class="portal-stat-grid">
    <a href="{{ route('portal.transactions.index', ['tab' => 'pending']) }}" class="hospital-stat-card hospital-stat-card--amber">
        <p class="text-amber-600">{{ $counts['pending_today'] }}</p>
        <p>รอวันนี้</p>
    </a>
    <a href="{{ route('portal.transactions.index', ['tab' => 'in_progress']) }}" class="hospital-stat-card hospital-stat-card--blue">
        <p class="text-blue-600">{{ $counts['in_progress'] }}</p>
        <p>กำลังดำเนินการ</p>
    </a>
    <a href="{{ route('portal.transactions.index', ['tab' => 'completed']) }}" class="hospital-stat-card hospital-stat-card--green">
        <p class="text-green-600">{{ $counts['completed_month'] }}</p>
        <p>ยืนยันเดือนนี้</p>
    </a>
    <a href="{{ route('portal.transactions.index', ['tab' => 'overdue']) }}" class="hospital-stat-card hospital-stat-card--red">
        <p class="text-red-600">{{ $counts['overdue'] }}</p>
        <p>ค้างเกินกำหนด</p>
    </a>
</div>

@if(($awaitingCustomerConfirm ?? 0) > 0)
<div class="tes-card tes-card-static portal-card portal-card--accent-amber mb-4">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="portal-card__title mb-1"><i class="fas fa-key"></i> รอยืนยันน้ำหนัก (PIN)</h2>
            <p class="text-sm text-gray-700">
                มี {{ number_format($awaitingCustomerConfirm) }} รายการที่ถ่ายรูปครบแล้ว — ลูกค้าสามารถตรวจสอบและยืนยันผ่านพอร์ทัลได้
            </p>
        </div>
        <span class="text-2xl font-bold tabular-nums text-amber-700">{{ number_format($awaitingCustomerConfirm) }}</span>
    </div>
    <a href="{{ route('portal.transactions.index', ['tab' => 'in_progress']) }}" class="portal-btn portal-btn--primary mt-3 inline-flex">
        ดูรายการที่กำลังดำเนินการ
    </a>
</div>
@endif

<div class="tes-card tes-card-static portal-card">
    <h2 class="portal-card__title"><i class="fas fa-file-contract"></i> สัญญา</h2>
    <dl class="grid grid-cols-2 gap-3 text-sm">
        <div>
            <dt class="portal-label mb-0">เริ่มสัญญา</dt>
            <dd class="font-semibold text-gray-900">{{ $contract['contract_start'] ?? '—' }}</dd>
        </div>
        <div>
            <dt class="portal-label mb-0">สิ้นสุดสัญญา</dt>
            <dd class="font-semibold text-gray-900">{{ $contract['contract_end'] ?? '—' }}</dd>
        </div>
    </dl>
    @php
        $badgeClass = match ($contract['contract_status']) {
            'expired' => 'bg-red-100 text-red-800',
            'expiring' => 'bg-amber-100 text-amber-900',
            'active' => 'bg-green-100 text-green-800',
            default => 'bg-gray-100 text-gray-700',
        };
    @endphp
    <span class="mt-3 inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
        {{ $contract['contract_status_label'] }}
        @if($contract['days_remaining'] !== null && $contract['contract_status'] !== 'expired')
            · เหลือ {{ $contract['days_remaining'] }} วัน
        @endif
    </span>
    @if($hasContractDocument ?? false)
        <a href="{{ route('portal.contract.download') }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-primary-600 hover:underline">
            <i class="fas fa-file-pdf"></i> ดาวน์โหลดเอกสารสัญญา
        </a>
    @endif
    @if(($contract['contract_status'] ?? '') === 'expiring')
        <div class="portal-alert portal-alert--warning mt-3 mb-0 text-xs">
            <i class="fas fa-triangle-exclamation shrink-0"></i>
            <span>สัญญาใกล้หมดอายุ — กรุณาติดต่อ TES เพื่อต่อสัญญา</span>
        </div>
    @endif
</div>

@include('portal.partials.collection-schedule', compact('scheduleDisplay', 'scheduleStrict'))

@if(($tomorrow['tomorrow_count'] ?? 0) > 0)
<div class="tes-card tes-card-static portal-card portal-card--accent-amber">
    <div class="flex items-center justify-between gap-2">
        <h2 class="portal-card__title mb-0"><i class="fas fa-calendar-day"></i> พรุ่งนี้มีงานเก็บขน</h2>
        <span class="text-xl font-bold tabular-nums text-amber-700">{{ number_format($tomorrow['tomorrow_count']) }}</span>
    </div>
    <ul class="portal-list portal-preview-list mt-3 border-t border-gray-100 pt-3">
        @foreach($tomorrow['tomorrow_preview'] as $row)
            <li class="portal-list__item">
                <a href="{{ route('portal.transactions.show', $row['id']) }}" class="portal-list__link">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="portal-list__ref">{{ $row['ref_no'] }}</p>
                            <p class="portal-list__meta">
                                <i class="fas fa-clock" aria-hidden="true"></i>
                                <span>
                                    {{ $row['doc_date'] }}
                                    @if($row['time_in']) · {{ $row['time_in'] }} @endif
                                </span>
                            </p>
                        </div>
                        <i class="fas fa-chevron-right text-xs text-gray-300 shrink-0" aria-hidden="true"></i>
                    </div>
                </a>
            </li>
        @endforeach
    </ul>
    @if($tomorrow['tomorrow_count'] > count($tomorrow['tomorrow_preview']))
        <a href="{{ route('portal.transactions.index', ['tab' => 'upcoming', 'date_from' => now()->addDay()->toDateString(), 'date_to' => now()->addDay()->toDateString()]) }}"
           class="mt-2 inline-block text-xs font-medium text-primary-600 hover:underline">ดูทั้งหมด</a>
    @endif
</div>
@endif

<div class="tes-card tes-card-static portal-card">
    <div class="flex items-center justify-between gap-2">
        <h2 class="portal-card__title mb-0"><i class="fas fa-calendar-plus"></i> งานเก็บขนล่วงหน้า</h2>
        <a href="{{ route('portal.transactions.index', ['tab' => 'upcoming']) }}" class="text-xs font-medium text-primary-600 hover:underline">ดูทั้งหมด</a>
    </div>
    <div class="portal-preview-summary mt-3">
        <span class="portal-preview-summary__count">{{ number_format($upcoming['upcoming_count']) }}</span>
        <span class="portal-preview-summary__label">รายการที่ยังไม่เสร็จ (ภายใน {{ config('portal.upcoming_months') }} เดือน)</span>
    </div>
    @if(count($upcoming['upcoming_preview']) > 0)
        <ul class="portal-list portal-preview-list">
            @foreach($upcoming['upcoming_preview'] as $row)
                <li class="portal-list__item">
                    <a href="{{ route('portal.transactions.show', $row['id']) }}" class="portal-list__link">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="portal-list__ref">{{ $row['ref_no'] }}</p>
                                <p class="portal-list__meta">
                                    <i class="fas fa-calendar-day" aria-hidden="true"></i>
                                    <span>
                                        {{ $row['doc_date'] }}
                                        @if($row['time_in']) · {{ $row['time_in'] }} @endif
                                    </span>
                                </p>
                            </div>
                            <i class="fas fa-chevron-right text-xs text-gray-300 shrink-0" aria-hidden="true"></i>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
    @if(($upcoming['upcoming_more'] ?? 0) > 0)
        <a href="{{ route('portal.transactions.index', ['tab' => 'upcoming']) }}"
           class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-primary-600 hover:underline">
            มีเพิ่มอีก {{ number_format($upcoming['upcoming_more']) }} รายการ
            <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
        </a>
    @endif
</div>

<div class="space-y-2">
    @if($vehicleTrackingEnabled ?? false)
        <a href="{{ route('portal.tracking.index') }}" class="portal-btn portal-btn--primary portal-btn--block !bg-sky-600 hover:!bg-sky-700">
            <i class="fas fa-location-dot"></i> ตรวจสอบสถานะรถเก็บขน
        </a>
    @endif
    <a href="{{ route('portal.transactions.index') }}" class="portal-btn portal-btn--{{ ($vehicleTrackingEnabled ?? false) ? 'secondary' : 'primary' }} portal-btn--block">
        <i class="fas fa-list"></i> ดูรายการเก็บขนทั้งหมด
    </a>
    @if($contactRequestEnabled ?? false)
        <a href="{{ route('portal.contact') }}" class="portal-btn portal-btn--secondary portal-btn--block">
            <i class="fas fa-address-card text-gray-400"></i> ขอแก้ไขข้อมูลติดต่อ
        </a>
    @endif
</div>
@endsection
