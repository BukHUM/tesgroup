@php
    $r = $collectionReport;
    $totals = $r['totals'];
    $isDaily = ($r['view'] ?? 'month') === 'day';
    $periodLabel = $isDaily ? 'วันที่' : 'เดือน';
    $displayRows = $isDaily
        ? array_values(array_filter($r['rows'], fn ($row) => $row['total_jobs'] > 0
            || $row['tank_weight'] > 0
            || $row['waste_weight'] > 0
            || $row['total_weight'] > 0))
        : $r['rows'];
@endphp

@component('partials.show-section', [
    'id' => 'show-collection-stats',
    'title' => 'สถิติการเก็บขน',
    'icon' => 'fas fa-chart-column',
    'accent' => 'primary',
])
    @include('hospitals.partials.show-stats-filter', compact('hospital', 'statsFilter'))

    <div class="mt-4 flex flex-wrap items-start justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50/50 px-4 py-3 text-xs text-gray-600">
        <div>
            <p class="font-medium text-gray-700">{{ $r['range_label'] }}</p>
            <p class="mt-1">น้ำหนักถัง = น้ำหนักถังเปล่าที่บันทึกจากมือถือ · น้ำหนักมูลฝอย = น้ำหนักขยะสุทธิหลังหักถัง · รวม = น้ำหนักก่อนหักถัง</p>
        </div>
        <div class="rounded-md bg-white px-3 py-2 ring-1 ring-gray-200">
            <span class="font-medium text-gray-700">ถังที่ผูกกับ รพ.</span>
            <span class="ml-1 text-gray-600">{{ $linkedTanks['label'] }}</span>
        </div>
    </div>

    <div class="mt-5 overflow-hidden rounded-xl border border-gray-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $periodLabel }}</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">งาน</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">เสร็จแล้ว</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">น้ำหนักถัง (กก.)</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">น้ำหนักมูลฝอย (กก.)</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">รวม (กก.)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($displayRows as $row)
                        <tr class="hover:bg-gray-50/80">
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">{{ $row['label'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-700">{{ number_format($row['total_jobs']) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-emerald-700">{{ number_format($row['completed_jobs']) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-700">
                                {{ $row['tank_weight'] > 0 ? number_format($row['tank_weight'], 2) : '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-700">
                                {{ $row['waste_weight'] > 0 ? number_format($row['waste_weight'], 2) : '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums font-medium text-gray-900">
                                {{ $row['total_weight'] > 0 ? number_format($row['total_weight'], 2) : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">ยังไม่มีข้อมูลการเก็บขนในช่วงเวลาที่เลือก</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($displayRows) > 0 && $totals['total_jobs'] > 0)
                    <tfoot class="bg-gray-50 font-semibold text-gray-900">
                        <tr>
                            <td class="px-4 py-3">รวม</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($totals['total_jobs']) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-emerald-700">{{ number_format($totals['completed_jobs']) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $totals['tank_weight'] > 0 ? number_format($totals['tank_weight'], 2) : '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $totals['waste_weight'] > 0 ? number_format($totals['waste_weight'], 2) : '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $totals['total_weight'] > 0 ? number_format($totals['total_weight'], 2) : '—' }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        @if($isDaily)
            <p class="border-t border-gray-100 bg-gray-50 px-4 py-2 text-xs text-gray-500">มุมมองรายวันแสดงเฉพาะวันที่มีงานหรือมีน้ำหนักบันทึกแล้ว</p>
        @endif
    </div>
@endcomponent

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dateConfig = {
        dateFormat: 'd/m/Y',
        allowInput: true,
        clickOpens: true,
        onChange: function (selectedDates, dateStr, instance) {
            const hidden = instance.element.nextElementSibling;
            if (hidden) {
                hidden.value = selectedDates.length > 0
                    ? selectedDates[0].toISOString().split('T')[0]
                    : '';
            }
        },
    };

    const startEl = document.getElementById('hospital_stats_start_display');
    const endEl = document.getElementById('hospital_stats_end_display');
    if (startEl) flatpickr(startEl, dateConfig);
    if (endEl) flatpickr(endEl, dateConfig);
});
</script>
@endpush
