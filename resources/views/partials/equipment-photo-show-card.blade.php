@props([
    'photoPath' => null,
    'title' => 'รูปอุปกรณ์',
    'alt' => 'รูปอุปกรณ์',
    'editRoute' => null,
    'placeholderIcon' => 'fa-image',
    'emptyHint' => 'ยังไม่มีรูป — กดแก้ไขเพื่ออัปโหลด',
    'variant' => 'default',
    'showUploadButton' => true,
    'headerIcon' => 'fa-camera',
    'accent' => 'sky',
])

@php
    $isEmbedded = $variant === 'embedded';
    $uploadBtnClass = 'mt-4 flex w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50';
    $iconAccent = 'text-primary-600';
@endphp

@if($isEmbedded)
    @component('partials.show-section', [
        'title' => $title,
        'icon' => 'fas ' . $headerIcon,
        'accent' => $accent,
        'bodyClass' => 'flex flex-col',
    ])
@else
<div class="overflow-hidden rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
    <h3 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-900">
        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-gray-50 ring-1 ring-gray-200/80">
            <i class="fas {{ $headerIcon }} text-sky-600 text-sm" aria-hidden="true"></i>
        </span>
        {{ $title }}
    </h3>
@endif

    @if($photoPath)
        @php
            $photoUrl = asset('storage/' . $photoPath);
        @endphp
        <div class="text-center">
            <button type="button"
               class="tes-image-lightbox group inline-block max-w-full cursor-zoom-in rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2"
               data-lightbox-src="{{ $photoUrl }}"
               data-lightbox-title="{{ $alt }}"
               title="คลิกดูรูปขนาดเต็ม">
                <img src="{{ $photoUrl }}" alt="{{ $alt }}"
                     class="mx-auto max-h-64 w-full rounded-lg border border-gray-200 object-contain transition group-hover:opacity-95">
            </button>
            <p class="mt-2 text-xs text-gray-500">คลิกรูปเพื่อดูขนาดเต็ม</p>
        </div>
    @else
        <div class="flex flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-200 bg-slate-50/80 px-4 py-10 text-center">
            <span class="mb-3 inline-flex h-14 w-14 items-center justify-center rounded-full bg-white text-gray-400 shadow-sm ring-1 ring-gray-100">
                <i class="fas {{ $placeholderIcon }} text-2xl"></i>
            </span>
            <p class="text-sm text-gray-600">{{ $emptyHint }}</p>
        </div>
    @endif

    @if($showUploadButton && $editRoute)
        <a href="{{ $editRoute }}" class="{{ $uploadBtnClass }}">
            <i class="fas fa-upload mr-2 {{ $iconAccent }}"></i>
            {{ $photoPath ? 'เปลี่ยนรูป' : 'อัปโหลดรูป' }}
        </a>
    @endif

@if($isEmbedded)
    @endcomponent
@else
</div>
@endif

@include('users.partials.image-lightbox-init')
