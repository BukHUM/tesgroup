@extends('layouts.app')

@section('title', 'รายละเอียดรถปฏิบัติงาน - TES Group')

@section('content')
@php
    $truck = $truck ?? [];
    $dateFormatted = \Carbon\Carbon::parse($date)->format('d/m/Y');
    $routeCode = $truck['route_code_label'] ?? '—';

    $statusKey = $truck['display_status_key'] ?? $truck['dashboard_status_key'] ?? $truck['phase'] ?? '';
    $statusLabel = $truck['display_status_label'] ?? $truck['dashboard_status_label'] ?? $truck['phase_label'] ?? '—';
    $statusBadgeClass = match ($statusKey) {
        'weighed_done' => 'ops-status--factory',
        'pending_approval', 'weighed' => 'ops-status--approval',
        'collecting', 'en_route_factory' => 'ops-status--collecting',
        'at_factory', 'weighing' => 'ops-status--factory',
        'approved' => 'ops-status--approved',
        default => 'ops-status--muted',
    };

    $formatWeight = fn ($kg): string => ($kg !== null && (float) $kg > 0)
        ? number_format((float) $kg, 2, '.', ',').' กก.'
        : '—';

    $stopsTotal = (int) ($truck['stops_total'] ?? 0);
    $stopsCollected = (int) ($truck['stops_collected'] ?? 0);
    $stopsDoneFactory = (int) ($truck['stops_done_factory'] ?? 0);
    $collectPct = $stopsTotal > 0 ? min(100, (int) round(($stopsCollected / $stopsTotal) * 100)) : 0;
    $factoryPct = $stopsTotal > 0 ? min(100, (int) round(($stopsDoneFactory / $stopsTotal) * 100)) : 0;

    $stopStatusClass = fn (string $key): string => match ($key) {
        'factory_completed', 'factory_approved' => 'ops-status--approved',
        'pending_approval' => 'ops-status--approval',
        'bins_unloaded', 'at_factory', 'weighed', 'weighing', 'factory_checked_in', 'en_route_factory' => 'ops-status--factory',
        'arrived', 'departing', 'near_arrival' => 'ops-status--collecting',
        default => 'ops-status--muted',
    };

    $canApprove = ! empty($truck['can_approve']);
    $canBulkCheckInAtFactory = auth()->user()
        && \App\Support\TransactionCollectionWebPolicy::canBulkCheckInAtFactory(auth()->user());
    $canEditCargoWeights = collect($truck['stops'] ?? [])->contains(fn ($stop) => ! empty($stop['can_edit_cargo_weights']));
    $pendingCount = (int) ($truck['transactions_pending'] ?? 0);
    $approvedCount = (int) ($truck['transactions_approved'] ?? 0);
    $approvalTotal = (int) ($truck['transactions_total'] ?? 0);

    if (! empty($truck['has_weigh_summary'])) {
        $weighSumWaste = $truck['sum_waste_weight_kg'] ?? null;
        $weighSumTank = $truck['sum_tank_weight_kg'] ?? null;
        $weighSumCollected = ($weighSumWaste !== null || $weighSumTank !== null)
            ? round((float) ($weighSumWaste ?? 0) + (float) ($weighSumTank ?? 0), 2)
            : null;
        $weighNet = $truck['visit_net_weight_kg'] ?? null;
        $weighDisplayDelta = ($weighNet !== null && $weighSumCollected !== null)
            ? round((float) $weighNet - (float) $weighSumCollected, 2)
            : null;
        $weighDeltaTone = $weighDisplayDelta === null
            ? 'neutral'
            : ((float) $weighDisplayDelta > 0.009
                ? 'over'
                : ((float) $weighDisplayDelta < -0.009 ? 'under' : 'match'));
        $weighDeltaValue = $weighDisplayDelta === null
            ? '—'
            : (($weighDisplayDelta >= 0 ? '+' : '').number_format((float) $weighDisplayDelta, 2, '.', ',').' กก.');
        $weighDeltaValueClass = match ($weighDeltaTone) {
            'over' => 'text-red-600',
            'under' => 'text-emerald-700',
            'match' => 'text-gray-600',
            default => 'text-gray-500',
        };
        $weighDeltaDesc = match ($weighDeltaTone) {
            'over' => 'ชั่งที่โรงกำจัดมากกว่าเก็บขน',
            'under' => 'ชั่งที่โรงกำจัดน้อยกว่าเก็บขน',
            'match' => 'น้ำหนักชั่งตรงกับเก็บขน',
            default => 'เปรียบเทียบชั่งกับเก็บขน',
        };
    }

    $progressCardWeight = ! empty($truck['has_weigh_summary'])
        ? [
            'title' => 'รวมเก็บขน',
            'value' => $formatWeight($weighSumCollected ?? null),
            'subtitle' => 'ขยะ + ถัง',
            'color' => 'warning',
            'icon' => 'fas fa-dolly',
            'description' => 'ขยะ '.$formatWeight($weighSumWaste ?? null).' · ถัง '.$formatWeight($weighSumTank ?? null),
            'pct' => null,
            'compact' => true,
        ]
        : [
            'title' => 'น้ำหนักขนมา',
            'value' => $formatWeight($truck['sum_waste_weight_kg'] ?? null),
            'subtitle' => 'ขยะรวม',
            'color' => 'warning',
            'icon' => 'fas fa-weight-hanging',
            'description' => 'รวมน้ำหนักขยะจาก รพ.',
            'pct' => null,
            'compact' => true,
        ];

    $weighStatsCards = ! empty($truck['has_weigh_summary']) ? [
        [
            'title' => 'น้ำหนักทั้งหมด',
            'value' => $formatWeight($truck['visit_gross_weight_kg'] ?? null),
            'subtitle' => 'ก่อนลงถัง',
            'color' => 'primary',
            'icon' => 'fas fa-truck-loading',
            'description' => 'ชั่งรถพร้อมของ',
            'pct' => null,
            'compact' => true,
        ],
        [
            'title' => 'น้ำหนักรถเปล่า',
            'value' => $formatWeight($truck['visit_tare_weight_kg'] ?? null),
            'subtitle' => 'หลังลงถัง',
            'color' => 'info',
            'icon' => 'fas fa-truck',
            'description' => 'ชั่งรถเปล่า',
            'pct' => null,
            'compact' => true,
        ],
        [
            'title' => 'น้ำหนักขยะ (ชั่ง)',
            'value' => $formatWeight($weighNet ?? null),
            'subtitle' => 'ทั้งหมด − รถเปล่า',
            'color' => 'orange',
            'icon' => 'fas fa-scale-balanced',
            'description' => 'น้ำหนักสุทธิจากการชั่ง',
            'pct' => null,
            'compact' => true,
            'value_class' => 'text-amber-800',
        ],
        [
            'title' => 'ส่วนต่าง',
            'value' => $weighDeltaValue ?? '—',
            'subtitle' => 'ชั่ง − เก็บขน',
            'color' => 'warning',
            'icon' => 'fas fa-not-equal',
            'description' => $weighDeltaDesc ?? '',
            'pct' => null,
            'compact' => true,
            'tone' => $weighDeltaTone ?? 'neutral',
            'value_class' => $weighDeltaValueClass ?? 'text-gray-900',
        ],
    ] : [];

    $truckStatsCards = ! empty($truck['has_weigh_summary'])
        ? array_merge([$progressCardWeight], $weighStatsCards)
        : [
            [
                'title' => 'จุดเก็บทั้งหมด',
                'value' => (string) $stopsTotal,
                'subtitle' => 'รายการ',
                'color' => 'primary',
                'icon' => 'fas fa-hospital',
                'description' => 'จำนวน รพ. ในรถคันนี้',
                'pct' => null,
            ],
            [
                'title' => 'เก็บแล้ว',
                'value' => (string) $stopsCollected,
                'subtitle' => "จาก {$stopsTotal} จุด",
                'color' => 'info',
                'icon' => 'fas fa-route',
                'description' => 'ออกจาก รพ. แล้ว',
                'pct' => $collectPct,
            ],
            [
                'title' => 'รับมอบแล้ว',
                'value' => (string) $stopsDoneFactory,
                'subtitle' => "จาก {$stopsTotal} จุด",
                'color' => 'orange',
                'icon' => 'fas fa-industry',
                'description' => 'เสร็จที่โรงกำจัด',
                'pct' => $factoryPct,
            ],
            $progressCardWeight,
        ];
