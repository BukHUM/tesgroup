@php
    $colSpan = $colSpan ?? '';
    $mono = $mono ?? false;
@endphp
<div class="{{ $colSpan }}">
    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $label }}</dt>
    <dd class="mt-1 text-sm {{ $mono ? 'font-mono' : '' }} text-gray-900">
        @if(isset($slot) && trim($slot) !== '')
            {!! $slot !!}
        @else
            {{ filled($value ?? null) ? $value : '—' }}
        @endif
    </dd>
</div>
