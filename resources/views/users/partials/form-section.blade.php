@php
    $id = $id ?? '';
    $icon = $icon ?? 'fas fa-circle';
    $extraClass = $class ?? '';
    $accent = $accent ?? 'slate';

    $accents = [
        'emerald' => [
            'surface' => 'border-gray-200/90 bg-white',
            'iconBox' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/50',
            'headBorder' => 'border-gray-100',
        ],
        'indigo' => [
            'surface' => 'border-gray-200/90 bg-white',
            'iconBox' => 'bg-indigo-50 text-indigo-700 ring-indigo-200/50',
            'headBorder' => 'border-gray-100',
        ],
        'violet' => [
            'surface' => 'border-gray-200/90 bg-white',
            'iconBox' => 'bg-violet-50 text-violet-700 ring-violet-200/50',
            'headBorder' => 'border-gray-100',
        ],
        'amber' => [
            'surface' => 'border-gray-200/90 bg-white',
            'iconBox' => 'bg-amber-50 text-amber-800 ring-amber-200/50',
            'headBorder' => 'border-gray-100',
        ],
        'sky' => [
            'surface' => 'border-gray-200/90 bg-white',
            'iconBox' => 'bg-sky-50 text-sky-700 ring-sky-200/50',
            'headBorder' => 'border-gray-100',
        ],
        'rose' => [
            'surface' => 'border-gray-200/90 bg-white',
            'iconBox' => 'bg-rose-50 text-rose-700 ring-rose-200/50',
            'headBorder' => 'border-gray-100',
        ],
        'cyan' => [
            'surface' => 'border-gray-200/90 bg-white',
            'iconBox' => 'bg-cyan-50 text-cyan-800 ring-cyan-200/50',
            'headBorder' => 'border-gray-100',
        ],
        'teal' => [
            'surface' => 'border-gray-200/90 bg-white',
            'iconBox' => 'bg-teal-50 text-teal-700 ring-teal-200/50',
            'headBorder' => 'border-gray-100',
        ],
        'slate' => [
            'surface' => 'border-gray-200/90 bg-white',
            'iconBox' => 'bg-slate-100 text-slate-600 ring-slate-200/50',
            'headBorder' => 'border-gray-100',
        ],
    ];

    $a = $accents[$accent] ?? $accents['slate'];
    $resolvedIconClass = $iconClass ?? '';
@endphp

<section
    @if($id) id="{{ $id }}" aria-labelledby="{{ $id }}-title" @endif
    class="user-form-card rounded-xl border p-4 shadow-sm sm:p-5 {{ $a['surface'] }} {{ $extraClass }}">
    <h4 @if($id) id="{{ $id }}-title" @endif
        class="user-form-card__title mb-4 flex items-center gap-2.5 border-b pb-3 text-sm font-semibold text-gray-900 {{ $a['headBorder'] }}">
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg ring-1 {{ $a['iconBox'] }}">
            <i class="{{ $icon }} {{ $resolvedIconClass }} text-sm"></i>
        </span>
        {{ $title }}
    </h4>
    {{ $slot }}
</section>
