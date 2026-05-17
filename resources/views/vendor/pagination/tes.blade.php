@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('pagination.navigation') }}" class="tes-pagination">

        {{-- Mobile: ปุ่มก่อนหน้า / ถัดไป แบบเต็มความกว้าง --}}
        <div class="grid grid-cols-2 gap-2 w-full min-w-0 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="tes-pagination-btn tes-pagination-btn--disabled" aria-disabled="true">
                    <i class="fas fa-chevron-left text-xs" aria-hidden="true"></i>
                    <span>{{ __('pagination.previous') }}</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="tes-pagination-btn tes-pagination-btn--active">
                    <i class="fas fa-chevron-left text-xs" aria-hidden="true"></i>
                    <span>{{ __('pagination.previous') }}</span>
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="tes-pagination-btn tes-pagination-btn--active">
                    <span>{{ __('pagination.next') }}</span>
                    <i class="fas fa-chevron-right text-xs" aria-hidden="true"></i>
                </a>
            @else
                <span class="tes-pagination-btn tes-pagination-btn--disabled" aria-disabled="true">
                    <span>{{ __('pagination.next') }}</span>
                    <i class="fas fa-chevron-right text-xs" aria-hidden="true"></i>
                </span>
            @endif
        </div>

        {{-- Desktop: หมายเลขหน้า (ไม่แสดงข้อความสรุป — ใช้จาก list-pagination) --}}
        <div class="hidden sm:flex sm:items-center sm:justify-end">
            <span class="inline-flex rounded-lg shadow-sm overflow-hidden border border-gray-200">
                @if ($paginator->onFirstPage())
                    <span class="tes-pagination-page tes-pagination-page--disabled" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                        <i class="fas fa-chevron-left text-xs"></i>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="tes-pagination-page" aria-label="{{ __('pagination.previous') }}">
                        <i class="fas fa-chevron-left text-xs"></i>
                    </a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="tes-pagination-page tes-pagination-page--dots">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="tes-pagination-page tes-pagination-page--current" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="tes-pagination-page" aria-label="{{ __('pagination.goto_page', ['page' => $page]) }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="tes-pagination-page" aria-label="{{ __('pagination.next') }}">
                        <i class="fas fa-chevron-right text-xs"></i>
                    </a>
                @else
                    <span class="tes-pagination-page tes-pagination-page--disabled" aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                        <i class="fas fa-chevron-right text-xs"></i>
                    </span>
                @endif
            </span>
        </div>
    </nav>
@endif
