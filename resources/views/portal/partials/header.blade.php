@php
    $currentRoute = $currentRoute ?? '';
@endphp
<header class="border-b border-gray-200 bg-white">
    <div class="mx-auto max-w-lg px-4 py-3">
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-gray-900">{{ $hospital->hospital_name ?? '' }}</p>
                @if(!empty($displayName))
                    <p class="truncate text-xs text-gray-500">{{ $displayName }}</p>
                @endif
            </div>
            <div class="flex shrink-0 items-center gap-2">
                @if(($allowedHospitalCount ?? 1) > 1)
                    <a href="{{ route('portal.hospitals.select') }}" class="text-xs text-blue-700 hover:underline">สลับ รพ.</a>
                @endif
                <form method="POST" action="{{ route('portal.logout') }}">
                    @csrf
                    <button type="submit" class="text-xs text-gray-500 hover:text-gray-800">ออก</button>
                </form>
            </div>
        </div>
        <nav class="mt-3 flex gap-1 border-t border-gray-100 pt-3 text-xs">
            <a href="{{ route('portal.dashboard') }}"
               class="rounded-md px-2.5 py-1.5 {{ $currentRoute === 'dashboard' ? 'bg-blue-100 font-medium text-blue-800' : 'text-gray-600 hover:bg-gray-100' }}">
                ภาพรวม
            </a>
            <a href="{{ route('portal.transactions.index') }}"
               class="rounded-md px-2.5 py-1.5 {{ str_starts_with($currentRoute, 'transactions') ? 'bg-blue-100 font-medium text-blue-800' : 'text-gray-600 hover:bg-gray-100' }}">
                รายการเก็บขน
            </a>
            <a href="{{ route('portal.stats') }}"
               class="rounded-md px-2.5 py-1.5 {{ $currentRoute === 'stats' ? 'bg-blue-100 font-medium text-blue-800' : 'text-gray-600 hover:bg-gray-100' }}">
                สถิติ
            </a>
        </nav>
    </div>
</header>
