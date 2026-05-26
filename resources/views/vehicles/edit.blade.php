@extends('layouts.app')

@section('title', 'แก้ไขรถเก็บขน - TES Group')

@section('content')
<div class="p-6">
    @include('partials.form-page-header', [
        'title' => 'แก้ไขรถเก็บขน',
        'subtitle' => trim(collect([$car->brand, $car->model])->filter()->implode(' ')) !== ''
            ? trim(collect([$car->brand, $car->model])->filter()->implode(' ')) . ' · ' . $car->car_no
            : $car->car_no,
    ])

    @include('partials.form-flash-alerts')

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50/80 px-4 py-2.5 text-sm text-gray-600 sm:px-6">
            ช่องที่มี <span class="font-medium text-red-500">*</span> ต้องกรอก
        </div>

        <form id="vehicle-main-form" action="{{ route('vehicles.update', $car) }}" method="POST">
            @csrf
            @include('partials.form-return-to')
            @method('PUT')

            @include('vehicles.partials.form-content', [
                'car' => $car,
                'routeZones' => $routeZones,
                'cancelUrl' => route('vehicles.show', $car),
            ])
        </form>
    </div>
</div>
@endsection

@push('scripts')
@include('vehicles.partials.form-qr-script')
@endpush
