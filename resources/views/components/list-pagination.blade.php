@props([
    'paginator',
    'query' => null,
])

@php
    if ($query !== null) {
        $paginator->appends($query);
    }
@endphp

@if ($paginator->total() > 0)
    <div {{ $attributes->merge(['class' => 'border-t border-gray-200']) }}>
        <x-ui.pagination :paginator="$paginator" :per-page="false" />
    </div>
@endif
