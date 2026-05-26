@extends('layouts.app')

@section('title', 'แก้ไขถังขยะ - TES Group')

@section('content')
<div class="p-6">
    @include('partials.form-page-header', [
        'title' => 'แก้ไขถังขยะ',
        'subtitle' => filled($tank->tank_name) ? $tank->tank_name . ' · ' . $tank->tank_code : $tank->tank_code,
    ])

    @include('partials.form-flash-alerts')

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50/80 px-4 py-2.5 text-sm text-gray-600 sm:px-6">
            ช่องที่มี <span class="font-medium text-red-500">*</span> ต้องกรอก
        </div>

        <form id="tank-main-form" action="{{ route('tanks.update', $tank) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('partials.form-return-to')
            @method('PUT')

            @include('tanks.partials.form-content', [
                'tank' => $tank,
                'hospitals' => $hospitals,
                'parentZoneRoutes' => $parentZoneRoutes,
                'formRouteId' => $formRouteId,
                'tankMaterials' => $tankMaterials,
                'tankColors' => $tankColors,
                'cancelUrl' => route('tanks.show', $tank),
            ])
        </form>
    </div>
</div>

@include('tanks.partials.tank-option-modals')
@endsection

@push('scripts')
@include('tanks.partials.form-placement-script')
@include('tanks.partials.form-qr-script')
@include('tanks.partials.tank-option-script')
@endpush
