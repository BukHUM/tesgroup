@props([
    'href',
])

<tr
    {{ $attributes->class(['tes-list-row', 'hover:bg-gray-50', 'cursor-pointer']) }}
    data-href="{{ $href }}"
    tabindex="0"
    role="link"
    aria-label="ดูรายละเอียด"
>
    {{ $slot }}
</tr>
