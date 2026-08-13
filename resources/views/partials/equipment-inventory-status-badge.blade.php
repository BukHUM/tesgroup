@php
    [$statusLabel, $statusBadgeClass] = \App\Support\EquipmentInventoryStatus::badge($status ?? null);
@endphp
<span class="px-2 py-1 text-xs font-semibold rounded-full {{ $statusBadgeClass }}">
    {{ $statusLabel }}
</span>
