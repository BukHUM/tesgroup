@props([
    'cancelUrl',
    'cancelLabel' => 'ยกเลิก',
    'submitLabel' => 'บันทึกข้อมูล',
])
<div {{ $attributes->merge(['class' => 'sticky bottom-0 z-20 flex flex-col-reverse gap-3 rounded-b-lg border-t border-gray-200 bg-white/95 px-5 py-3 shadow-[0_-8px_24px_-8px_rgba(15,23,42,0.12)] backdrop-blur-md sm:flex-row sm:justify-end sm:py-4 xl:px-6']) }}>
    <a href="{{ $cancelUrl }}"
       class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
        {{ $cancelLabel }}
    </a>
    <button type="button"
            id="hospital-form-save-btn"
            class="inline-flex items-center justify-center rounded-md bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-60">
        <i class="fas fa-save mr-1.5"></i>{{ $submitLabel }}
    </button>
</div>
