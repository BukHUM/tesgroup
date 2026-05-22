@php
    $filterKeys = [
        'search', 'status', 'zone', 'type',
        'schedule_strict', 'has_schedule', 'line_linked', 'line_notify',
        'contract_expiring', 'line_no_coords', 'strict_no_schedule',
    ];
    $statLink = function (array $overrides = []) use ($filterKeys) {
        $q = request()->only($filterKeys);
        foreach (['schedule_strict', 'has_schedule', 'line_linked', 'line_notify', 'contract_expiring', 'line_no_coords', 'strict_no_schedule'] as $key) {
            unset($q[$key]);
        }

        return route('hospitals.index', array_filter(array_merge($q, $overrides)));
    };

    $overviewCards = [
        ['link' => $statLink([]), 'label' => 'ทั้งหมด', 'value' => $stats['total'], 'unit' => 'แห่ง', 'hint' => 'รวมทุกสถานะ', 'icon' => 'fas fa-hospital', 'accent' => 'blue'],
        ['link' => $statLink(['status' => 'active']), 'label' => 'ใช้งาน', 'value' => $stats['active'], 'unit' => 'แห่ง', 'hint' => $stats['active_pct'].'% ของทั้งหมด', 'icon' => 'fas fa-check-circle', 'accent' => 'green'],
        ['link' => $statLink(['status' => 'new']), 'label' => 'ใหม่เดือนนี้', 'value' => $stats['new'], 'unit' => 'แห่ง', 'hint' => 'เพิ่มภายใน 30 วันล่าสุด', 'icon' => 'fas fa-star', 'accent' => 'purple'],
        ['link' => $statLink(['status' => 'suspended']), 'label' => 'ระงับ', 'value' => $stats['suspended'], 'unit' => 'แห่ง', 'hint' => 'ต้องตรวจสอบก่อนเปิดใช้', 'icon' => 'fas fa-pause-circle', 'accent' => 'red'],
    ];

    $operationalCards = [
        ['link' => $statLink(['status' => 'active', 'schedule_strict' => '1']), 'label' => 'เข้าตามเวลาที่กำหนด', 'value' => $stats['strict'], 'unit' => 'แห่ง', 'hint' => 'ต้องเข้าเก็บตามตาราง', 'icon' => 'fas fa-circle-exclamation', 'accent' => 'red', 'emphasis' => true],
        ['link' => $statLink(['status' => 'active', 'has_schedule' => '1']), 'label' => 'มีตารางเวลาเข้าเก็บ', 'value' => $stats['has_schedule'], 'unit' => 'แห่ง', 'hint' => 'กำหนดวัน–เวลาแล้ว', 'icon' => 'fas fa-clock', 'accent' => 'violet'],
        ['link' => $statLink(['status' => 'active', 'line_linked' => '1']), 'label' => 'ผูก LINE', 'value' => $stats['line_linked'], 'unit' => 'แห่ง', 'hint' => 'มีผู้รับ LINE แล้ว', 'icon' => 'fab fa-line', 'accent' => 'sky'],
        ['link' => $statLink(['status' => 'active', 'contract_expiring' => '1']), 'label' => 'สัญญาใกล้หมดอายุ', 'value' => $stats['contract_expiring'], 'unit' => 'แห่ง', 'hint' => 'ภายใน 30 วัน', 'icon' => 'fas fa-file-contract', 'accent' => 'amber'],
    ];
@endphp

<div class="mb-6">
    <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">ภาพรวมโรงพยาบาล</p>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($overviewCards as $card)
            <a href="{{ $card['link'] }}"
               class="hospital-stat-card hospital-stat-card--{{ $card['accent'] }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-600">{{ $card['label'] }}</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ $card['value'] }}</p>
                        <p class="text-xs text-gray-500">{{ $card['unit'] }}</p>
                    </div>
                    <span class="hospital-stat-card__icon">
                        <i class="{{ $card['icon'] }}"></i>
                    </span>
                </div>
                @if(!empty($card['hint']))
                    <p class="hospital-stat-card__hint mt-3 text-xs font-medium">{{ $card['hint'] }}</p>
                @endif
            </a>
        @endforeach
    </div>
</div>

<div class="mb-8">
    <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">การเก็บขนและข้อมูลเสริม <span class="font-normal normal-case text-gray-400">(เฉพาะที่ใช้งาน)</span></p>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($operationalCards as $card)
            <a href="{{ $card['link'] }}"
               class="hospital-stat-card hospital-stat-card--{{ $card['accent'] }}{{ !empty($card['emphasis']) ? ' ring-1 ring-red-100' : '' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium leading-snug text-gray-600">{{ $card['label'] }}</p>
                        <p class="mt-1.5 text-2xl font-bold tabular-nums text-gray-900">{{ $card['value'] }}</p>
                        <p class="text-xs text-gray-500">{{ $card['unit'] }}</p>
                    </div>
                    <span class="hospital-stat-card__icon">
                        <i class="{{ $card['icon'] }}"></i>
                    </span>
                </div>
                <p class="hospital-stat-card__hint mt-3 line-clamp-2 text-xs leading-relaxed">{{ $card['hint'] }}</p>
            </a>
        @endforeach
    </div>

    @if($stats['line_no_coords'] > 0)
        <a href="{{ $statLink(['status' => 'active', 'line_no_coords' => '1']) }}"
           class="mt-4 flex items-center gap-3 rounded-lg border border-amber-200/90 bg-amber-50/80 px-4 py-3 text-sm text-amber-950 transition hover:border-amber-300 hover:bg-amber-50">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                <i class="fas fa-map-marker-alt"></i>
            </span>
            <span class="min-w-0">
                <span class="font-medium">เปิด LINE แต่ยังไม่มีพิกัด</span>
                <span class="mt-0.5 block text-xs text-amber-800/90">{{ $stats['line_no_coords'] }} แห่ง — คลิกดูรายการ</span>
            </span>
            <i class="fas fa-chevron-right ml-auto shrink-0 text-xs text-amber-600/80"></i>
        </a>
    @endif
</div>
