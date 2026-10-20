<x-layouts.app title="บำรุงรักษาและสคริปต์ - TES Group">
<div class="p-4 sm:p-6">
    <div class="tes-page-header mb-4">
        <a href="{{ route('settings.index') }}" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 mb-3">
            <i class="fas fa-arrow-left mr-2 text-xs"></i>กลับไปตั้งค่าระบบ
        </a>
        <h2 class="text-2xl font-bold text-gray-900 mb-2">บำรุงรักษาและสคริปต์</h2>
        <p class="text-gray-600">
            เครื่องมือสำหรับผู้ดูแลระบบ — ล้าง cache, restart queue, ย้ายธุรกรรมเก่าไปคลัง และรันสคริปต์ดูแลระบบจากเว็บ ทุกการกระทำระบบจะถามยืนยันก่อนเสมอ
        </p>
    </div>

    <div class="sticky top-[calc(var(--tes-header-h,4rem)+0.5rem)] z-30 mb-4 rounded-lg border border-gray-200 bg-white px-2 pt-2 shadow-sm">
        <x-ui.tabs :tabs="$tabs" :current="$tab" label="แท็บบำรุงรักษาและสคริปต์" class="scrollbar-none" />
    </div>

    @if($tab === 'maintenance')
        @include('settings.partials.maintenance-content')
    @elseif($tab === 'scripts')
        @include('settings.scripts.partials.index-content')
    @endif
</div>
</x-layouts.app>
