@extends('layouts.app')

@section('title', 'เพิ่มรายการใหม่ - TES Group')

@php
    $txSection = function (array $opts) {
        $accent = $opts['accent'] ?? 'blue';
        $accentMap = [
            'blue'    => ['stripe' => '#42a5f5', 'chipBg' => '#e3f2fd', 'chipIcon' => '#1565c0'],
            'green'   => ['stripe' => '#7cb342', 'chipBg' => '#f1f8e9', 'chipIcon' => '#558b2f'],
            'amber'   => ['stripe' => '#fbbf24', 'chipBg' => '#fef3c7', 'chipIcon' => '#b45309'],
            'indigo'  => ['stripe' => '#6366f1', 'chipBg' => '#eef2ff', 'chipIcon' => '#4338ca'],
            'slate'   => ['stripe' => '#94a3b8', 'chipBg' => '#f1f5f9', 'chipIcon' => '#475569'],
        ];
        return array_merge($opts, $accentMap[$accent] ?? $accentMap['blue']);
    };
@endphp

@section('content')
@php
    extract(\App\Support\FormFieldTokens::vars(), EXTR_SKIP);
    $formVars = compact('fc', 'fl', 'flSm', 'fh', 'fe', 'fg', 'flSlot', 'flInSlot', 'parentZoneRoutes', 'wasteTypes');
