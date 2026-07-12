@props([
    'section',
])

@php
    $meta = (array) config('mobile.settings_previews.'.$section, []);
    if ($meta === []) {
        return;
    }

    $relativeImage = (string) ($meta['image'] ?? '');
    $imagePath = $relativeImage !== '' ? public_path($relativeImage) : '';
    $hasImage = $imagePath !== '' && is_file($imagePath);
    $imageUrl = $hasImage ? asset($relativeImage) : null;
    $alt = (string) ($meta['alt'] ?? 'ตัวอย่างหน้าจอในแอป');
    $caption = (string) ($meta['caption'] ?? '');
    $impacts = array_values(array_filter((array) ($meta['impacts'] ?? [])));
@endphp

<aside {{ $attributes->merge(['class' => 'min-w-0']) }} aria-label="ตัวอย่างตำแหน่งในแอป">
    {{-- Mobile: collapsible --}}
    <details class="group/preview rounded-xl border border-slate-200 bg-slate-50/80 lg:hidden">
        <summary class="flex cursor-pointer list-none items-center gap-2 px-3 py-2.5 text-sm font-medium text-slate-800 [&::-webkit-details-marker]:hidden">
            <i class="fas fa-mobile-screen-button text-slate-500" aria-hidden="true"></i>
            <span class="flex-1">ดูตำแหน่งในแอป</span>
            <i class="fas fa-chevron-down text-xs text-slate-400 transition group-open/preview:rotate-180" aria-hidden="true"></i>
        </summary>
        <div class="space-y-3 border-t border-slate-200 px-3 pb-3 pt-3">
            @include('components.settings.partials.section-app-preview-body', [
                'hasImage' => $hasImage,
                'imageUrl' => $imageUrl,
                'alt' => $alt,
                'caption' => $caption,
                'impacts' => $impacts,
                'compact' => true,
            ])
        </div>
    </details>

    {{-- Desktop: sticky phone frame --}}
    <div class="hidden lg:block lg:sticky lg:top-[calc(var(--tes-header-h,4rem)+1rem)]">
        <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-3">
            <p class="mb-2 flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                <i class="fas fa-mobile-screen-button" aria-hidden="true"></i>
                ในแอป
            </p>
            @include('components.settings.partials.section-app-preview-body', [
                'hasImage' => $hasImage,
                'imageUrl' => $imageUrl,
                'alt' => $alt,
                'caption' => $caption,
                'impacts' => $impacts,
                'compact' => false,
            ])
        </div>
    </div>
</aside>
