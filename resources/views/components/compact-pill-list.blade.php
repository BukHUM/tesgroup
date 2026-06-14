@props([
    'items' => [],
    'maxVisible' => 1,
    'emptyLabel' => '—',
    'pillClass' => 'bg-blue-100 text-blue-800',
    'overflowClass' => 'bg-gray-100 text-gray-700',
    'icon' => null,
    'iconClass' => 'text-blue-500',
    'maxWidth' => 'max-w-[11rem]',
])

@php
    $labels = collect($items)
        ->map(fn ($item) => is_string($item) ? trim($item) : (string) $item)
        ->filter(fn ($label) => $label !== '' && $label !== '—')
        ->values();
    $visible = $labels->take($maxVisible);
    $hidden = $labels->slice($maxVisible);
    $overflowCount = $hidden->count();
@endphp

@if($labels->isEmpty())
    <span class="text-sm text-gray-400">{{ $emptyLabel }}</span>
@else
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-1 ' . $maxWidth]) }} data-no-row-nav>
        @foreach($visible as $index => $label)
            <span
                class="inline-flex max-w-full items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $pillClass }}"
                title="{{ $label }}"
            >
                @if($icon && $index === 0)
                    <i class="{{ $icon }} mr-1 shrink-0 text-[10px] {{ $iconClass }}"></i>
                @endif
                <span class="truncate">{{ $label }}</span>
            </span>
        @endforeach

        @if($overflowCount > 0)
            <div class="group/pills relative inline-flex" data-no-row-nav>
                <span
                    class="inline-flex cursor-help items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $overflowClass }}"
                    tabindex="0"
                    title="{{ $hidden->implode(' · ') }}"
                >
                    +{{ $overflowCount }}
                </span>
                <div
                    class="pointer-events-none absolute left-0 top-full z-30 mt-1 hidden w-max max-w-[18rem] rounded-lg border border-gray-200 bg-white p-2 shadow-lg group-hover/pills:block group-focus-within/pills:block"
                    role="tooltip"
                >
                    <ul class="space-y-1 text-xs text-gray-700">
                        @foreach($hidden as $label)
                            <li class="flex items-start gap-1.5">
                                <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-gray-400"></span>
                                <span>{{ $label }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{ $slot }}
    </div>
@endif