@endphp
<div class="tx-create-page p-4 md:p-6">
    {{-- Page header --}}
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="tes-page-header">
            <p class="mb-1 text-xs font-medium uppercase tracking-[0.18em] text-[color:var(--brand-blue-dark)]">
                <i class="fas fa-plus-circle mr-1 text-[color:var(--brand-green-mid)]"></i> รายการขยะ
            </p>
            <h2 class="text-2xl font-bold text-gray-900">เพิ่มรายการใหม่</h2>
            <p class="mt-1 text-sm text-gray-600">บันทึกรายการขยะติดเชื้อหรือขยะอันตราย</p>
        </div>
        <a href="{{ route('transactions.index') }}"
           class="tx-back-btn inline-flex items-center gap-1.5 self-start rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:border-[color:var(--brand-blue)] hover:text-[color:var(--brand-blue-dark)] sm:self-auto">
            <i class="fas fa-arrow-left"></i> กลับ
        </a>
    </div>

    {{-- Helper / progress hint --}}
    <div class="tx-hint mb-5 flex items-start gap-3 rounded-xl border border-[color:var(--brand-blue-light)] bg-gradient-to-r from-[color:var(--brand-blue-soft)] to-white px-4 py-3 shadow-sm">
        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-[color:var(--brand-blue-dark)] shadow-sm ring-1 ring-[color:var(--brand-blue-light)]">
            <i class="fas fa-lightbulb"></i>
        </span>
        <div class="text-sm leading-relaxed text-gray-700">
            ช่องที่มี <span class="font-semibold text-red-500">*</span> ต้องกรอก —
            <span class="mx-1 inline-flex items-center gap-1 rounded-md bg-white px-2 py-0.5 text-xs font-medium text-[color:var(--brand-blue-dark)] ring-1 ring-[color:var(--brand-blue-light)]">1. สายงาน</span>
            <i class="fas fa-chevron-right mx-0.5 text-[10px] text-gray-400"></i>
            <span class="mx-1 inline-flex items-center gap-1 rounded-md bg-white px-2 py-0.5 text-xs font-medium text-[color:var(--brand-green-dark)] ring-1 ring-[color:#dcedc8]">2. โรงพยาบาล</span>
            <i class="fas fa-chevron-right mx-0.5 text-[10px] text-gray-400"></i>
            <span class="mx-1 inline-flex items-center gap-1 rounded-md bg-white px-2 py-0.5 text-xs font-medium text-gray-700 ring-1 ring-gray-200">3. เวลา / ทำซ้ำ <span class="text-gray-400">(ถ้ามีสัญญา)</span></span>
        </div>
    </div>

    <form action="{{ route('transactions.store') }}" method="POST" class="tx-form">
        @csrf

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            <div class="space-y-5 xl:col-span-8">
                @php $s = $txSection(['accent' => 'blue']); @endphp
                <section id="tx-section-basic" class="tx-section" style="--tx-stripe: {{ $s['stripe'] }}">
                    <header class="tx-section__head">
                        <span class="tx-section__chip" style="background: {{ $s['chipBg'] }}; color: {{ $s['chipIcon'] }}">
                            <i class="fas fa-calendar-day"></i>
                        </span>
                        <div>
                            <h4 class="tx-section__title">ข้อมูลพื้นฐาน</h4>
                            <p class="tx-section__sub">วันที่และรหัสอ้างอิงของรายการ</p>
                        </div>
                    </header>
                    <div class="tx-section__body">
                        @include('transactions.partials.create-section-basic', $formVars)
                    </div>
                </section>

                @php $s = $txSection(['accent' => 'amber']); @endphp
                <section id="tx-section-route" class="tx-section" style="--tx-stripe: {{ $s['stripe'] }}">
                    <header class="tx-section__head">
                        <span class="tx-section__chip" style="background: {{ $s['chipBg'] }}; color: {{ $s['chipIcon'] }}">
                            <i class="fas fa-route"></i>
                        </span>
                        <div>
                            <h4 class="tx-section__title">สายงาน</h4>
                            <p class="tx-section__sub">เลือกสายงานก่อน จึงจะค้นหาโรงพยาบาลในสายนั้นได้</p>
                        </div>
                    </header>
                    <div class="tx-section__body">
                        @include('transactions.partials.create-section-route', $formVars)
                    </div>
                </section>

                @php $s = $txSection(['accent' => 'green']); @endphp
                <section id="tx-section-location" class="tx-section" style="--tx-stripe: {{ $s['stripe'] }}">
                    <header class="tx-section__head">
                        <span class="tx-section__chip" style="background: {{ $s['chipBg'] }}; color: {{ $s['chipIcon'] }}">
                            <i class="fas fa-map-marker-alt"></i>
                        </span>
                        <div>
                            <h4 class="tx-section__title">โรงพยาบาล รอบเก็บขน และสถานที่</h4>
                            <p class="tx-section__sub">กำหนดเวลาเข้า–ออก และรอบทำซ้ำ (ถ้ามี)</p>
                        </div>
                    </header>
                    <div class="tx-section__body">
                        @include('transactions.partials.create-section-location', $formVars)
                    </div>
                </section>

                @php $s = $txSection(['accent' => 'indigo']); @endphp
                <section id="tx-section-personnel" class="tx-section" style="--tx-stripe: {{ $s['stripe'] }}">
                    <header class="tx-section__head">
                        <span class="tx-section__chip" style="background: {{ $s['chipBg'] }}; color: {{ $s['chipIcon'] }}">
                            <i class="fas fa-users"></i>
                        </span>
                        <div>
                            <h4 class="tx-section__title">บุคลากรและรถ</h4>
                            <p class="tx-section__sub">คนขับ รถ และพนักงานเก็บขน</p>
                        </div>
                    </header>
                    <div class="tx-section__body">
                        @include('transactions.partials.create-section-personnel', $formVars)
                    </div>
                </section>

                <div id="qty-field-wrap" class="hidden">
                    @php $s = $txSection(['accent' => 'slate']); @endphp
                    <section id="tx-section-qty" class="tx-section" style="--tx-stripe: {{ $s['stripe'] }}">
                        <header class="tx-section__head">
                            <span class="tx-section__chip" style="background: {{ $s['chipBg'] }}; color: {{ $s['chipIcon'] }}">
                                <i class="fas fa-dumpster"></i>
                            </span>
                            <div>
                                <h4 class="tx-section__title">จำนวนถัง</h4>
                            </div>
                        </header>
                        <div class="tx-section__body">
                            @include('transactions.partials.create-section-qty', $formVars)
                        </div>
                    </section>
                </div>
            </div>

            <aside class="space-y-5 xl:col-span-4">
                @php $s = $txSection(['accent' => 'slate']); @endphp
                <section id="tx-section-optional" class="tx-section tx-section--sticky" style="--tx-stripe: {{ $s['stripe'] }}">
                    <header class="tx-section__head">
                        <span class="tx-section__chip" style="background: {{ $s['chipBg'] }}; color: {{ $s['chipIcon'] }}">
                            <i class="fas fa-sticky-note"></i>
                        </span>
                        <div>
                            <h4 class="tx-section__title">ข้อมูลเพิ่มเติม</h4>
                            <p class="tx-section__sub">สัญญา / รหัสถัง / หมายเหตุ</p>
                        </div>
                    </header>
                    <div class="tx-section__body">
                        @include('transactions.partials.create-section-optional', $formVars)
                    </div>
                </section>
            </aside>
        </div>

        {{-- Sticky action bar --}}
        <div class="tx-action-bar mt-6 flex flex-col-reverse gap-2.5 rounded-xl border border-gray-200 bg-white/95 px-4 py-3 shadow-lg backdrop-blur sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-gray-500">
                <i class="fas fa-shield-alt mr-1 text-[color:var(--brand-green-mid)]"></i>
                ตรวจสอบข้อมูลก่อนกดบันทึก ระบบจะบันทึกทันที
            </p>
            <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:items-center">
                <a href="{{ route('transactions.index') }}"
                   class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                    <i class="fas fa-times text-gray-400"></i> ยกเลิก
                </a>
                <button type="submit"
                        class="tx-submit inline-flex items-center justify-center gap-1.5 rounded-lg px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition">
                    <i class="fas fa-save"></i> บันทึกรายการ
                </button>
            </div>
        </div>
    </form>
