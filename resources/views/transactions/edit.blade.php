@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('title', 'แก้ไขรายการ - TES Group')

@section('content')
@php
    extract(\App\Support\FormFieldTokens::vars(), EXTR_SKIP);
    $txv = \App\Support\TransactionFormValues::resolver($transaction);
    $refNo = $transaction->display_ref_no;
    $embed = request()->boolean('embed');
    $formVars = compact(
        'fc', 'fl', 'flSm', 'fh', 'fe', 'fg', 'flSlot', 'flInSlot',
        'parentZoneRoutes', 'wasteTypes', 'txv', 'transaction', 'formRouteId'
    );
    $seriesSummary = $seriesSummary ?? null;
    $cancelUrl = $embed ? '#' : route('transactions.show', $transaction);
@endphp
<div class="{{ $embed ? 'p-4 sm:p-5' : 'p-6' }}">
    <div class="mb-8 tes-page-header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                @unless($embed)
                    <a href="{{ route('transactions.show', $transaction) }}" class="mb-3 inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
                        <i class="fas fa-arrow-left mr-2"></i>กลับรายละเอียดรายการ
                    </a>
                @endunless
                <h2 class="mb-1 text-2xl font-bold text-gray-900">แก้ไขรายการขนส่ง</h2>
                <p class="text-gray-600">รหัสรายการ: <span class="font-medium text-gray-900">{{ $refNo }}</span></p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @if($embed)
                    <button type="button" data-tes-embed-close data-tx-form-cancel
                            class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition-colors hover:bg-gray-50">
                        <i class="fas fa-times mr-2 text-gray-500"></i>ยกเลิก
                    </button>
                @else
                    <a href="{{ $cancelUrl }}" data-tx-form-cancel
                       class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition-colors hover:bg-gray-50">
                        <i class="fas fa-times mr-2 text-gray-500"></i>ยกเลิก
                    </a>
                @endif
                <button type="submit" form="tx-edit-form"
                        class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-primary-700">
                    <i class="fas fa-save mr-2"></i>บันทึกการแก้ไข
                </button>
            </div>
        </div>
    </div>

    <form id="tx-edit-form" action="{{ route('transactions.update', $transaction) }}" method="POST">
            @csrf
            @method('PUT')
            @if($embed)
                <input type="hidden" name="embed" value="1">
            @endif
            @include('partials.form-return-to')
            <input type="hidden" name="edit_scope" id="edit_scope" value="{{ old('edit_scope', 'single') }}">

        @if($seriesSummary)
            <div class="mb-6 flex items-start gap-2 rounded-lg border border-violet-200 bg-violet-50/90 px-4 py-3 text-sm text-violet-950">
                <i class="fas fa-layer-group mt-0.5 shrink-0 text-violet-700"></i>
                <div>
                    <p class="font-medium">รายการนี้อยู่ในชุดสร้างล่วงหน้า — {{ $seriesSummary['badge'] }}</p>
                    <p class="mt-1 text-violet-900/90">
                        ชุดนี้มี {{ number_format($seriesSummary['total']) }} รายการ
                        · จากรายการนี้ไปมี {{ number_format($seriesSummary['remaining_from_here']) }} รายการ
                    </p>
                    <p class="mt-1 text-xs text-violet-800/80">เมื่อบันทึก ระบบจะถามว่าต้องการแก้ไขเฉพาะรายการนี้ หรือรวมรายการที่เหลือในชุดด้วย</p>
                </div>
            </div>
        @endif

        <div class="mb-6 flex items-start gap-2 rounded-lg border border-blue-100 bg-blue-50/80 px-4 py-3 text-sm text-blue-950">
            <i class="fas fa-info-circle mt-0.5 shrink-0 text-blue-600"></i>
            <span>ช่องที่มี <span class="font-semibold text-red-600">*</span> ต้องกรอก — <strong>โรงพยาบาลเปลี่ยนไม่ได้</strong> เลือกสายงาน โรงกำจัด และบุคลากรในสายที่เกี่ยวข้อง</span>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-8">
                <x-transaction-show-section title="ข้อมูลพื้นฐาน" icon="fa-clipboard-list" tone="blue">
                    @include('transactions.partials.create-section-basic', $formVars)
                </x-transaction-show-section>

                <x-transaction-show-section title="สายงาน" icon="fa-route" tone="amber">
                    <p class="{{ $fh }} mb-4">เลือกสายงานได้ — โรงพยาบาลของรายการนี้ล็อกไว้ ไม่สามารถเปลี่ยนได้</p>
                    @include('transactions.partials.create-section-route', $formVars)
                </x-transaction-show-section>

                <x-transaction-show-section title="ข้อมูลสถานที่และเวลา" icon="fa-map-marker-alt" tone="emerald">
                    @include('transactions.partials.form-section-location-edit', $formVars)
                </x-transaction-show-section>

                <x-transaction-show-section title="ข้อมูลบุคลากร" icon="fa-users" tone="violet">
                    @include('transactions.partials.create-section-personnel', $formVars)
                </x-transaction-show-section>

                <div id="qty-field-wrap" class="{{ $txv('tankcar') === 'N' ? '' : 'hidden' }}">
                    <x-transaction-show-section title="จำนวนถัง" icon="fa-dumpster" tone="orange">
                        @include('transactions.partials.create-section-qty', $formVars)
                    </x-transaction-show-section>
                </div>
            </div>

            <div class="space-y-6 lg:col-span-4">
                <x-transaction-show-section title="สรุปรายการ" icon="fa-hashtag" tone="cyan">
                    <dl class="space-y-3 text-sm">
                    <div>
                            <dt class="text-gray-500">รหัสรายการ</dt>
                            <dd class="font-medium text-gray-900">{{ $refNo }}</dd>
                        </div>
                        @if($transaction->checked_in_at)
                            <div class="rounded-lg border border-blue-100 bg-blue-50/80 px-3 py-2 text-blue-950">
                                <i class="fas fa-map-marker-alt mr-1 text-blue-600"></i>
                                เช็คอินแล้ว {{ $transaction->checked_in_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                            </div>
                        @endif
                    </dl>
                    @unless($embed)
                        <a href="{{ route('transactions.show', $transaction) }}"
                           class="mt-4 inline-flex w-full items-center justify-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            <i class="fas fa-eye mr-2 text-gray-500"></i>ดูรายละเอียดเต็ม
                        </a>
                    @endunless
                </x-transaction-show-section>

                <x-transaction-show-section title="ลำดับการแก้ไข" icon="fa-list-ol" tone="blue" badge="แนะนำ">
                    <ol class="list-decimal space-y-2 pl-5 text-sm text-gray-700">
                        <li>ปรับวันที่และประเภทขยะ</li>
                        <li>ตรวจสอบสายงาน (ภูมิภาคแสดงอัตโนมัติ)</li>
                        <li>เลือกโรงพยาบาล → กำหนดเวลาเข้า–ออก</li>
                        <li>เลือกโรงกำจัดในภูมิภาคเดียวกัน</li>
                        <li>เลือกคนขับ เที่ยวที่ รถ และพนักงานเก็บขน</li>
                    </ol>
                </x-transaction-show-section>

                <x-transaction-show-section title="ข้อมูลเพิ่มเติม" icon="fa-folder-open" tone="indigo">
                    @include('transactions.partials.create-section-optional', $formVars)
                </x-transaction-show-section>
                </div>
            </div>

        <div class="mt-6 flex flex-col-reverse gap-3 border-t border-gray-200 pt-6 sm:flex-row sm:justify-end">
            @if($embed)
                <button type="button" data-tes-embed-close
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    ยกเลิก
                </button>
            @else
                <a href="{{ $cancelUrl }}"
                   class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    ยกเลิก
                </a>
            @endif
            <button type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-700">
                <i class="fas fa-save mr-2"></i>บันทึกการแก้ไข
                </button>
            </div>
        </form>

        @if($seriesSummary)
            @include('transactions.partials.edit-series-modal')
        @endif
    </div>
@endsection

@include('transactions.partials.create-scripts')
@include('partials.bind-time-inputs-script')
@include('partials.validation-swal', [
    'validationSwalTitle' => 'ไม่สามารถบันทึกการแก้ไขรายการเก็บขนได้',
    'validationSwalHint' => 'ตรวจสอบรายการด้านบนแล้วแก้ไขตามที่แจ้ง',
])
@include('transactions.partials.edit-series-script', ['seriesSummary' => $seriesSummary ?? null, 'transaction' => $transaction])
