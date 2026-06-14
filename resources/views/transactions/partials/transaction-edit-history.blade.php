@if(!empty($editHistoryEvents))
    <x-transaction-show-section title="ประวัติการแก้ไข" icon="fa-pen-to-square" tone="indigo">
        <ul class="space-y-3 text-sm">
            @foreach($editHistoryEvents as $event)
                <li class="rounded-lg border border-slate-200 bg-slate-50/60 px-4 py-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-semibold text-gray-900">{{ $event['action_label'] }}</p>
                        <p class="text-xs text-gray-500">{{ $event['edited_at'] }}</p>
                    </div>
                    <p class="mt-1 text-gray-600">โดย {{ $event['editor_name'] }}</p>
                    @if(!empty($event['summary']))
                        <p class="mt-2 rounded-md border border-indigo-100 bg-indigo-50/70 px-3 py-2 text-gray-800">
                            <span class="font-medium text-indigo-900">รายละเอียด:</span>
                            {{ $event['summary'] }}
                        </p>
                    @endif
                    @if(!empty($event['note']))
                        <p class="mt-1 text-gray-600">หมายเหตุ: {{ $event['note'] }}</p>
                    @endif
                    @if(!empty($event['changes']))
                        <ul class="mt-2 space-y-1.5 border-t border-slate-200 pt-2">
                            @foreach($event['changes'] as $change)
                                <li class="text-gray-700">
                                    <span class="font-medium text-gray-900">{{ $change['label'] }}:</span>
                                    <span class="text-rose-700">{{ $change['from'] }}</span>
                                    <i class="fas fa-arrow-right mx-1 text-[10px] text-slate-400" aria-hidden="true"></i>
                                    <span class="text-emerald-700">{{ $change['to'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </x-transaction-show-section>
@endif
