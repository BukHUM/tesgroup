@extends('layouts.app')

@section('title', 'ผลการค้นหา - TES Group')

@section('content')
@php
    $typeLabels = [
        'user' => 'พนักงาน',
        'hospital' => 'โรงพยาบาล',
        'factory' => 'โรงกำจัดมูลฝอย',
        'supplier' => 'ตัวแทนจำหน่าย',
        'vehicle' => 'รถเก็บขน',
        'transaction' => 'รายการ',
        'waste_type' => 'ประเภทมูลฝอย',
    ];
@endphp
<div class="p-6">
    <div class="tes-page-header mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">ผลการค้นหา</h2>
        <p class="text-gray-600">
            @if($query !== '')
                คำค้นหา “{{ $query }}” — พบ {{ number_format(count($results)) }} รายการ
                <span class="text-sm text-gray-500">(แสดงเฉพาะข้อมูลในสายงานที่คุณดูแล ยกเว้นผู้ดูแลระบบ)</span>
            @else
                พิมพ์คำค้นหาอย่างน้อย 2 ตัวอักษร
            @endif
        </p>
    </div>

    <div class="mb-6 bg-white rounded-lg shadow-sm border border-gray-200 p-4">
        <form method="GET" action="{{ route('search.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <label for="search_q" class="mb-1 block text-sm font-medium text-gray-700">คำค้นหา</label>
                <input type="text" id="search_q" name="q" value="{{ $query }}"
                       placeholder="พนักงาน, โรงพยาบาล, ทะเบียนรถ, รหัสรายการ..."
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500"
                       autofocus>
            </div>
            <button type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm text-white hover:bg-primary-700">
                <i class="fas fa-search mr-1.5"></i>ค้นหา
            </button>
        </form>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        @if($query !== '' && mb_strlen($query) < 2)
            <div class="p-8 text-center text-gray-500">
                <i class="fas fa-info-circle mb-2 text-xl text-gray-400"></i>
                <p>กรุณาพิมพ์อย่างน้อย 2 ตัวอักษร</p>
            </div>
        @elseif($query !== '' && count($results) === 0)
            <div class="p-8 text-center text-gray-500">
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-gray-100">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <p class="font-medium text-gray-600">ไม่พบผลการค้นหา</p>
                <p class="mt-1 text-sm text-gray-400">ลองใช้คำค้นหาอื่น หรือตรวจสอบสายงานที่ดูแล</p>
            </div>
        @elseif(count($results) > 0)
            <ul class="divide-y divide-gray-100">
                @foreach($results as $result)
                    <li>
                        <a href="{{ $result['url'] }}"
                           class="flex items-start gap-3 px-4 py-3 transition-colors hover:bg-gray-50">
                            <div class="mt-0.5 flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-gray-100">
                                <i class="{{ $result['icon'] }} {{ $result['icon_color'] }} text-sm"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-900">{!! $result['title'] !!}</p>
                                <p class="mt-0.5 text-sm text-gray-600">{{ $result['subtitle'] }}</p>
                                <span class="mt-1 inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-800">
                                    {{ $typeLabels[$result['type']] ?? $result['type'] }}
                                </span>
                            </div>
                            <i class="fas fa-chevron-right mt-2 text-xs text-gray-300"></i>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="p-8 text-center text-gray-500">
                <p>เริ่มต้นด้วยการพิมพ์คำค้นหาด้านบน</p>
            </div>
        @endif
    </div>
</div>
@endsection
