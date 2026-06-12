@php
    $cards = $cards ?? [];
    $rowClass = $rowClass ?? 'mb-6';
    $gridCols = $gridCols ?? min(5, max(1, count($cards)));
    $gridColsClass = match ($gridCols) {
        5 => 'lg:grid-cols-5',
        4 => 'lg:grid-cols-4',
        3 => 'lg:grid-cols-3',
        2 => 'lg:grid-cols-2',
        default => 'lg:grid-cols-1',
    };
@endphp

@if($cards !== [])
    <div class="tes-stats-cards-scroll {{ $rowClass }} -mx-1 px-1 py-2">
        <div class="flex gap-3 min-w-max lg:min-w-0 lg:grid {{ $gridColsClass }} lg:gap-3 lg:items-stretch">
            @foreach($cards as $stat)
                @php
                    $borderClass = match ($stat['tone'] ?? '') {
                        'over' => 'border-red-200 bg-red-50/40',
                        'under' => 'border-emerald-200 bg-emerald-50/40',
                        'match' => 'border-gray-200 bg-gray-50/40',
                        default => 'border-gray-200 bg-white',
                    };
                    $valueClass = $stat['value_class'] ?? 'text-gray-900';
                @endphp
                <div class="fv-stats-card stats-card flex-shrink-0 w-[11.5rem] lg:w-auto overflow-hidden p-4 rounded-lg shadow-sm border-2 {{ $borderClass }}">
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-gray-600 leading-tight">{{ $stat['title'] }}</p>
                            <p class="{{ ! empty($stat['compact']) ? 'text-base' : 'text-xl' }} font-bold {{ $valueClass }} mt-0.5 tabular-nums">{{ $stat['value'] }}</p>
                            <p class="text-[10px] text-gray-500">{{ $stat['subtitle'] }}</p>
                        </div>
                        <div class="w-9 h-9 shrink-0 bg-{{ $stat['color'] }}-100 rounded-lg flex items-center justify-center">
                            <i class="{{ $stat['icon'] }} text-{{ $stat['color'] }}-600 text-sm"></i>
                        </div>
                    </div>
                    @if(! empty($stat['description']) || ($stat['pct'] ?? null) !== null)
                        <div class="pt-2 border-t border-gray-100">
                            @if(! empty($stat['description']))
                                <p class="text-[10px] text-gray-500 leading-snug line-clamp-2 mb-1.5">
                                    {{ $stat['description'] }}
                                </p>
                            @endif
                            @if(($stat['pct'] ?? null) !== null)
                                <div class="w-full overflow-hidden bg-gray-200 rounded-full h-1">
                                    <div class="bg-{{ $stat['color'] }}-500 h-1 max-w-full rounded-full transition-all duration-500"
                                         style="width: {{ $stat['pct'] }}%"></div>
                                </div>
                                <p class="text-[10px] text-gray-400 mt-0.5">{{ $stat['pct'] }}%</p>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif
