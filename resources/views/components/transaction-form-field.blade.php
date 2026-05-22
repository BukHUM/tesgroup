@props([
    'label',
    'icon' => null,
    'required' => false,
    'colSpan' => false,
    'for' => null,
])

<div @class([$colSpan ? 'md:col-span-2' : ''])>
    <label @if($for) for="{{ $for }}" @endif
           class="mb-1.5 flex items-center gap-1.5 text-sm font-medium text-gray-500">
        @if($icon)
            <i @class(['fas', $icon, 'text-[11px] text-gray-400'])></i>
        @endif
        <span>{{ $label }}@if($required)<span class="text-red-500"> *</span>@endif</span>
    </label>
    <div>
        {{ $slot }}
    </div>
</div>
