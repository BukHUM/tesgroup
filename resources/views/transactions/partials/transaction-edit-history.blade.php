@if(!empty($editHistoryEvents))
    @php
        $actionTone = fn (string $action): array => match ($action) {
            'create' => ['dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'icon' => 'fa-plus'],
            'request_edit' => ['dot' => 'bg-amber-500', 'badge' => 'bg-amber-50 text-amber-800 ring-amber-200', 'icon' => 'fa-hand-paper'],
            'approve_edit' => ['dot' => 'bg-sky-500', 'badge' => 'bg-sky-50 text-sky-800 ring-sky-200', 'icon' => 'fa-check'],
            'backlog_resolve_cancel' => ['dot' => 'bg-rose-500', 'badge' => 'bg-rose-50 text-rose-800 ring-rose-200', 'icon' => 'fa-ban'],
            'backlog_resolve_merge' => ['dot' => 'bg-violet-500', 'badge' => 'bg-violet-50 text-violet-800 ring-violet-200', 'icon' => 'fa-layer-group'],
            default => ['dot' => 'bg-indigo-500', 'badge' => 'bg-indigo-50 text-indigo-800 ring-indigo-200', 'icon' => 'fa-pen'],
        };
    @endphp

    <x-transaction-show-section
        title="ประวัติการแก้ไข"
        icon="fa-pen-to-square"
        tone="indigo"
        :badge="count($editHistoryEvents) . ' ครั้ง'">
        <ol class="relative space-y-0">
            @foreach($editHistoryEvents as $index => $event)
                @php
                    $tone = $actionTone($event['action'] ?? 'update');
                    $changes = $event['changes'] ?? [];
                    $changeCount = count($changes);
                    $isLast = $index === count($editHistoryEvents) - 1;
                @endphp
                <li class="relative flex gap-4 {{ $isLast ? 'pb-0' : 'pb-6' }}">
                    @unless($isLast)
                        <span class="absolute left-[11px] top-7 bottom-0 w-px bg-slate-200" aria-hidden="true"></span>
                    @endunless

                    <span class="relative z-10 mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $tone['dot'] }} text-white shadow-sm"
                          title="{{ $event['action_label'] }}">
                        <i class="fas {{ $tone['icon'] }} text-[10px]"></i>
                    </span>

                    <div class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                        @php
                            $hasExpandableContent = $changeCount > 0
                                || ! empty($event['summary'])
                                || ! empty($event['note']);
                        @endphp

                        @if($hasExpandableContent)
                            <details class="group">
                                <summary class="flex cursor-pointer list-none flex-wrap items-start justify-between gap-2 border-b border-slate-100 bg-slate-50/80 px-4 py-3 [&::-webkit-details-marker]:hidden">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $tone['badge'] }}">
                                                {{ $event['action_label'] }}
                                            </span>
                                            @if($changeCount > 0)
                                                <span class="text-xs text-slate-500">
                                                    {{ $changeCount }} ฟิลด์
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-1.5 text-sm text-slate-600">
                                            <i class="fas fa-user-edit mr-1 text-slate-400 text-xs"></i>{{ $event['editor_name'] }}
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <time class="text-xs font-medium tabular-nums text-slate-500">
                                            {{ $event['edited_at'] }}
                                        </time>
                                        <i class="fas fa-chevron-down text-xs text-slate-400 transition-transform duration-200 group-open:rotate-180" aria-hidden="true"></i>
                                    </div>
                                </summary>

                                <div class="px-4 py-3 space-y-3">
                                    @if($changeCount > 0)
                                        <dl class="space-y-2">
                                            @foreach($changes as $change)
                                                <div class="rounded-lg border border-slate-100 bg-slate-50/50 px-3 py-2.5">
                                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">
                                                        {{ $change['label'] }}
                                                    </dt>
                                                    <dd class="flex flex-wrap items-center gap-2 text-sm">
                                                        <span class="inline-flex max-w-full items-center rounded-md bg-rose-50 px-2 py-1 font-medium text-rose-800 ring-1 ring-rose-100 break-words">
                                                            {{ $change['from'] }}
                                                        </span>
                                                        <i class="fas fa-long-arrow-alt-right text-slate-300 text-xs shrink-0" aria-hidden="true"></i>
                                                        <span class="inline-flex max-w-full items-center rounded-md bg-emerald-50 px-2 py-1 font-medium text-emerald-800 ring-1 ring-emerald-100 break-words">
                                                            {{ $change['to'] }}
                                                        </span>
                                                    </dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @elseif(!empty($event['summary']))
                                        <p class="text-sm text-slate-700 leading-relaxed">
                                            {{ $event['summary'] }}
                                        </p>
                                    @endif

                                    @if(!empty($event['note']))
                                        <div class="rounded-lg border border-amber-100 bg-amber-50/60 px-3 py-2 text-sm text-amber-950">
                                            <span class="font-medium">หมายเหตุ:</span> {{ $event['note'] }}
                                        </div>
                                    @endif
                                </div>
                            </details>
                        @else
                            <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 bg-slate-50/80 px-4 py-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $tone['badge'] }}">
                                            {{ $event['action_label'] }}
                                        </span>
                                    </div>
                                    <p class="mt-1.5 text-sm text-slate-600">
                                        <i class="fas fa-user-edit mr-1 text-slate-400 text-xs"></i>{{ $event['editor_name'] }}
                                    </p>
                                </div>
                                <time class="shrink-0 text-xs font-medium tabular-nums text-slate-500">
                                    {{ $event['edited_at'] }}
                                </time>
                            </div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </x-transaction-show-section>
@endif
