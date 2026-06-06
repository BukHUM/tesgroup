@php
    $period = $statsFilter['period'] ?? '6m';
    $view = $statsFilter['view'] ?? 'month';
    $linkParams = function (string $periodKey, ?string $viewKey = null) use ($period, $view, $statsFilter) {
        $params = array_merge(request()->except(['period', 'view', 'start_date', 'end_date', 'page']), [
            'period' => $periodKey,
            'view' => $viewKey ?? $view,
        ]);
        if ($periodKey === 'custom' && filled($statsFilter['start_date'] ?? null) && filled($statsFilter['end_date'] ?? null)) {
            $params['start_date'] = $statsFilter['start_date'];
            $params['end_date'] = $statsFilter['end_date'];
        }

        return $params;
    };
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-2">
        @foreach([
            'this_month' => 'เดือนนี้',
            'this_year' => 'ปีนี้',
            '3m' => '3 เดือน',
            '6m' => '6 เดือน',
            '12m' => '12 เดือน',
            'custom' => 'กำหนดเอง',
        ] as $key => $label)
            <a href="{{ route('hospitals.show', array_merge(['hospital' => $hospital->id], $linkParams($key))) }}#show-collection-stats"
               class="rounded-lg border px-3 py-1.5 text-xs font-medium transition-colors {{ $period === $key ? 'border-primary-600 bg-primary-600 text-white shadow-sm' : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300 hover:text-gray-900' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div id="hospital-stats-custom-range" class="{{ $period === 'custom' ? '' : 'hidden' }} rounded-xl border border-gray-200 bg-gray-50/50 p-4">
        <form method="GET" action="{{ route('hospitals.show', $hospital) }}#show-collection-stats" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(9rem,10.5rem)_minmax(9rem,10.5rem)_auto] lg:items-end">
            <input type="hidden" name="period" value="custom">
            <input type="hidden" name="view" value="{{ $view }}">
            @foreach(request()->except(['period', 'view', 'start_date', 'end_date', 'page']) as $name => $value)
                @if(is_array($value))
                    @foreach($value as $item)
                        <input type="hidden" name="{{ $name }}[]" value="{{ $item }}">
                    @endforeach
                @else
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endif
            @endforeach
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">วันที่เริ่มต้น</label>
                <div class="relative">
                    <input type="text" id="hospital_stats_start_display"
                           value="{{ $statsFilter['start_date'] ? \Carbon\Carbon::parse($statsFilter['start_date'])->format('d/m/Y') : '' }}"
                           placeholder="dd/mm/yyyy" readonly
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 pr-10 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                    <input type="hidden" name="start_date" id="hospital_stats_start_hidden" value="{{ $statsFilter['start_date'] ?? '' }}">
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                        <i class="fas fa-calendar-alt text-gray-400"></i>
                    </div>
                </div>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600">วันที่สิ้นสุด</label>
                <div class="relative">
                    <input type="text" id="hospital_stats_end_display"
                           value="{{ $statsFilter['end_date'] ? \Carbon\Carbon::parse($statsFilter['end_date'])->format('d/m/Y') : '' }}"
                           placeholder="dd/mm/yyyy" readonly
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 pr-10 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                    <input type="hidden" name="end_date" id="hospital_stats_end_hidden" value="{{ $statsFilter['end_date'] ?? '' }}">
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                        <i class="fas fa-calendar-alt text-gray-400"></i>
                    </div>
                </div>
            </div>
            <div>
                <button type="submit"
                        class="inline-flex w-full items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 sm:w-auto">
                    <i class="fas fa-filter mr-1.5"></i>ใช้ช่วงวันที่
                </button>
            </div>
        </form>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-medium text-gray-500">มุมมองตาราง:</span>
        @foreach(['month' => 'รายเดือน', 'day' => 'รายวัน'] as $viewKey => $viewLabel)
            <a href="{{ route('hospitals.show', array_merge(['hospital' => $hospital->id], $linkParams($period, $viewKey))) }}#show-collection-stats"
               class="rounded-lg border px-3 py-1.5 text-xs font-medium transition-colors {{ $view === $viewKey ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300' }}">
                {{ $viewLabel }}
            </a>
        @endforeach
    </div>
</div>
