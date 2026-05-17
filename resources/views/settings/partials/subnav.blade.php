@php
    $settingsNav = [
        ['route' => 'settings.index', 'label' => 'ภาพรวม', 'icon' => 'fa-th-large', 'patterns' => ['settings.index']],
        ['route' => 'settings.backup', 'label' => 'สำรองข้อมูล', 'icon' => 'fa-database', 'patterns' => ['settings.backup*']],
        ['route' => 'settings.audit-log', 'label' => 'Audit Log', 'icon' => 'fa-clipboard-list', 'patterns' => ['settings.audit-log']],
        ['route' => 'settings.system-info', 'label' => 'ข้อมูลระบบ', 'icon' => 'fa-info-circle', 'patterns' => ['settings.system-info']],
        ['route' => 'settings.maintenance', 'label' => 'บำรุงรักษา', 'icon' => 'fa-tools', 'patterns' => ['settings.maintenance*']],
        ['route' => 'settings.scripts.index', 'label' => 'เครื่องมือสคริปต์', 'icon' => 'fa-terminal', 'patterns' => ['settings.scripts*']],
    ];
@endphp
<nav class="mb-6 bg-white rounded-lg shadow-sm border border-gray-200 p-2 overflow-x-auto" aria-label="เมนูตั้งค่าระบบ">
    <ul class="flex flex-wrap gap-1 min-w-max">
        @foreach($settingsNav as $item)
            @php
                $active = collect($item['patterns'])->contains(fn ($p) => request()->routeIs($p));
            @endphp
            <li>
                <a href="{{ route($item['route']) }}"
                   class="inline-flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ $active ? 'bg-primary-600 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
                    <i class="fas {{ $item['icon'] }} {{ $active ? 'text-white' : 'text-gray-500' }}"></i>
                    {{ $item['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
