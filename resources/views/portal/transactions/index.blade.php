@extends('layouts.portal')

@section('title', 'รายการเก็บขน')

@section('header')
    @include('portal.partials.header', [
        'hospital' => $hospital,
        'displayName' => $displayName,
        'allowedHospitalCount' => $allowedHospitalCount,
        'currentRoute' => 'transactions',
    ])
@endsection

@section('content')
@php
    $filterParams = $filters->queryParams();
@endphp

<details class="mb-4 rounded-xl border border-gray-200 bg-white" {{ $filters->hasAny() ? 'open' : '' }}>
    <summary class="cursor-pointer px-4 py-3 text-sm font-medium text-gray-800">
        <i class="fa-solid fa-filter mr-1 text-gray-400"></i> กรอง / ค้นหา
        @if($filters->hasAny())
            <span class="ml-1 rounded-full bg-blue-100 px-2 py-0.5 text-xs font-normal text-blue-800">ใช้งานอยู่</span>
        @endif
    </summary>
    <form method="GET" action="{{ route('portal.transactions.index') }}" class="space-y-3 border-t border-gray-100 px-4 py-3">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label for="date_from" class="mb-1 block text-xs text-gray-500">ตั้งแต่วันที่</label>
                <input type="date" name="date_from" id="date_from" value="{{ $filters->dateFrom }}"
                       class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
            </div>
            <div>
                <label for="date_to" class="mb-1 block text-xs text-gray-500">ถึงวันที่</label>
                <input type="date" name="date_to" id="date_to" value="{{ $filters->dateTo }}"
                       class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
            </div>
        </div>
        <div>
            <label for="search" class="mb-1 block text-xs text-gray-500">เลขที่อ้างอิง / รหัสงาน</label>
            <input type="search" name="search" id="search" value="{{ $filters->search }}"
                   placeholder="เช่น TX-2026 หรือ 12345"
                   class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
            @if($filters->hasSearch())
                <p class="mt-1 text-xs text-amber-700">โหมดค้นหา: แสดงทุกสถานะที่ตรงเงื่อนไข</p>
            @endif
        </div>
        @if($wasteTypes->isNotEmpty())
            <div>
                <label for="waste_type_id" class="mb-1 block text-xs text-gray-500">ประเภทขยะ</label>
                <select name="waste_type_id" id="waste_type_id" class="w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
                    <option value="">— ทั้งหมด —</option>
                    @foreach($wasteTypes as $wt)
                        <option value="{{ $wt->id }}" @selected($filters->wasteTypeId === $wt->id)>{{ $wt->waste_name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-blue-700 px-3 py-2 text-sm font-medium text-white hover:bg-blue-800">
                ใช้ตัวกรอง
            </button>
            <a href="{{ route('portal.transactions.index', ['tab' => $tab]) }}"
               class="rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                ล้าง
            </a>
        </div>
    </form>
</details>

<div class="mb-3 -mx-1 overflow-x-auto">
    <div class="flex min-w-max gap-1 px-1 pb-1">
        @foreach($tabs as $key => $label)
            <a href="{{ route('portal.transactions.index', array_merge(['tab' => $key], $filterParams)) }}"
               class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-medium {{ $tab === $key ? 'bg-blue-700 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                {{ $label }}
                <span class="ml-1 tabular-nums opacity-80">({{ number_format($tabCounts[$key] ?? 0) }})</span>
            </a>
        @endforeach
    </div>
</div>

@if($transactions->isEmpty())
    <div class="rounded-xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500">
        @if($filters->hasAny())
            ไม่พบรายการตามเงื่อนไขที่เลือก
        @else
            ไม่มีรายการในหมวดนี้
        @endif
    </div>
@else
    <ul class="space-y-2">
        @foreach($transactions as $tx)
            @php $badge = \App\Support\TransactionListStatus::resolve($tx); @endphp
            <li>
                <a href="{{ route('portal.transactions.show', $tx->id) }}"
                   class="block rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:border-blue-300 hover:shadow-md">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-mono text-sm font-semibold text-gray-900">{{ $tx->display_ref_no }}</p>
                            <p class="mt-0.5 text-sm text-gray-700">
                                {{ $tx->doc_date?->format('d/m/Y') }}
                                @if($tx->time_in)
                                    · {{ substr((string) $tx->time_in, 0, 5) }}
                                @endif
                            </p>
                            @if($tx->wasteType)
                                <p class="mt-1 text-xs text-gray-500">{{ $tx->wasteType->waste_name }}</p>
                            @endif
                        </div>
                        <span class="{{ $badge['badge_class'] }} shrink-0">{{ $badge['label'] }}</span>
                    </div>
                </a>
            </li>
        @endforeach
    </ul>

    @if($transactions->hasPages())
        <div class="mt-4">
            {{ $transactions->links() }}
        </div>
    @endif
@endif
@endsection
