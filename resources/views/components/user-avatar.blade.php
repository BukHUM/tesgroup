@props(['user', 'size' => 40, 'shape' => 'rounded-lg'])

@php
    $url = $user->webAvatarUrl();
    $dim = max(16, (int) $size);
    $rounded = match ($shape) {
        'rounded-full' => 'rounded-full',
        'rounded-xl' => 'rounded-xl',
        default => 'rounded-lg',
    };
@endphp
<div {{ $attributes->merge(['class' => 'flex-shrink-0 flex items-center justify-center overflow-hidden bg-primary-100 border border-gray-200 '.$rounded]) }}
    style="width: {{ $dim }}px; height: {{ $dim }}px; min-width: {{ $dim }}px; min-height: {{ $dim }}px;">
    @if($url)
        <img src="{{ $url }}" alt="" class="w-full h-full object-cover" loading="lazy" width="{{ $dim }}" height="{{ $dim }}">
    @else
        <i class="fas fa-user text-primary-600 @if($dim >= 144) text-6xl @elseif($dim >= 96) text-5xl @elseif($dim >= 72) text-4xl @elseif($dim >= 56) text-3xl @elseif($dim >= 40) text-lg @else text-sm @endif"></i>
    @endif
</div>
