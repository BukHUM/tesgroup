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
    $panelKey = 'settings.mobile.'.$id;
@endphp

<section id="{{ $id }}"
         class="scroll-mt-[calc(var(--tes-header-h,4rem)+1rem)]"
         data-settings-section="{{ $id }}">
    <x-ui.panel :key="$panelKey" :title="$title" :description="$description">
        <x-slot:status>
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $iconBg }}" aria-hidden="true">
                <i class="fas {{ $icon }} {{ $iconColor }} text-sm"></i>
            </span>
        </x-slot:status>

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
    </x-ui.panel>
</section>
