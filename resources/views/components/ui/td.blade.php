@props(['priority' => 'primary', 'align' => 'left'])

<td {{ $attributes->class([
    'px-4 py-3 align-middle',
    \App\View\TablePriority::classesFor($priority),
    'text-right tabular-nums' => $align === 'right',
    'text-center' => $align === 'center',
]) }}>{{ $slot }}</td>
