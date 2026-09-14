@extends('layouts.app')

@section('title', 'ชั่งน้ำหนักทั้งคัน - TES Group')

@section('content')
@php
    $visit = $visit ?? [];
    $visitDate = $visit['visit_date'] ?? now()->format('Y-m-d');
    $routeCode = $visit['route_code_label'] ?? '—';

    $canApprove = in_array($visit['status'] ?? '', ['pending_approval', 'tare_weighed', 'approved'], true);
    $pendingCount = (int) ($visit['transactions_pending'] ?? 0);
    $approvedCount = (int) ($visit['transactions_approved'] ?? 0);
    $totalCount = (int) ($visit['transactions_total'] ?? count($visit['transactions'] ?? []));

    $visitStatusClass = match ($visit['status'] ?? '') {
        'pending_approval', 'tare_weighed' => 'ops-status--approval',
        'approved' => 'ops-status--weighed',
        'closed' => 'ops-status--approved',
        'gross_weighed', 'unloaded', 'arrived' => 'ops-status--factory',
        default => 'ops-status--muted',
    };

    $formatWeight = fn ($kg): string => ($kg !== null && $kg !== '')
        ? number_format((float) $kg, 2, '.', ',').' กก.'
        : '—';

    $delta = $visit['weight_delta_kg'] ?? null;
    $sumWasteKg = $visit['sum_waste_weight_kg'] ?? null;
    $sumTankKg = $visit['sum_tank_weight_kg'] ?? null;
    $sumCollectedKg = ($sumWasteKg !== null || $sumTankKg !== null)
        ? round((float) ($sumWasteKg ?? 0) + (float) ($sumTankKg ?? 0), 2)
        : null;

    $deltaTone = $delta === null
        ? 'neutral'
        : ((float) $delta > 0.009
            ? 'over'
            : ((float) $delta < -0.009 ? 'under' : 'match'));

    $deltaClass = match ($deltaTone) {
        'over' => 'text-red-600',
        'under' => 'text-emerald-700',
        'match' => 'text-gray-600',
        default => 'text-gray-500',
    };

    $backUrl = ! empty($visit['car_id']) && ! empty($visit['factory_id'])
        ? route('factory-visits.truck', [
            'car' => $visit['car_id'],
            'factory_id' => $visit['factory_id'],
            'date' => $visitDate,
        ], false)
        : route('factory-visits.index', ['date' => $visitDate], false);

    $needsGross = empty($visit['gross_weight_kg']);
    $needsTare = ! $needsGross && empty($visit['tare_weight_kg']);
@endphp

