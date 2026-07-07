@extends('layouts.app')

@section('title', 'รถปฏิบัติงาน - TES Group')

@section('content')
@php
    $trucks = $trucks ?? [];
    $overdueTrucks = $overdueTrucks ?? [];
    $dateFormatted = \Carbon\Carbon::parse($date)->format('d/m/Y');

    $countByStatus = fn (string $key): int => count(array_filter(
        $trucks,
        fn ($t) => in_array($t['dashboard_status_key'] ?? '', $key === 'pending_approval'
            ? ['pending_approval', 'weighed']
            : [$key], true)
    ));

    $trucksActive = count($trucks);
    $trucksCollecting = $countByStatus('collecting');
    $trucksAtFactory = $countByStatus('at_factory');
    $trucksPendingApproval = $countByStatus('pending_approval');
    $overdueTrucksCount = count($overdueTrucks);
    $tableTrucks = array_merge($overdueTrucks, $trucks);

    $uniqueFactories = collect($tableTrucks)->pluck('factory_name')->filter(fn ($n) => filled($n) && $n !== '—')->unique();
    $showFactoryColumn = $uniqueFactories->count() > 1;

    $statusBadgeClass = fn (array $row): string => match (true) {
        ! empty($row['is_overdue_carryover']) => 'ops-status--approval',
        in_array($row['dashboard_status_key'] ?? $row['phase'] ?? '', ['pending_approval', 'weighed'], true) => 'ops-status--approval',
        in_array($row['dashboard_status_key'] ?? $row['phase'] ?? '', ['collecting', 'en_route_factory'], true) => 'ops-status--collecting',
        ($row['dashboard_status_key'] ?? $row['phase'] ?? '') === 'at_factory' => 'ops-status--factory',
        ($row['dashboard_status_key'] ?? $row['phase'] ?? '') === 'approved' => 'ops-status--approved',
        default => 'ops-status--muted',
    };

    $formatWeight = fn ($kg): string => ($kg !== null && (float) $kg > 0)
        ? number_format((float) $kg, 2, '.', ',').' กก.'
        : '—';

    $truckDetailUrl = fn (array $t): string => route('factory-visits.truck', [
        'car' => $t['car_id'],
        'factory_id' => $t['factory_id'],
        'date' => $t['work_date'] ?? $date,
    ], false);

    $truckWeighUrl = fn (array $t): string => route('factory-visits.truck', [
        'car' => $t['car_id'],
        'factory_id' => $t['factory_id'],
        'date' => $t['work_date'] ?? $date,
        'weigh' => 1,
    ], false);

    $weighUrl = fn (array $t): ?string => $truckDetailUrl($t);

    $summaryContext = match (true) {
        $uniqueFactories->count() === 1 => $uniqueFactories->first(),
        ($previewAllRoutes ?? false) => 'ทุกสายงาน (โหมดผู้ดูแล)',
        default => 'สายงานที่รับผิดชอบ',
    };

    $statsCards = [
        [
            'title' => 'งานค้างรอรับ',
            'value' => $overdueTrucksCount,
            'subtitle' => 'คัน',
            'color' => 'warning',
            'icon' => 'fas fa-clock',
            'description' => 'งานค้างจากวันก่อน + รถที่ถึงโรง/รออนุมัติวันนี้',
            'filter' => 'overdue_carryover',
            'emphasis' => $overdueTrucksCount > 0,
        ],
        [
            'title' => 'กำลังทำงาน',
            'value' => $trucksActive,
            'subtitle' => 'คัน',
            'color' => 'primary',
            'icon' => 'fas fa-truck-moving',
            'description' => 'รถที่มีแผนเก็บขนวันนี้',
            'filter' => 'all',
        ],
        [
            'title' => 'เก็บขน',
            'value' => $trucksCollecting,
            'subtitle' => 'คัน',
            'color' => 'info',
            'icon' => 'fas fa-route',
            'description' => 'กำลังเก็บขนที่ รพ.',
            'filter' => 'collecting',
        ],
        [
            'title' => 'ถึงโรง',
            'value' => $trucksAtFactory,
            'subtitle' => 'คัน',
            'color' => 'orange',
            'icon' => 'fas fa-industry',
            'description' => 'ถึงโรงกำจัด / รอชั่ง',
            'filter' => 'at_factory',
        ],
        [
            'title' => 'รออนุมัติ',
            'value' => $trucksPendingApproval,
            'subtitle' => 'คัน',
            'color' => 'warning',
            'icon' => 'fas fa-scale-balanced',
            'description' => 'ชั่งแล้วรออนุมัติ',
            'filter' => 'pending_approval',
        ],
    ];
@endphp

