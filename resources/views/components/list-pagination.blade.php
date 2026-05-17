@props([
    'paginator',
    'query' => null,
])

@php
    $links = $query !== null
        ? $paginator->appends($query)->links()
        : $paginator->links();
@endphp

@if ($paginator->total() > 0)
    <div {{ $attributes->merge(['class' => 'px-4 sm:px-6 py-4 border-t border-gray-200']) }}>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between min-w-0">
            <p class="text-sm text-gray-700 text-center sm:text-left leading-snug shrink-0">
                แสดง
                <span class="font-medium">{{ $paginator->firstItem() ?? 0 }}</span>
                ถึง
                <span class="font-medium">{{ $paginator->lastItem() ?? 0 }}</span>
                จากทั้งหมด
                <span class="font-medium">{{ $paginator->total() }}</span>
                รายการ
            </p>
            @if ($paginator->hasPages())
                <div class="w-full sm:w-auto min-w-0 flex justify-center sm:justify-end">
                    {!! $links !!}
                </div>
            @endif
        </div>
    </div>
@endif
