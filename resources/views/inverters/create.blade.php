@extends('layouts.app')

@section('title', 'เพิ่มเครื่องแปลงไฟ - TES Group')

@section('content')
<div class="p-6">
    @include('partials.form-page-header', [
        'title' => 'เพิ่มเครื่องแปลงไฟ',
        'subtitle' => 'เพิ่มข้อมูลเครื่องแปลงไฟและสร้าง QR Code (INV) เข้าระบบ',
    ])

    @include('partials.form-flash-alerts')

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50/80 px-4 py-2.5 text-sm text-gray-600 sm:px-6">
            ช่องที่มี <span class="font-medium text-red-500">*</span> ต้องกรอก
        </div>

        <form id="inverter-main-form" action="{{ route('inverters.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('partials.form-return-to', ['fallback' => route('inverters.index', [], false)])

            @include('inverters.partials.form-content', [
                'inverter' => null,
                'hospitals' => $hospitals,
                'parentZoneRoutes' => $parentZoneRoutes,
                'suggestedQrCode' => $suggestedQrCode,
                'cancelUrl' => route('inverters.index'),
            ])
        </form>
    </div>
</div>
@endsection

@push('scripts')
@include('inverters.partials.form-placement-script', [
    'parentZoneRoutes' => $parentZoneRoutes,
    'hospitals' => $hospitals,
])
@include('inverters.partials.form-qr-script')
@endpush
