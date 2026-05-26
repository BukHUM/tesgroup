@extends('layouts.app')

@section('title', 'เพิ่มรถเก็บขน - TES Group')

@section('content')
<div class="p-6">
    @include('partials.form-page-header', [
        'title' => 'เพิ่มรถเก็บขน',
        'subtitle' => 'เพิ่มทะเบียนรถและ QR Code เข้าระบบ',
    ])

    @include('partials.form-flash-alerts')

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50/80 px-4 py-2.5 text-sm text-gray-600 sm:px-6">
            ช่องที่มี <span class="font-medium text-red-500">*</span> ต้องกรอก
        </div>

        <form id="vehicle-main-form" action="{{ route('vehicles.store') }}" method="POST">
            @csrf
            @include('partials.form-return-to')

            @include('vehicles.partials.form-content', [
                'car' => null,
                'routeZones' => $routeZones,
                'selectedRouteZoneIds' => [],
                'cancelUrl' => route('vehicles.index'),
            ])
        </form>
    </div>
</div>
@endsection

@push('scripts')
@include('vehicles.partials.form-qr-script')
@endpush
