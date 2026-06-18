@extends('layouts.app')

@section('title', 'แก้ไขโรงพยาบาล - TES Group')

@section('content')
@php
    $selRegion = old('region_id', $initialRegionId);
    $selRoute = old('route_id', $initialRouteId);
@endphp
@php(extract(\App\Support\FormFieldTokens::vars(), EXTR_SKIP))
<div class="p-4 md:p-6">
    @include('hospitals.partials.save-success-alert')

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-gray-900">แก้ไขโรงพยาบาล</h2>
            <p class="text-sm text-gray-600 truncate max-w-xl">{{ $hospital->hospital_name }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('hospitals.show', $hospital->id) }}" class="inline-flex items-center rounded-md bg-gray-600 px-3 py-2 text-sm font-medium text-white hover:bg-gray-700">
                <i class="fas fa-eye mr-1.5"></i>ดูข้อมูล
            </a>
            <a href="{{ route('hospitals.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-1.5"></i>กลับ
            </a>
        </div>
    </div>

    <div class="rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50 px-4 py-3">
            <p class="text-base text-gray-600">ช่องที่มี <span class="text-red-500">*</span> ต้องกรอก</p>
        </div>

        <form id="hospital-main-form" action="{{ route('hospitals.update', ['hospital' => $hospital], false) }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')
            @include('partials.form-return-to', ['fallback' => route('hospitals.edit', ['hospital' => $hospital], false)])

            <div class="grid grid-cols-1 gap-6 p-5 pb-24 xl:grid-cols-12 xl:gap-6 xl:p-6 xl:pb-28">
                <div class="space-y-6 xl:col-span-8">
                    @component('hospitals.partials.form-section', [
                        'id' => 'section-general',
                        'title' => 'ข้อมูลทั่วไป',
                        'icon' => 'fas fa-id-card',
                        'tone' => 'default',
                    ])
                        @include('hospitals.partials.form-general-fields', [
                            'hospital' => $hospital,
                            'hospitalTypes' => $hospitalTypes,
                            'fc' => $fc,
                        ])
                    @endcomponent

                    @component('hospitals.partials.form-section', [
                        'id' => 'section-zone',
                        'title' => 'ภูมิภาคและสายงาน',
                        'icon' => 'fas fa-map-marked-alt',
                        'iconClass' => 'text-amber-600',
                        'tone' => 'zone',
                    ])
                        @include('hospitals.partials.zone-route-fields', [
                            'regions' => $regions,
                            'allRoutes' => $allRoutes,
                            'allFactories' => $allFactories,
                            'selRegion' => $selRegion,
                            'selRoute' => $selRoute,
                            'selectedFactoryId' => $selectedFactoryId ?? null,
                            'fc' => $fc,
                            'sectionId' => 'edit',
                        ])
                    @endcomponent

                    @component('hospitals.partials.form-section', [
                        'id' => 'section-docs',
                        'title' => 'สัญญาและเวลาเข้าเก็บขน',
                        'icon' => 'fas fa-file-contract',
                        'iconClass' => 'text-violet-600',
                        'tone' => 'contract',
                    ])
                        @include('hospitals.partials.contract-documents-fields', ['fc' => $fc, 'hospital' => $hospital])
                    @endcomponent

                    @component('hospitals.partials.form-section', [
                        'id' => 'section-billing',
                        'title' => 'กฎการคิดเงิน',
                        'icon' => 'fas fa-coins',
                        'iconClass' => 'text-teal-600',
                        'tone' => 'billing',
                    ])
                        @include('hospitals.partials.form-billing-fields', ['fc' => $fc, 'hospital' => $hospital])
                    @endcomponent
                </div>

                <div class="space-y-4 xl:col-span-4">
                    @component('hospitals.partials.form-section', [
                        'id' => 'section-location',
                        'title' => 'พิกัดและเวลาเปิด–ปิด',
                        'icon' => 'fas fa-map-marker-alt',
                        'iconClass' => 'text-emerald-600',
                        'tone' => 'location',
                    ])
                        @include('hospitals.partials.form-location-fields', ['hospital' => $hospital, 'fc' => $fc])
                    @endcomponent

                    @component('hospitals.partials.form-section', [
                        'id' => 'section-line',
                        'title' => 'แจ้งเตือน LINE',
                        'icon' => 'fab fa-line',
                        'iconClass' => 'text-green-600',
                        'tone' => 'line',
                    ])
                        @include('hospitals.partials.line-notify-fields', [
                            'hospital' => $hospital,
                            'fc' => $fc,
                            'linePendingLinks' => $linePendingLinks,
                            'lineCreateMode' => false,
                        ])
                    @endcomponent

                    @component('hospitals.partials.form-section', [
                        'id' => 'section-portal',
                        'title' => 'สิทธิ์พอร์ทัลลูกค้า',
                        'icon' => 'fas fa-globe',
                        'iconClass' => 'text-blue-600',
                        'tone' => 'portal',
                    ])
                        @include('hospitals.partials.portal-access-fields', ['hospital' => $hospital, 'fc' => $fc, 'flSm' => $flSm ?? null])
                    @endcomponent

                    @component('hospitals.partials.form-section', [
                        'id' => 'section-note',
                        'title' => 'หมายเหตุ',
                        'icon' => 'fas fa-sticky-note',
                        'iconClass' => 'text-gray-500',
                        'tone' => 'note',
                    ])
                        <label for="note" class="{{ $fl }}">ข้อความเพิ่มเติม</label>
                        <textarea id="note" name="note" rows="3" class="{{ $fc }} @error('note') border-red-500 @enderror"
                                  placeholder="หมายเหตุ (ถ้ามี)">{{ old('note', $hospital->note) }}</textarea>
                        @error('note')
                            <p class="{{ $fe }}">{{ $message }}</p>
                        @enderror
                    @endcomponent
                </div>
            </div>

            @include('hospitals.partials.form-actions-sticky', [
                'cancelUrl' => route('hospitals.show', $hospital->id),
                'submitLabel' => 'บันทึกการเปลี่ยนแปลง',
            ])
        </form>

        @include('hospitals.partials.hospital-type-modal')
        @include('hospitals.partials.zone-route-modal', ['regions' => $regions])
    </div>
</div>
@endsection

@push('scripts')
@include('hospitals.partials.zone-route-script', [
    'routesByRegionId' => $routesByRegionId,
    'allRoutes' => $allRoutes,
    'initialRegionId' => $selRegion,
    'initialRouteId' => $selRoute,
])
@include('hospitals.partials.factory-field-script', ['allFactories' => $allFactories])
@include('hospitals.partials.hospital-type-script')
@include('hospitals.partials.line-notify-script', ['hospital' => $hospital, 'lineCreateMode' => false])
@include('hospitals.partials.portal-access-script')
@include('hospitals.partials.contract-documents-script')
@include('hospitals.partials.collection-schedule-script')
@include('hospitals.partials.form-location-script')
@include('partials.bind-time-inputs-script')
@include('partials.bind-phone-input-script')
@include('hospitals.partials.form-submit-script')
@endpush
