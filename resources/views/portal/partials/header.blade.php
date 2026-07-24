@php
    $currentRoute = $currentRoute ?? '';
    $vehicleTrackingEnabled = $vehicleTrackingEnabled ?? true;
    $nav = [
        'dashboard' => ['route' => 'portal.dashboard', 'label' => 'ภาพรวม', 'icon' => 'fa-chart-pie', 'match' => 'dashboard'],
        'tracking' => ['route' => 'portal.tracking.index', 'label' => 'ติดตามรถ', 'icon' => 'fa-location-dot', 'match' => 'tracking'],
        'transactions' => ['route' => 'portal.transactions.index', 'label' => 'รายการเก็บขน', 'icon' => 'fa-truck', 'match' => 'transactions'],
        'stats' => ['route' => 'portal.stats', 'label' => 'สถิติ', 'icon' => 'fa-chart-column', 'match' => 'stats'],
    ];
    if (! $vehicleTrackingEnabled) {
        unset($nav['tracking']);
    }
@endphp
<header class="tes-portal-header">
    <div class="tes-portal-header__inner">
        <div class="tes-portal-header__top">
            <div class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('logo-removebg-preview.png') }}" alt="TES Group" class="tes-portal-header__logo" width="80" height="28" decoding="async">
                <div class="min-w-0">
                    <p class="tes-portal-header__hospital truncate">{{ $hospital->hospital_name ?? '' }}</p>
                    @if(!empty($displayName))
                        <p class="tes-portal-header__user truncate">{{ $displayName }}</p>
                    @endif
                </div>
            </div>
            <div class="tes-portal-header__actions">
                <a href="{{ route('portal.pin.edit') }}" class="tes-portal-header__link" title="เปลี่ยน PIN ยืนยัน">
                    <i class="fas fa-key"></i>
                </a>
                @if(($allowedHospitalCount ?? 1) > 1)
                    <a href="{{ route('portal.hospitals.select') }}" class="tes-portal-header__link">
                        <i class="fas fa-hospital mr-1"></i>สลับ รพ.
                    </a>
                @endif
                <form method="POST" action="{{ route('portal.logout') }}">
                    @csrf
                    <button type="submit" class="tes-portal-header__link" title="ออกจากระบบ">
                        <i class="fas fa-right-from-bracket"></i>
                    </button>
                </form>
            </div>
        </div>
        <nav class="tes-portal-nav" aria-label="เมนูพอร์ทัล">
            @foreach($nav as $key => $item)
                @php
                    $active = match ($key) {
                        'transactions' => str_starts_with($currentRoute, 'transactions'),
                        'tracking' => str_starts_with($currentRoute, 'tracking'),
                        default => $currentRoute === $item['match'],
                    };
                @endphp
                <a href="{{ route($item['route']) }}"
                   class="tes-portal-nav__item {{ $active ? 'tes-portal-nav__item--active' : '' }}">
                    <i class="fas {{ $item['icon'] }} text-xs"></i>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </div>
</header>
