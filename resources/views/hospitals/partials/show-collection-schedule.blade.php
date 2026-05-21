@php
    use App\Support\HospitalCollectionSchedule;

    $schedule = is_array($hospital->collection_schedule ?? null) ? $hospital->collection_schedule : null;
    $display = HospitalCollectionSchedule::forDisplay($schedule, $hospital->collection_schedule_note ?? null);
@endphp

<div class="mt-6 border-t border-violet-100/80 pt-6">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h5 class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-gray-600">
            <i class="fas fa-clock text-violet-500"></i>
            เวลาเข้าเก็บขน
        </h5>
        @if($hospital->collection_schedule_strict)
            <span class="inline-flex items-center rounded-full border border-red-300 bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-800">
                <i class="fas fa-circle-exclamation mr-1.5 text-red-600"></i>เข้าตามเวลาที่กำหนดเท่านั้น
            </span>
        @endif
    </div>

    @if(! $display['hasContent'])
        <p class="text-sm text-gray-500">ไม่ได้กำหนดตารางเวลา</p>
        @if($hospital->collection_schedule_strict)
            <p class="mt-2 text-sm text-amber-800">เปิดใช้「เข้าตามเวลาที่กำหนดเท่านั้น」แต่ยังไม่มีตารางเวลาในระบบ</p>
        @endif
    @elseif($display['legacyNote'] !== '' && $display['rows'] === [])
        <div class="rounded-lg border border-violet-100 bg-white/80 px-4 py-3 text-sm leading-relaxed text-gray-800 whitespace-pre-wrap">
            {{ $display['legacyNote'] }}
        </div>
    @else
        @if($display['uniformSlots'] !== null && count($display['rows']) >= 2)
            @php $isAllWeek = count($display['rows']) === 7; @endphp
            <div class="mb-3 flex flex-wrap items-center gap-2 rounded-lg border border-violet-200/90 bg-violet-50/60 px-4 py-3">
                <span class="inline-flex items-center rounded-md bg-violet-600 px-2.5 py-1 text-xs font-semibold text-white">
                    {{ $isAllWeek ? 'ทุกวัน' : 'ช่วงเวลาเดียวกัน' }}
                </span>
                <div class="flex flex-wrap gap-2">
                    @foreach($display['uniformSlots'] as $slot)
                        <span class="inline-flex items-center rounded-md border border-violet-200 bg-white px-3 py-1.5 font-mono text-sm font-medium text-violet-900 shadow-sm">
                            <i class="fas fa-truck-clock mr-2 text-violet-500 text-xs"></i>{{ $slot }}
                        </span>
                    @endforeach
                </div>
                @unless($isAllWeek)
                    <span class="w-full text-xs text-violet-800/80 sm:w-auto">
                        {{ count($display['rows']) }} วัน
                    </span>
                @endunless
            </div>
        @endif

        <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2" role="list">
            @foreach($display['rows'] as $row)
                @if($display['uniformSlots'] !== null && count($display['rows']) >= 2)
                    @continue
                @endif
                <li class="flex items-center gap-3 rounded-lg border border-violet-100/90 bg-white/90 px-3 py-2.5 shadow-sm">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-xs font-bold text-violet-800"
                          title="{{ $row['label'] }}">
                        {{ $row['short'] }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-gray-800">{{ $row['label'] }}</p>
                        <div class="mt-1 flex flex-wrap gap-1.5">
                            @foreach($row['slots'] as $slot)
                                <span class="inline-flex items-center rounded-md bg-violet-50 px-2.5 py-1 font-mono text-sm font-medium text-violet-900 ring-1 ring-violet-100">
                                    {{ $slot }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        @if($display['uniformSlots'] !== null && count($display['rows']) >= 2)
            <details class="mt-3 group">
                <summary class="cursor-pointer text-xs font-medium text-violet-700 hover:text-violet-900">
                    <i class="fas fa-chevron-down mr-1 transition-transform group-open:rotate-180"></i>
                    ดูรายวัน
                </summary>
                <ul class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2" role="list">
                    @foreach($display['rows'] as $row)
                        <li class="flex items-center gap-3 rounded-lg border border-gray-200/90 bg-gray-50/80 px-3 py-2">
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-gray-200/80 text-xs font-bold text-gray-700">
                                {{ $row['short'] }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-medium text-gray-700">{{ $row['label'] }}</p>
                                <div class="mt-0.5 flex flex-wrap gap-1">
                                    @foreach($row['slots'] as $slot)
                                        <span class="font-mono text-xs text-gray-800">{{ $slot }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif

        @if($display['remark'] !== '')
            <div class="mt-3 flex gap-2 rounded-lg border border-amber-100 bg-amber-50/80 px-3 py-2.5 text-sm text-amber-950">
                <i class="fas fa-sticky-note mt-0.5 shrink-0 text-amber-600"></i>
                <p class="min-w-0 leading-relaxed"><span class="font-medium">หมายเหตุ:</span> {{ $display['remark'] }}</p>
            </div>
        @endif
    @endif
</div>
