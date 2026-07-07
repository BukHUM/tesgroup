@extends('layouts.portal')

@section('title', 'รายการเก็บขน')

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'transactions'])
@endsection

@section('content')
@php $filterParams = $filters->queryParams(); @endphp

<details class="tes-card tes-card-static portal-card portal-filter mb-4" {{ $filters->hasAny() ? 'open' : '' }}>
    <summary class="text-sm font-medium text-gray-800 px-0 py-0">
        <i class="fas fa-filter mr-1 text-primary-600"></i> กรอง / ค้นหา
        @if($filters->hasAny())
            <span class="ml-1 rounded-full bg-primary-100 px-2 py-0.5 text-xs font-normal text-primary-800">ใช้งานอยู่</span>
        @endif
    </summary>
    <form method="GET" action="{{ route('portal.transactions.index') }}" class="mt-3 space-y-3 border-t border-gray-100 pt-3">
        <input type="hidden" name="tab" value="{{ $tab }}">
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
    <div class="tes-card tes-card-static portal-empty">
        @if($filters->hasAny())
            ไม่พบรายการตามเงื่อนไขที่เลือก
        @else
            ไม่มีรายการในหมวดนี้
        @endif
    </div>
@else
    <ul class="portal-list">
        @foreach($transactions as $tx)
            @php
                $badge = \App\Support\TransactionListStatus::resolve($tx);
                $syncState = $portalSyncStates[$tx->id] ?? '';
                $syncBadge = $syncState !== '' ? \App\Support\PortalSyncState::listBadge($syncState) : null;
                if ($syncBadge !== null && in_array($syncState, [
                    \App\Support\PortalSyncState::SYNCING,
                    \App\Support\PortalSyncState::AWAITING_EVIDENCE,
                    \App\Support\PortalSyncState::READY_TO_CONFIRM,
                ], true)) {
                    $badge = $syncBadge;
                }
                $needsPin = $syncState === \App\Support\PortalSyncState::READY_TO_CONFIRM;
            @endphp
            <li class="portal-list__item">
                <a href="{{ route('portal.transactions.show', $tx->id) }}" class="portal-list__link">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-mono text-sm font-semibold text-gray-900">{{ $tx->display_ref_no }}</p>
                            <p class="mt-0.5 text-sm text-gray-700">
                                {{ $tx->doc_date?->format('d/m/Y') }}
                                @if($tx->time_in) · {{ substr((string) $tx->time_in, 0, 5) }} @endif
                            </p>
                            @if($tx->wasteType)
                                <p class="mt-1 text-xs text-gray-500">{{ $tx->wasteType->waste_name }}</p>
                            @endif
                            @if($needsPin)
                                <p class="mt-1 text-xs font-medium text-indigo-800">
                                    <i class="fas fa-key mr-0.5"></i> รอยืนยัน PIN
                                </p>
                            @endif
                        </div>
                        <span class="{{ $badge['badge_class'] }} shrink-0 text-xs">{{ $badge['label'] }}</span>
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
