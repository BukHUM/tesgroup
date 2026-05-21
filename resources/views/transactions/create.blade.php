@extends('layouts.app')

@section('title', 'เพิ่มรายการใหม่ - TES Group')

@php
    $txSection = function (array $opts) {
        $accent = $opts['accent'] ?? 'blue';
        $accentMap = [
            'blue'   => ['chipBg' => '#e3f2fd', 'chipIcon' => '#1565c0'],
            'green'  => ['chipBg' => '#f1f8e9', 'chipIcon' => '#558b2f'],
            'amber'  => ['chipBg' => '#fef3c7', 'chipIcon' => '#b45309'],
            'indigo' => ['chipBg' => '#eef2ff', 'chipIcon' => '#4338ca'],
            'slate'  => ['chipBg' => '#f1f5f9', 'chipIcon' => '#475569'],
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

    {{-- Stepper / progress --}}
    <div class="tx-stepper mb-5" aria-label="ขั้นตอนการกรอก">
        <div class="tx-stepper__track">
            <div class="tx-stepper__bar" id="tx-stepper-bar"></div>
            <ol class="tx-stepper__steps">
                <li class="tx-step" data-step="route">
                    <span class="tx-step__dot"><i class="fas fa-route"></i></span>
                    <span class="tx-step__label">สายงาน</span>
                </li>
                <li class="tx-step" data-step="hospital">
                    <span class="tx-step__dot"><i class="fas fa-hospital"></i></span>
                    <span class="tx-step__label">โรงพยาบาล / โรงกำจัด</span>
                </li>
                <li class="tx-step" data-step="personnel">
                    <span class="tx-step__dot"><i class="fas fa-users"></i></span>
                    <span class="tx-step__label">บุคลากร</span>
                </li>
                <li class="tx-step" data-step="ready">
                    <span class="tx-step__dot"><i class="fas fa-check"></i></span>
                    <span class="tx-step__label">พร้อมบันทึก</span>
                </li>
            </ol>
        </div>
    </div>

    <form action="{{ route('transactions.store') }}" method="POST" class="tx-form">
        @csrf

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            <div class="space-y-5 xl:col-span-8">
                @php $s = $txSection(['accent' => 'blue']); @endphp
                <section id="tx-section-basic" class="tx-section">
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
                <section id="tx-section-route" class="tx-section">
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
                <section id="tx-section-location" class="tx-section">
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
                <section id="tx-section-personnel" class="tx-section">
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
                    <section id="tx-section-qty" class="tx-section">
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
                <section id="tx-section-optional" class="tx-section tx-section--sticky">
                    <header class="tx-section__head">
                        <span class="tx-section__chip" style="background: {{ $s['chipBg'] }}; color: {{ $s['chipIcon'] }}">
                            <i class="fas fa-sticky-note"></i>
                        </span>
                        <div>
                            <h4 class="tx-section__title">ข้อมูลเพิ่มเติม</h4>
                            <p class="tx-section__sub">สัญญา / รหัสถัง / หมายเหตุ — ไม่บังคับ</p>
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
    /* ===== Layout ===== */
    .tx-create-page { width: 100%; }

    /* ===== Stepper ===== */
    .tx-stepper__track {
        position: relative;
        background: #fff;
        border: 1px solid #eef2f6;
        border-radius: 14px;
        padding: 1rem 1.25rem;
        box-shadow: 0 1px 2px rgb(15 23 42 / 0.03);
    }
    .tx-stepper__steps {
        position: relative;
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 0.75rem;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .tx-step {
        display: flex;
        align-items: center;
        gap: 0.625rem;
        font-size: 0.8125rem;
        color: #94a3b8;
        position: relative;
        transition: color 0.2s ease;
    }
    .tx-step:not(:last-child)::after {
        content: '';
        position: absolute;
        top: 50%;
        right: -0.75rem;
        width: 0.75rem;
        height: 2px;
        background: #e5e7eb;
        transform: translateY(-50%);
    }
    .tx-step__dot {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.75rem;
        height: 1.75rem;
        border-radius: 999px;
        background: #f1f5f9;
        color: #94a3b8;
        font-size: 0.75rem;
        flex-shrink: 0;
        transition: background 0.25s ease, color 0.25s ease, transform 0.25s ease, box-shadow 0.25s ease;
    }
    .tx-step__label {
        font-weight: 500;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .tx-step.is-active {
        color: var(--brand-blue-dark);
    }
    .tx-step.is-active .tx-step__dot {
        background: var(--brand-blue-light);
        color: var(--brand-blue-dark);
        box-shadow: 0 0 0 4px rgb(66 165 245 / 0.12);
    }
    .tx-step.is-done {
        color: var(--brand-green-dark);
    }
    .tx-step.is-done .tx-step__dot {
        background: var(--brand-green-mid);
        color: #fff;
    }
    .tx-step.is-done .tx-step__dot i::before { content: '\f00c'; }
    .tx-step.is-done:not(:last-child)::after { background: var(--brand-green-mid); }
    @media (max-width: 768px) {
        .tx-stepper__steps { grid-template-columns: 1fr 1fr; gap: 0.875rem 1.5rem; }
        .tx-step:not(:last-child)::after { display: none; }
    }

    /* ===== Section cards ===== */
    .tx-section {
        background: #fff;
        border: 1px solid #eef2f6;
        border-radius: 14px;
        box-shadow: 0 1px 2px rgb(15 23 42 / 0.03), 0 4px 14px rgb(66 165 245 / 0.05);
        transition: box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .tx-section:hover {
        box-shadow: 0 2px 4px rgb(15 23 42 / 0.04), 0 8px 24px rgb(66 165 245 / 0.10);
    }
    .tx-section__head {
        display: flex;
        align-items: flex-start;
        gap: 0.875rem;
        padding: 1.125rem 1.375rem 0.875rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .tx-section__chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 12px;
        font-size: 1rem;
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
        line-height: 1.45;
    }
    .tx-section__body {
        padding: 1.25rem 1.375rem 1.375rem;
    }

    @media (min-width: 1280px) {
        .tx-section--sticky {
            position: sticky;
            top: calc(var(--tes-header-h, 4rem) + 1rem);
        }
    }

    /* ===== Form fields (scoped to .tx-form) ===== */
    .tx-form input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="submit"]):not([type="button"]),
    .tx-form select,
    .tx-form textarea {
        border-radius: 10px !important;
        border: 1px solid #e2e8f0 !important;
        background-color: #fff !important;
        box-shadow: none !important;
        padding: 0.625rem 0.875rem !important;
        font-size: 0.9375rem !important;
        line-height: 1.4 !important;
        color: #0f172a;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    }
    .tx-form input::placeholder,
    .tx-form textarea::placeholder {
        color: #9ca3af;
    }
    .tx-form input:not(:disabled):hover,
    .tx-form select:hover,
    .tx-form textarea:hover {
        border-color: #cbd5e1 !important;
    }
    .tx-form input:disabled,
    .tx-form select:disabled,
    .tx-form textarea:disabled {
        background-color: #f8fafc !important;
        color: #94a3b8 !important;
        cursor: not-allowed;
        border-color: #e5e7eb !important;
    }

    /* Custom select arrow */
    .tx-form select {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        background-image: url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%2364748b'%3E%3Cpath fill-rule='evenodd' d='M5.23 7.21a.75.75 0 011.06.02L10 11.06l3.71-3.83a.75.75 0 111.08 1.04l-4.25 4.39a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z' clip-rule='evenodd'/%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 0.75rem center !important;
        background-size: 1rem 1rem !important;
        padding-right: 2.25rem !important;
    }

    /* Labels */
    .tx-form label {
        font-weight: 500 !important;
        color: #374151 !important;
        font-size: 0.875rem !important;
    }

    /* Slot wrapper used by partials — reduce wasted vertical space */
    .tx-form [class*="min-h-[2.5rem]"] { min-height: 1.75rem !important; }

    /* "Region display" read-only chip */
    .tx-form #route_region_display {
        background-color: #f8fafc !important;
        border-color: #e2e8f0 !important;
        color: #475569 !important;
    }

    /* Search icon position (inputs with pr-9 + absolute icon) */
    .tx-form .relative > .pointer-events-none.absolute { color: #94a3b8; }

    /* Dropdown panels — softer + branded */
    .tx-form [id$="_dropdown"] {
        border-radius: 12px !important;
        border-color: #e2e8f0 !important;
        box-shadow: 0 12px 28px rgb(15 23 42 / 0.12) !important;
        overflow: hidden;
    }
    .tx-form [id$="_dropdown"] .sticky.top-0 {
        background: #f8fafc !important;
        border-bottom-color: #e2e8f0 !important;
    }
    .tx-form [id$="_dropdown"] button:hover {
        background-color: var(--brand-blue-soft) !important;
        color: var(--brand-blue-dark) !important;
    }

    /* Hide the 3 redundant amber "เลือกสายงานก่อน..." banners — the
       disabled input state + global stepper now communicate this clearly. */
    .tx-form #hospital_route_hint,
    .tx-form #factory_route_hint,
    .tx-form #personnel_route_hint {
        display: none !important;
    }

    /* Hospital workflow block — drop the heavy emerald box; use a clean nested card */
    .tx-form #hospital_workflow_block {
        background: #fafafa !important;
        border: 1px dashed #e2e8f0 !important;
        border-radius: 12px !important;
        margin-top: 1.25rem !important;
        padding: 1.125rem !important;
    }
    .tx-form #hospital_workflow_block .border-t { border-top-color: #e5e7eb !important; }

    .tx-form #hospital_contract_panel {
        background: var(--brand-blue-soft) !important;
        border: 1px solid var(--brand-blue-light) !important;
        color: #1e3a5f !important;
        border-radius: 10px !important;
        padding: 0.75rem 0.875rem !important;
    }
    .tx-form #hospital_contract_panel .text-emerald-900,
    .tx-form #hospital_contract_panel .text-emerald-800 { color: #1e3a5f !important; }

    .tx-form #repeat_preview {
        background: var(--brand-blue-soft) !important;
        border-color: var(--brand-blue-light) !important;
        color: var(--brand-blue-darker) !important;
        border-radius: 10px !important;
    }

    /* Submit button — TES brand gradient (blue → green from logo) */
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

    @media (min-width: 768px) {
        .tx-action-bar {
            position: sticky;
            bottom: 1rem;
            z-index: 20;
        }
    }

    /* ===== Optional fields panel — table-like grid, no collapse needed ===== */
    .tx-form #optional-info-content { gap: 1rem; }
    .tx-form .tx-optional-toggle { display: none; } /* collapse button hidden — fields always shown */

    /* ===== Dark mode ===== */
    html.dark .tx-section,
    html.dark .tx-stepper__track {
        background: var(--dm-surface) !important;
        border-color: var(--dm-border) !important;
    }
    html.dark .tx-section__head { border-bottom-color: var(--dm-border) !important; }
    html.dark .tx-section__title { color: var(--dm-text) !important; }
    html.dark .tx-section__sub { color: var(--dm-text-muted) !important; }
    html.dark .tx-action-bar {
        background: rgb(26 26 26 / 0.95) !important;
        border-color: var(--dm-border) !important;
    }
    html.dark .tx-form input:disabled,
    html.dark .tx-form select:disabled,
    html.dark .tx-form textarea:disabled {
        background-color: var(--dm-surface-2) !important;
        color: var(--dm-text-subtle) !important;
    }
    html.dark .tx-step__dot { background: var(--dm-surface-3); color: var(--dm-text-muted); }
    html.dark .tx-step:not(:last-child)::after { background: var(--dm-border); }
