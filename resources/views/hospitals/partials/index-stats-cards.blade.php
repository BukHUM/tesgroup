@php
    $statFilterKeys = [
        'status', 'region_status',
        'schedule_strict', 'has_schedule', 'line_linked', 'line_notify',
        'contract_expiring', 'line_no_coords', 'no_coords', 'no_route', 'strict_no_schedule', 'operational',
    ];
    $preserveKeys = ['search', 'zone', 'type'];

    $statLink = function (array $filters = []) use ($preserveKeys) {
        $q = request()->only($preserveKeys);

        return route('hospitals.index', array_filter(
            array_merge($q, $filters),
            fn ($v) => $v !== null && $v !== ''
        ));
    };

    $isStatActive = function (array $expected) use ($statFilterKeys): bool {
        foreach ($statFilterKeys as $key) {
            $expVal = $expected[$key] ?? null;

            if ($key === 'line_linked') {
                if ($expVal === '0') {
                    if (! request()->has('line_linked') || request()->boolean('line_linked')) {
                        return false;
                    }
                    continue;
                }
                if ($expVal === null && request()->has('line_linked')) {
                    return false;
                }
            }

            if ($expVal === null) {
                if (request()->filled($key)) {
                    return false;
                }
                continue;
            }

            if ((string) request($key) !== (string) $expVal) {
                return false;
            }
        }

        return true;
    };

    $activeBase = ['status' => 'active'];

    $cards = [
        [
            'label' => 'ทั้งหมด',
            'value' => $stats['total'],
            'filter' => [],
            'icon' => 'fas fa-hospital',
            'tone' => 'blue',
        ],
        [
            'label' => 'ใช้งาน',
            'value' => $stats['active'],
            'filter' => ['status' => 'active'],
            'icon' => 'fas fa-check-circle',
            'tone' => 'green',
        ],
        [
            'label' => 'ไม่มีพิกัด',
            'value' => $stats['no_coords'],
            'filter' => array_merge($activeBase, ['no_coords' => '1']),
            'icon' => 'fas fa-map-marker-alt',
            'tone' => 'orange',
        ],
        [
            'label' => 'ไม่มีสายงาน',
            'value' => $stats['no_route'],
            'filter' => array_merge($activeBase, ['no_route' => '1']),
            'icon' => 'fas fa-route',
            'tone' => 'violet',
        ],
        [
            'label' => 'ไม่ระบุภูมิภาค',
            'value' => $stats['missing_region'],
            'filter' => array_merge($activeBase, ['region_status' => 'missing']),
            'icon' => 'fas fa-map-marked-alt',
            'tone' => 'purple',
        ],
        [
            'label' => 'ยังไม่ผูก LINE',
            'value' => $stats['line_not_linked'],
            'filter' => array_merge($activeBase, ['line_linked' => '0']),
            'icon' => 'fab fa-line',
            'tone' => 'sky',
        ],
        [
            'label' => 'มีรายการเก็บขน',
            'value' => $stats['has_schedule'],
            'filter' => array_merge($activeBase, ['has_schedule' => '1']),
            'icon' => 'fas fa-calendar-check',
            'tone' => 'violet',
        ],
        [
            'label' => 'ใกล้หมดสัญญา',
            'value' => $stats['contract_expiring'],
            'filter' => array_merge($activeBase, ['contract_expiring' => '1']),
            'icon' => 'fas fa-file-contract',
            'tone' => 'amber',
        ],
    ];
@endphp

<div class="hospital-quick-stats">
    <div class="hospital-quick-stats__row">
        @foreach($cards as $card)
            @php $active = $isStatActive($card['filter']); @endphp
            <a href="{{ $statLink($card['filter']) }}"
               class="hospital-quick-stats__card hospital-stat-card hospital-stat-card--{{ $card['tone'] }}{{ $active ? ' hospital-quick-stats__card--active' : '' }}"
               @if($active) aria-current="true" @endif
               title="คลิกเพื่อกรองรายการ">
                <span class="hospital-stat-card__icon"><i class="{{ $card['icon'] }}"></i></span>
                <span class="hospital-quick-stats__label">{{ $card['label'] }}</span>
                <span class="hospital-quick-stats__value">{{ number_format($card['value']) }}</span>
            </a>
        @endforeach
    </div>
</div>
