@extends('layouts.app')

@section('title', 'เพิ่มปริ๊นเตอร์ใหม่ - TES Group')

@section('content')
<div class="p-6">
    @include('partials.form-page-header', [
        'title' => 'เพิ่มปริ๊นเตอร์ใหม่',
        'subtitle' => 'เพิ่มข้อมูลปริ๊นเตอร์และสร้าง QR Code เข้าระบบ',
    ])

    @include('partials.form-flash-alerts')

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50/80 px-4 py-2.5 text-sm text-gray-600 sm:px-6">
            ช่องที่มี <span class="font-medium text-red-500">*</span> ต้องกรอก
        </div>

        <form id="printer-main-form" action="{{ route('printers.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('partials.form-return-to')

            @include('printers.partials.form-content', [
                'printer' => null,
                'routeZones' => $routeZones,
                'suggestedQrCode' => $suggestedQrCode,
                'cancelUrl' => route('printers.index'),
            ])
        </form>
    </div>
</div>
@endsection

@push('scripts')
@include('printers.partials.form-qr-script')
@endpush
