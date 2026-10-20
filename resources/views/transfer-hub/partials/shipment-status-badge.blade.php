@php
    $statusClass = match ($shipment->status->value) {
        'departed' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'arrived' => 'bg-sky-50 text-sky-800 ring-sky-200',
        'completed' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'cancelled' => 'bg-rose-50 text-rose-800 ring-rose-200',
        default => 'bg-gray-50 text-gray-700 ring-gray-200',
    };
@endphp
<span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $statusClass }}">{{ $shipment->status->label() }}</span>