@endphp

<div class="p-6">
    <div class="mb-6">
        <a href="{{ route('factory-visits.index', ['date' => $date], false) }}"
           class="inline-flex items-center gap-1.5 text-sm font-medium text-primary-600 hover:text-primary-700">
            <i class="fas fa-arrow-left text-xs"></i>
            กลับรายการรถ
        </a>

        <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3 mb-1">
                    <h2 class="text-2xl font-bold text-gray-900">{{ $truck['car_no'] ?? '—' }}</h2>
                    @if($routeCode !== '—')
                        <span class="ops-truck-pill ops-truck-pill--blue" title="{{ $truck['route_label'] ?? '' }}">
                            {{ $routeCode }}
                        </span>
                    @endif
                    <span class="ops-status {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                </div>
                <p class="text-gray-600 text-sm">
                    {{ $truck['factory_name'] ?? '' }}
                    · วันที่ {{ $dateFormatted }}
                    @if(! empty($truck['driver_name']) && ($truck['driver_name'] ?? '—') !== '—')
                        · {{ $truck['driver_name'] }}
                    @endif
                    @if($truck['factory_checkin_at'])
                        · เช็คอิน {{ \Carbon\Carbon::parse($truck['factory_checkin_at'])->format('H:i') }}
                    @endif
                </p>
            </div>
            @if(($canBulkCheckInAtFactory && ! empty($truck['can_check_in_at_factory'])) || ! empty($truck['can_weigh']))
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if($canBulkCheckInAtFactory && ! empty($truck['can_check_in_at_factory']))
                        <form method="POST"
                              action="{{ route('factory-visits.check-in-at-factory', ['car' => $truck['car_id']], false) }}"
                              onsubmit="return confirm('บันทึกเช็คอินที่ศูนย์กำจัดและเช็คเอาท์ทุกรายการที่เก็บแล้ว?');">
                            @csrf
                            <input type="hidden" name="factory_id" value="{{ $truck['factory_id'] }}">
                            <input type="hidden" name="date" value="{{ $date }}">
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors border-0 cursor-pointer whitespace-nowrap">
                                <i class="fas fa-sign-in-alt text-xs"></i>
                                Check In ที่ศูนย์กำจัด
                            </button>
                        </form>
                    @endif
                    @if(! empty($truck['can_weigh']))
                        <button type="button"
                                class="ops-truck-table__btn border-0 cursor-pointer whitespace-nowrap"
                                data-open-truck-weigh-modal>
                            ชั่งน้ำหนัก
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3 text-sm flex items-center gap-2">
            <i class="fas fa-check-circle"></i>
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm flex items-center gap-2">
            <i class="fas fa-exclamation-circle"></i>
            {{ session('error') }}
        </div>
    @endif

    @include('factory-visits.partials.stats-cards-row', [
        'cards' => $truckStatsCards,
        'rowClass' => 'mb-6',
    ])

    <div class="dashboard-panel ops-truck-panel mb-6">
        <div class="ops-truck-panel__head border-b border-gray-100">
            <div>
                <h3 class="ops-truck-panel__title">รายการเก็บขน</h3>
                @if($approvalTotal > 0)
                    <p class="ops-truck-panel__sub">อนุมัติแล้ว {{ $approvedCount }}/{{ $approvalTotal }} รายการ</p>
                @else
                    <span class="text-xs text-gray-400">{{ count($truck['stops'] ?? []) }} รายการ</span>
                @endif
            </div>
            @if($approvalTotal > 0)
                <div class="flex items-center gap-2 min-w-[6rem]">
                    <div class="flex-1 h-1.5 rounded-full bg-gray-200 overflow-hidden">
                        <div class="h-full rounded-full bg-emerald-500 transition-all"
                             style="width: {{ $approvalTotal > 0 ? min(100, (int) round(($approvedCount / $approvalTotal) * 100)) : 0 }}%"></div>
                    </div>
                </div>
            @endif
        </div>

        @if($canApprove && $pendingCount > 0 && ! empty($truck['visit_id']))
            <form method="POST" action="{{ route('factory-visits.approve', $truck['visit_id'], false) }}">
                @csrf
        @endif

        @if(! empty($truck['stops']))
            <div class="ops-truck-table-wrap">
                <table class="ops-truck-table">
                    <thead>
                        <tr>
                            @if($canApprove && $pendingCount > 0)
                                <th class="w-10"></th>
                            @endif
                            <th>รหัส</th>
                            <th>โรงพยาบาล</th>
                            <th>สถานะ</th>
                            <th class="text-right">ขยะ (กก.)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($truck['stops'] as $stop)
                            @php
                                $isPendingApproval = $canApprove
                                    && ($stop['in_visit'] ?? false)
                                    && ($stop['approval_status'] ?? '') === 'pending';
                            @endphp
                            <tr class="{{ $isPendingApproval ? 'ops-truck-table__row--action' : '' }}">
                                @if($canApprove && $pendingCount > 0)
                                    <td>
                                        @if($isPendingApproval)
                                            <input type="checkbox" name="transaction_ids[]"
                                                   value="{{ $stop['transaction_id'] }}" checked
                                                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                                        @endif
                                    </td>
                                @endif
                                <td>
                                    <a href="{{ route('transactions.show', $stop['transaction_id'], false) }}"
                                       class="font-mono text-xs text-primary-600 hover:underline">
                                        {{ $stop['ref_no'] }}
                                    </a>
                                </td>
                                <td>{{ $stop['hospital_name'] }}</td>
                                <td>
                                    <span class="ops-status {{ $stopStatusClass($stop['phase_key'] ?? '') }}">
                                        {{ $stop['phase_label'] }}
                                    </span>
                                </td>
                                <td class="text-right ops-truck-table__weight">
                                    {{ $formatWeight($stop['sum_waste_weight_kg'] ?? null) }}
                                </td>
                                <td class="text-right">
                                    <div class="ops-truck-table__actions">
                                        <a href="{{ route('transactions.show', $stop['transaction_id'], false) }}"
                                           class="ops-truck-table__btn ops-truck-table__btn--secondary">
                                            ดูรายการ
                                        </a>
                                        @if(! empty($stop['can_edit_cargo_weights']) && ! empty($truck['visit_id']))
                                            <button type="button"
                                                    class="ops-truck-table__btn ops-truck-table__btn--amber border-0 cursor-pointer"
                                                    data-open-cargo-weights-modal
                                                    data-transaction-id="{{ $stop['transaction_id'] }}"
                                                    data-ref-no="{{ $stop['ref_no'] }}"
                                                    data-details='@json($stop['cargo_details'] ?? [], JSON_HEX_APOS | JSON_HEX_QUOT)'>
                                                แก้ไข
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="ops-truck-empty">
                <p>ยังไม่มีรายการเก็บขนในรถคันนี้</p>
            </div>
        @endif

        @if($canApprove && $pendingCount > 0 && ! empty($truck['visit_id']))
            <div class="flex flex-col gap-3 px-0 py-0 border-t-0">
                @include('factory-visits.partials.approve-fac-sign')
                <div class="flex flex-wrap items-center gap-3 px-5 py-4 border-t border-gray-100 bg-gray-50/50">
                <button type="submit" name="mode" value="selected"
                        onclick="return window.tesFactoryApproveConfirm(this.form, 'อนุมัติรายการที่เลือก?');"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-green-600 hover:bg-green-700 transition-colors border-0 cursor-pointer">
                    <i class="fas fa-check text-xs"></i>
                    อนุมัติที่เลือก
                </button>
                <button type="submit" name="approve_all" value="1"
                        onclick="this.form.querySelectorAll('input[type=checkbox]').forEach(c => c.checked = true); return window.tesFactoryApproveConfirm(this.form, 'อนุมัติทุกรายการที่ค้าง?');"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold text-green-700 border border-green-600 bg-white hover:bg-green-50 transition-colors cursor-pointer">
                    อนุมัติทั้งหมดที่ค้าง
                </button>
                </div>
            </div>
            </form>
        @endif
    </div>
