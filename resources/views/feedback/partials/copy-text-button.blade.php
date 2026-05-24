@props([
    'text',
    'targetId',
    'label' => 'คัดลอก',
    'title' => 'คัดลอกเนื้อหาไปวางในแชทหรือเครื่องมืออื่น',
])

<textarea id="{{ $targetId }}" class="sr-only" readonly aria-hidden="true">{{ $text }}</textarea>
<button type="button"
        class="feedback-copy-text-btn inline-flex items-center gap-1 px-2 py-1 text-xs font-medium text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-md border border-gray-200 bg-white transition-colors"
        data-copy-target="{{ $targetId }}"
        title="{{ $title }}">
    <i class="fas fa-copy text-[10px]" aria-hidden="true"></i>
    <span class="feedback-copy-text-btn-label">{{ $label }}</span>
</button>
