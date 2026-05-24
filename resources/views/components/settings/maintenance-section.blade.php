@props([
    'title',
    'description' => null,
    'icon' => 'fa-wrench',
    'iconBg' => 'bg-gray-100',
    'iconColor' => 'text-gray-600',
    'badge' => null,
    'compact' => false,
])

@php
    $headerPad = $compact ? 'px-4 py-3' : 'px-5 py-4';
    $bodyPad = $compact ? 'p-4' : 'p-5';
    $iconSize = $compact ? 'w-9 h-9' : 'w-11 h-11';
@endphp

<section {{ $attributes->merge(['class' => 'bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden h-full flex flex-col']) }}>
    <div class="{{ $headerPad }} border-b border-gray-100 bg-gradient-to-r from-gray-50/80 to-white flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <div class="{{ $iconSize }} {{ $iconBg }} rounded-lg flex items-center justify-center shrink-0">
                <i class="fas {{ $icon }} {{ $iconColor }} {{ $compact ? 'text-sm' : 'text-lg' }}"></i>
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="{{ $compact ? 'text-sm' : 'text-base' }} font-semibold text-gray-900">{{ $title }}</h3>
                    @if($badge)
                        <span class="text-xs font-medium px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">{{ $badge }}</span>
                    @endif
                </div>
                @if($description && !$compact)
                    <p class="text-sm text-gray-600 mt-0.5 leading-snug">{{ $description }}</p>
                @endif
            </div>
        </div>
        @isset($headerActions)
            <div class="flex flex-wrap items-center gap-2 shrink-0">{{ $headerActions }}</div>
        @endisset
    </div>
    <div class="{{ $bodyPad }} flex-1">
        @if($description && $compact)
            <p class="text-xs text-gray-500 mb-3 leading-snug">{{ $description }}</p>
        @endif
        {{ $slot }}
    </div>
</section>
