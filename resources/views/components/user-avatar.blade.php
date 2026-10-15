@props([
    'user',
    'size' => 40,
    'shape' => 'rounded-lg',
    'lightbox' => false,
    'lightboxTitle' => null,
])

@php
    $url = $user->webAvatarUrl();
    $dim = max(16, (int) $size);
    $rounded = match ($shape) {
        'rounded-full' => 'rounded-full',
        'rounded-xl' => 'rounded-xl',
        default => 'rounded-lg',
    };
    $title = $lightboxTitle ?? ($user->display_name ?? '');
    $canLightbox = $lightbox && filled($url);
    $shellClass = 'flex-shrink-0 flex items-center justify-center overflow-hidden bg-primary-100 border border-gray-200 '.$rounded;
    if ($canLightbox) {
        $shellClass .= ' ring-2 ring-transparent transition hover:ring-primary-300 focus:outline-none focus:ring-2 focus:ring-primary-500 cursor-zoom-in';
    }
@endphp

@if($canLightbox)
    <button
        type="button"
        {{ $attributes->merge(['class' => $shellClass.' tes-image-lightbox']) }}
        style="width: {{ $dim }}px; height: {{ $dim }}px; min-width: {{ $dim }}px; min-height: {{ $dim }}px;"
        data-lightbox-src="{{ $url }}"
        data-lightbox-title="{{ $title }}"
        data-no-row-nav
        title="คลิกดูรูปใหญ่"
        aria-label="ดูรูปพนักงาน {{ $title }}"
    >
        <img src="{{ $url }}" alt="" class="pointer-events-none h-full w-full object-cover" loading="lazy" width="{{ $dim }}" height="{{ $dim }}">
    </button>
@else
    <div {{ $attributes->merge(['class' => $shellClass]) }}
        style="width: {{ $dim }}px; height: {{ $dim }}px; min-width: {{ $dim }}px; min-height: {{ $dim }}px;">
        @if($url)
            <img src="{{ $url }}" alt="" class="h-full w-full object-cover" loading="lazy" width="{{ $dim }}" height="{{ $dim }}">
        @else
            <i class="fas fa-user text-primary-600 @if($dim >= 144) text-6xl @elseif($dim >= 96) text-5xl @elseif($dim >= 72) text-4xl @elseif($dim >= 56) text-3xl @elseif($dim >= 40) text-lg @else text-sm @endif"></i>
        @endif
    </div>
@endif

@once
@push('scripts')
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    function initTesImageLightbox(root) {
        (root || document).querySelectorAll('.tes-image-lightbox').forEach(function (btn) {
            if (btn.dataset.lbBound) return;
            btn.dataset.lbBound = '1';
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                const src = btn.dataset.lightboxSrc;
                const title = btn.dataset.lightboxTitle || '';
                if (!src || typeof Swal === 'undefined') return;
                Swal.fire({
                    imageUrl: src,
                    imageAlt: title,
                    title: title,
                    showConfirmButton: false,
                    showCloseButton: true,
                    width: 'auto',
                    padding: '1rem',
                    background: '#fff',
                });
            });
        });
    }

    initTesImageLightbox(document);
});
</x-csp-script>
@endpush
@endonce
