@if(!empty($resolutionEvents))
    <x-transaction-show-section title="ประวัติการจัดการงานค้าง" icon="fa-history" tone="amber">
        <ul class="space-y-3 text-sm">
            @foreach($resolutionEvents as $event)
                <li class="rounded-lg border border-amber-100 bg-amber-50/40 px-4 py-3">
                    <p class="font-semibold text-gray-900">{{ $event['action_label'] }}</p>
                    <p class="mt-1 text-gray-600">
                        เหตุผล: {{ $event['reason_label'] }}
                        @if(!empty($event['reason_note']))
                            — {{ $event['reason_note'] }}
                        @endif
                    </p>
                    @if(!empty($event['target_doc_date']))
                        <p class="text-gray-600">วันใหม่: {{ $event['target_doc_date'] }}</p>
                    @endif
                    <p class="mt-1 text-xs text-gray-500">
                        โดย {{ $event['resolved_by_name'] ?: '—' }}
                        @if(!empty($event['resolved_at']))
                            · {{ $event['resolved_at'] }}
                        @endif
                    </p>
                </li>
            @endforeach
        </ul>
    </x-transaction-show-section>
@endif
