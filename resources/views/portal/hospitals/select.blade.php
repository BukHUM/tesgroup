@extends('layouts.portal')

@section('title', 'เลือกโรงพยาบาล')

@section('portal_shell', 'tes-portal-shell')

@section('content')
<div class="portal-pick-header">
    <div class="portal-pick-header__bar">
        <img src="{{ asset('logo-removebg-preview.png') }}" alt="TES Group" width="72" height="28" decoding="async">
        <form method="POST" action="{{ route('portal.logout') }}" class="m-0">
            @csrf
            <button type="submit" class="portal-pick-header__logout">ออกจากระบบ</button>
        </form>
    </div>

    <h1 class="text-xl font-bold text-gray-900">เลือกโรงพยาบาล</h1>
    @if($displayName)
        <p class="mt-1 text-sm text-gray-600">สวัสดี, {{ $displayName }}</p>
    @endif
    <p class="mt-1 text-sm text-gray-500">บัญชีของคุณเข้าถึงได้ {{ $hospitals->count() }} แห่ง</p>
</div>

<ul class="portal-list m-0 p-0 list-none">
    @foreach($hospitals as $h)
        <li class="portal-list__item">
            <form method="POST" action="{{ route('portal.hospitals.choose', $h['id']) }}" class="portal-hospital-form">
                @csrf
                <button type="submit"
                        class="portal-hospital-card {{ ($lastHospitalId ?? null) === $h['id'] ? 'portal-hospital-card--last' : '' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="portal-hospital-card__name">
                                {{ $h['name'] }}
                                @if(($lastHospitalId ?? null) === $h['id'])
                                    <span class="ml-1 inline-block rounded-full bg-primary-100 px-2 py-0.5 text-xs font-normal text-primary-800">ใช้ล่าสุด</span>
                                @endif
                            </p>
                            @if($h['code'])
                                <p class="mt-0.5 text-xs text-gray-500">รหัส {{ $h['code'] }}</p>
                            @endif
                            <p class="portal-hospital-card__meta">
                                งานล่วงหน้าเหลือ <strong>{{ number_format($h['upcoming_count']) }}</strong> รายการ
                            </p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @php
                                    $contractBadge = match ($h['contract_status'] ?? '') {
                                        'expired' => 'portal-contract-badge--expired',
                                        'expiring' => 'portal-contract-badge--expiring',
                                        'active' => 'portal-contract-badge--active',
                                        default => 'portal-contract-badge--neutral',
                                    };
                                @endphp
                                <span class="portal-hospital-card__badge {{ $contractBadge }}">{{ $h['contract_status_label'] ?? 'สัญญา' }}</span>
                                @if(($h['awaiting_confirm'] ?? 0) > 0)
                                    <span class="portal-hospital-card__badge portal-hospital-card__badge--pin">
                                        <i class="fas fa-key text-[10px]" aria-hidden="true"></i>
                                        รอยืนยัน {{ number_format($h['awaiting_confirm']) }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <i class="fas fa-chevron-right shrink-0 text-gray-400 mt-1" aria-hidden="true"></i>
                    </div>
                </button>
            </form>
        </li>
    @endforeach
</ul>
@endsection