</div>

@if(!empty($truck['can_weigh']))
    @php
        $weighSavedGross = $truck['visit_gross_weight_kg'] ?? null;
        $weighSumWaste = (float) ($truck['sum_waste_weight_kg'] ?? 0);
        $weighSumTank = (float) ($truck['sum_tank_weight_kg'] ?? 0);
        $weighSumCollected = round($weighSumWaste + $weighSumTank, 2);
    @endphp
    <div id="truck-weigh-modal"
         class="fixed inset-0 z-[70] hidden overflow-y-auto"
         aria-hidden="true"
         role="dialog"
         aria-labelledby="truck-weigh-modal-title"
         data-saved-gross="{{ $weighSavedGross !== null ? number_format((float) $weighSavedGross, 2, '.', '') : '' }}"
         data-sum-waste="{{ number_format($weighSumWaste, 2, '.', '') }}"
         data-sum-tank="{{ number_format($weighSumTank, 2, '.', '') }}"
         data-sum-collected="{{ number_format($weighSumCollected, 2, '.', '') }}"
         data-auto-open="{{ !empty($openWeighModal) ? '1' : '0' }}">
        <div class="fixed inset-0 bg-gray-900/50" data-dismiss-truck-weigh-modal></div>
        <div class="relative flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-md rounded-xl bg-white shadow-xl border border-gray-200">
                <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                    <h3 id="truck-weigh-modal-title" class="text-lg font-semibold text-gray-900">
                        <i class="fas fa-scale-balanced text-amber-600 mr-2"></i>บันทึกชั่งน้ำหนัก
                    </h3>
                    <button type="button"
                            class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                            data-dismiss-truck-weigh-modal
                            aria-label="ปิด">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="px-5 pt-4">
                    <div class="flex items-center gap-2 mb-1" id="truck-weigh-steps">
                        <span class="truck-weigh-step truck-weigh-step--active" data-step-indicator="1">1</span>
                        <span class="truck-weigh-step-line"></span>
                        <span class="truck-weigh-step" data-step-indicator="2">2</span>
                        <span class="truck-weigh-step-line"></span>
                        <span class="truck-weigh-step" data-step-indicator="3">3</span>
                    </div>
                    <p class="text-xs text-gray-500 mb-4" id="truck-weigh-step-caption">น้ำหนักชั่งทั้งหมด</p>
                    <p class="text-sm text-gray-600 mb-4">
                        รถ {{ $truck['car_no'] ?? '—' }}
                        @if($routeCode !== '—')
                            · {{ $routeCode }}
                        @endif
                    </p>
                </div>

                <form method="POST"
                      action="{{ route('factory-visits.weigh-complete', ['car' => $truck['car_id']], false) }}"
                      id="truck-weigh-form"
                      class="px-5 pb-5 space-y-4">
                    @csrf
                    <input type="hidden" name="factory_id" value="{{ $truck['factory_id'] }}">
                    <input type="hidden" name="date" value="{{ $date }}">

                    <div data-weigh-step="1">
                        <label for="truck_weigh_gross_kg" class="block text-sm font-medium text-gray-700 mb-1">
                            น้ำหนักชั่งทั้งหมด (กก.)
                        </label>
                        <input type="number"
                               id="truck_weigh_gross_kg"
                               name="gross_weight_kg"
                               step="0.01"
                               min="0.01"
                               required
                               placeholder="0.00"
                               class="w-full h-11 px-3 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 tabular-nums">
                        <p class="mt-1.5 text-xs text-gray-500">รถพร้อมของ — ก่อนลงถัง</p>
                    </div>

                    <div data-weigh-step="2" class="hidden">
                        <label for="truck_weigh_tare_kg" class="block text-sm font-medium text-gray-700 mb-1">
                            น้ำหนักรถเปล่า (กก.)
                        </label>
                        <input type="number"
                               id="truck_weigh_tare_kg"
                               name="tare_weight_kg"
                               step="0.01"
                               min="0.01"
                               required
                               placeholder="0.00"
                               class="w-full h-11 px-3 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 tabular-nums">
                        <p class="mt-1.5 text-xs text-gray-500">หลังลงถังแล้ว</p>
                    </div>

                    <div data-weigh-step="3" class="hidden space-y-3">
                        <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 space-y-2 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-gray-600">น้ำหนักชั่งทั้งหมด</span>
                                <span class="font-semibold tabular-nums text-gray-900" id="truck-weigh-summary-gross">—</span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-gray-600">น้ำหนักรถเปล่า</span>
                                <span class="font-semibold tabular-nums text-gray-900" id="truck-weigh-summary-tare">—</span>
                            </div>
                            <div class="border-t border-gray-200 pt-2 flex items-center justify-between gap-3">
                                <span class="font-medium text-gray-800">น้ำหนักขยะ (น้ำหนักทั้งหมด - น้ำหนักรถเปล่า)</span>
                                <span class="text-lg font-bold tabular-nums text-amber-700" id="truck-weigh-summary-net">—</span>
                            </div>
                        </div>
                        <div class="rounded-lg border border-blue-100 bg-blue-50/60 px-4 py-3 text-sm space-y-2">
                            <p class="text-xs font-semibold uppercase tracking-wide text-blue-800/80">น้ำหนักเก็บขน</p>
                            <div class="flex items-center justify-between gap-3 text-gray-700">
                                <span>น้ำหนักขยะ</span>
                                <span class="font-semibold tabular-nums" id="truck-weigh-collect-waste">—</span>
                            </div>
                            <div class="flex items-center justify-between gap-3 text-gray-700">
                                <span>น้ำหนักถัง</span>
                                <span class="font-semibold tabular-nums" id="truck-weigh-collect-tank">—</span>
                            </div>
                            <div class="border-t border-blue-200/80 pt-2 flex items-center justify-between gap-3">
                                <span class="font-medium text-gray-800">รวมน้ำหนักเก็บขน</span>
                                <span class="font-semibold tabular-nums text-gray-900" id="truck-weigh-collect-total">—</span>
                            </div>
                        </div>
                        <div id="truck-weigh-variance-box"
                             class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm">
                            <div class="flex items-start justify-between gap-3">
                                <span class="text-gray-700 leading-snug">ส่วนต่าง<br><span class="text-xs text-gray-500">(ชั่งที่โรงกำจัด − เก็บขน)</span></span>
                                <span id="truck-weigh-variance-value" class="font-bold tabular-nums text-lg text-gray-600 shrink-0">—</span>
                            </div>
                            <p id="truck-weigh-variance-note" class="mt-2 text-xs text-gray-500"></p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 justify-between border-t border-gray-100 pt-4">
                        <button type="button"
                                id="truck-weigh-back"
                                class="hidden h-10 items-center px-4 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">
                            ย้อนกลับ
                        </button>
                        <div class="flex flex-wrap gap-2 ml-auto">
                            <button type="button"
                                    data-dismiss-truck-weigh-modal
                                    class="inline-flex h-10 items-center px-4 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">
                                ยกเลิก
                            </button>
                            <button type="button"
                                    id="truck-weigh-next"
                                    class="inline-flex h-10 items-center px-4 text-sm font-semibold text-white bg-amber-600 rounded-lg hover:bg-amber-700">
                                ถัดไป
                            </button>
                            <button type="submit"
                                    id="truck-weigh-submit"
                                    class="hidden h-10 items-center px-4 text-sm font-semibold text-white bg-amber-600 rounded-lg hover:bg-amber-700">
                                <i class="fas fa-check mr-2"></i>บันทึก
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('styles')
    <style>
        .truck-weigh-step {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 700;
            color: #9ca3af;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
        }
        .truck-weigh-step--active {
            color: #fff;
            background: #d97706;
            border-color: #d97706;
        }
        .truck-weigh-step--done {
            color: #b45309;
            background: #fef3c7;
            border-color: #fcd34d;
        }
        .truck-weigh-step-line {
            flex: 1;
            height: 2px;
            background: #e5e7eb;
            border-radius: 9999px;
        }
    </style>
    @endpush

    @push('scripts')
    <script>
        (function () {
            var modal = document.getElementById('truck-weigh-modal');
            var form = document.getElementById('truck-weigh-form');
            if (!modal || !form) {
                return;
            }

            var grossInput = document.getElementById('truck_weigh_gross_kg');
            var tareInput = document.getElementById('truck_weigh_tare_kg');
            var nextBtn = document.getElementById('truck-weigh-next');
            var backBtn = document.getElementById('truck-weigh-back');
            var submitBtn = document.getElementById('truck-weigh-submit');
            var caption = document.getElementById('truck-weigh-step-caption');
            var stepPanels = modal.querySelectorAll('[data-weigh-step]');
            var stepIndicators = modal.querySelectorAll('[data-step-indicator]');
            var savedGross = modal.dataset.savedGross || '';
            var sumWaste = parseFloat(modal.dataset.sumWaste || '0') || 0;
            var sumTank = parseFloat(modal.dataset.sumTank || '0') || 0;
            var sumCollected = parseFloat(modal.dataset.sumCollected || '0') || 0;
            var currentStep = 1;
            var captions = {
                1: 'น้ำหนักชั่งทั้งหมด',
                2: 'น้ำหนักรถเปล่า',
                3: 'น้ำหนักขยะ (รวมถัง)',
            };

            function formatKg(value) {
                if (!isFinite(value)) {
                    return '—';
                }
                return value.toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' กก.';
            }

            function parseInput(input) {
                var value = parseFloat(input.value);
                return isFinite(value) && value > 0 ? value : null;
            }

            function setButtonVisible(button, visible) {
                button.classList.toggle('hidden', !visible);
                button.classList.toggle('inline-flex', visible);
            }

            function setStep(step) {
                currentStep = step;
                stepPanels.forEach(function (panel) {
                    panel.classList.toggle('hidden', parseInt(panel.dataset.weighStep, 10) !== step);
                });
                stepIndicators.forEach(function (indicator) {
                    var n = parseInt(indicator.dataset.stepIndicator, 10);
                    indicator.classList.remove('truck-weigh-step--active', 'truck-weigh-step--done');
                    if (n === step) {
                        indicator.classList.add('truck-weigh-step--active');
                    } else if (n < step) {
                        indicator.classList.add('truck-weigh-step--done');
                    }
                });
                caption.textContent = captions[step] || '';
                setButtonVisible(backBtn, step > 1);
                setButtonVisible(nextBtn, step < 3);
                setButtonVisible(submitBtn, step === 3);

                if (step === 2) {
                    setTimeout(function () { tareInput.focus(); }, 50);
                }
                if (step === 3) {
                    updateSummary();
                }
            }

            function updateSummary() {
                var gross = parseInput(grossInput) || 0;
                var tare = parseInput(tareInput) || 0;
                var net = gross - tare;
                document.getElementById('truck-weigh-summary-gross').textContent = formatKg(gross);
                document.getElementById('truck-weigh-summary-tare').textContent = formatKg(tare);
                document.getElementById('truck-weigh-summary-net').textContent = formatKg(net);
                document.getElementById('truck-weigh-collect-waste').textContent = formatKg(sumWaste);
                document.getElementById('truck-weigh-collect-tank').textContent = formatKg(sumTank);
                document.getElementById('truck-weigh-collect-total').textContent = formatKg(sumCollected);

                var varianceEl = document.getElementById('truck-weigh-variance-value');
                var varianceNote = document.getElementById('truck-weigh-variance-note');
                var varianceBox = document.getElementById('truck-weigh-variance-box');
                var delta = net - sumCollected;
                var sign = delta > 0 ? '+' : '';

                varianceEl.textContent = sign + delta.toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' กก.';

                if (delta > 0) {
                    varianceEl.className = 'font-bold tabular-nums text-lg text-red-600 shrink-0';
                    varianceBox.className = 'rounded-lg border border-red-200 bg-red-50/70 px-4 py-3 text-sm';
                    varianceNote.textContent = 'ชั่งที่โรงกำจัดมากกว่าน้ำหนักเก็บขน';
                    varianceNote.className = 'mt-2 text-xs text-red-700/80';
                } else if (delta < 0) {
                    varianceEl.className = 'font-bold tabular-nums text-lg text-emerald-700 shrink-0';
                    varianceBox.className = 'rounded-lg border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-sm';
                    varianceNote.textContent = 'ชั่งที่โรงกำจัดน้อยกว่าน้ำหนักเก็บขน';
                    varianceNote.className = 'mt-2 text-xs text-emerald-800/80';
                } else {
                    varianceEl.className = 'font-bold tabular-nums text-lg text-gray-600 shrink-0';
                    varianceBox.className = 'rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm';
                    varianceNote.textContent = 'น้ำหนักชั่งตรงกับน้ำหนักเก็บขน';
                    varianceNote.className = 'mt-2 text-xs text-gray-500';
                }
            }

            function resetModal() {
                grossInput.value = savedGross || '';
                tareInput.value = '';
                setStep(1);
                setTimeout(function () { grossInput.focus(); }, 50);
            }

            function openModal() {
                modal.classList.remove('hidden');
                modal.setAttribute('aria-hidden', 'false');
                resetModal();
            }

            function closeModal() {
                modal.classList.add('hidden');
                modal.setAttribute('aria-hidden', 'true');
            }

            nextBtn.addEventListener('click', function () {
                if (currentStep === 1) {
                    if (!parseInput(grossInput)) {
                        grossInput.reportValidity();
                        return;
                    }
                    setStep(2);
                    return;
                }
                if (currentStep === 2) {
                    var gross = parseInput(grossInput);
                    var tare = parseInput(tareInput);
                    if (!tare) {
                        tareInput.reportValidity();
                        return;
                    }
                    if (tare >= gross) {
                        tareInput.setCustomValidity('น้ำหนักรถเปล่าต้องน้อยกว่าน้ำหนักชั่งทั้งหมด');
                        tareInput.reportValidity();
                        return;
                    }
                    tareInput.setCustomValidity('');
                    setStep(3);
                }
            });

            backBtn.addEventListener('click', function () {
                if (currentStep > 1) {
                    setStep(currentStep - 1);
                }
            });

            tareInput.addEventListener('input', function () {
                tareInput.setCustomValidity('');
            });

            form.addEventListener('submit', function (event) {
                if (currentStep !== 3) {
                    event.preventDefault();
                }
            });

            document.querySelectorAll('[data-open-truck-weigh-modal]').forEach(function (el) {
                el.addEventListener('click', openModal);
            });

            modal.querySelectorAll('[data-dismiss-truck-weigh-modal]').forEach(function (el) {
                el.addEventListener('click', closeModal);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });

            if (modal.dataset.autoOpen === '1') {
                openModal();
            }
        })();
    </script>
    @endpush
    @endif

    @if($canEditCargoWeights && ! empty($truck['visit_id']))
        @include('factory-visits.partials.cargo-weights-modal', [
            'visitId' => $truck['visit_id'],
        ])
    @endif
@endsection
