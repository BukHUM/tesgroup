@extends('layouts.app')

@section('title', 'เอกสาร ตช. - TES Group')

@section('content')
@php
    $dateFrom = $date_from ?? now()->subDays(7)->toDateString();
    $dateTo = $date_to ?? now()->toDateString();
    $q = $q ?? '';
@endphp
<div class="p-6 space-y-6">
    <div class="tes-page-header flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-1">เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ (ตช.)</h2>
            <p class="text-gray-600 text-sm">ค้นหารายการเก็บขนแล้วพิมพ์ ตช.01–05 — แสดงหลักฐานยืนยันในระบบแทนลายเซ็น (ไม่พิมพ์รหัส PIN)</p>
            @include('partials.reports-nav-bar', [
                'catalog' => $catalog ?? [],
                'activeReportId' => $activeReportId ?? 'tor-chor',
                'wrapperClass' => 'mt-3',
            ])
        </div>
        <a href="{{ route('reports.index') }}" class="inline-flex items-center rounded-lg bg-gray-600 px-4 py-2 text-sm text-white hover:bg-gray-700">
            <i class="fas fa-arrow-left mr-2"></i>กลับเมนูรายงาน
        </a>
    </div>

    <div class="bg-sky-50 border border-sky-100 rounded-xl p-4 text-sm text-sky-900">
        <p class="font-medium mb-1">ฉบับเอกสาร</p>
        <ul class="grid grid-cols-1 md:grid-cols-2 gap-1 text-sky-800">
            @foreach($doc_meta as $meta)
                <li><span class="font-semibold">{{ $meta['code'] }}</span> — {{ $meta['copy_note'] }}</li>
            @endforeach
        </ul>
    </div>

    <form method="GET" action="{{ route('reports.tor-chor') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 print:hidden">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                @include('partials.flatpickr-date-field', [
                    'name' => 'date_from',
                    'id' => 'tor_chor_date_from',
                    'value' => $dateFrom,
                    'label' => 'ระหว่างวันที่',
                ])
            </div>
            <div>
                @include('partials.flatpickr-date-field', [
                    'name' => 'date_to',
                    'id' => 'tor_chor_date_to',
                    'value' => $dateTo,
                    'label' => 'ถึงวันที่',
                ])
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">ค้นหาเลขที่ / โรงพยาบาล</label>
                <input type="search" name="q" value="{{ $q }}" placeholder="เลขที่เอกสาร หรือชื่อโรงพยาบาล…"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="submit" class="inline-flex items-center rounded-lg bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-700">
                <i class="fas fa-search mr-2"></i>ค้นหา
            </button>
            <a href="{{ route('reports.tor-chor') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">ล้าง</a>
        </div>
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-900">รายการ (สูงสุด 50 รายการ)</h3>
            <span class="text-xs text-gray-500">{{ $transactions->count() }} รายการ</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3">วันที่</th>
                        <th class="px-4 py-3">เลขที่</th>
                        <th class="px-4 py-3">โรงพยาบาล</th>
                        <th class="px-4 py-3">รถ / คนขับ</th>
                        <th class="px-4 py-3 text-right">พิมพ์</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ $tx->doc_date ? \Carbon\Carbon::parse($tx->doc_date)->format('d/m/Y') : '—' }}
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-900">
                                {{ $tx->display_ref_no ?? ($tx->ref_no ?: '#'.$tx->id) }}
                            </td>
                            <td class="px-4 py-3">{{ $tx->hospital?->hospital_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-600">
                                {{ $tx->car?->car_no ?? '—' }}
                                <span class="text-gray-400">·</span>
                                {{ $tx->driver?->full_name ?? $tx->driver?->uname ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('transactions.tor-chor.all', $tx) }}"
                                   class="inline-flex items-center rounded-md bg-sky-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-sky-700"
                                   target="_blank" rel="noopener">
                                    <i class="fas fa-file-pdf mr-1"></i>ตช. ทั้งชุด
                                </a>
                                <a href="{{ route('transactions.show', $tx) }}"
                                   class="inline-flex items-center rounded-md border border-gray-300 px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50 ml-1">
                                    รายละเอียด
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-gray-500">ไม่พบรายการในช่วงที่เลือก</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@include('partials.flatpickr-dmy-assets')
