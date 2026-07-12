@props([
    'id',
    'title',
    'description' => null,
    'icon' => 'fa-sliders',
    'iconBg' => 'bg-gray-100',
    'iconColor' => 'text-gray-600',
    'showPreview' => true,
])

@php
    $hasNamedPreview = isset($preview);
    $autoPreview = $showPreview
        && ! $hasNamedPreview
        && is_array(config('mobile.settings_previews.'.$id));
@endphp

<section id="{{ $id }}" class="scroll-mt-[calc(var(--tes-header-h,4rem)+1rem)] rounded-xl border border-gray-200 bg-white overflow-hidden">
    <details class="group" data-settings-section="{{ $id }}">
        <summary class="flex cursor-pointer list-none items-center gap-3 border-b border-gray-100 bg-gradient-to-r from-gray-50/90 to-white px-4 py-3.5 transition hover:bg-gray-50/80 [&::-webkit-details-marker]:hidden">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $iconBg }}">
                <i class="fas {{ $icon }} {{ $iconColor }} text-sm"></i>
            </div>
            <div class="min-w-0 flex-1">
                <h4 class="text-sm font-semibold text-gray-900">{{ $title }}</h4>
                @if($description)
                    <p class="mt-0.5 text-xs leading-relaxed text-gray-500">{{ $description }}</p>
                @endif
            </div>
            <i class="fas fa-chevron-down shrink-0 text-xs text-gray-400 transition group-open:rotate-180" aria-hidden="true"></i>
        </summary>
        <div class="p-4 sm:p-5">
            @if($hasNamedPreview || $autoPreview)
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(11rem,14rem)] lg:items-start lg:gap-6">
                    <div class="order-2 min-w-0 space-y-3 lg:order-1">
                        {{ $slot }}
                    </div>
                    <div class="order-1 min-w-0 lg:order-2">
                        @if($hasNamedPreview)
                            {{ $preview }}
                        @else
                            <x-settings.section-app-preview :section="$id" />
                        @endif
                    </div>
                </div>
            @else
                <div class="space-y-3">
                    {{ $slot }}
                </div>
            @endif
        </div>
    </details>
</section>
