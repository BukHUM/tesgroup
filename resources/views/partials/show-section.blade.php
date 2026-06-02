@php
    $id = $id ?? null;
    $icon = $icon ?? 'fas fa-circle';
    $iconClass = $iconClass ?? null;
    $accent = $accent ?? 'primary';
    $extraClass = $class ?? '';
    $bodyClass = $bodyClass ?? '';

    $accents = [
        'primary' => ['hdr' => 'bg-primary-50/80', 'iconBox' => 'bg-primary-100', 'icon' => 'text-primary-700'],
        'emerald' => ['hdr' => 'bg-emerald-50/80', 'iconBox' => 'bg-emerald-100', 'icon' => 'text-emerald-700'],
        'sky' => ['hdr' => 'bg-sky-50/80', 'iconBox' => 'bg-sky-100', 'icon' => 'text-sky-700'],
        'indigo' => ['hdr' => 'bg-indigo-50/80', 'iconBox' => 'bg-indigo-100', 'icon' => 'text-indigo-700'],
        'amber' => ['hdr' => 'bg-amber-50/80', 'iconBox' => 'bg-amber-100', 'icon' => 'text-amber-700'],
        'violet' => ['hdr' => 'bg-violet-50/80', 'iconBox' => 'bg-violet-100', 'icon' => 'text-violet-700'],
    ];
    $tone = $accents[$accent] ?? $accents['primary'];
    $resolvedIconClass = $iconClass ?? $tone['icon'];
@endphp
<section
    @if($id) id="{{ $id }}" aria-labelledby="{{ $id }}-title" @endif
    class="px-4 sm:px-6 {{ $extraClass }}">
    <div class="flex min-h-11 items-center justify-between gap-2 rounded-lg border border-gray-200/80 {{ $tone['hdr'] }} px-3 py-2.5 shadow-sm shadow-gray-100/50">
        <div class="flex min-w-0 items-center gap-2.5">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md {{ $tone['iconBox'] }}">
                <i class="{{ $icon }} {{ $resolvedIconClass }} text-sm" aria-hidden="true"></i>
            </span>
            <h3 @if($id) id="{{ $id }}-title" @endif class="text-sm font-semibold text-gray-900">{{ $title }}</h3>
        </div>
        @isset($actions)
            <div class="shrink-0">{{ $actions }}</div>
        @endisset
    </div>
    <div class="mt-3.5 rounded-xl border border-gray-200/90 bg-white p-4 shadow-sm shadow-gray-100/40 sm:p-5 {{ $bodyClass }}">
        {{ $slot }}
    </div>
</section>
