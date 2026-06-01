@php
    $currentStatus = (string) request('status', '');
    $statLink = function (?string $status = null) {
        $q = request()->only(['search', 'department', 'per_page']);
        if ($status !== null && $status !== '') {
            $q['status'] = $status;
        }

        return route('users.index', $q);
    };

    $cards = [
        [
            'status' => '',
            'label' => 'ผู้ใช้ทั้งหมด',
            'value' => $stats['total'],
            'hint' => 'รวมทุกสถานะ',
            'icon' => 'fas fa-users',
            'accent' => 'blue',
            'ring' => 'ring-primary-500 border-primary-300 bg-primary-50/50',
        ],
        [
            'status' => 'active',
            'label' => 'ผู้ใช้ที่ใช้งาน',
            'value' => $stats['active'],
            'hint' => 'สถานะเปิดใช้งาน',
            'icon' => 'fas fa-check-circle',
            'accent' => 'green',
            'ring' => 'ring-emerald-500 border-emerald-300 bg-emerald-50/50',
        ],
        [
            'status' => 'new',
            'label' => 'ผู้ใช้ใหม่',
            'value' => $stats['new'],
            'hint' => 'เพิ่มภายใน 1 เดือนล่าสุด',
            'icon' => 'fas fa-user-plus',
            'accent' => 'purple',
            'ring' => 'ring-purple-500 border-purple-300 bg-purple-50/50',
        ],
        [
            'status' => 'inactive',
            'label' => 'ผู้ใช้ที่ถูกระงับ',
            'value' => $stats['inactive'],
            'hint' => 'สถานะระงับ',
            'icon' => 'fas fa-user-slash',
            'accent' => 'red',
            'ring' => 'ring-red-500 border-red-300 bg-red-50/50',
        ],
    ];
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    @foreach($cards as $card)
        @php
            $isActive = $card['status'] === ''
                ? $currentStatus === ''
                : $currentStatus === $card['status'];
        @endphp
        <a href="{{ $statLink($card['status'] !== '' ? $card['status'] : null) }}"
           class="user-stat-card hospital-stat-card hospital-stat-card--{{ $card['accent'] }} block no-underline text-inherit transition-shadow focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 {{ $isActive ? 'ring-2 '.$card['ring'].' shadow-md' : 'hover:shadow-md' }}"
           @if($isActive) aria-current="true" @endif
           title="{{ $card['hint'] }}">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">{{ $card['label'] }}</p>
                    <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ $card['value'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">คน</p>
                    <p class="hospital-stat-card__hint mt-2 text-xs font-medium">{{ $card['hint'] }}</p>
                </div>
                <span class="hospital-stat-card__icon">
                    <i class="{{ $card['icon'] }}"></i>
                </span>
            </div>
        </a>
    @endforeach
</div>
