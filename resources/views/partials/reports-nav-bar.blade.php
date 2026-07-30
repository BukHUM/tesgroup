{{--
  แถบเลือกประเภทรายงาน (ชุดเดียวกับ dashboard /reports)
  @param list<array> $catalog
  @param string|null $activeReportId  เช่น weight-summary, weight-inspection, tank-count, tor-chor
--}}
@php
    $catalog = $catalog ?? [];
    $activeReportId = $activeReportId ?? null;
@endphp
@once
@push('styles')
<style>
.reports-nav-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    border-radius: 0.5rem;
    padding: 0.5rem 0.875rem;
    font-size: 0.875rem;
    font-weight: 600;
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #334155;
    transition: background-color .15s ease, border-color .15s ease, color .15s ease, box-shadow .15s ease, transform .15s ease;
}
.reports-nav-tab i { opacity: .85; }
.reports-nav-tab:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(15, 23, 42, 0.08);
}
.reports-nav-tab--indigo:hover { background: #eef2ff; border-color: #818cf8; color: #3730a3; }
.reports-nav-tab--violet:hover { background: #f5f3ff; border-color: #a78bfa; color: #5b21b6; }
.reports-nav-tab--fuchsia:hover { background: #fdf4ff; border-color: #e879f9; color: #a21caf; }
.reports-nav-tab--sky:hover { background: #f0f9ff; border-color: #38bdf8; color: #0369a1; }
.reports-nav-tab--amber:hover { background: #fffbeb; border-color: #fbbf24; color: #b45309; }
.reports-nav-tab--blue:hover { background: #eff6ff; border-color: #60a5fa; color: #1d4ed8; }
.reports-nav-tab--emerald:hover { background: #ecfdf5; border-color: #34d399; color: #047857; }
.reports-nav-tab--cyan:hover { background: #ecfeff; border-color: #22d3ee; color: #0e7490; }

.reports-nav-tab.is-active {
    color: #fff;
    box-shadow: 0 4px 10px rgba(15, 23, 42, 0.12);
}
.reports-nav-tab.is-active:hover {
    filter: brightness(1.06);
    color: #fff;
}
.reports-nav-tab--indigo.is-active { background: #4f46e5; border-color: #4f46e5; }
.reports-nav-tab--violet.is-active { background: #7c3aed; border-color: #7c3aed; }
.reports-nav-tab--fuchsia.is-active { background: #c026d3; border-color: #c026d3; }
.reports-nav-tab--sky.is-active { background: #0284c7; border-color: #0284c7; }
.reports-nav-tab--amber.is-active { background: #d97706; border-color: #d97706; }
.reports-nav-tab--blue.is-active { background: #2563eb; border-color: #2563eb; }
.reports-nav-tab--emerald.is-active { background: #059669; border-color: #059669; }
.reports-nav-tab--cyan.is-active { background: #0891b2; border-color: #0891b2; }
</style>
@endpush
@endonce
@if($catalog !== [])
<div class="print:hidden {{ $wrapperClass ?? '' }}">
    <p class="text-xs font-medium text-gray-500 mb-1.5">เลือกประเภทรายงาน</p>
    <div class="inline-flex flex-wrap items-center gap-1.5 p-1.5 rounded-xl bg-slate-100 border border-slate-200 shadow-sm" role="navigation" aria-label="ประเภทรายงาน">
        @foreach($catalog as $i => $item)
            @php
                $prevKey = $i > 0 ? ($catalog[$i - 1]['category_key'] ?? '') : null;
                $currKey = $item['category_key'] ?? '';
                $showDivider = $i > 0 && $prevKey !== $currKey;
                $accent = $item['accent'] ?? 'blue';
                $isActive = $activeReportId !== null && $activeReportId === ($item['id'] ?? null);
                $label = $item['short_title'] ?? $item['title'];
            @endphp
            @if($showDivider)
                <span class="hidden sm:inline-block w-px h-7 bg-slate-300 mx-1" aria-hidden="true"></span>
            @endif
            <a href="{{ $item['href'] }}"
               title="{{ $item['title'] }}"
               aria-current="{{ $isActive ? 'page' : 'false' }}"
               class="reports-nav-tab reports-nav-tab--{{ $accent }}{{ $isActive ? ' is-active' : '' }}">
                <i class="fas {{ $item['icon'] }} text-xs"></i>
                {{ $label }}
            </a>
        @endforeach
    </div>
</div>
@endif
