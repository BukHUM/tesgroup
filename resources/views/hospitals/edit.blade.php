@extends('layouts.app')

@section('title', 'แก้ไขโรงพยาบาล - TES Group')

@section('content')
@php
    $selRegion = old('region_id', $initialRegionId);
    $selRoute = old('route_id', $initialRouteId);
    $fc = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-2 block text-sm font-medium text-gray-700';
    $flSm = 'mb-2 block text-xs font-medium text-gray-600';
    $fh = 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fe = 'mt-1.5 text-sm text-red-600';
    $fg = 'gap-5';
    $fStack = 'space-y-5';
@endphp
<div class="p-4 md:p-6">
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

    @if(session('success'))
        <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">
            <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            <i class="fas fa-exclamation-circle mr-1"></i>{{ session('error') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50 px-4 py-3">
            <p class="text-sm text-gray-600">ช่องที่มี <span class="text-red-500">*</span> ต้องกรอก</p>
        </div>

        <form id="hospital-main-form" action="{{ route('hospitals.update', $hospital->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-6 p-5 xl:grid-cols-12 xl:gap-6 xl:p-6">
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
                            'selRegion' => $selRegion,
                            'selRoute' => $selRoute,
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
                </div>

                <div class="space-y-4 xl:col-span-4">
                    @component('hospitals.partials.form-section', [
                        'id' => 'section-location',
                        'title' => 'พิกัดและเวลาเปิด–ปิด',
                        'icon' => 'fas fa-map-marker-alt',
                        'iconClass' => 'text-emerald-600',
                        'tone' => 'location',
                        'class' => 'xl:sticky xl:top-4',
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

            <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50/90 px-5 py-4 sm:flex-row sm:justify-end xl:px-6">
                <a href="{{ route('hospitals.show', $hospital->id) }}" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    ยกเลิก
                </a>
                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                    <i class="fas fa-save mr-1.5"></i>บันทึกการเปลี่ยนแปลง
                </button>
            </div>
        </form>

        @include('hospitals.partials.hospital-type-modal')
        @include('hospitals.partials.zone-route-modal')
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('hospitals.partials.zone-route-script', [
    'routesByRegionId' => $routesByRegionId,
    'initialRegionId' => $selRegion,
    'initialRouteId' => $selRoute,
])
@include('hospitals.partials.hospital-type-script')
@include('hospitals.partials.line-notify-script', ['hospital' => $hospital, 'lineCreateMode' => false])
@include('hospitals.partials.contract-documents-script')
@include('hospitals.partials.collection-schedule-script')
@include('hospitals.partials.form-location-script')
@include('hospitals.partials.form-submit-script')
@endpush