<div class="p-6">
    <div class="mb-6">
        <a href="{{ $backUrl }}"
           class="inline-flex items-center gap-1.5 text-sm font-medium text-primary-600 hover:text-primary-700">
            <i class="fas fa-arrow-left text-xs"></i>
            กลับรายละเอียดรถ
        </a>

        <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3 mb-1">
                    <h2 class="text-2xl font-bold text-gray-900">ชั่งน้ำหนักทั้งคัน #{{ $visit['id'] ?? '—' }}</h2>
                    @if(! empty($visit['car_no']))
                        <span class="ops-truck-table__plate text-lg">{{ $visit['car_no'] }}</span>
                    @endif
                    @if($routeCode !== '—')
                        <span class="ops-truck-pill ops-truck-pill--blue" title="{{ $visit['route_label'] ?? '' }}">
                            {{ $routeCode }}
                        </span>
                    @endif
                    <span class="ops-status {{ $visitStatusClass }}">{{ $visit['status_label'] ?? '—' }}</span>
                </div>
                <p class="text-gray-600 text-sm">{{ $visit['factory_name'] ?? '' }}</p>
            </div>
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

    @if($canApprove && $pendingCount > 0)
        <div class="ops-truck-approval-alert mb-6">
            <div class="ops-truck-approval-alert__icon">
                <i class="fas fa-clipboard-check"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="ops-truck-approval-alert__title">รออนุมัติ {{ $pendingCount }} รายการ</p>
                <p class="ops-truck-approval-alert__sub">
                    อนุมัติแล้ว {{ $approvedCount }}/{{ $totalCount }} · น้ำหนักขยะ (ชั่ง) {{ $formatWeight($visit['net_weight_kg'] ?? null) }}
                </p>
            </div>
        </div>
    @endif

    <div class="dashboard-panel ops-truck-panel mb-6">
        <div class="ops-truck-panel__head">
            <div>
                <h3 class="ops-truck-panel__title">รายละเอียดน้ำหนัก</h3>
            </div>
            @if($visit['net_weight_kg'] !== null)
                <div class="text-right">
                    <p class="text-[11px] font-medium text-gray-500 mb-0.5">น้ำหนักขยะ (ชั่ง)</p>
                    <span class="text-lg font-bold text-amber-700 tabular-nums">{{ $formatWeight($visit['net_weight_kg']) }}</span>
                </div>
            @endif
        </div>

        <div class="ops-truck-metrics">
            <div class="ops-truck-metric ops-truck-metric--gross">
                <span class="ops-truck-metric__value">{{ $formatWeight($visit['gross_weight_kg'] ?? null) }}</span>
                <span class="ops-truck-metric__label ops-truck-metric__label--th">น้ำหนักทั้งหมด</span>
            </div>
            <div class="ops-truck-metric ops-truck-metric--tare">
                <span class="ops-truck-metric__value">{{ $formatWeight($visit['tare_weight_kg'] ?? null) }}</span>
                <span class="ops-truck-metric__label ops-truck-metric__label--th">น้ำหนักรถเปล่า</span>
            </div>
            <div class="ops-truck-metric ops-truck-metric--net">
                <span class="ops-truck-metric__value text-amber-800">{{ $formatWeight($visit['net_weight_kg'] ?? null) }}</span>
                <span class="ops-truck-metric__label ops-truck-metric__label--th">น้ำหนักขยะ (ชั่ง)</span>
            </div>
            <div class="ops-truck-metric ops-truck-metric--delta ops-truck-metric--delta-{{ $deltaTone }}">
                <span class="ops-truck-metric__value {{ $deltaClass }}">
                    @if($delta !== null)
                        {{ $delta >= 0 ? '+' : '' }}{{ number_format((float) $delta, 2, '.', ',') }} กก.
                    @else
                        —
                    @endif
                </span>
                <span class="ops-truck-metric__label ops-truck-metric__label--th">ส่วนต่าง (ชั่ง − เก็บขยะ)</span>
            </div>
        </div>

        @if($needsGross || $needsTare)
            <div class="px-5 py-4 border-b border-gray-100 bg-blue-50/40">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-3">
                    <i class="fas fa-scale-balanced mr-1"></i>
                    ขั้นตอนบันทึกชั่ง
                </p>
                @if($needsGross)
                    <form method="POST" action="{{ route('factory-visits.weigh-gross', $visit['id'], false) }}"
                          class="flex flex-col sm:flex-row gap-2 max-w-xl">
                        @csrf
                        <input type="number" step="0.01" min="0.01" name="weight_kg" required
                               placeholder="น้ำหนักรถมีของ (กก.)"
                               class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-primary-500">
                        <button type="submit" class="ops-truck-table__btn border-0 cursor-pointer whitespace-nowrap">
                            บันทึกน้ำหนักทั้งหมด
                        </button>
                    </form>
                @else
                    <div class="space-y-3 max-w-xl">
                        <form method="POST" action="{{ route('factory-visits.mark-unloaded', $visit['id'], false) }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 text-sm text-gray-700 border border-gray-300 rounded-lg px-3 py-2 bg-white hover:bg-gray-50">
                                <i class="fas fa-dumpster text-gray-400"></i>
                                บันทึกลงถังแล้ว
                            </button>
                        </form>
                        <form method="POST" action="{{ route('factory-visits.weigh-tare', $visit['id'], false) }}"
                              class="flex flex-col sm:flex-row gap-2">
                            @csrf
                            <input type="number" step="0.01" min="0.01" name="weight_kg" required
                                   placeholder="น้ำหนักรถเปล่า (กก.)"
                                   class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-primary-500">
                            <button type="submit" class="ops-truck-table__btn border-0 cursor-pointer whitespace-nowrap">
                                บันทึกน้ำหนักรถเปล่า
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @endif

        <div class="ops-truck-weight-collection">
            <p class="ops-truck-weight-collection__title">น้ำหนักเก็บขน</p>
            <div class="ops-truck-weight-collection__grid">
                <div class="ops-truck-weight-collection__item">
                    <span class="ops-truck-weight-collection__label">น้ำหนักขยะ</span>
                    <span class="ops-truck-weight-collection__value">{{ $formatWeight($sumWasteKg) }}</span>
                </div>
                <div class="ops-truck-weight-collection__item">
                    <span class="ops-truck-weight-collection__label">น้ำหนักถัง</span>
                    <span class="ops-truck-weight-collection__value">{{ $formatWeight($sumTankKg) }}</span>
                </div>
                <div class="ops-truck-weight-collection__item ops-truck-weight-collection__item--total">
                    <span class="ops-truck-weight-collection__label">รวมน้ำหนักเก็บขน</span>
                    <span class="ops-truck-weight-collection__value">{{ $formatWeight($sumCollectedKg) }}</span>
                </div>
            </div>
            <p class="ops-truck-weight-collection__note">แสดงส่วนต่างเพื่อทราบ — ไม่บล็อกการอนุมัติ</p>
        </div>
    </div>

    <div class="dashboard-panel ops-truck-panel">
        <div class="ops-truck-panel__head">
            <div>
                <h3 class="ops-truck-panel__title">รายการลูกค้าในรถ</h3>
                <p class="ops-truck-panel__sub">อนุมัติแล้ว {{ $approvedCount }}/{{ $totalCount }} รายการ</p>
            </div>
            @if($totalCount > 0)
                <div class="flex items-center gap-2 min-w-[6rem]">
                    <div class="flex-1 h-1.5 rounded-full bg-gray-200 overflow-hidden">
                        <div class="h-full rounded-full bg-emerald-500 transition-all"
                             style="width: {{ $totalCount > 0 ? min(100, (int) round(($approvedCount / $totalCount) * 100)) : 0 }}%"></div>
                    </div>
                </div>
            @endif
        </div>

        @if($canApprove && $pendingCount > 0)
            <form method="POST" action="{{ route('factory-visits.approve', $visit['id'], false) }}">
                @csrf
        @endif

        @if(! empty($visit['transactions']))
            <div class="ops-truck-table-wrap">
                <table class="ops-truck-table">
                    <thead>
                        <tr>
                            @if($canApprove && $pendingCount > 0)
                                <th class="w-10"></th>
                            @endif
                            <th>รหัส</th>
                            <th>โรงพยาบาล</th>
                            <th class="text-right">ขยะ (กก.)</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($visit['transactions'] as $tx)
                            @php
                                $isPending = ($tx['approval_status'] ?? '') === 'pending';
                            @endphp
                            <tr class="{{ $isPending && $canApprove ? 'ops-truck-table__row--action' : '' }}">
                                @if($canApprove && $pendingCount > 0)
                                    <td>
                                        @if($isPending)
                                            <input type="checkbox" name="transaction_ids[]"
                                                   value="{{ $tx['transaction_id'] }}" checked
                                                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                                        @endif
                                    </td>
                                @endif
                                <td>
                                    <a href="{{ route('transactions.show', $tx['transaction_id'], false) }}"
                                       class="font-mono text-xs text-primary-600 hover:underline">
                                        {{ $tx['ref_no'] }}
                                    </a>
                                </td>
                                <td>{{ $tx['hospital_name'] }}</td>
                                <td class="text-right ops-truck-table__weight">
                                    {{ $formatWeight($tx['sum_waste_weight_kg'] ?? null) }}
                                </td>
                                <td>
                                    @if(($tx['approval_status'] ?? '') === 'approved')
                                        <span class="ops-status ops-status--approved">อนุมัติแล้ว</span>
                                    @else
                                        <span class="ops-status ops-status--approval">ยังไม่อนุมัติ</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="ops-truck-empty">
                <p>ไม่มีรายการลูกค้าในรถ</p>
            </div>
        @endif

        @if($canApprove && $pendingCount > 0)
            <div class="flex flex-col gap-3 px-0 py-0 border-t-0">
                @include('factory-visits.partials.approve-fac-sign')
                <div class="flex flex-wrap items-center gap-3 px-5 py-4 border-t border-gray-100 bg-gray-50/50">
                <button type="submit" name="mode" value="selected"
                        onclick="return window.tesFactoryApproveConfirm(this.form, 'อนุมัติรายการที่เลือก?');"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-green-600 hover:bg-green-700 transition-colors">
                    <i class="fas fa-check text-xs"></i>
                    อนุมัติที่เลือก
                </button>
                <button type="submit" name="approve_all" value="1"
                        onclick="this.form.querySelectorAll('input[type=checkbox]').forEach(c => c.checked = true); return window.tesFactoryApproveConfirm(this.form, 'อนุมัติทุกรายการที่ค้าง?');"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold text-green-700 border border-green-600 bg-white hover:bg-green-50 transition-colors">
                    อนุมัติทั้งหมดที่ค้าง
                </button>
                </div>
            </div>
            </form>
        @endif
    </div>
</div>
@endsection
