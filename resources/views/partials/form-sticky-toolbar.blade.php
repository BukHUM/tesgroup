@props([
    'cancelUrl',
    'formId' => 'equipment-main-form',
    'submitLabel' => 'บันทึก',
])

<div class="sticky top-20 z-30 px-4 sm:px-6">
    <div class="flex w-full flex-col gap-2.5 rounded-lg border border-gray-200/80 bg-white p-3 shadow-sm shadow-gray-100/50 sm:flex-row sm:items-stretch">
        <a href="{{ $cancelUrl }}"
           class="inline-flex flex-1 items-center justify-center rounded-lg border border-gray-300 bg-gray-100 px-5 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-200 hover:border-gray-400">
            <i class="fas fa-times mr-2 text-gray-500"></i>ยกเลิก
        </a>
        <button type="submit"
                form="{{ $formId }}"
                class="inline-flex flex-1 items-center justify-center rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition-colors hover:bg-primary-700">
            <i class="fas fa-save mr-2"></i>{{ $submitLabel }}
        </button>
    </div>
</div>
