@props([
    'value' => 0,
    'tone' => 'neutral',
])

@php
    $n = (int) $value;
    $toneClasses = match ($tone) {
        'pending' => 'bg-amber-100 text-amber-900 ring-1 ring-inset ring-amber-200/80',
        'progress' => 'bg-sky-100 text-sky-900 ring-1 ring-inset ring-sky-200/80',
        'factory' => 'bg-indigo-100 text-indigo-900 ring-1 ring-inset ring-indigo-200/80',
        'success' => 'bg-emerald-100 text-emerald-900 ring-1 ring-inset ring-emerald-200/80',
        'danger' => 'bg-rose-100 text-rose-900 ring-1 ring-inset ring-rose-200/80',
        default => 'bg-slate-100 text-slate-900 ring-1 ring-inset ring-slate-200/80',
    };
@endphp

@if($n <= 0)
    <span {{ $attributes->merge(['class' => 'inline-flex min-w-[1.75rem] justify-center tabular-nums text-gray-300 select-none', 'aria-label' => '0']) }}>—</span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex min-w-[1.75rem] justify-center rounded-md px-2 py-0.5 text-sm font-semibold tabular-nums '.$toneClasses]) }}>
        {{ number_format($n) }}
    </span>
@endif