</style>

<script>
(function() {
    function txStepperInit() {
        const steps = {
            route: document.querySelector('.tx-step[data-step="route"]'),
            hospital: document.querySelector('.tx-step[data-step="hospital"]'),
            personnel: document.querySelector('.tx-step[data-step="personnel"]'),
            ready: document.querySelector('.tx-step[data-step="ready"]'),
        };
        const watchers = {
            route: () => !!(document.getElementById('route_parent_zone_id') || {}).value,
            hospital: () => !!(document.getElementById('hospital_id') || {}).value
                          && !!(document.getElementById('factory_id') || {}).value
                          && !!(document.getElementById('waste_type_id') || {}).value,
            personnel: () => !!(document.getElementById('driver_id') || {}).value
                           && !!(document.getElementById('tankcar') || {}).value,
        };

        function update() {
            const routeDone = watchers.route();
            const hospDone = routeDone && watchers.hospital();
            const persDone = hospDone && watchers.personnel();

            setState(steps.route, routeDone, !routeDone);
            setState(steps.hospital, hospDone, routeDone && !hospDone);
            setState(steps.personnel, persDone, hospDone && !persDone);
            setState(steps.ready, false, persDone);
        }
        function setState(el, isDone, isActive) {
            if (!el) return;
            el.classList.toggle('is-done', !!isDone);
            el.classList.toggle('is-active', !!isActive);
        }

        ['route_parent_zone_id', 'hospital_id', 'factory_id', 'waste_type_id', 'driver_id', 'tankcar']
            .forEach(id => {
                const el = document.getElementById(id);
                if (!el) return;
                el.addEventListener('change', update);
                // hidden inputs don't fire change reliably — observe attribute mutations
                if (el.type === 'hidden') {
                    new MutationObserver(update).observe(el, { attributes: true, attributeFilter: ['value'] });
                }
            });

        // Also re-evaluate after any click inside dropdowns
        document.addEventListener('click', () => setTimeout(update, 50));
        document.addEventListener('input', (e) => {
            if (e.target && e.target.id === 'route_search') setTimeout(update, 30);
        });

        update();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', txStepperInit);
    } else {
        txStepperInit();
    }
})();
</script>
@endsection

@include('transactions.partials.create-scripts')
@include('transactions.partials.recurrence-flexible-schedule-script')
@include('partials.bind-time-inputs-script')
