@extends('layouts.app')

@section('title', 'เครื่องมือสคริปต์ - TES Group')

@section('content')
@php
    $accentMap = [
        'teal' => [
            'chip' => 'border-teal-200 bg-teal-50 text-teal-800 hover:bg-teal-100 data-[active=true]:bg-teal-600 data-[active=true]:border-teal-600 data-[active=true]:text-white',
            'icon' => 'bg-teal-100 text-teal-700',
            'bar' => 'bg-teal-500',
            'btn' => 'bg-teal-600 hover:bg-teal-700',
        ],
        'sky' => [
            'chip' => 'border-sky-200 bg-sky-50 text-sky-800 hover:bg-sky-100 data-[active=true]:bg-sky-600 data-[active=true]:border-sky-600 data-[active=true]:text-white',
            'icon' => 'bg-sky-100 text-sky-700',
            'bar' => 'bg-sky-500',
            'btn' => 'bg-sky-600 hover:bg-sky-700',
        ],
        'indigo' => [
            'chip' => 'border-indigo-200 bg-indigo-50 text-indigo-800 hover:bg-indigo-100 data-[active=true]:bg-indigo-600 data-[active=true]:border-indigo-600 data-[active=true]:text-white',
            'icon' => 'bg-indigo-100 text-indigo-700',
            'bar' => 'bg-indigo-500',
            'btn' => 'bg-indigo-600 hover:bg-indigo-700',
        ],
        'violet' => [
            'chip' => 'border-violet-200 bg-violet-50 text-violet-800 hover:bg-violet-100 data-[active=true]:bg-violet-600 data-[active=true]:border-violet-600 data-[active=true]:text-white',
            'icon' => 'bg-violet-100 text-violet-700',
            'bar' => 'bg-violet-500',
            'btn' => 'bg-violet-600 hover:bg-violet-700',
        ],
        'rose' => [
            'chip' => 'border-rose-200 bg-rose-50 text-rose-800 hover:bg-rose-100 data-[active=true]:bg-rose-600 data-[active=true]:border-rose-600 data-[active=true]:text-white',
            'icon' => 'bg-rose-100 text-rose-700',
            'bar' => 'bg-rose-500',
            'btn' => 'bg-rose-600 hover:bg-rose-700',
        ],
        'slate' => [
            'chip' => 'border-slate-200 bg-slate-50 text-slate-800 hover:bg-slate-100 data-[active=true]:bg-slate-700 data-[active=true]:border-slate-700 data-[active=true]:text-white',
            'icon' => 'bg-slate-100 text-slate-700',
            'bar' => 'bg-slate-500',
            'btn' => 'bg-slate-700 hover:bg-slate-800',
        ],
    ];

    $visibleGroups = collect($grouped)->filter(fn ($g) => count($g['scripts']) > 0);
    $totalScripts = $visibleGroups->sum(fn ($g) => count($g['scripts']));
@endphp

