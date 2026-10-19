<x-layouts.app title="ความปลอดภัยระบบ - TES Group">
<div class="p-6">
    <div class="tes-page-header mb-4">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="mb-2 text-2xl font-bold text-gray-900">ความปลอดภัยระบบ</h2>
                <p class="text-gray-600">ดูสถานะระบบ และตั้งค่าการล็อกอิน — ค่าใน .env แก้ที่เซิร์ฟเวอร์เท่านั้น</p>
            </div>
            <a href="{{ route('settings.index') }}" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
                <i class="fas fa-arrow-left mr-2"></i>กลับตั้งค่าระบบ
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
    @endif

    @php
        $securityTabs = [
            'status' => 'สถานะ',
            'settings' => 'ตั้งค่า',
        ];
        $tab = \App\Support\TabSelection::resolve($securityTabs, $tab ?? request('tab'));
    @endphp

    <div class="mb-6 rounded-lg border border-gray-200 bg-white px-2 pt-2 shadow-sm">
        <x-ui.tabs :tabs="$securityTabs" :current="$tab" label="แท็บความปลอดภัยระบบ" class="scrollbar-none" />
    </div>

    @if($tab === 'status')
        @include('settings.partials.security-status-tab', ['report' => $report])
    @else
        @include('settings.partials.security-settings-fields', [
            'report' => $report,
            'openPanel' => $openPanel ?? request('panel'),
        ])
    @endif
</div>
</x-layouts.app>
