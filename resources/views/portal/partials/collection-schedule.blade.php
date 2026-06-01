@php
    $display = $scheduleDisplay ?? ['hasContent' => false, 'rows' => [], 'legacyNote' => '', 'remark' => '', 'uniformSlots' => null];
@endphp

<div class="tes-card tes-card-static portal-card portal-card--accent-sky">
    <h2 class="portal-card__title"><i class="fas fa-clock"></i> ตารางเก็บขนประจำ</h2>
    @if($scheduleStrict ?? false)
        <span class="mb-2 inline-flex rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800">เข้าตามเวลาที่กำหนดเท่านั้น</span>
    @endif

    @if(! $display['hasContent'])
        <p class="text-sm text-gray-500">ไม่ได้กำหนดตารางเวลาในระบบ</p>
    @elseif(($display['legacyNote'] ?? '') !== '' && ($display['rows'] ?? []) === [])
        <p class="whitespace-pre-wrap text-sm text-gray-700">{{ $display['legacyNote'] }}</p>
    @else
        @if($display['uniformSlots'] !== null && count($display['rows'] ?? []) >= 2)
            <div class="flex flex-wrap gap-2">
                @foreach($display['uniformSlots'] as $slot)
                    <span class="inline-flex rounded-md border border-sky-200 bg-white px-2.5 py-1 font-mono text-sm text-sky-900">{{ $slot }}</span>
                @endforeach
            </div>
        @else
            <ul class="space-y-1.5 text-sm">
                @foreach($display['rows'] as $row)
                    <li class="flex justify-between gap-2 border-b border-gray-100 pb-1.5 last:border-0">
                        <span class="font-medium">{{ $row['label'] }}</span>
                        <span class="font-mono text-xs text-gray-700">{{ implode(', ', $row['slots']) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
        @if(($display['remark'] ?? '') !== '')
            <p class="mt-2 text-xs text-amber-900"><span class="font-medium">หมายเหตุ:</span> {{ $display['remark'] }}</p>
        @endif
    @endif
</div>
