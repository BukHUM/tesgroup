@props([
    'name',
    'label',
    'hint' => null,
    'hintInDetails' => false,
    'checked' => false,
    'accent' => 'primary',
    'inputId' => null,
    'disabled' => false,
])

@php
    $accentClass = match ($accent) {
        'danger' => 'text-red-600 focus:ring-red-500',
        'amber' => 'text-amber-600 focus:ring-amber-500',
        default => 'text-primary-600 focus:ring-primary-500',
    };
@endphp

<label {{ $attributes->merge(['class' => 'flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 bg-white p-3 transition hover:border-gray-300 hover:bg-gray-50/80']) }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox"
           @if($inputId) id="{{ $inputId }}" @endif
           name="{{ $name }}"
           value="1"
           class="mt-0.5 rounded border-gray-300 shadow-sm {{ $accentClass }}"
           @checked($checked)
           @disabled($disabled)>
    <span class="min-w-0 flex-1">
        <span class="block text-sm font-medium text-gray-900">{{ $label }}</span>
        @if($hintInDetails && (filled($hint) || isset($details)))
            <details class="mt-1">
                    <summary class="cursor-pointer text-xs font-medium text-primary-600 hover:text-primary-700"
                             onclick="event.preventDefault(); this.parentElement.open = !this.parentElement.open">รายละเอียด</summary>
                <div class="mt-1.5 space-y-1.5 text-xs leading-relaxed text-gray-600">
                    @isset($details)
                        {{ $details }}
                    @else
                        <span class="block whitespace-pre-line text-gray-500">{{ $hint }}</span>
                    @endif
                </div>
            </details>
        @elseif(filled($hint))
            <span class="mt-0.5 block text-xs leading-relaxed text-gray-500">{{ $hint }}</span>
        @endif
    </span>
</label>
