@php
    $display = $scheduleDisplay ?? ['hasContent' => false, 'rows' => [], 'legacyNote' => '', 'remark' => '', 'uniformSlots' => null];
@endphp

<div class="mb-4 rounded-xl border border-violet-200 bg-violet-50/60 p-4">
    <h2 class="text-sm font-semibold text-violet-950">
        <i class="fas fa-clock mr-1"></i> ตารางเก็บขนประจำ
    </h2>
    @if($scheduleStrict ?? false)
        <p class="mt-1 text-xs text-red-700">เข้าตามเวลาที่กำหนดเท่านั้น</p>
    @endif

    @if(! $display['hasContent'])
        <p class="mt-2 text-sm text-violet-800/80">ไม่ได้กำหนดตารางเวลาในระบบ</p>
    @elseif(($display['legacyNote'] ?? '') !== '' && ($display['rows'] ?? []) === [])
        <p class="mt-2 whitespace-pre-wrap text-sm text-violet-900">{{ $display['legacyNote'] }}</p>
    @else
        @if($display['uniformSlots'] !== null && count($display['rows'] ?? []) >= 2)
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach($display['uniformSlots'] as $slot)
                    <span class="rounded-md border border-violet-200 bg-white px-2.5 py-1 font-mono text-sm text-violet-900">{{ $slot }}</span>
                @endforeach
            </div>
            <p class="mt-1 text-xs text-violet-800">{{ count($display['rows']) }} วัน/สัปดาห์</p>
        @else
            <ul class="mt-2 space-y-1.5">
                @foreach($display['rows'] as $row)
                    <li class="flex items-center justify-between gap-2 text-sm text-violet-950">
                        <span class="font-medium">{{ $row['label'] }}</span>
                        <span class="font-mono text-xs">{{ implode(', ', $row['slots']) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
        @if(($display['remark'] ?? '') !== '')
            <p class="mt-2 text-xs text-amber-900"><span class="font-medium">หมายเหตุ:</span> {{ $display['remark'] }}</p>
        @endif
    @endif
</div>
