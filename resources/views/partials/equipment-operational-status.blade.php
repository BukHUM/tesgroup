@php
    use App\Services\Mobile\EquipmentOperationalStatusService;
    use App\Support\ThaiDateFormatter;
    use Illuminate\Support\Carbon;

    $status = $operationalStatus ?? [];
    $statusKey = (string) ($status['status'] ?? '');
    $statusLabel = (string) ($status['status_label'] ?? '—');

    [$badgeClass, $icon] = match ($statusKey) {
        EquipmentOperationalStatusService::STATUS_AVAILABLE => ['bg-green-100 text-green-800', 'fa-check-circle'],
        EquipmentOperationalStatusService::STATUS_ON_TRUCK => ['bg-blue-100 text-blue-800', 'fa-truck'],
        EquipmentOperationalStatusService::STATUS_AT_CUSTOMER => ['bg-orange-100 text-orange-800', 'fa-hospital'],
        EquipmentOperationalStatusService::STATUS_AT_FACTORY => ['bg-violet-100 text-violet-800', 'fa-industry'],
        EquipmentOperationalStatusService::STATUS_HELD_BY_TEAM => ['bg-amber-100 text-amber-800', 'fa-users'],
        EquipmentOperationalStatusService::STATUS_MAINTENANCE => ['bg-yellow-100 text-yellow-800', 'fa-wrench'],
        EquipmentOperationalStatusService::STATUS_INACTIVE => ['bg-gray-100 text-gray-800', 'fa-ban'],
        default => ['bg-gray-100 text-gray-800', 'fa-info-circle'],
    };

    $lastScanAt = null;
    if (! empty($status['last_scan_at'])) {
        try {
            $lastScanAt = ThaiDateFormatter::dateTime(Carbon::parse($status['last_scan_at']));
        } catch (\Throwable) {
            $lastScanAt = null;
        }
    }

    $location = is_array($status['last_scan_location'] ?? null) ? $status['last_scan_location'] : null;
    $holder = is_array($status['holder'] ?? null) ? $status['holder'] : null;
@endphp

<div class="rounded-lg border border-gray-200 bg-white p-4">
    <div class="flex flex-wrap items-center gap-2">
        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClass }}">
            <i class="fas {{ $icon }} mr-1.5"></i>{{ $statusLabel }}
        </span>
    </div>

    @if($lastScanAt)
        <dl class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">สแกนล่าสุด</dt>
                <dd class="mt-0.5 text-sm text-gray-900">{{ $lastScanAt }}</dd>
            </div>
            @if($location && filled($location['label'] ?? null))
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">สถานที่</dt>
                    <dd class="mt-0.5 text-sm text-gray-900">{{ $location['label'] }}</dd>
                    @if(filled($location['lat'] ?? null) && filled($location['lng'] ?? null))
                        <dd class="mt-0.5 font-mono text-xs text-gray-500">
                            {{ number_format((float) $location['lat'], 5) }}, {{ number_format((float) $location['lng'], 5) }}
                        </dd>
                    @endif
                </div>
            @endif
        </dl>
    @else
        <p class="mt-3 text-sm text-gray-500">ยังไม่มีประวัติการสแกน</p>
    @endif

    @if($holder)
        <dl class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
            @if(filled($holder['driver_name'] ?? null))
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">ผู้ถือล่าสุด</dt>
                    <dd class="mt-0.5 text-sm text-gray-900">{{ $holder['driver_name'] }}</dd>
                </div>
            @endif
            @if(filled($holder['transaction_id'] ?? null))
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">รายการล่าสุด</dt>
                    <dd class="mt-0.5 text-sm text-gray-900">#{{ $holder['transaction_id'] }}</dd>
                </div>
            @endif
        </dl>
    @endif
</div>
