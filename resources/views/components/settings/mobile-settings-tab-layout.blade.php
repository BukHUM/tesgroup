@props([
    'anchorSections' => [],
    'navId' => 'mobile-settings-nav',
    'storageKey' => 'tes.mobile-settings.sections',
    'asideLabel' => 'เมนูย่อยในหน้านี้',
    'banner' => null,
    'bannerClass' => 'border-emerald-100 bg-emerald-50 text-emerald-900',
])

<div class="lg:flex lg:gap-6">
    @if(count($anchorSections) > 0)
        <aside class="mb-5 shrink-0 lg:mb-0 lg:w-52" aria-label="{{ $asideLabel }}">
            <x-settings.settings-anchor-nav
                :sections="$anchorSections"
                :nav-id="$navId"
                :storage-key="$storageKey"
                :aria-label="$asideLabel"
            />
        </aside>
    @endif

    <div class="min-w-0 flex-1 space-y-4">
        @if(filled($banner))
            <p class="rounded-lg border px-3 py-2 text-sm {{ $bannerClass }}">
                {{ $banner }}
            </p>
        @endif
        {{ $slot }}
    </div>
</div>
