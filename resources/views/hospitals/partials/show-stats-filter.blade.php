@php
    $period = $statsFilter['period'] ?? '6m';
    $view = $statsFilter['view'] ?? 'month';
    $linkParams = function (string $periodKey, ?string $viewKey = null) use ($view) {
        return array_merge(request()->except(['period', 'view', 'start_date', 'end_date', 'page']), [
            'period' => $periodKey,
            'view' => $viewKey ?? $view,
        ]);
    };
@endphp

<div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @foreach([
                'this_month' => 'เดือนนี้',
                'this_year' => 'ปีนี้',
                '3m' => '3 เดือน',
                '6m' => '6 เดือน',
                '12m' => '12 เดือน',
            ] as $key => $label)
                <a href="{{ route('hospitals.show', array_merge(['hospital' => $hospital->id], $linkParams($key))) }}#show-collection-stats"
                   class="rounded-lg border px-3 py-1.5 text-xs font-medium transition-colors {{ $period === $key ? 'border-primary-600 bg-primary-600 text-white shadow-sm' : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300 hover:text-gray-900' }}">
                    {{ $label }}
                </a>
            @endforeach
            @if($period === 'custom')
                <span class="rounded-lg border border-dashed border-primary-300 bg-primary-50 px-3 py-1.5 text-xs font-medium text-primary-700">
                    ช่วงกำหนดเอง
                </span>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2 sm:ml-auto">
            <span class="text-xs font-medium text-gray-500">มุมมองกราฟ:</span>
            @foreach(['month' => 'รายเดือน', 'day' => 'รายวัน'] as $viewKey => $viewLabel)
                <a href="{{ route('hospitals.show', array_merge(['hospital' => $hospital->id], $linkParams($period, $viewKey)) + ($period === 'custom' ? ['start_date' => $statsFilter['start_date'], 'end_date' => $statsFilter['end_date']] : [])) }}#show-collection-stats"
                   class="rounded-lg border px-3 py-1.5 text-xs font-medium transition-colors {{ $view === $viewKey ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300' }}">
                    {{ $viewLabel }}
                </a>
            @endforeach
        </div>
    </div>

    <form method="GET" action="{{ route('hospitals.show', $hospital) }}#show-collection-stats"
          class="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-gray-50/50 p-3">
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
        <div class="min-w-[9.5rem] flex-1 sm:flex-none">
            <label class="mb-1 block text-xs font-medium text-gray-600">วันที่เริ่มต้น</label>
            <div class="relative">
                <input type="text" id="hospital_stats_start_display"
                       value="{{ $statsFilter['start_date'] ? \Carbon\Carbon::parse($statsFilter['start_date'])->format('d/m/Y') : '' }}"
                       placeholder="dd/mm/yyyy" readonly
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 pr-10 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                <input type="hidden" name="start_date" id="hospital_stats_start_hidden" value="{{ $statsFilter['start_date'] ?? '' }}">
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                    <i class="fas fa-calendar-alt text-gray-400"></i>
                </div>
            </div>
        </div>
        <div class="min-w-[9.5rem] flex-1 sm:flex-none">
            <label class="mb-1 block text-xs font-medium text-gray-600">วันที่สิ้นสุด</label>
            <div class="relative">
                <input type="text" id="hospital_stats_end_display"
                       value="{{ $statsFilter['end_date'] ? \Carbon\Carbon::parse($statsFilter['end_date'])->format('d/m/Y') : '' }}"
                       placeholder="dd/mm/yyyy" readonly
                       class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 pr-10 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                <input type="hidden" name="end_date" id="hospital_stats_end_hidden" value="{{ $statsFilter['end_date'] ?? '' }}">
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                    <i class="fas fa-calendar-alt text-gray-400"></i>
                </div>
            </div>
        </div>
        <button type="submit"
                class="inline-flex w-full items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700 sm:w-auto {{ $period === 'custom' ? 'ring-2 ring-primary-300' : '' }}">
            <i class="fas fa-chart-column mr-1.5"></i>แสดงสถิติ
        </button>
    </form>
</div>
