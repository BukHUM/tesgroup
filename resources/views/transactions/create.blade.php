@extends('layouts.app')

@section('title', 'เพิ่มรายการใหม่ - TES Group')

@section('content')
@php
    extract(\App\Support\FormFieldTokens::vars(), EXTR_SKIP);
    $formVars = compact('fc', 'fl', 'flSm', 'fh', 'fe', 'fg', 'flSlot', 'flInSlot', 'parentZoneRoutes', 'wasteTypes');
@endphp
<div class="p-4 md:p-6">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-gray-900">เพิ่มรายการใหม่</h2>
            <p class="text-sm text-gray-600">บันทึกรายการขยะติดเชื้อหรือขยะอันตราย</p>
        </div>
        <a href="{{ route('transactions.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            <i class="fas fa-arrow-left mr-1.5"></i>กลับ
        </a>
    </div>

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50 px-4 py-3">
            <p class="text-base text-gray-600">ช่องที่มี <span class="text-red-500">*</span> ต้องกรอก — เลือกสายงาน → โรงพยาบาล → เวลา / ทำซ้ำล่วงหน้า (ถ้ามีสัญญา)</p>
        </div>

        <form action="{{ route('transactions.store') }}" method="POST">
            @csrf

            <div class="grid grid-cols-1 gap-5 p-4 xl:grid-cols-12 xl:gap-5 xl:p-5">
                <div class="space-y-6 xl:col-span-8">
                    @component('hospitals.partials.form-section', [
                        'id' => 'tx-section-basic',
                        'title' => 'ข้อมูลพื้นฐาน',
                        'icon' => 'fas fa-calendar-day',
                        'tone' => 'default',
                    ])
                        @include('transactions.partials.create-section-basic', $formVars)
                    @endcomponent

                    @component('hospitals.partials.form-section', [
                        'id' => 'tx-section-route',
                        'title' => 'สายงาน',
                        'icon' => 'fas fa-route',
                        'iconClass' => 'text-amber-600',
                        'tone' => 'zone',
                    ])
                        @include('transactions.partials.create-section-route', $formVars)
                    @endcomponent

                    @component('hospitals.partials.form-section', [
                        'id' => 'tx-section-location',
                        'title' => 'โรงพยาบาล รอบเก็บขน และสถานที่',
                        'icon' => 'fas fa-map-marker-alt',
                        'iconClass' => 'text-emerald-600',
                        'tone' => 'location',
                    ])
                        @include('transactions.partials.create-section-location', $formVars)
                    @endcomponent

                    @component('hospitals.partials.form-section', [
                        'id' => 'tx-section-personnel',
                        'title' => 'บุคลากรและรถ',
                        'icon' => 'fas fa-users',
                        'iconClass' => 'text-indigo-700',
                        'tone' => 'personnel',
                    ])
                        @include('transactions.partials.create-section-personnel', $formVars)
                    @endcomponent

                    <div id="qty-field-wrap" class="hidden">
                        @component('hospitals.partials.form-section', [
                            'id' => 'tx-section-qty',
                            'title' => 'จำนวนถัง',
                            'icon' => 'fas fa-dumpster',
                            'iconClass' => 'text-gray-600',
                            'tone' => 'note',
                        ])
                            @include('transactions.partials.create-section-qty', $formVars)
                        @endcomponent
                    </div>
                </div>

                <div class="space-y-6 xl:col-span-4">
                    @component('hospitals.partials.form-section', [
                        'id' => 'tx-section-optional',
                        'title' => 'ข้อมูลเพิ่มเติม',
                        'icon' => 'fas fa-sticky-note',
                        'iconClass' => 'text-gray-500',
                        'tone' => 'note',
                    ])
                        @include('transactions.partials.create-section-optional', $formVars)
                    @endcomponent
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50/90 px-5 py-4 sm:flex-row sm:justify-end xl:px-6">
                <a href="{{ route('transactions.index') }}" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    ยกเลิก
                </a>
                <button type="submit" class="inline-flex items-center justify-center rounded-md bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                    <i class="fas fa-save mr-1.5"></i>บันทึกรายการ
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@include('transactions.partials.create-scripts')
@include('transactions.partials.recurrence-flexible-schedule-script')
@include('partials.bind-time-inputs-script')
