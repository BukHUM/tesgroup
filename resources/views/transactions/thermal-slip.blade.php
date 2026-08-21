@extends('layouts.app')

@section('title', 'สลิป thermal — '.$transaction->display_ref_no)

@php
    $isSummary = ($variant ?? 'full') === 'summary';
@endphp

@section('content')
<div class="p-6 tes-thermal-slip-page">
    <div class="mb-6 tes-thermal-slip-chrome">
        <a href="{{ route('transactions.show', $transaction->id) }}"
           class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 mb-3">
            <i class="fas fa-arrow-left mr-2"></i>กลับรายละเอียดการขนส่ง
        </a>
        <h2 class="text-2xl font-bold text-gray-900">สลิป thermal (58mm)</h2>
        <p class="mt-1 text-gray-600">
            รหัสรายการ: <span class="font-medium text-gray-900">{{ $transaction->display_ref_no }}</span>
            — รูปแบบเดียวกับที่พิมพ์จากแอปมือถือ
        </p>
    </div>

    <div class="tes-thermal-slip-actions tes-thermal-slip-chrome mb-4 flex flex-wrap items-center gap-2">
        <div class="inline-flex rounded-lg border border-gray-300 bg-white p-0.5 shadow-sm">
            <a href="{{ $summaryUrl }}"
               class="inline-flex items-center rounded-md px-3 py-2 text-sm font-medium transition-colors {{ $isSummary ? 'bg-primary-600 text-white' : 'text-gray-700 hover:bg-gray-50' }}">
                ฉบับย่อ
            </a>
            <a href="{{ $fullUrl }}"
               class="inline-flex items-center rounded-md px-3 py-2 text-sm font-medium transition-colors {{ ! $isSummary ? 'bg-primary-600 text-white' : 'text-gray-700 hover:bg-gray-50' }}">
                ฉบับเต็ม
            </a>
        </div>
        <a href="{{ $downloadUrl }}"
           class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-700 transition-colors"
           download>
            <i class="fas fa-download mr-2"></i>ดาวน์โหลด PNG
        </a>
        <button type="button"
                onclick="window.print()"
                class="inline-flex items-center rounded-lg border border-indigo-300 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-800 hover:bg-indigo-100 transition-colors">
            <i class="fas fa-print mr-2"></i>พิมพ์
        </button>
        <a href="{{ $imageUrl }}"
           target="_blank" rel="noopener"
           class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors">
            <i class="fas fa-expand mr-2"></i>เปิดรูปเต็มจอ
        </a>
    </div>
    <p class="mb-3 text-sm text-gray-600 tes-thermal-slip-chrome">
        กำลังดู: <span class="font-medium text-gray-900">{{ $isSummary ? 'ฉบับย่อ (รวมน้ำหนัก)' : 'ฉบับเต็ม (รายถัง/รายการ)' }}</span>
    </p>

    <div class="tes-thermal-slip-preview overflow-auto rounded-lg border border-gray-200 bg-white p-3 shadow-sm max-w-md">
        <img src="{{ $imageUrl }}"
             alt="สลิป thermal {{ $transaction->display_ref_no }}"
             class="mx-auto max-w-full block tes-thermal-slip-image"
             style="width: 288px;">
    </div>
    <p class="mt-3 text-sm text-gray-500 tes-thermal-slip-chrome">
        กดพิมพ์แล้วเลือกเครื่องพิมพ์ — ถ้ามีเครื่อง thermal ให้เลือกขนาดกระดาษ 58mm หรือปรับขอบให้พอดีสลิป
    </p>
</div>

<style>
@media print {
    @page {
        margin: 0;
        size: auto;
    }

    html, body {
        background: #fff !important;
        margin: 0 !important;
        padding: 0 !important;
        height: auto !important;
        min-height: 0 !important;
        overflow: hidden !important;
    }

    /* ซ่อน chrome / layout ด้วย display เพื่อไม่ให้กินความสูงจนขึ้นหน้าเปล่า */
    .tes-sidebar,
    #sidebar,
    #sidebarBackdrop,
    #sidebarToggle,
    header,
    .tes-header,
    aside,
    nav,
    footer,
    .tes-thermal-slip-chrome {
        display: none !important;
    }

    .tes-main-content,
    #mainContent,
    .tes-thermal-slip-page {
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
        max-width: none !important;
        min-height: 0 !important;
        height: auto !important;
        overflow: visible !important;
        background: #fff !important;
        box-shadow: none !important;
        border: none !important;
    }

    /* จัดสลิปกึ่งกลางหน้ากระดาษ */
    .tes-thermal-slip-preview {
        position: fixed !important;
        left: 50% !important;
        top: 0 !important;
        transform: translateX(-50%) !important;
        width: 58mm !important;
        max-width: 58mm !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        box-shadow: none !important;
        overflow: visible !important;
        background: #fff !important;
        border-radius: 0 !important;
    }

    .tes-thermal-slip-preview img,
    .tes-thermal-slip-image {
        display: block !important;
        width: 58mm !important;
        max-width: 58mm !important;
        height: auto !important;
        margin: 0 auto !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
}
</style>
@endsection
