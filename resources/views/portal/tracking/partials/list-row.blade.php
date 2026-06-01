<div class="flex items-start justify-between gap-2">
    <div class="min-w-0">
        <p class="font-mono text-sm font-semibold text-gray-900">{{ $tx->display_ref_no }}</p>
        <p class="mt-0.5 text-sm text-gray-700">
            {{ $tx->doc_date?->format('d/m/Y') }}
            @if($tx->time_in) · {{ substr((string) $tx->time_in, 0, 5) }} @endif
        </p>
        <p class="mt-1 text-xs text-gray-500">{{ $tr['message'] }}</p>
    </div>
    <span class="{{ $tr['badge_class'] }} shrink-0 text-xs rounded-full px-2 py-0.5 font-medium">{{ $tr['label'] }}</span>
</div>
@if($tr['can_open_map'])
    <p class="mt-2 text-xs font-medium text-primary-600">
        <i class="fas fa-map-location-dot mr-1"></i> แตะเพื่อดูแผนที่ตำแหน่งล่าสุด
    </p>
@endif
