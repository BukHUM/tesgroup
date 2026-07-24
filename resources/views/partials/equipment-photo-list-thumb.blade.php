@props([
    'photoPath' => null,
    'fallbackIcon' => 'fa-image',
    'fallbackBg' => 'bg-gray-100',
    'fallbackText' => 'text-gray-400',
    'lightboxTitle' => '',
])

@if($photoPath)
    @php
        $photoUrl = asset('storage/' . $photoPath);
    @endphp
    <button type="button"
        class="tes-image-lightbox inline-flex shrink-0 cursor-zoom-in rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-1"
        data-lightbox-src="{{ $photoUrl }}"
        data-lightbox-title="{{ $lightboxTitle }}"
        data-no-row-nav
        title="คลิกดูรูปขนาดเต็ม">
        <img src="{{ $photoUrl }}" alt="{{ $lightboxTitle !== '' ? $lightboxTitle : 'รูปอุปกรณ์' }}"
             class="pointer-events-none h-10 w-10 rounded-lg border border-gray-200 object-cover shadow-sm">
    </button>
@else
    <span @class([
        'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200',
        $fallbackBg,
        $fallbackText,
    ])>
        <i class="fas {{ $fallbackIcon }} text-sm"></i>
    </span>
@endif

@include('users.partials.image-lightbox-init')