</div>

<style>
    .tx-create-page { max-width: 1280px; margin-inline: auto; }

    .tx-section {
        position: relative;
        background: #fff;
        border: 1px solid #eef2f6;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgb(15 23 42 / 0.03), 0 4px 14px rgb(66 165 245 / 0.06);
        overflow: hidden;
        transition: box-shadow 0.2s ease, transform 0.2s ease;
    }
    .tx-section::before {
        content: '';
        position: absolute;
        left: 0; top: 0; bottom: 0;
        width: 4px;
        background: var(--tx-stripe, #42a5f5);
    }
    .tx-section:hover {
        box-shadow: 0 2px 4px rgb(15 23 42 / 0.04), 0 8px 24px rgb(66 165 245 / 0.10);
    }
    .tx-section__head {
        display: flex;
        align-items: flex-start;
        gap: 0.875rem;
        padding: 1rem 1.25rem 0.5rem 1.5rem;
    }
    .tx-section__chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.25rem;
        height: 2.25rem;
        border-radius: 10px;
        font-size: 0.9375rem;
        flex-shrink: 0;
    }
    .tx-section__title {
        font-size: 0.9375rem;
        font-weight: 700;
        color: #111827;
        letter-spacing: -0.005em;
        margin: 0;
    }
    .tx-section__sub {
        margin-top: 2px;
        font-size: 0.75rem;
        color: #6b7280;
        line-height: 1.4;
    }
    .tx-section__body {
        padding: 0.5rem 1.25rem 1.25rem 1.5rem;
    }

    /* Sticky right column on large screens */
    @media (min-width: 1280px) {
        .tx-section--sticky {
            position: sticky;
            top: calc(var(--tes-header-h, 4rem) + 1rem);
        }
    }

    /* Soft, modern inputs inside this form (scoped) */
    .tx-form input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="submit"]):not([type="button"]),
    .tx-form select,
    .tx-form textarea {
        border-radius: 10px !important;
        border: 1px solid #e5e7eb;
        background: #fff;
    }
    .tx-form input:not([type="checkbox"]):not([type="radio"]):hover,
    .tx-form select:hover,
    .tx-form textarea:hover {
        border-color: #cbd5e1;
    }
    .tx-form label {
        font-weight: 500;
        color: #374151;
    }

    /* Primary submit — TES brand gradient (blue → green from logo) */
    .tx-submit {
        background: linear-gradient(135deg, var(--brand-blue) 0%, var(--brand-blue-dark) 55%, var(--brand-green-mid) 100%);
        background-size: 180% 180%;
        background-position: 0% 50%;
        transition: background-position 0.4s ease, transform 0.15s ease, box-shadow 0.2s ease;
    }
    .tx-submit:hover {
        background-position: 100% 50%;
        box-shadow: 0 6px 16px rgb(66 165 245 / 0.28);
        transform: translateY(-1px);
    }
    .tx-submit:active { transform: translateY(0); }

    /* Sticky action bar on desktop */
    @media (min-width: 768px) {
        .tx-action-bar {
            position: sticky;
            bottom: 1rem;
            z-index: 20;
        }
    }

    /* Dark mode tweaks */
    html.dark .tx-section {
        background: var(--dm-surface) !important;
        border-color: var(--dm-border) !important;
    }
    html.dark .tx-section__title { color: var(--dm-text) !important; }
    html.dark .tx-section__sub { color: var(--dm-text-muted) !important; }
    html.dark .tx-hint {
        background: var(--dm-surface) !important;
        border-color: var(--dm-border) !important;
    }
    html.dark .tx-action-bar {
        background: rgb(26 26 26 / 0.95) !important;
        border-color: var(--dm-border) !important;
    }
</style>
@endsection

@include('transactions.partials.create-scripts')
@include('transactions.partials.recurrence-flexible-schedule-script')
@include('partials.bind-time-inputs-script')
