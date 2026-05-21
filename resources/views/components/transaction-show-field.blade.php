@props([
    'label',
    'icon' => null,
    'colSpan' => false,
])

<div @class([$colSpan ? 'md:col-span-2' : ''])>
    <label class="flex items-center gap-1.5 text-sm font-medium text-gray-500 mb-1">
        @if($icon)
            <i @class(['fas', $icon, 'text-[11px] text-gray-400'])></i>
        @endif
        {{ $label }}
    </label>
    <div class="text-gray-900">
        {{ $slot }}
    </div>
</div>
