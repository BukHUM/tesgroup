@php
    $id = $id ?? '';
    $icon = $icon ?? 'fas fa-circle';
    $iconClass = $iconClass ?? 'text-primary-600';
    $tone = $tone ?? 'default';
    $extraClass = $class ?? '';

    $toneClasses = match ($tone) {
        'zone' => 'border-amber-200/90 bg-amber-50/40',
        'contract' => 'border-violet-200/90 bg-violet-50/30',
        'location' => 'border-emerald-200/90 bg-emerald-50/30',
        'line' => 'border-sky-200/90 bg-sky-50/40',
        'note' => 'border-gray-200 bg-gray-50/60',
        default => 'border-gray-200 bg-white',
    };
@endphp

<section
    @if($id) id="{{ $id }}" aria-labelledby="{{ $id }}-title" @endif
    class="rounded-lg border p-5 sm:p-6 {{ $toneClasses }} {{ $extraClass }}">
    <h4 @if($id) id="{{ $id }}-title" @endif class="mb-5 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-gray-700">
        <i class="{{ $icon }} {{ $iconClass }} text-sm"></i>
        {{ $title }}
    </h4>
    {{ $slot }}
</section>
