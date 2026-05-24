@php
    $count = $ticket->logOccurrenceCount();
    $lastAt = $ticket->logLastTriggeredAt();
@endphp
@if($count !== null && $count > 1)
    <p class="mt-1.5 text-xs font-semibold tabular-nums leading-none text-orange-700"
       title="@if($lastAt)เกิดล่าสุด {{ $lastAt->format('d/m/Y H:i') }} น.@endif">
        ซ้ำ {{ number_format($count) }} ครั้ง
    </p>
@endif
