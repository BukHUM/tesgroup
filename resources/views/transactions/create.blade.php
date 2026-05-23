@extends('layouts.app')

@section('title', 'เพิ่มรายการใหม่ - TES Group')

@section('content')
@php
    extract(\App\Support\FormFieldTokens::vars(), EXTR_SKIP);
    $txv = \App\Support\TransactionFormValues::resolver(null);
    $formVars = compact('fc', 'fl', 'flSm', 'fh', 'fe', 'fg', 'flSlot', 'flInSlot', 'parentZoneRoutes', 'wasteTypes', 'txv');
@endphp
<div class="p-6">
    <div class="mb-8 tes-page-header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <a href="{{ route('transactions.index') }}" class="mb-3 inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
                    <i class="fas fa-arrow-left mr-2"></i>กลับรายการขนส่ง
                </a>
                <h2 class="mb-1 text-2xl font-bold text-gray-900">เพิ่มรายการขนส่ง</h2>
                <p class="text-gray-600">บันทึกรายการขยะติดเชื้อหรือขยะอันตรายใหม่</p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <a href="{{ route('transactions.index') }}"
                   class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition-colors hover:bg-gray-50">
                    <i class="fas fa-times mr-2 text-gray-500"></i>ยกเลิก
                </a>
                <button type="submit" form="tx-create-form"
                        class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-primary-700">
                    <i class="fas fa-save mr-2"></i>บันทึกรายการ
                </button>
            </div>
        </div>
    </div>

    <form id="tx-create-form" action="{{ route('transactions.store') }}" method="POST">
        @csrf
        @include('partials.form-return-to', ['fallback' => route('transactions.index', session('transactions.index.last_query', []))])

        <div class="mb-6 flex items-start gap-2 rounded-lg border border-blue-100 bg-blue-50/80 px-4 py-3 text-sm text-blue-950">
            <i class="fas fa-info-circle mt-0.5 shrink-0 text-blue-600"></i>
            <span>ช่องที่มี <span class="font-semibold text-red-600">*</span> ต้องกรอก — เลือก<strong>สายงาน</strong>ก่อน แล้วเลือกโรงพยาบาล / โรงกำจัด / บุคลากรในสายนั้น</span>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-8">
                <x-transaction-show-section title="ข้อมูลพื้นฐาน" icon="fa-clipboard-list" tone="blue">
                    @include('transactions.partials.create-section-basic', $formVars)
                </x-transaction-show-section>

                <x-transaction-show-section title="สายงาน" icon="fa-route" tone="amber">
                    @include('transactions.partials.create-section-route', $formVars)
                </x-transaction-show-section>

                <x-transaction-show-section title="ข้อมูลสถานที่และเวลา" icon="fa-map-marker-alt" tone="emerald">
                    @include('transactions.partials.create-section-location', $formVars)
                </x-transaction-show-section>

                <x-transaction-show-section title="ข้อมูลบุคลากร" icon="fa-users" tone="violet">
                    @include('transactions.partials.create-section-personnel', $formVars)
                </x-transaction-show-section>

                <div id="qty-field-wrap" class="hidden">
                    <x-transaction-show-section title="จำนวนถัง" icon="fa-dumpster" tone="orange">
                        @include('transactions.partials.create-section-qty', $formVars)
                    </x-transaction-show-section>
                </div>
            </div>

            <div class="space-y-6 lg:col-span-4">
                <x-transaction-show-section title="ลำดับการกรอก" icon="fa-list-ol" tone="blue" badge="แนะนำ">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-gray-700">
                        <li>เลือกวันที่เข้าเก็บขนและประเภทขยะ</li>
                        <li>เลือกสายงาน (ภูมิภาคแสดงอัตโนมัติ)</li>
                        <li>เลือกโรงพยาบาล → กำหนดเวลา / ทำซ้ำล่วงหน้า</li>
                        <li>เลือกโรงกำจัดในภูมิภาคเดียวกัน</li>
                        <li>เลือกคนขับ รถ และพนักงานเก็บขน</li>
                    </ol>
                </x-transaction-show-section>

                <x-transaction-show-section title="ข้อมูลเพิ่มเติม" icon="fa-folder-open" tone="indigo">
                    @include('transactions.partials.create-section-optional', $formVars)
                </x-transaction-show-section>
            </div>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-3 border-t border-gray-200 pt-6 sm:flex-row sm:justify-end">
            <a href="{{ route('transactions.index') }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                ยกเลิก
            </a>
            <button type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-700">
                <i class="fas fa-save mr-2"></i>บันทึกรายการ
            </button>
        </div>
    </form>
</div>
@endsection

@include('transactions.partials.create-scripts')
@include('transactions.partials.recurrence-flexible-schedule-script')
@include('partials.bind-time-inputs-script')
@include('partials.validation-swal', [
    'validationSwalTitle' => 'ไม่สามารถบันทึกรายการเก็บขนได้',
    'validationSwalHint' => 'ตรวจสอบรายการด้านบนแล้วแก้ไขตามที่แจ้ง — หรือกรอกข้อมูลให้ครบก่อนกดบันทึกอีกครั้ง',
])
