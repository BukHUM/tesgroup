@props(['priority' => 'primary', 'align' => 'left'])

<th scope="col" {{ $attributes->class([
    'px-4 py-2.5 font-medium whitespace-nowrap',
    \App\View\TablePriority::classesFor($priority),
    'text-right' => $align === 'right',
    'text-center' => $align === 'center',
]) }}>{{ $slot }}</th>
