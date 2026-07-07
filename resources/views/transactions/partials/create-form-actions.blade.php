@props([
    'cancelUrl',
    'formId' => 'tx-create-form',
    'submitLabel' => 'บันทึกรายการ',
    'cancelLabel' => 'ยกเลิก',
    'layout' => 'sidebar',
    'embed' => false,
])

@php
    $isSidebar = $layout === 'sidebar';
    $wrapClass = $isSidebar
        ? 'hidden flex-col gap-3 rounded-lg border border-gray-200 bg-white p-4 shadow-sm lg:flex'
        : 'fixed inset-x-0 bottom-0 z-30 flex flex-col-reverse gap-3 border-t border-gray-200 bg-white/95 px-4 py-3 shadow-[0_-8px_24px_-8px_rgba(15,23,42,0.12)] backdrop-blur-md sm:flex-row sm:justify-end sm:px-6 sm:py-4 lg:hidden';
    $btnBase = $isSidebar ? 'w-full justify-center' : 'justify-center';
@endphp

<div {{ $attributes->merge(['class' => $wrapClass]) }}>
    <button type="submit" form="{{ $formId }}"
            class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-colors hover:bg-primary-700 {{ $btnBase }}">
        <i class="fas fa-save mr-2"></i>{{ $submitLabel }}
    </button>
    @if($embed)
        <button type="button" data-tes-embed-close data-tx-form-cancel
                class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition-colors hover:bg-gray-50 {{ $btnBase }}">
            <i class="fas fa-times mr-2 text-gray-500"></i>{{ $cancelLabel }}
        </button>
    @else
        <a href="{{ $cancelUrl }}" data-tx-form-cancel
           class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition-colors hover:bg-gray-50 {{ $btnBase }}">
            <i class="fas fa-times mr-2 text-gray-500"></i>{{ $cancelLabel }}
        </a>
    @endif
</div>
