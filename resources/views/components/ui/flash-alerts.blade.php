{{--
    แถบแจ้งเตือนผลลัพธ์ (flash: success / error) พร้อมปุ่มปิด — ใช้ซ้ำทุกหน้า
    <x-ui.flash-alerts />
    <x-ui.flash-alerts class="mb-4" />
--}}
@if (session('success'))
    <div x-data="{ open: true }" x-show="open" role="alert" {{ $attributes->class('flex items-start justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900') }}>
        <span><i class="fas fa-check-circle mr-1.5"></i>{{ session('success') }}</span>
        <button type="button" x-on:click="open = false" aria-label="ปิดการแจ้งเตือน" class="shrink-0 text-emerald-700 transition-colors hover:text-emerald-950">
            <i class="fas fa-times"></i>
        </button>
    </div>
@endif
@if (session('error'))
    <div x-data="{ open: true }" x-show="open" role="alert" {{ $attributes->class('flex items-start justify-between gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900') }}>
        <span><i class="fas fa-exclamation-circle mr-1.5"></i>{{ session('error') }}</span>
        <button type="button" x-on:click="open = false" aria-label="ปิดการแจ้งเตือน" class="shrink-0 text-red-700 transition-colors hover:text-red-950">
            <i class="fas fa-times"></i>
        </button>
    </div>
@endif
