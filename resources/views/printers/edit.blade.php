@extends('layouts.app')

@section('title', 'แก้ไขข้อมูลปริ๊นเตอร์ - TES Group')

@section('content')
<div class="p-6">
    @include('partials.form-page-header', [
        'title' => 'แก้ไขข้อมูลปริ๊นเตอร์',
        'subtitle' => $printer->brand_text . ' · ' . $printer->model,
    ])

    @include('partials.form-flash-alerts')

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50/80 px-4 py-2.5 text-sm text-gray-600 sm:px-6">
            ช่องที่มี <span class="font-medium text-red-500">*</span> ต้องกรอก
        </div>

        <form id="printer-main-form" action="{{ route('printers.update', $printer) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('partials.form-return-to')
            @method('PUT')

            @include('printers.partials.form-content', [
                'printer' => $printer,
                'routeZones' => $routeZones,
                'suggestedQrCode' => $suggestedQrCode ?? null,
                'cancelUrl' => route('printers.show', $printer),
            ])
        </form>
    </div>
</div>
@endsection

@push('scripts')
@include('printers.partials.form-qr-script')
@endpush
