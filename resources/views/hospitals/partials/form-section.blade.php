@php
    $id = $id ?? '';
    $icon = $icon ?? 'fas fa-circle';
    $tone = $tone ?? 'default';
    $extraClass = $class ?? '';

    $toneClasses = match ($tone) {
        'zone' => 'border border-amber-300 bg-amber-50 shadow-sm',
        'contract' => 'border border-violet-300 bg-violet-50 shadow-sm',
        'location' => 'border border-emerald-300 bg-emerald-50 shadow-sm',
        'line' => 'border border-sky-300 bg-sky-50 shadow-sm',
        'note' => 'border border-slate-300 bg-slate-100 shadow-sm',
        'personnel' => 'border border-indigo-300 bg-indigo-50 shadow-sm',
        'billing' => 'border border-teal-300 bg-teal-50 shadow-sm',
        default => 'border border-slate-300 bg-slate-50 shadow-sm',
    };

    $toneIconClass = match ($tone) {
        'zone' => 'text-amber-700',
        'contract' => 'text-violet-700',
        'location' => 'text-emerald-700',
        'line' => 'text-sky-700',
        'note' => 'text-slate-600',
        'personnel' => 'text-indigo-700',
        'billing' => 'text-teal-700',
        default => 'text-primary-700',
    };

    $resolvedIconClass = ! empty($iconClass ?? null) ? $iconClass : $toneIconClass;
@endphp

<section
    @if($id) id="{{ $id }}" aria-labelledby="{{ $id }}-title" @endif
    class="rounded-lg p-4 sm:p-5 {{ $toneClasses }} {{ $extraClass }}">
    <h4 @if($id) id="{{ $id }}-title" @endif class="mb-4 flex items-center gap-2 border-b border-black/5 pb-3 text-sm font-semibold uppercase tracking-wide text-gray-800">
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-white/80 shadow-sm ring-1 ring-black/5">
            <i class="{{ $icon }} {{ $resolvedIconClass }} text-base"></i>
        </span>
        {{ $title }}
    </h4>
    {{ $slot }}
</section>
