@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('title', 'เพิ่มรายการใหม่ - TES Group')

@section('content')
@php
    extract(\App\Support\FormFieldTokens::vars(), EXTR_SKIP);
    $txv = \App\Support\TransactionFormValues::resolver(null);
    $defaultWasteTypeId = $wasteTypes->firstWhere('waste_name', 'มูลฝอยติดเชื้อ')?->id ?? '';
    $embed = request()->boolean('embed');
    $formVars = compact('fc', 'fl', 'flSm', 'fh', 'fe', 'fg', 'flSlot', 'flInSlot', 'parentZoneRoutes', 'wasteTypes', 'txv', 'formRouteId', 'defaultWasteTypeId');
    $cancelUrl = $embed
        ? '#'
        : route('transactions.index', session('transactions.index.last_query', []));
@endphp
<div class="{{ $embed ? 'p-4 sm:p-5' : 'p-6' }}">
    <div class="mb-8 tes-page-header">
        <div class="min-w-0">
            <h2 class="mb-1 text-2xl font-bold text-gray-900">เพิ่มรายการขนส่ง</h2>
            <p class="text-gray-600">บันทึกรายการขยะติดเชื้อหรือขยะอันตรายใหม่</p>
        </div>
    </div>

    <form id="tx-create-form" action="{{ route('transactions.store') }}" method="POST">
        @csrf
        @if($embed)
            <input type="hidden" name="embed" value="1">
        @endif
        @include('partials.form-return-to', ['fallback' => route('transactions.index', session('transactions.index.last_query', []))])

        <div class="mb-6 flex items-start gap-2 rounded-lg border border-blue-100 bg-blue-50/80 px-4 py-3 text-sm text-blue-950">
            <i class="fas fa-info-circle mt-0.5 shrink-0 text-blue-600"></i>
            <span>ช่องที่มี <span class="font-semibold text-red-600">*</span> ต้องกรอก — เลือก<strong>สายงาน</strong>ก่อน แล้วเลือกโรงพยาบาล / โรงกำจัด / บุคลากรในสายนั้น</span>
        </div>

        <div class="grid grid-cols-1 gap-6 pb-24 lg:grid-cols-12 lg:pb-0">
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

            <div class="lg:col-span-4">
                <div class="space-y-4 lg:sticky lg:top-6">
                    <x-transaction-show-section title="ขั้นตอนการกรอก" icon="fa-shoe-prints" tone="blue" badge="แนะนำ">
                        @include('transactions.partials.create-steps-guide')
                    </x-transaction-show-section>

                    @include('transactions.partials.create-form-actions', [
                        'cancelUrl' => $cancelUrl,
                        'layout' => 'sidebar',
                        'embed' => $embed,
                    ])
                </div>
            </div>
        </div>

        @include('transactions.partials.create-form-actions', [
            'cancelUrl' => $cancelUrl,
            'layout' => 'mobile-bar',
            'embed' => $embed,
        ])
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
