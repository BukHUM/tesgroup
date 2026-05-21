@props([
    'photoPath' => null,
    'fallbackIcon' => 'fa-image',
    'fallbackBg' => 'bg-gray-100',
    'fallbackText' => 'text-gray-400',
])

@if($photoPath)
    <img src="{{ asset('storage/' . $photoPath) }}" alt=""
         class="h-10 w-10 rounded-lg border border-gray-200 object-cover shrink-0 shadow-sm">
@else
    <span @class([
        'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-gray-200',
        $fallbackBg,
        $fallbackText,
    ])>
        <i class="fas {{ $fallbackIcon }} text-sm"></i>
    </span>
@endif
