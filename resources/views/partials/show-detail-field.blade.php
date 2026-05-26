@php
    $colSpan = $colSpan ?? '';
    $mono = $mono ?? false;
@endphp
<div class="{{ $colSpan }}">
    <div class="h-full rounded-lg border border-gray-100 bg-slate-50/60 px-3.5 py-3">
        <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">{{ $label }}</dt>
        <dd class="mt-1.5 text-sm font-medium {{ $mono ? 'font-mono text-[13px] font-normal' : '' }} text-gray-900">
            @if(isset($slot) && trim($slot) !== '')
                {!! $slot !!}
            @else
                {{ filled($value ?? null) ? $value : '—' }}
            @endif
        </dd>
    </div>
</div>
