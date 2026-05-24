@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'tes-page-header mb-8 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between']) }}>
    <div class="min-w-0">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">{{ $title }}</h2>
        @if(filled($subtitle))
            <p class="text-gray-600">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            {{ $actions }}
        </div>
    @endisset
</div>
