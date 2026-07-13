@php
    $editHistoryEvents = $editHistoryEvents ?? [];
    $historyTotal = count($editHistoryEvents);
    $historyPreviewLimit = 5;
    $historyHasMore = $historyTotal > $historyPreviewLimit;
    $actionTone = fn (string $action): array => match ($action) {
        'create' => ['dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'icon' => 'fa-plus'],
        'request_edit', 'factory_weight_edit_request' => ['dot' => 'bg-amber-500', 'badge' => 'bg-amber-50 text-amber-800 ring-amber-200', 'icon' => 'fa-hand-paper'],
        'approve_edit', 'factory_visit_approve' => ['dot' => 'bg-sky-500', 'badge' => 'bg-sky-50 text-sky-800 ring-sky-200', 'icon' => 'fa-check'],
        'factory_cargo_edit', 'collection_weight_edit' => ['dot' => 'bg-orange-500', 'badge' => 'bg-orange-50 text-orange-900 ring-orange-200', 'icon' => 'fa-weight'],
        'factory_visit_reopen_for_edit' => ['dot' => 'bg-fuchsia-500', 'badge' => 'bg-fuchsia-50 text-fuchsia-900 ring-fuchsia-200', 'icon' => 'fa-unlock'],
        'backlog_resolve_cancel' => ['dot' => 'bg-rose-500', 'badge' => 'bg-rose-50 text-rose-800 ring-rose-200', 'icon' => 'fa-ban'],
        'backlog_resolve_merge' => ['dot' => 'bg-violet-500', 'badge' => 'bg-violet-50 text-violet-800 ring-violet-200', 'icon' => 'fa-layer-group'],
        default => ['dot' => 'bg-indigo-500', 'badge' => 'bg-indigo-50 text-indigo-800 ring-indigo-200', 'icon' => 'fa-pen'],
    };
@endphp

<x-transaction-show-section
    title="ประวัติการแก้ไข"
    icon="fa-pen-to-square"
    tone="indigo"
    :badge="$historyTotal > 0 ? ($historyTotal . ' ครั้ง') : 'ยังไม่มี'">
    @if($historyTotal === 0)
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/70 px-4 py-6 text-center">
            <i class="fas fa-clipboard-list text-slate-300 text-2xl mb-2"></i>
            <p class="text-sm font-medium text-slate-600">ยังไม่มีประวัติการแก้ไข</p>
            <p class="mt-1 text-xs text-slate-500">เมื่อมีการแก้ข้อมูลหรือน้ำหนักที่โรงกำจัด จะบันทึกผู้แก้ไข เวลา และค่าเดิม→ค่าใหม่ที่นี่</p>
        </div>
    @else
        <p class="mb-3 text-xs text-slate-500">
            เรียงจากล่าสุด — แสดง {{ min($historyPreviewLimit, $historyTotal) }} รายการแรกแบบเปิดดูรายละเอียด
            @if($historyHasMore)
                · ที่เหลือย่อไว้ กดเพื่อขยาย
            @endif
        </p>

        <ol class="relative space-y-0">
            @foreach($editHistoryEvents as $index => $event)
                @php
                    $tone = $actionTone($event['action'] ?? 'update');
                    $changes = $event['changes'] ?? [];
                    $changeCount = count($changes);
                    $isLast = $index === $historyTotal - 1;
                    $isPreview = $index < $historyPreviewLimit;
                    $changePreviewLimit = 4;
                    $hasExtraChanges = $changeCount > $changePreviewLimit;
                @endphp
                <li class="relative flex gap-3 {{ $isLast ? 'pb-0' : 'pb-3' }}">
                    @unless($isLast)
                        <span class="absolute left-[11px] top-7 bottom-0 w-px bg-slate-200" aria-hidden="true"></span>
                    @endunless

                    <span class="relative z-10 mt-1.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $tone['dot'] }} text-white shadow-sm"
                          title="{{ $event['action_label'] }}">
                        <i class="fas {{ $tone['icon'] }} text-[10px]"></i>
                    </span>

                    <details class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden group"
                             @if($isPreview) open @endif>
                        <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/80 px-3 py-2.5 marker:content-none [&::-webkit-details-marker]:hidden">
                            <div class="min-w-0 flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $tone['badge'] }}">
                                    {{ $event['action_label'] }}
                                </span>
                                @if($changeCount > 0)
                                    <span class="text-[11px] text-slate-500">{{ $changeCount }} ฟิลด์</span>
                                @endif
                                <span class="text-xs text-slate-600 truncate max-w-[14rem]">
                                    <i class="fas fa-user-edit mr-1 text-slate-400 text-[10px]"></i>{{ $event['editor_name'] }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <time class="text-[11px] font-medium tabular-nums text-slate-500">
                                    {{ $event['edited_at'] }}
                                </time>
                                <i class="fas fa-chevron-down text-[10px] text-slate-400 transition-transform group-open:rotate-180"></i>
                            </div>
                        </summary>

                        <div class="px-3 py-2.5 space-y-2">
                            @if($changeCount > 0)
                                <div class="overflow-hidden rounded-lg border border-slate-100">
                                    <table class="w-full text-sm">
                                        <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                                            <tr>
                                                <th class="px-2.5 py-1.5 text-left font-semibold w-[34%]">ฟิลด์</th>
                                                <th class="px-2.5 py-1.5 text-left font-semibold">เดิม</th>
                                                <th class="px-2.5 py-1.5 text-left font-semibold">ใหม่</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach($changes as $cIndex => $change)
                                                @if($cIndex < $changePreviewLimit)
                                                    <tr>
                                                        <td class="px-2.5 py-1.5 align-top text-xs font-medium text-slate-600">
                                                            {{ $change['label'] }}
                                                        </td>
                                                        <td class="px-2.5 py-1.5 align-top">
                                                            <span class="inline-flex max-w-full break-words rounded bg-rose-50 px-1.5 py-0.5 text-xs font-medium text-rose-800 ring-1 ring-rose-100">
                                                                {{ $change['from'] }}
                                                            </span>
                                                        </td>
                                                        <td class="px-2.5 py-1.5 align-top">
                                                            <span class="inline-flex max-w-full break-words rounded bg-emerald-50 px-1.5 py-0.5 text-xs font-medium text-emerald-800 ring-1 ring-emerald-100">
                                                                {{ $change['to'] }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                @if($hasExtraChanges)
                                    <details class="text-xs">
                                        <summary class="cursor-pointer text-indigo-700 font-medium hover:underline">
                                            ดูฟิลด์ที่เหลืออีก {{ $changeCount - $changePreviewLimit }} รายการ
                                        </summary>
                                        <div class="mt-2 overflow-hidden rounded-lg border border-slate-100">
                                            <table class="w-full text-sm">
                                                <tbody class="divide-y divide-slate-100">
                                                    @foreach($changes as $cIndex => $change)
                                                        @if($cIndex >= $changePreviewLimit)
                                                            <tr>
                                                                <td class="px-2.5 py-1.5 align-top text-xs font-medium text-slate-600 w-[34%]">
                                                                    {{ $change['label'] }}
                                                                </td>
                                                                <td class="px-2.5 py-1.5 align-top">
                                                                    <span class="inline-flex max-w-full break-words rounded bg-rose-50 px-1.5 py-0.5 text-xs font-medium text-rose-800 ring-1 ring-rose-100">
                                                                        {{ $change['from'] }}
                                                                    </span>
                                                                </td>
                                                                <td class="px-2.5 py-1.5 align-top">
                                                                    <span class="inline-flex max-w-full break-words rounded bg-emerald-50 px-1.5 py-0.5 text-xs font-medium text-emerald-800 ring-1 ring-emerald-100">
                                                                        {{ $change['to'] }}
                                                                    </span>
                                                                </td>
                                                            </tr>
                                                        @endif
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </details>
                                @endif
                            @elseif(!empty($event['summary']))
                                <p class="text-sm text-slate-700 leading-relaxed">
                                    {{ $event['summary'] }}
                                </p>
                            @endif

                            @if(!empty($event['note']))
                                <div class="rounded-lg border border-amber-100 bg-amber-50/60 px-2.5 py-2 text-xs text-amber-950">
                                    <span class="font-semibold">หมายเหตุ:</span> {{ $event['note'] }}
                                </div>
                            @endif
                        </div>
                    </details>
                </li>
            @endforeach
        </ol>
    @endif
</x-transaction-show-section>
