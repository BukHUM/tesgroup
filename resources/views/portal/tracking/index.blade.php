@extends('layouts.portal')

@section('title', 'ติดตามรถเก็บขน')

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'tracking'])
@endsection

@section('content')
<div class="mb-4">
    <h1 class="text-lg font-bold text-gray-900">ตรวจสอบสถานะรถเก็บขน</h1>
    <p class="mt-1 text-sm text-gray-600">
        แสดงตำแหน่งล่าสุดจากมือถือพนักงานขณะ<strong>กำลังเดินทางมา</strong>โรงพยาบาล
        — ต่างจากข้อความ LINE ตอนแจ้งออกเดินทางที่เป็นจุดตัดสินใจ ณ เวลานั้น
    </p>
    <p class="mt-1 text-xs text-gray-500">
        เมื่อถึงหน้างาน เช็คเอาท์ หรือพนักงานหยุดส่งพิกัดแล้ว จะไม่แสดงตำแหน่ง (เพื่อความเป็นส่วนตัว)
    </p>
</div>

@if($items->isEmpty())
    <div class="tes-card tes-card-static portal-empty">
        ไม่มีงานเก็บขนที่ตรวจสอบได้ในขณะนี้
    </div>
@else
    <ul class="portal-list">
        @foreach($items as $row)
            @php
                /** @var \App\Models\Transaction $tx */
                $tx = $row['transaction'];
                $tr = $row['tracking'];
            @endphp
            <li class="portal-list__item">
                @if($tr['can_open_map'])
                    <a href="{{ route('portal.tracking.show', $tx->id) }}" class="portal-list__link">
                        @include('portal.tracking.partials.list-row', ['tx' => $tx, 'tr' => $tr])
                    </a>
                @else
                    <div class="portal-list__link cursor-default opacity-95">
                        @include('portal.tracking.partials.list-row', ['tx' => $tx, 'tr' => $tr])
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endif
@endsection
