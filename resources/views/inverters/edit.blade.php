@extends('layouts.app')

@section('title', 'แก้ไขเครื่องแปลงไฟ - TES Group')

@section('content')
<div class="p-6">
    @include('partials.form-page-header', [
        'title' => 'แก้ไขเครื่องแปลงไฟ',
        'subtitle' => $inverter->brand_text . ' · ' . $inverter->model,
    ])

    @include('partials.form-flash-alerts')

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50/80 px-4 py-2.5 text-sm text-gray-600 sm:px-6">
            ช่องที่มี <span class="font-medium text-red-500">*</span> ต้องกรอก
        </div>

        <form id="inverter-main-form" action="{{ route('inverters.update', $inverter) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('partials.form-return-to', ['fallback' => route('inverters.index', [], false)])

            @include('inverters.partials.form-content', [
                'inverter' => $inverter,
                'hospitals' => $hospitals,
                'parentZoneRoutes' => $parentZoneRoutes,
                'formRouteId' => $formRouteId,
                'suggestedQrCode' => $suggestedQrCode ?? null,
                'cancelUrl' => route('inverters.show', $inverter),
                'submitLabel' => 'บันทึกการเปลี่ยนแปลง',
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
