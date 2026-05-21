@props([
    'route',
    'codeClass' => 'text-gray-500',
])

<span {{ $attributes->merge(['class' => 'text-gray-900']) }}>
    {{ $route->display_label }}
    @if($route->parent_zone_code)
        <span class="{{ $codeClass }}">({{ $route->parent_zone_code }})</span>
    @endif
</span>
