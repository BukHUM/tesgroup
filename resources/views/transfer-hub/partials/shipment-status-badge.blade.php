@php
    $statusClass = match ($shipment->status->value) {
        'departed' => 'bg-amber-100 text-amber-800',
        'arrived' => 'bg-sky-100 text-sky-800',
        'completed' => 'bg-emerald-100 text-emerald-800',
        'cancelled' => 'bg-rose-100 text-rose-800',
        default => 'bg-zinc-100 text-zinc-700',
    };
@endphp
<span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $statusClass }}">{{ $shipment->status->label() }}</span>