<div class="p-6">
    <x-page-header
        title="รถที่กำลังปฏิบัติงาน"
        subtitle="ติดตามสถานะเก็บขนตามรถ — เริ่มจากเช็คอินที่โรงกำจัด · ชั่งน้ำหนักเมื่อรถกลับถึง · {{ $dateFormatted }} · {{ $summaryContext }}"
    />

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

    <div class="tes-stats-cards-scroll mb-6 -mx-1 px-1 py-2">
        <div class="flex gap-3 min-w-max lg:min-w-0 lg:grid lg:grid-cols-5 lg:gap-3">
            @foreach($statsCards as $stat)
                @php
                    $statsCardHoverBorder = match ($stat['color'] ?? '') {
                        'primary' => 'hover:border-primary-300',
                        'warning' => 'hover:border-amber-300',
                        'orange' => 'hover:border-orange-300',
                        'info' => 'hover:border-blue-300',
                        default => 'hover:border-gray-300',
                    };
                    $emphasisBorder = ! empty($stat['emphasis'])
                        ? 'border-amber-400 ring-2 ring-amber-200/80'
                        : 'border-gray-200';
                    $pct = $trucksActive > 0 && ($stat['filter'] ?? '') !== 'all' && ($stat['filter'] ?? '') !== 'overdue_carryover'
                        ? min(100, (int) round(($stat['value'] / $trucksActive) * 100))
                        : ($trucksActive > 0 && ($stat['filter'] ?? '') === 'all' ? 100 : 0);
                @endphp
                <div class="fv-stats-card stats-card flex-shrink-0 w-[11.5rem] lg:w-auto overflow-hidden bg-white p-4 rounded-lg shadow-sm border-2 transition-all duration-200 group cursor-pointer {{ $emphasisBorder }} {{ $statsCardHoverBorder }} hover:shadow-md"
                     title="{{ $stat['description'] ?? '' }}"
                     data-filter="{{ $stat['filter'] ?? 'all' }}"
                     data-stat-color="{{ $stat['color'] ?? '' }}"
                     onclick="filterFactoryTrucks('{{ $stat['filter'] ?? 'all' }}')">
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-gray-600 group-hover:text-{{ $stat['color'] }}-600 transition-colors leading-tight">{{ $stat['title'] }}</p>
                            <p class="text-xl font-bold text-gray-900 group-hover:text-{{ $stat['color'] }}-700 transition-colors mt-0.5">{{ $stat['value'] }}</p>
                            <p class="text-[10px] text-gray-500">{{ $stat['subtitle'] }}</p>
                        </div>
                        <div class="w-9 h-9 shrink-0 bg-{{ $stat['color'] }}-100 rounded-lg flex items-center justify-center group-hover:bg-{{ $stat['color'] }}-200 transition-colors">
                            <i class="{{ $stat['icon'] }} text-{{ $stat['color'] }}-600 text-sm"></i>
                        </div>
                    </div>
                    @if(! empty($stat['description']))
                        <div class="pt-2 border-t border-gray-100 group-hover:border-{{ $stat['color'] }}-200 transition-colors">
                            <p class="text-[10px] text-gray-500 leading-snug line-clamp-2 group-hover:text-gray-600 transition-colors mb-1.5">
                                {{ $stat['description'] }}
                            </p>
                            @if(($stat['filter'] ?? '') !== 'all' && ($stat['filter'] ?? '') !== 'overdue_carryover')
                                <div class="w-full overflow-hidden bg-gray-200 rounded-full h-1">
                                    <div class="bg-{{ $stat['color'] }}-500 h-1 max-w-full rounded-full transition-all duration-500"
                                         style="width: {{ $pct }}%"></div>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-0.5">{{ $pct }}% · {{ $trucksActive }} คัน</p>
                            @elseif(($stat['filter'] ?? '') === 'overdue_carryover' && $overdueTrucksCount > 0)
                                <p class="text-[10px] font-medium text-amber-700 mt-0.5">กดเพื่อดูงานค้างและรถที่โรงวันนี้</p>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="dashboard-panel ops-truck-panel mb-6">
        <div class="ops-truck-panel__head">
            <div>
                <h3 class="ops-truck-panel__title">รายการรถ</h3>
                <p class="ops-truck-panel__sub">
                    <span id="fv-truck-list-count">{{ count($tableTrucks) }}</span> คัน
                    @if($overdueTrucksCount > 0)
                        <span class="text-amber-700">· งานค้าง {{ $overdueTrucksCount }} คัน</span>
                    @endif
                </p>
            </div>
            <a href="{{ route('dashboard') }}" class="ops-truck-panel__link">
                แดชบอร์ด <i class="fas fa-arrow-up-right-from-square text-[10px]"></i>
            </a>
        </div>

        @if($tableTrucks !== [])
            <div class="ops-truck-table-wrap">
                <table class="ops-truck-table">
                    <thead>
                        <tr>
                            <th>ทะเบียน</th>
                            <th>สายงาน</th>
                            @if($showFactoryColumn)
                                <th>โรงกำจัด</th>
                            @endif
                            <th>คนขับ</th>
                            <th>พนักงานเก็บขน</th>
                            <th>สถานะ</th>
                            <th class="text-center">ความคืบหน้า</th>
                            <th class="text-right">น้ำหนักขนมา</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tableTrucks as $t)
                            @php
                                $isOverdueCarryover = ! empty($t['is_overdue_carryover']);
                                $workDateLabel = $isOverdueCarryover
                                    ? \Carbon\Carbon::parse($t['work_date'] ?? $date)->format('d/m/Y')
                                    : null;
                                $dashboardKey = $t['dashboard_status_key'] ?? $t['phase'] ?? '';
                                if ($dashboardKey === 'weighed') {
                                    $dashboardKey = 'pending_approval';
                                }
                                $statusKey = $isOverdueCarryover
                                    && ! in_array($dashboardKey, ['pending_approval', 'at_factory'], true)
                                    ? 'overdue_carryover'
                                    : $dashboardKey;
                                $statusLabel = $statusKey === 'overdue_carryover'
                                    ? 'รอรับที่โรงกำจัด'
                                    : ($statusKey === 'pending_approval'
                                        ? 'รออนุมัติ'
                                        : ($t['dashboard_status_label'] ?? $t['phase_label'] ?? '—'));
                                $pendingApproval = $statusKey === 'pending_approval';
                                $atFactory = $statusKey === 'at_factory';
                                $routeCode = $t['route_code_label'] ?? '—';
                                $collected = (int) ($t['stops_collected'] ?? 0);
                                $total = max(1, (int) ($t['stops_total'] ?? 0));
                                $progressPct = min(100, (int) round(($collected / $total) * 100));
                            @endphp
                            <tr class="fv-truck-row ops-truck-table__row--clickable {{ $pendingApproval ? 'ops-truck-table__row--action' : '' }} {{ $isOverdueCarryover ? 'bg-amber-50/40' : '' }}"
                                data-status-key="{{ $statusKey }}"
                                data-carryover="{{ $isOverdueCarryover ? '1' : '0' }}"
                                data-href="{{ $truckDetailUrl($t) }}"
                                role="link"
                                tabindex="0"
                                aria-label="ดูรายละเอียด {{ $t['car_no'] ?: 'รถ' }}">
                                <td>
                                    <a href="{{ $truckDetailUrl($t) }}" class="ops-truck-table__plate">
                                        {{ $t['car_no'] ?: '—' }}
                                    </a>
                                    @if($isOverdueCarryover && $workDateLabel)
                                        <div class="text-[10px] font-medium text-amber-800 mt-0.5">
                                            แผน {{ $workDateLabel }}
                                        </div>
                                    @elseif($t['factory_checkin_at'] ?? null)
                                        <div class="text-[10px] text-gray-400 mt-0.5">
                                            เช็คอิน {{ \Illuminate\Support\Str::of($t['factory_checkin_at'])->substr(11, 5) }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="ops-truck-pill ops-truck-pill--blue" title="{{ $t['route_label'] ?? '' }}">
                                        {{ $routeCode }}
                                    </span>
                                </td>
                                @if($showFactoryColumn)
                                    <td class="max-w-[11rem]">
                                        <span class="block truncate text-gray-700" title="{{ $t['factory_name'] ?? '' }}">
                                            {{ $t['factory_name'] ?: '—' }}
                                        </span>
                                    </td>
                                @endif
                                <td class="ops-truck-table__muted max-w-[9rem]">
                                    <span class="block truncate" title="{{ $t['driver_name'] ?? '' }}">
                                        {{ $t['driver_name'] ?? '—' }}
                                    </span>
                                </td>
                                <td class="max-w-[10rem]">
                                    @if(! empty($t['workers_label']) && ($t['workers_label'] ?? '') !== '—')
                                        <span class="block text-xs text-gray-600 line-clamp-2" title="{{ $t['workers_label'] }}">
                                            {{ $t['workers_label'] }}
                                        </span>
                                    @else
                                        <span class="ops-truck-table__muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="ops-status {{ $statusBadgeClass($t) }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="inline-flex flex-col items-center gap-1 min-w-[4.5rem]">
                                        <span class="text-xs font-semibold text-gray-700 tabular-nums">
                                            {{ $collected }}/{{ $t['stops_total'] ?? 0 }}
                                        </span>
                                        <div class="w-full h-1.5 rounded-full bg-gray-200 overflow-hidden">
                                            <div class="h-full rounded-full bg-primary-500 transition-all"
                                                 style="width: {{ $progressPct }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-right ops-truck-table__weight">
                                    {{ $formatWeight($t['sum_waste_weight_kg'] ?? null) }}
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    @if($pendingApproval && $weighUrl($t))
                                        <a href="{{ $weighUrl($t) }}" class="ops-truck-table__btn ops-truck-table__btn--primary">อนุมัติ</a>
                                    @elseif($atFactory)
                                        <div class="ops-truck-table__actions">
                                            <a href="{{ $truckDetailUrl($t) }}" class="ops-truck-table__btn ops-truck-table__btn--secondary">รายละเอียด</a>
                                            <a href="{{ $truckWeighUrl($t) }}" class="ops-truck-table__btn ops-truck-table__btn--primary">ชั่ง</a>
                                        </div>
                                    @else
                                        <a href="{{ $truckDetailUrl($t) }}" class="ops-truck-table__btn ops-truck-table__btn--secondary">
                                            {{ $isOverdueCarryover ? 'รับงาน' : 'รายละเอียด' }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="ops-truck-empty">
                <i class="fas fa-truck-moving text-3xl mb-3 text-gray-300 block"></i>
                <p class="font-medium text-gray-600 mb-1">ไม่มีรถที่มีแผนเก็บขนวันนี้</p>
                <p class="text-xs text-gray-400 max-w-md mx-auto">
                    แสดงรถที่มีรายการเก็บขนวันนี้และยังรับมอบไม่ครบทุกจุด — รวมถึงที่ยังไม่เช็คอินที่โรงกำจัด
                </p>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    const fvStatsActiveTone = {
        primary: 'border-primary-500 bg-primary-50/70 shadow-[0_4px_14px_-2px_rgb(66_165_245/0.35)]',
        info: 'border-blue-500 bg-blue-50/70 shadow-[0_4px_14px_-2px_rgb(59_130_246/0.3)]',
        orange: 'border-orange-500 bg-orange-50/70 shadow-[0_4px_14px_-2px_rgb(249_115_22/0.35)]',
        warning: 'border-amber-500 bg-amber-50/70 shadow-[0_4px_14px_-2px_rgb(245_158_11/0.3)]',
    };

    const fvFactoryAttentionKeys = ['at_factory', 'pending_approval', 'weighed'];

    function filterFactoryTrucks(status) {
        const cards = document.querySelectorAll('.fv-stats-card');
        const rows = document.querySelectorAll('.fv-truck-row');

        cards.forEach(card => {
            const isActive = (card.dataset.filter || 'all') === status;
            const color = card.dataset.statColor || 'primary';

            card.classList.remove('is-active');
            Object.values(fvStatsActiveTone).forEach(tone => {
                tone.split(/\s+/).forEach(cls => card.classList.remove(cls));
            });
            card.classList.add('border-gray-200');

            if (isActive) {
                card.classList.remove('border-gray-200');
                card.classList.add('is-active');
                (fvStatsActiveTone[color] || fvStatsActiveTone.primary).split(/\s+/).forEach(cls => card.classList.add(cls));
            }
        });

        rows.forEach(row => {
            const key = row.dataset.statusKey || '';
            const isCarryover = row.dataset.carryover === '1';
            const show = status === 'all'
                || (status === 'overdue_carryover' && (isCarryover || fvFactoryAttentionKeys.includes(key)))
                || (! isCarryover && key === status)
                || (! isCarryover && status === 'pending_approval' && key === 'weighed');
            row.classList.toggle('hidden', !show);
        });

        const visibleRows = document.querySelectorAll('.fv-truck-row:not(.hidden)').length;
        const countEl = document.getElementById('fv-truck-list-count');
        if (countEl) {
            countEl.textContent = String(visibleRows);
        }
    }

    function navigateFactoryTruckRow(row) {
        const href = row.dataset.href;
        if (href) {
            window.location.href = href;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const initialFilter = @json($overdueTrucksCount > 0 ? 'overdue_carryover' : 'all');
        filterFactoryTrucks(initialFilter);

        document.querySelectorAll('.ops-truck-table__row--clickable').forEach(row => {
            row.addEventListener('click', (e) => {
                if (e.target.closest('a, button')) {
                    return;
                }
                navigateFactoryTruckRow(row);
            });

            row.addEventListener('keydown', (e) => {
                if (e.target.closest('a, button')) {
                    return;
                }
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    navigateFactoryTruckRow(row);
                }
            });
        });
    });
</script>
@endpush
