@extends('layouts.portal')

@section('title', $hospital->hospital_name)

@section('header')
    @include('portal.partials.header', [
        'hospital' => $hospital,
        'displayName' => $displayName,
        'allowedHospitalCount' => $allowedHospitalCount,
        'currentRoute' => 'dashboard',
    ])
@endsection

@section('content')
{{-- สัญญา D3 --}}
<div class="mb-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
    <h2 class="text-sm font-semibold text-gray-900"><i class="fas fa-file-contract mr-1 text-blue-600"></i> สัญญา</h2>
    <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
        <div>
            <dt class="text-xs text-gray-500">เริ่มสัญญา</dt>
            <dd class="font-medium">{{ $contract['contract_start'] ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs text-gray-500">สิ้นสุดสัญญา</dt>
            <dd class="font-medium">{{ $contract['contract_end'] ?? '—' }}</dd>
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
    <span class="mt-3 inline-block rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
        {{ $contract['contract_status_label'] }}
        @if($contract['days_remaining'] !== null && $contract['contract_status'] !== 'expired')
            · เหลือ {{ $contract['days_remaining'] }} วัน
        @endif
    </span>
    @if($hasContractDocument ?? false)
        <a href="{{ route('portal.contract.download') }}"
           class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-blue-700 hover:underline">
            <i class="fas fa-file-pdf"></i> ดาวน์โหลดเอกสารสัญญา
        </a>
    @endif
    @if(($contract['contract_status'] ?? '') === 'expiring')
        <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
            <i class="fas fa-triangle-exclamation mr-1"></i>
            สัญญาใกล้หมดอายุ — กรุณาติดต่อ TES เพื่อต่อสัญญา
        </p>
    @endif
</div>

@include('portal.partials.collection-schedule', [
    'scheduleDisplay' => $scheduleDisplay,
    'scheduleStrict' => $scheduleStrict,
])

@if(($tomorrow['tomorrow_count'] ?? 0) > 0)
<div class="mb-4 rounded-xl border border-amber-200 bg-amber-50/90 p-4">
    <div class="flex items-center justify-between gap-2">
        <h2 class="text-sm font-semibold text-amber-950">
            <i class="fas fa-calendar-day mr-1"></i> พรุ่งนี้มีงานเก็บขน
        </h2>
        <span class="text-lg font-bold tabular-nums text-amber-900">{{ number_format($tomorrow['tomorrow_count']) }}</span>
    </div>
    <ul class="mt-2 space-y-1.5 border-t border-amber-200/80 pt-2">
        @foreach($tomorrow['tomorrow_preview'] as $row)
            <li>
                <a href="{{ route('portal.transactions.show', $row['id']) }}" class="flex justify-between text-xs text-amber-950 hover:text-amber-700">
                    <span>{{ $row['time_in'] ? $row['time_in'].' · ' : '' }}{{ $row['doc_date'] }}</span>
                    <span class="font-mono">{{ $row['ref_no'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    @if($tomorrow['tomorrow_count'] > count($tomorrow['tomorrow_preview']))
        <a href="{{ route('portal.transactions.index', ['tab' => 'upcoming', 'date_from' => now()->addDay()->toDateString(), 'date_to' => now()->addDay()->toDateString()]) }}"
           class="mt-2 block text-xs font-medium text-amber-800 hover:underline">ดูทั้งหมด</a>
    @endif
</div>
@endif

{{-- งานล่วงหน้า D4 --}}
<div class="mb-4 rounded-xl border border-violet-200 bg-violet-50/80 p-4">
    <div class="flex items-center justify-between gap-2">
        <h2 class="text-sm font-semibold text-violet-950">
            <i class="fas fa-calendar-plus mr-1"></i>
            งานเก็บขนล่วงหน้า
        </h2>
        <a href="{{ route('portal.transactions.index', ['tab' => 'upcoming']) }}" class="text-xs font-medium text-violet-800 hover:underline">ดูทั้งหมด</a>
    </div>
    <p class="mt-1 text-2xl font-bold tabular-nums text-violet-900">{{ number_format($upcoming['upcoming_count']) }}</p>
    <p class="text-xs text-violet-800">รายการที่ยังไม่เสร็จ (ภายใน {{ config('portal.upcoming_months') }} เดือน)</p>
    @if(count($upcoming['upcoming_preview']) > 0)
        <ul class="mt-3 space-y-2 border-t border-violet-200/80 pt-3">
            @foreach($upcoming['upcoming_preview'] as $row)
                <li>
                    <a href="{{ route('portal.transactions.show', $row['id']) }}"
                       class="flex justify-between gap-2 text-xs text-violet-950 hover:text-violet-700">
                        <span>{{ $row['doc_date'] }} @if($row['time_in']) · {{ $row['time_in'] }} @endif</span>
                        <span class="font-mono">{{ $row['ref_no'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
    @if(($upcoming['upcoming_more'] ?? 0) > 0)
        <p class="mt-2 text-xs text-violet-700">มีเพิ่มอีก {{ number_format($upcoming['upcoming_more']) }} รายการ (ภายใน {{ config('portal.upcoming_months') }} เดือน)</p>
    @endif
</div>

{{-- สรุปสถานะ — ลิงก์ไปแต่ละแท็บ --}}
<div class="grid grid-cols-2 gap-3 mb-4">
    <a href="{{ route('portal.transactions.index', ['tab' => 'pending']) }}"
       class="rounded-lg border border-gray-200 bg-white p-3 text-center shadow-sm hover:border-amber-300">
        <p class="text-2xl font-bold text-amber-600">{{ $counts['pending_today'] }}</p>
        <p class="text-xs text-gray-600">รอวันนี้</p>
    </a>
    <a href="{{ route('portal.transactions.index', ['tab' => 'in_progress']) }}"
       class="rounded-lg border border-gray-200 bg-white p-3 text-center shadow-sm hover:border-blue-300">
        <p class="text-2xl font-bold text-blue-600">{{ $counts['in_progress'] }}</p>
        <p class="text-xs text-gray-600">กำลังดำเนินการ</p>
    </a>
    <a href="{{ route('portal.transactions.index', ['tab' => 'completed']) }}"
       class="rounded-lg border border-gray-200 bg-white p-3 text-center shadow-sm hover:border-green-300">
        <p class="text-2xl font-bold text-green-600">{{ $counts['completed_month'] }}</p>
        <p class="text-xs text-gray-600">เสร็จเดือนนี้</p>
    </a>
    <a href="{{ route('portal.transactions.index', ['tab' => 'overdue']) }}"
       class="rounded-lg border border-gray-200 bg-white p-3 text-center shadow-sm hover:border-red-300">
        <p class="text-2xl font-bold text-red-600">{{ $counts['overdue'] }}</p>
        <p class="text-xs text-gray-600">ค้างเกินกำหนด</p>
    </a>
</div>

<div class="space-y-2">
    <a href="{{ route('portal.transactions.index') }}"
       class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-3 text-sm font-medium text-white hover:bg-blue-800">
        <i class="fas fa-list"></i>
        ดูรายการเก็บขนทั้งหมด
    </a>
    @if($contactRequestEnabled ?? false)
        <a href="{{ route('portal.contact') }}"
           class="flex w-full items-center justify-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50">
            <i class="fas fa-address-card text-gray-400"></i>
            ขอแก้ไขข้อมูลติดต่อ
        </a>
    @endif
</div>
@endsection
