@props([
    'title',
    'icon',
    'tone' => 'blue',
    'badge' => null,
    'noPadding' => false,
])

@php
    $tones = [
        'blue' => [
            'border' => 'border-l-blue-500',
            'header' => 'bg-blue-50',
            'iconBg' => 'bg-blue-100',
            'iconText' => 'text-blue-600',
        ],
        'emerald' => [
            'border' => 'border-l-emerald-500',
            'header' => 'bg-emerald-50',
            'iconBg' => 'bg-emerald-100',
            'iconText' => 'text-emerald-600',
        ],
        'violet' => [
            'border' => 'border-l-violet-500',
            'header' => 'bg-violet-50',
            'iconBg' => 'bg-violet-100',
            'iconText' => 'text-violet-600',
        ],
        'rose' => [
            'border' => 'border-l-rose-500',
            'header' => 'bg-rose-50',
            'iconBg' => 'bg-rose-100',
            'iconText' => 'text-rose-600',
        ],
        'orange' => [
            'border' => 'border-l-orange-500',
            'header' => 'bg-orange-50',
            'iconBg' => 'bg-orange-100',
            'iconText' => 'text-orange-600',
        ],
        'indigo' => [
            'border' => 'border-l-indigo-500',
            'header' => 'bg-indigo-50',
            'iconBg' => 'bg-indigo-100',
            'iconText' => 'text-indigo-600',
        ],
        'amber' => [
            'border' => 'border-l-amber-500',
            'header' => 'bg-amber-50',
            'iconBg' => 'bg-amber-100',
            'iconText' => 'text-amber-600',
        ],
        'cyan' => [
            'border' => 'border-l-cyan-500',
            'header' => 'bg-cyan-50',
            'iconBg' => 'bg-cyan-100',
            'iconText' => 'text-cyan-600',
        ],
    ];
    $pal = $tones[$tone] ?? $tones['blue'];
@endphp

<div {{ $attributes->class([
    'tes-card tes-card-static tes-form-section relative z-0 overflow-visible shadow-sm border border-gray-200 border-l-4',
    $pal['border'],
]) }}>
    <div @class([
        'px-5 py-3 border-b border-gray-200 flex items-center justify-between gap-3',
        $pal['header'],
    ])>
        <h3 class="text-sm font-semibold text-gray-900 flex items-center gap-2 min-w-0">
            <span @class([
                'flex h-7 w-7 shrink-0 items-center justify-center rounded-lg',
                $pal['iconBg'],
            ])>
                <i @class(['fas text-xs', $icon, $pal['iconText']])></i>
            </span>
            <span class="truncate">{{ $title }}</span>
        </h3>
        @if($badge !== null && $badge !== '')
            <span class="text-xs text-gray-500 bg-white/80 px-2 py-0.5 rounded-full shrink-0 ring-1 ring-gray-200/80">{{ $badge }}</span>
        @endif
    </div>
    <div @class(['overflow-visible bg-white', $noPadding ? '' : 'p-5'])>
        {{ $slot }}
    </div>
</div>
