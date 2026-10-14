{{--
    <x-ui.pagination :paginator="$orders" />
    Thai summary + per-page selector + page links. Mobile: prev / next + "หน้า x จาก y".
    Works with paginate() (full links) and simplePaginate()/cursorPaginate() (prev/next only).
--}}
@props(['paginator', 'perPage' => true])

@php
    use Illuminate\Contracts\Pagination\LengthAwarePaginator;
    use Illuminate\Pagination\UrlWindow;

    $lengthAware = $paginator instanceof LengthAwarePaginator;
    $window = $lengthAware ? UrlWindow::make($paginator->onEachSide(1)) : [];
    $elements = array_filter([
        $window['first'] ?? null,
        is_array($window['slider'] ?? null) ? '…' : null,
        $window['slider'] ?? null,
        is_array($window['last'] ?? null) ? '…' : null,
        $window['last'] ?? null,
    ]);
    $link = 'inline-flex h-9 min-w-9 items-center justify-center rounded-md px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600/40';
@endphp

<nav aria-label="การแบ่งหน้า" class="flex flex-col gap-3 border-t border-line px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-ink-600">
        @if ($lengthAware && $paginator->total() > 0)
            <p>แสดง <span class="tabular-nums font-medium text-ink-900">{{ number_format($paginator->firstItem()) }}–{{ number_format($paginator->lastItem()) }}</span>
               จาก <span class="tabular-nums font-medium text-ink-900">{{ number_format($paginator->total()) }}</span> รายการ</p>
        @endif
        @if ($perPage)
            <x-ui.per-page />
        @endif
    </div>

    @if ($paginator->hasPages())
        {{-- Mobile --}}
        <div class="flex items-center justify-between gap-2 sm:hidden">
            <a href="{{ $paginator->previousPageUrl() ?? '#' }}" @class([$link, 'border border-line', 'pointer-events-none opacity-40' => $paginator->onFirstPage()]) @if ($paginator->onFirstPage()) aria-disabled="true" tabindex="-1" @endif>ก่อนหน้า</a>
            @if ($lengthAware)
                <span class="text-sm text-ink-600">หน้า {{ $paginator->currentPage() }} จาก {{ $paginator->lastPage() }}</span>
            @endif
            <a href="{{ $paginator->nextPageUrl() ?? '#' }}" @class([$link, 'border border-line', 'pointer-events-none opacity-40' => ! $paginator->hasMorePages()]) @if (! $paginator->hasMorePages()) aria-disabled="true" tabindex="-1" @endif>ถัดไป</a>
        </div>

        {{-- Tablet / desktop --}}
        <ul class="hidden items-center gap-1 sm:flex">
            <li>
                <a href="{{ $paginator->previousPageUrl() ?? '#' }}" @class([$link, 'text-ink-700 hover:bg-surface-muted', 'pointer-events-none opacity-40' => $paginator->onFirstPage()]) aria-label="หน้าก่อนหน้า" rel="prev">‹</a>
            </li>
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="{{ $link }} text-ink-400">…</span></li>
                @else
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page === $paginator->currentPage())
                                <span class="{{ $link }} bg-ink-900 font-medium text-white" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $link }} text-ink-700 hover:bg-surface-muted">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            <li>
                <a href="{{ $paginator->nextPageUrl() ?? '#' }}" @class([$link, 'text-ink-700 hover:bg-surface-muted', 'pointer-events-none opacity-40' => ! $paginator->hasMorePages()]) aria-label="หน้าถัดไป" rel="next">›</a>
            </li>
        </ul>
    @endif
</nav>
