@extends('layouts.app')

@section('title', 'เพิ่มโรงกำจัดมูลฝอย - TES Group')

@section('content')
<div class="p-6">
    @include('factories.partials.save-success-alert')

    <div class="mb-8 tes-page-header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <a href="{{ route('factories.index') }}" class="mb-3 inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
                    <i class="fas fa-arrow-left mr-2"></i>กลับรายการโรงกำจัด
                </a>
                <h2 class="mb-2 text-2xl font-bold text-gray-900">เพิ่มโรงกำจัดมูลฝอย</h2>
                <p class="text-gray-600">เพิ่มโรงกำจัดมูลฝอยใหม่ในระบบ</p>
            </div>
        </div>
    </div>

    <div class="mb-6 flex items-start gap-2 rounded-lg border border-blue-100 bg-blue-50/80 px-4 py-3 text-sm text-blue-950">
        <i class="fas fa-info-circle mt-0.5 shrink-0 text-blue-600"></i>
        <span>ช่องที่มี <span class="font-semibold text-red-600">*</span> ต้องกรอก — เลือกพิกัดจากแผนที่หรือวางลิงก์ Google Maps ได้</span>
    </div>

    @include('factories.partials.form', [
        'factory' => null,
        'parentZones' => $parentZones,
        'formAction' => route('factories.store'),
        'formMethod' => 'POST',
        'cancelUrl' => request('return_to', route('factories.index', session('factories.index.last_query', []))),
        'submitLabel' => 'บันทึกข้อมูล',
    ])
</div>
@endsection

@push('scripts')
@include('factories.partials.form-location-script')
@include('factories.partials.form-submit-script')
@endpush
