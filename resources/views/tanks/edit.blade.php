@extends('layouts.app')

@section('title', 'แก้ไขถังขยะ - TES Group')

@section('content')
@php
    $fc = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-2 block text-sm font-medium text-gray-700';
    $fh = 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fe = 'mt-1.5 text-sm text-red-600';
    $fg = 'gap-5';
    $fStack = 'space-y-5';
@endphp
<div class="p-4 md:p-6">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-gray-900">แก้ไขถังขยะ</h2>
            <p class="text-sm text-gray-600 truncate max-w-xl">{{ $tank->tank_name }} · {{ $tank->tank_code }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('tanks.show', $tank) }}" class="inline-flex items-center rounded-md bg-gray-600 px-3 py-2 text-sm font-medium text-white hover:bg-gray-700">
                <i class="fas fa-eye mr-1.5"></i>ดูข้อมูล
            </a>
            <a href="{{ route('tanks.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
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

        <form id="tank-main-form" action="{{ route('tanks.update', $tank) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('partials.form-return-to')
            @method('PUT')

            <div class="grid grid-cols-1 gap-6 p-5 xl:grid-cols-12 xl:gap-6 xl:p-6">
                <div class="space-y-6 xl:col-span-8">
                    @component('hospitals.partials.form-section', [
                        'id' => 'section-tank-general',
                        'title' => 'ข้อมูลถัง',
                        'icon' => 'fas fa-trash-alt',
                        'tone' => 'default',
                    ])
                        @include('tanks.partials.form-general-fields', [
                            'tank' => $tank,
                            'fc' => $fc,
                            'fl' => $fl,
                            'fe' => $fe,
                            'fg' => $fg,
                        ])
                    @endcomponent

                    @component('hospitals.partials.form-section', [
                        'id' => 'section-tank-placement',
                        'title' => 'โรงพยาบาลและตำแหน่งตั้ง',
                        'icon' => 'fas fa-hospital',
                        'iconClass' => 'text-blue-600',
                        'tone' => 'default',
                    ])
                        @include('tanks.partials.form-placement-fields', [
                            'tank' => $tank,
                            'hospitals' => $hospitals,
                            'fc' => $fc,
                            'fl' => $fl,
                            'fe' => $fe,
                            'fh' => $fh,
                            'fStack' => $fStack,
                        ])
                    @endcomponent
                </div>

                <div class="space-y-6 xl:col-span-4">
                    @component('hospitals.partials.form-section', [
                        'id' => 'section-tank-location',
                        'title' => 'พิกัด GPS',
                        'icon' => 'fas fa-map-marker-alt',
                        'iconClass' => 'text-emerald-600',
                        'tone' => 'location',
                        'class' => 'xl:sticky xl:top-4',
                    ])
                        @include('tanks.partials.form-location-fields', [
                            'tank' => $tank,
                            'fc' => $fc,
                            'fl' => $fl,
                            'fe' => $fe,
                            'fh' => $fh,
                            'fStack' => $fStack,
                        ])
                    @endcomponent

                    @component('hospitals.partials.form-section', [
                        'id' => 'section-tank-photo',
                        'title' => 'รูปถัง',
                        'icon' => 'fas fa-camera',
                        'iconClass' => 'text-violet-600',
                        'tone' => 'contract',
                    ])
                        @include('partials.equipment-photo-upload', [
                            'uid' => 'tank-edit',
                            'hideHeading' => true,
                            'currentPhotoPath' => $tank->photo_path,
                            'currentPhotoAlt' => 'รูปถัง ' . $tank->tank_code,
                            'optionalLine' => 'อัปโหลดใหม่จะแทนที่รูปเดิม · JPEG, PNG, WebP · ไม่เกิน 4MB',
                            'tallZone' => (bool) $tank->photo_path,
                            'fh' => $fh,
                        ])
                    @endcomponent

                    @component('hospitals.partials.form-section', [
                        'id' => 'section-tank-note',
                        'title' => 'หมายเหตุ',
                        'icon' => 'fas fa-sticky-note',
                        'iconClass' => 'text-gray-500',
                        'tone' => 'note',
                    ])
                        <label for="note" class="{{ $fl }}">ข้อความเพิ่มเติม</label>
                        <textarea id="note" name="note" rows="3" class="{{ $fc }} @error('note') border-red-500 @enderror"
                                  placeholder="หมายเหตุ (ถ้ามี)">{{ old('note', $tank->note) }}</textarea>
                        @error('note')
                            <p class="{{ $fe }}">{{ $message }}</p>
                        @enderror
                    @endcomponent
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50/90 px-5 py-4 sm:flex-row sm:justify-end xl:px-6">
                <a href="{{ route('tanks.show', $tank) }}" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    ยกเลิก
                </a>
                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                    <i class="fas fa-save mr-1.5"></i>บันทึกการเปลี่ยนแปลง
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
@include('tanks.partials.form-qr-script')
@endpush
