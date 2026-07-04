@extends('layouts.app')

@section('title', 'ตั้งค่าแอปมือถือ - TES Group')

@section('content')
@php
    $checked = static function (string $key) use ($values): bool {
        $v = $values[$key] ?? '0';
        return in_array((string) $v, ['1', 'true', 'yes'], true);
    };

    $configVersion = (int) ($values['mobile_config_version'] ?? 1);
    $demoActive = $checked('mobile_demo_mode_enabled');
    $maintenanceActive = $checked('mobile_maintenance_enabled');
    $menuKeys = [
        'mobile_menu_collection_enabled',
        'mobile_menu_factory_enabled',
        'mobile_menu_checkin_prepare_enabled',
        'mobile_menu_tank_change_enabled',
        'mobile_menu_first_weight_enabled',
        'mobile_menu_factory_visit_enabled',
        'mobile_menu_end_of_day_enabled',
    ];
    $menuEnabledCount = collect($menuKeys)->filter(fn ($k) => $checked($k))->count();
    $menuTotalCount = count($menuKeys);

    $tabMeta = $tabs[$tab] ?? [];
    $tabLabel = $tabMeta['label'] ?? $tab;
    $tabPartial = 'settings.partials.mobile.tab-'.$tab;
@endphp

<div class="p-4 md:p-6">
    <a href="{{ route('settings.index') }}"
       class="mb-4 inline-flex items-center text-sm text-gray-600 transition hover:text-gray-900">
        <i class="fas fa-arrow-left mr-2 text-xs"></i>กลับไปตั้งค่าระบบ
    </a>

    <x-page-header
        title="ตั้งค่าแอปมือถือ"
        subtitle="Remote config สำหรับ WTMS Mobile — จัดกลุ่มตามประเภทในแต่ละแท็บ">
        <x-slot:actions>
            @if(Auth::user()->hasWebPermission('users'))
                <a href="{{ route('users.index') }}"
                   class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-user-graduate mr-1.5 text-amber-600"></i>โหมดฝึกอบรมรายคน
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if(session('success'))
        <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-3 py-2.5 text-sm text-green-800">
            <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
        </div>
    @endif

    {{-- สรุปสถานะ (กะทัดรัด) --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-lg border border-gray-200 bg-white px-3 py-2.5 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wide text-gray-500">Version</p>
            <p class="text-base font-semibold text-gray-900">{{ $configVersion }}</p>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white px-3 py-2.5 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wide text-gray-500">โหมดทดสอบ</p>
            <p class="text-sm font-semibold {{ $demoActive ? 'text-amber-700' : 'text-gray-600' }}">{{ $demoActive ? 'เปิด' : 'ปิด' }}</p>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white px-3 py-2.5 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wide text-gray-500">สถานะแอป</p>
            <p class="text-sm font-semibold {{ $maintenanceActive ? 'text-red-700' : 'text-green-700' }}">{{ $maintenanceActive ? 'ปิดปรับปรุง' : 'ปกติ' }}</p>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white px-3 py-2.5 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wide text-gray-500">เมนูเปิด</p>
            <p class="text-sm font-semibold text-gray-900">{{ $menuEnabledCount }}/{{ $menuTotalCount }}</p>
        </div>
    </div>

    {{-- แท็บ --}}
    <nav class="mb-5 overflow-x-auto rounded-lg border border-gray-200 bg-white p-2 shadow-sm" aria-label="แท็บตั้งค่าแอปมือถือ">
        <ul class="flex min-w-max flex-wrap gap-1" role="tablist">
            @foreach($tabs as $key => $meta)
                @php $tabActive = $tab === $key; @endphp
                <li role="presentation">
                    <a href="{{ route('settings.mobile.index', ['tab' => $key]) }}"
                       role="tab"
                       aria-selected="{{ $tabActive ? 'true' : 'false' }}"
                       class="inline-flex items-center gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium transition-colors {{ $tabActive ? 'bg-primary-600 text-white shadow-sm' : 'border border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100' }}">
                        <i class="fas {{ $meta['icon'] ?? 'fa-circle' }} {{ $tabActive ? 'text-white' : ($meta['icon_color'] ?? 'text-gray-500') }}"></i>
                        {{ $meta['label'] ?? $key }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- เนื้อหาแต่ละแท็บ --}}
    @if($tab === 'overview')
        <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm md:p-6">
            @include('settings.partials.mobile.tab-overview', compact(
                'configVersion',
                'demoActive',
                'maintenanceActive',
                'settingsDeviations',
                'menuEnabledCount',
                'menuTotalCount',
            ))
        </div>
    @elseif(! empty($tabMeta['form']) && view()->exists($tabPartial))
        <x-settings.mobile-tab-form :tab="$tab" :tab-label="$tabLabel">
            @include($tabPartial, array_merge(
                compact('values', 'checked'),
                $tab === 'home' ? compact(
                    'homeRoles',
                    'selectedRoleId',
                    'selectedRole',
                    'mobileLayout',
                    'mobileDashboard',
                    'mobileMenuKeys',
                    'mobileWidgetKeys',
                    'mobileMenuLabels',
                    'mobileWidgetLabels',
                ) : []
            ))
        </x-settings.mobile-tab-form>
    @else
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            ไม่พบเนื้อหาแท็บนี้
        </div>
    @endif
</div>
@endsection

@if($tab === 'demo')
    @push('scripts')
    <script>
    (function () {
        var master = document.getElementById('mobile-demo-master-toggle');
        var bypassPanel = document.getElementById('mobile-demo-bypass-panel');
        var bannerPanel = document.getElementById('mobile-demo-banner-panel');
        if (!master) return;

        function syncDemoPanel() {
            var on = master.checked;

            if (bypassPanel) {
                bypassPanel.classList.toggle('opacity-60', !on);
                bypassPanel.querySelectorAll('.demo-bypass-toggle input[type="checkbox"]').forEach(function (el) {
                    el.disabled = !on;
                });
            }

            if (bannerPanel) {
                bannerPanel.classList.toggle('opacity-60', !on);
                bannerPanel.querySelectorAll('.demo-banner-toggle input[type="checkbox"]').forEach(function (el) {
                    el.disabled = !on;
                    if (!on) {
                        el.checked = false;
                    }
                });
                bannerPanel.querySelectorAll('.demo-banner-text').forEach(function (el) {
                    el.disabled = !on;
                });
            }
        }

        master.addEventListener('change', syncDemoPanel);
        syncDemoPanel();
    })();
    </script>
    @endpush
@endif

@if($tab === 'rules')
    @push('scripts')
    <script>
    (function () {
        var modeSelect = document.getElementById('mobile_checkin_gate_mode');
        var hoursWrap = document.getElementById('mobile-checkin-stale-hours-wrap');
        var hoursInput = document.getElementById('mobile_checkin_stale_hours');
        if (!modeSelect || !hoursWrap) return;

        function syncGateHours() {
            var isHoursMode = modeSelect.value === 'last_active_hours';
            hoursWrap.classList.toggle('hidden', !isHoursMode);
            if (hoursInput) {
                hoursInput.disabled = !isHoursMode;
            }
        }

        modeSelect.addEventListener('change', syncGateHours);
        syncGateHours();
    })();
    </script>
    @endpush
@endif
