@extends('layouts.app')

@section('title', 'แก้ไขโรงกำจัดมูลฝอย - TES Group')

@section('content')
@php
    $factoryDisplayName = filled($factory->full_name) ? $factory->full_name : $factory->shot_name;
@endphp
<div class="p-6">
    @include('factories.partials.save-success-alert')

    <div class="mb-8 tes-page-header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <a href="{{ route('factories.show', $factory->id) }}" class="mb-3 inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
                    <i class="fas fa-arrow-left mr-2"></i>กลับรายละเอียด
                </a>
                <h2 class="mb-2 text-2xl font-bold text-gray-900">แก้ไขโรงกำจัดมูลฝอย</h2>
                <p class="truncate text-gray-600">{{ $factoryDisplayName }}</p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <a href="{{ route('factories.show', $factory->id) }}"
                   class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition-colors hover:bg-gray-50">
                    <i class="fas fa-eye mr-2"></i>ดูข้อมูล
                </a>
                <a href="{{ route('factories.index') }}"
                   class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition-colors hover:bg-gray-50">
                    <i class="fas fa-arrow-left mr-2"></i>กลับ
                </a>
            </div>
        </div>
    </div>

    @include('factories.partials.form', [
        'factory' => $factory,
        'parentZones' => $parentZones,
        'formAction' => route('factories.update', $factory->id),
        'formMethod' => 'PUT',
        'cancelUrl' => route('factories.show', $factory->id),
        'submitLabel' => 'บันทึกการเปลี่ยนแปลง',
    ])
</div>
@endsection

@push('scripts')
@include('factories.partials.form-location-script')
@include('factories.partials.form-submit-script')
@endpush
