@extends('layouts.app')

@section('title', 'เพิ่มถังขยะ - TES Group')

@section('content')
<div class="p-6">
    @include('partials.form-page-header', [
        'title' => 'เพิ่มถังขยะ',
        'subtitle' => 'กรอกรหัสถังและข้อมูลทะเบียนเข้าระบบ',
    ])

    @include('partials.form-flash-alerts')

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50/80 px-4 py-2.5 text-sm text-gray-600 sm:px-6">
            ช่องที่มี <span class="font-medium text-red-500">*</span> ต้องกรอก
        </div>

        <form id="tank-main-form" action="{{ route('tanks.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('partials.form-return-to')

            @include('tanks.partials.form-content', [
                'tank' => null,
                'hospitals' => $hospitals,
                'routeZones' => $routeZones,
                'tankMaterials' => $tankMaterials,
                'tankColors' => $tankColors,
                'cancelUrl' => route('tanks.index'),
            ])
        </form>
    </div>
</div>

@include('tanks.partials.tank-option-modals')
@endsection

@push('scripts')
@include('tanks.partials.form-placement-script', ['hospitals' => $hospitals])
@include('tanks.partials.form-qr-script')
@include('tanks.partials.tank-option-script')
@endpush
