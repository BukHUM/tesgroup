@extends('layouts.portal')

@section('title', 'ใบเสร็จ — '.$transaction->display_ref_no)
@section('body_class', 'tes-portal-receipt-page')

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'transactions'])
@endsection

@section('content')
<a href="{{ route('portal.transactions.show', $transaction->id) }}" class="portal-back-link">
    <i class="fas fa-arrow-left text-xs"></i> กลับรายละเอียด
</a>

<div class="tes-card tes-card-static portal-card">
    <h1 class="text-lg font-bold text-gray-900">ใบเสร็จ {{ $transaction->display_ref_no }}</h1>
    @if(!empty($notReady))
        <p class="mt-4 text-sm text-gray-700">ใบเสร็จจะพร้อมหลังยืนยันการเก็บขน</p>
        <a href="{{ route('portal.transactions.show', $transaction->id) }}" class="portal-btn portal-btn--secondary mt-4 inline-flex">
            <i class="fas fa-arrow-left mr-1"></i> กลับรายละเอียด
        </a>
    @elseif($previewB64 !== '')
        <div class="portal-receipt-actions mt-4 flex flex-wrap gap-2">
            @if(!empty($downloadUrl))
                <a href="{{ $downloadUrl }}" class="portal-btn portal-btn--primary inline-flex" download>
                    <i class="fas fa-download" aria-hidden="true"></i> ดาวน์โหลดรูปใบเสร็จ
                </a>
            @endif
            <button type="button" class="portal-btn portal-btn--secondary inline-flex" onclick="window.print()">
                <i class="fas fa-print" aria-hidden="true"></i> พิมพ์
            </button>
            <a href="data:image/png;base64,{{ $previewB64 }}" target="_blank" rel="noopener"
               class="portal-btn portal-btn--secondary inline-flex">
                <i class="fas fa-up-right-from-square" aria-hidden="true"></i> เปิดเต็มจอ
            </a>
        </div>
        <div class="portal-receipt-preview mt-4 overflow-auto rounded-lg border border-gray-200 bg-white p-2">
            <img src="data:image/png;base64,{{ $previewB64 }}" alt="ใบเสร็จ {{ $transaction->display_ref_no }}" class="portal-receipt-image mx-auto max-w-full">
        </div>
        <p class="mt-3 text-sm text-gray-600">ซูมด้วยการขยายนิ้วบนรูป หรือกดดาวน์โหลดเพื่อบันทึกลงเครื่อง</p>
    @else
        <p class="mt-4 text-sm text-amber-700">ไม่พบข้อมูลใบเสร็จ — ติดต่อ TES Group</p>
    @endif
</div>
@endsection
