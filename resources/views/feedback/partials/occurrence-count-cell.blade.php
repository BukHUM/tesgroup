@php
    $count = $ticket->logOccurrenceCount();
    $lastAt = $ticket->logLastTriggeredAt();
@endphp
@if($count !== null)
    <span @class([
        'inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-md tabular-nums',
        'bg-orange-100 text-orange-900 ring-1 ring-orange-200' => $count > 1,
        'bg-slate-100 text-slate-700 ring-1 ring-slate-200' => $count <= 1,
    ])
          title="@if($lastAt)เกิดล่าสุด {{ $lastAt->format('d/m/Y H:i') }} น.@elseจำนวนครั้งที่ log error ชนิดเดียวกันเกิดขึ้น@endif">
        <i class="fas fa-redo text-[10px]" aria-hidden="true"></i>
        {{ number_format($count) }} ครั้ง
    </span>
@else
    <span class="text-xs text-gray-300" title="คำขอจากผู้ใช้">—</span>
@endif
