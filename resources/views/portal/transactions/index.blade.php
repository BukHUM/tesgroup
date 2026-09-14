@extends('layouts.portal')

@section('title', 'รายการเก็บขน')

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'transactions'])
@endsection

@section('content')
@php
    $filterParams = $filters->queryParams();
    $today = now()->toDateString();
    $datePresets = [
        ['label' => 'วันนี้', 'from' => $today, 'to' => $today],
        ['label' => '7 วัน', 'from' => now()->subDays(6)->toDateString(), 'to' => $today],
        ['label' => '30 วัน', 'from' => now()->subDays(29)->toDateString(), 'to' => $today],
        ['label' => 'เดือนนี้', 'from' => now()->startOfMonth()->toDateString(), 'to' => $today],
    ];
@endphp

<details class="tes-card tes-card-static portal-card portal-filter mb-4" {{ $filters->hasAny() ? 'open' : '' }}>
    <summary class="text-sm font-medium text-gray-800 px-0 py-0">
        <i class="fas fa-filter mr-1 text-primary-600"></i> กรอง / ค้นหา
        @if($filters->hasAny())
            <span class="ml-1 rounded-full bg-primary-100 px-2 py-0.5 text-xs font-normal text-primary-800">ใช้งานอยู่</span>
        @endif
    </summary>
    <form method="GET" action="{{ route('portal.transactions.index') }}" class="mt-3 space-y-3 border-t border-gray-100 pt-3">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div>
            <p class="portal-label mb-2">ช่วงวันที่ด่วน</p>
            <div class="portal-date-chips">
                @foreach($datePresets as $preset)
                    @php
                        $presetActive = $filters->dateFrom === $preset['from'] && $filters->dateTo === $preset['to'];
                        $presetQuery = array_merge(['tab' => $tab], $filterParams, [
                            'date_from' => $preset['from'],
                            'date_to' => $preset['to'],
                        ]);
                    @endphp
                    <a href="{{ route('portal.transactions.index', $presetQuery) }}"
                       class="portal-date-chip {{ $presetActive ? 'portal-date-chip--active' : '' }}">
                        {{ $preset['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label for="date_from" class="portal-label">ตั้งแต่วันที่</label>
                <input type="date" name="date_from" id="date_from" value="{{ $filters->dateFrom }}" class="portal-input">
            </div>
            <div>
                <label for="date_to" class="portal-label">ถึงวันที่</label>
                <input type="date" name="date_to" id="date_to" value="{{ $filters->dateTo }}" class="portal-input">
            </div>
        </div>
        <div>
            <label for="search" class="portal-label">เลขที่อ้างอิง / รหัสงาน</label>
            <input type="search" name="search" id="search" value="{{ $filters->search }}" placeholder="เช่น TX-2026 หรือ 12345" class="portal-input">
            @if($filters->hasSearch())
                <p class="mt-1 text-xs text-amber-700">โหมดค้นหา: แสดงทุกสถานะที่ตรงเงื่อนไข</p>
            @endif
        </div>
        @if($wasteTypes->isNotEmpty())
            <div>
                <label for="waste_type_id" class="portal-label">ประเภทขยะ</label>
                <select name="waste_type_id" id="waste_type_id" class="portal-select">
                    <option value="">— ทั้งหมด —</option>
                    @foreach($wasteTypes as $wt)
                        <option value="{{ $wt->id }}" @selected($filters->wasteTypeId === $wt->id)>{{ $wt->waste_name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="flex gap-2">
            <button type="submit" class="portal-btn portal-btn--primary flex-1">ใช้ตัวกรอง</button>
            <a href="{{ route('portal.transactions.index', ['tab' => $tab]) }}" class="portal-btn portal-btn--secondary">ล้าง</a>
        </div>
    </form>
</details>

@include('portal.partials.transaction-tabs', compact('tabs', 'tabCounts', 'tab', 'filterParams'))

@if($transactions->isEmpty())
    <div class="tes-card tes-card-static portal-empty portal-empty--rich">
        <div class="portal-empty__icon" aria-hidden="true"><i class="fas fa-inbox"></i></div>
        @if($filters->hasAny())
            <p class="portal-empty__title">ไม่พบรายการตามเงื่อนไข</p>
            <p class="portal-empty__hint">ลองปรับช่วงวันที่หรือล้างตัวกรอง</p>
            <a href="{{ route('portal.transactions.index', ['tab' => $tab]) }}" class="portal-btn portal-btn--secondary mt-3 inline-flex">
                ล้างตัวกรอง
            </a>
        @else
            <p class="portal-empty__title">ไม่มีรายการในหมวดนี้</p>
            <p class="portal-empty__hint">ลองเลือกแท็บอื่นหรือดูภาพรวมบนแดชบอร์ด</p>
            <a href="{{ route('portal.dashboard') }}" class="portal-btn portal-btn--secondary mt-3 inline-flex">
                กลับภาพรวม
            </a>
        @endif
    </div>
@else
    <ul class="portal-list">
        @foreach($transactions as $tx)
            @php
                $syncState = $portalSyncStates[$tx->id] ?? '';
                $portalDeferred = (bool) ($portalDeferredFlags[$tx->id] ?? false);
                $badge = \App\Support\TransactionListStatus::portalListBadge(
                    $tx,
                    $syncState !== '' ? $syncState : null,
                    $portalDeferred,
                );
                $needsPin = $syncState === \App\Support\PortalSyncState::READY_TO_CONFIRM;
            @endphp
            <li class="portal-list__item">
                <a href="{{ route('portal.transactions.show', $tx->id) }}" class="portal-list__link portal-txn-card">
                    <div class="flex items-center gap-3">
                        <div class="{{ $badge['icon_wrap_class'] }}" aria-hidden="true">
                            <i class="fas {{ $badge['icon'] }}"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="portal-txn-card__ref">{{ $tx->display_ref_no }}</p>
                                    <p class="portal-txn-card__meta">
                                        <i class="fas fa-calendar-day" aria-hidden="true"></i>
                                        <span>
                                            {{ $tx->doc_date?->format('d/m/Y') }}
                                            @if($tx->time_in) · {{ substr((string) $tx->time_in, 0, 5) }} @endif
                                        </span>
                                    </p>
                                    @if($tx->wasteType)
                                        <p class="portal-txn-card__meta portal-txn-card__meta--waste">
                                            <i class="fas fa-recycle" aria-hidden="true"></i>
                                            <span>{{ $tx->wasteType->waste_name }}</span>
                                        </p>
                                    @endif
                                    @if($needsPin)
                                        <p class="portal-txn-card__hint">
                                            <i class="fas fa-key" aria-hidden="true"></i> รอยืนยัน PIN
                                        </p>
                                    @endif
                                </div>
                                <span class="{{ $badge['badge_class'] }} shrink-0">
                                    <i class="fas {{ $badge['icon'] }}" aria-hidden="true"></i>
                                    {{ $badge['label'] }}
                                </span>
                            </div>
                        </div>
                        <i class="fas fa-chevron-right portal-txn-card__chevron shrink-0" aria-hidden="true"></i>
                    </div>
                </a>
            </li>
        @endforeach
    </ul>
    @if($transactions->hasPages())
        <div class="mt-4">{{ $transactions->links() }}</div>
    @endif
@endif
@endsection
