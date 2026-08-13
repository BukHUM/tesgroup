@php
    $src = $src ?? null;
    $title = $title ?? '';
    $size = $size ?? 'h-9 w-9';
@endphp
@if($src)
    <button type="button"
            class="line-profile-lightbox {{ $size }} shrink-0 overflow-hidden rounded-full ring-2 ring-transparent transition hover:ring-primary-300 focus:outline-none focus:ring-2 focus:ring-primary-500"
            data-lightbox-src="{{ $src }}"
            data-lightbox-title="{{ $title }}"
            title="คลิกดูรูปใหญ่">
        <img src="{{ $src }}" alt="{{ $title }}" class="{{ $size }} rounded-full object-cover pointer-events-none" loading="lazy" referrerpolicy="no-referrer">
    </button>
    @include('hospitals.partials.line-profile-lightbox-init')
@else
    <span class="{{ $size }} flex shrink-0 items-center justify-center rounded-full bg-green-100 text-green-700" aria-hidden="true">
        <i class="fab fa-line"></i>
    </span>
@endif