<div class="p-6" id="scriptsToolsPage">
    <div class="tes-page-header mb-4">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">เครื่องมือสคริปต์</h2>
        <p class="text-gray-600">แยกตามประเภทงาน — ค้นหาหรือเลือกหมวดด้านล่าง แล้วเปิดเครื่องมือ (แนะนำ Dry run ก่อนทุกครั้ง)</p>
    </div>

    <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
        <div class="flex gap-3">
            <i class="fas fa-shield-halved mt-0.5 text-amber-600" aria-hidden="true"></i>
            <div>
                <p class="font-medium">มีผลต่อข้อมูลจริง</p>
                <p class="mt-0.5 text-amber-900/90">ควรกด <strong>Dry run</strong> ตรวจสอบก่อน แล้วจึงรันจริง · CLI อยู่ในโฟลเดอร์ <code class="rounded bg-amber-100 px-1">scripts/</code> หรือใช้ Artisan ตามการ์ด</p>
            </div>
        </div>
    </div>

    @if($totalScripts > 0)
        <div class="mb-6 sticky top-0 z-20 -mx-2 px-2 py-3 bg-gray-50/95 backdrop-blur-sm border-b border-gray-200/80">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="relative flex-1 max-w-xl">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm" aria-hidden="true"></i>
                    <input type="search"
                           id="scriptSearch"
                           placeholder="ค้นหาชื่อสคริปต์ คำสั่ง หรือคำอธิบาย…"
                           class="w-full rounded-lg border border-gray-300 bg-white py-2.5 pl-9 pr-3 text-sm text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:ring-primary-500"
                           autocomplete="off">
                </div>
                <p id="scriptFilterHint" class="text-xs text-gray-500 shrink-0">ทั้งหมด {{ $totalScripts }} เครื่องมือ</p>
            </div>

            <div class="mt-3 flex flex-wrap gap-2" role="tablist" aria-label="หมวดสคริปต์">
                <button type="button"
                        class="script-cat-chip inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors border-primary-200 bg-primary-50 text-primary-800 data-[active=true]:bg-primary-600 data-[active=true]:border-primary-600 data-[active=true]:text-white"
                        data-group="all"
                        data-active="true"
                        aria-pressed="true">
                    <i class="fas fa-layer-group" aria-hidden="true"></i>
                    ทั้งหมด
                    <span class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px] tabular-nums">{{ $totalScripts }}</span>
                </button>
                @foreach($visibleGroups as $groupKey => $group)
                    @php
                        $accent = $accentMap[$group['meta']['accent'] ?? 'slate'] ?? $accentMap['slate'];
                        $count = count($group['scripts']);
                    @endphp
                    <button type="button"
                            class="script-cat-chip inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors {{ $accent['chip'] }}"
                            data-group="{{ $groupKey }}"
                            data-active="false"
                            aria-pressed="false">
                        <i class="fas {{ $group['meta']['icon'] ?? 'fa-terminal' }}" aria-hidden="true"></i>
                        {{ $group['meta']['label'] ?? $groupKey }}
                        <span class="rounded-full bg-black/10 px-1.5 py-0.5 text-[10px] tabular-nums">{{ $count }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div id="scriptSections" class="space-y-8">
            @foreach($visibleGroups as $groupKey => $group)
                @php
                    $accent = $accentMap[$group['meta']['accent'] ?? 'slate'] ?? $accentMap['slate'];
                @endphp
                <section class="script-group scroll-mt-28"
                         id="script-group-{{ $groupKey }}"
                         data-group="{{ $groupKey }}">
                    <div class="flex items-start gap-3 mb-4">
                        <div class="w-11 h-11 rounded-xl {{ $accent['icon'] }} flex items-center justify-center shrink-0 shadow-sm">
                            <i class="fas {{ $group['meta']['icon'] ?? 'fa-terminal' }} text-lg" aria-hidden="true"></i>
                        </div>
                        <div class="min-w-0 pt-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-lg font-semibold text-gray-900">{{ $group['meta']['label'] ?? $groupKey }}</h3>
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 tabular-nums">
                                    {{ count($group['scripts']) }} รายการ
                                </span>
                            </div>
                            @if(!empty($group['meta']['description']))
                                <p class="text-sm text-gray-500 mt-0.5">{{ $group['meta']['description'] }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        @foreach($group['scripts'] as $script)
                            @php
                                $danger = $script['danger_level'] ?? 'low';
                                $badge = match ($danger) {
                                    'high' => ['bg-red-100 text-red-800 border-red-200', 'fa-triangle-exclamation', 'อันตรายสูง'],
                                    'medium' => ['bg-amber-100 text-amber-900 border-amber-200', 'fa-circle-exclamation', 'ระวัง'],
                                    default => ['bg-gray-100 text-gray-700 border-gray-200', 'fa-circle-info', 'ทั่วไป'],
                                };
                                $searchBlob = mb_strtolower(implode(' ', array_filter([
                                    $script['title'] ?? '',
                                    $script['description'] ?? '',
                                    $script['command'] ?? '',
                                    $script['cli_hint'] ?? '',
                                    $script['slug'] ?? '',
                                    $group['meta']['label'] ?? '',
                                ])));
                            @endphp
                            <article class="script-card group relative bg-white rounded-xl border border-gray-200 shadow-sm hover:shadow-md hover:border-gray-300 transition-all flex flex-col overflow-hidden"
                                     data-group="{{ $groupKey }}"
                                     data-search="{{ e($searchBlob) }}">
                                <div class="h-1 {{ $accent['bar'] }}" aria-hidden="true"></div>
                                <div class="p-5 flex flex-col flex-1">
                                    <div class="flex items-start justify-between gap-2 mb-3">
                                        <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-semibold {{ $badge[0] }}">
                                            <i class="fas {{ $badge[1] }} text-[10px]" aria-hidden="true"></i>
                                            {{ $badge[2] }}
                                        </span>
                                        <code class="text-[11px] text-gray-400 truncate max-w-[45%]" title="{{ $script['command'] ?? '' }}">{{ $script['command'] ?? '' }}</code>
                                    </div>

                                    <h4 class="text-base font-semibold text-gray-900 mb-2 leading-snug">{{ $script['title'] }}</h4>
                                    <p class="text-sm text-gray-600 flex-1 mb-4 leading-relaxed">{{ $script['description'] }}</p>

                                    @if(!empty($script['cli_hint']))
                                        <div class="mb-4 rounded-lg bg-gray-50 border border-gray-100 px-2.5 py-2">
                                            <p class="text-[11px] font-mono text-gray-500 break-all leading-relaxed">{{ $script['cli_hint'] }}</p>
                                        </div>
                                    @endif

                                    <a href="{{ route('settings.scripts.show', $script['slug']) }}"
                                       class="inline-flex items-center justify-center gap-2 rounded-lg {{ $accent['btn'] }} text-white text-sm font-medium px-3 py-2.5 mt-auto transition-colors">
                                        เปิดเครื่องมือ
                                        <i class="fas fa-arrow-right text-xs opacity-90" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <div id="scriptEmptyFilter" class="hidden bg-white rounded-xl border border-dashed border-gray-300 p-12 text-center text-gray-500">
            <i class="fas fa-search text-3xl text-gray-300 mb-3" aria-hidden="true"></i>
            <p class="font-medium text-gray-700">ไม่พบสคริปต์ที่ตรงเงื่อนไข</p>
            <p class="text-sm mt-1">ลองเปลี่ยนคำค้นหา หรือเลือกหมวดอื่น</p>
            <button type="button" id="scriptResetFilter" class="mt-4 inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                <i class="fas fa-rotate-left" aria-hidden="true"></i>
                แสดงทั้งหมด
            </button>
        </div>
    @else
        <div class="bg-white rounded-xl border border-gray-200 p-12 text-center text-gray-500">
            <i class="fas fa-terminal text-4xl text-gray-300 mb-3" aria-hidden="true"></i>
            <p>ยังไม่มีสคริปต์ที่ลงทะเบียน — เพิ่มใน <code class="bg-gray-100 px-1 rounded">config/console_scripts.php</code></p>
        </div>
    @endif
</div>

@push('scripts')
<script>
(function () {
    const page = document.getElementById('scriptsToolsPage');
    if (!page) return;

    const searchInput = document.getElementById('scriptSearch');
    const hint = document.getElementById('scriptFilterHint');
    const emptyEl = document.getElementById('scriptEmptyFilter');
    const chips = Array.from(page.querySelectorAll('.script-cat-chip'));
    const cards = Array.from(page.querySelectorAll('.script-card'));
    const groups = Array.from(page.querySelectorAll('.script-group'));
    let activeGroup = 'all';

    function normalize(text) {
        return (text || '').toString().toLowerCase().trim();
    }

    function applyFilters() {
        const q = normalize(searchInput?.value || '');
        let visible = 0;

        cards.forEach(function (card) {
            const groupOk = activeGroup === 'all' || card.getAttribute('data-group') === activeGroup;
            const searchOk = !q || (card.getAttribute('data-search') || '').indexOf(q) !== -1;
            const show = groupOk && searchOk;
            card.classList.toggle('hidden', !show);
            if (show) visible += 1;
        });

        groups.forEach(function (section) {
            const hasCard = section.querySelector('.script-card:not(.hidden)');
            section.classList.toggle('hidden', !hasCard);
        });

        if (emptyEl) {
            emptyEl.classList.toggle('hidden', visible > 0);
        }
        if (hint) {
            if (activeGroup === 'all' && !q) {
                hint.textContent = 'ทั้งหมด {{ $totalScripts }} เครื่องมือ';
            } else {
                hint.textContent = 'แสดง ' + visible + ' จาก {{ $totalScripts }} เครื่องมือ';
            }
        }
    }

    function setActiveChip(group) {
        activeGroup = group;
        chips.forEach(function (chip) {
            const active = chip.getAttribute('data-group') === group;
            chip.setAttribute('data-active', active ? 'true' : 'false');
            chip.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        applyFilters();
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            setActiveChip(chip.getAttribute('data-group') || 'all');
        });
    });

    searchInput?.addEventListener('input', applyFilters);
    document.getElementById('scriptResetFilter')?.addEventListener('click', function () {
        if (searchInput) searchInput.value = '';
        setActiveChip('all');
    });
})();
</script>
@endpush
@endsection
