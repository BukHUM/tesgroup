@extends('layouts.app')

@section('title', 'ความพึงพอใจการเก็บขน — TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">ความพึงพอใจการเก็บขน</h2>
        <p class="text-gray-600 text-sm">ติดตามแบบประเมินจากลูกค้า (โรงพยาบาล) หลังเช็คเอาท์ — คัดกรองตามช่วงวันที่ด้านล่าง</p>
    </div>

    {{-- สถิติหลัก — แถวเดียว 4 การ์ด --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        @php
            $surveyCards = [
                [
                    'status' => 'survey_pending',
                    'label' => 'รอประเมิน',
                    'value' => $surveyCounts['pending'],
                    'icon' => 'fas fa-star-half-alt',
                    'active' => 'border-amber-500 bg-amber-50/70',
                    'iconBg' => 'bg-amber-100 text-amber-600',
                    'desc' => 'เช็คเอาท์แล้ว ยังไม่มีคะแนน',
                    'link' => true,
                ],
                [
                    'status' => 'rated',
                    'label' => 'ประเมินแล้ว',
                    'value' => $surveyCounts['rated'],
                    'icon' => 'fas fa-star',
                    'active' => 'border-emerald-500 bg-emerald-50/70',
                    'iconBg' => 'bg-emerald-100 text-emerald-600',
                    'desc' => $summary['avg_score'] !== null ? 'ค่าเฉลี่ย '.$summary['avg_score'].'/5' : 'ยังไม่มีคะแนนในช่วงนี้',
                    'link' => true,
                ],
                [
                    'status' => 'survey_low',
                    'label' => 'คะแนนต่ำ (≤2)',
                    'value' => $surveyCounts['low'],
                    'icon' => 'fas fa-frown',
                    'active' => 'border-red-500 bg-red-50/70',
                    'iconBg' => 'bg-red-100 text-red-600',
                    'desc' => 'ต้องติดตาม / เปิดเคส feedback',
                    'link' => true,
                ],
                [
                    'status' => null,
                    'label' => 'อัตราตอบกลับ',
                    'value' => $summary['response_rate'] !== null ? $summary['response_rate'].'%' : '—',
                    'icon' => 'fas fa-percentage',
                    'active' => 'border-primary-500 bg-primary-50/70',
                    'iconBg' => 'bg-primary-100 text-primary-600',
                    'desc' => 'จาก '.number_format($summary['completed_count']).' รายการเช็คเอาท์',
                    'link' => false,
                ],
            ];
        @endphp
        @foreach($surveyCards as $card)
            @php
                $isActive = $card['status'] && $surveyStatus === $card['status'];
                $cardClasses = 'block bg-white rounded-lg border-2 p-4 shadow-sm transition-all '
                    .($isActive ? $card['active'] : 'border-gray-200')
                    .(($card['link'] ?? false) ? ' hover:shadow-md hover:border-gray-300' : '');
            @endphp
            @if($card['link'] ?? false)
                <a href="{{ route('collection-satisfaction.index', array_merge(request()->except('page'), [
                    'survey_status' => $card['status'],
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ])) }}" class="{{ $cardClasses }}">
            @else
                <div class="{{ $cardClasses }}">
            @endif
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-600">{{ $card['label'] }}</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1">{{ is_numeric($card['value']) ? number_format($card['value']) : $card['value'] }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ $card['desc'] }}</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 {{ $card['iconBg'] }}">
                        <i class="{{ $card['icon'] }}"></i>
                    </div>
                </div>
            @if($card['link'] ?? false)
                </a>
            @else
                </div>
            @endif
        @endforeach
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
        <form method="GET" action="{{ route('collection-satisfaction.index') }}" id="satisfactionFilterForm" class="p-4">
            <input type="hidden" name="survey_status" value="{{ $surveyStatus }}">
            <div class="grid grid-cols-1 gap-y-1 gap-x-3 lg:grid-cols-[minmax(9rem,10.5rem)_minmax(9rem,10.5rem)_minmax(0,1fr)_auto] lg:items-end">
                <div class="min-w-0 order-1">
                    <label class="block text-sm font-medium text-gray-700 mb-1">วันที่เริ่มต้น</label>
                    <div class="relative">
                        <input type="text"
                               id="start_date_display"
                               value="{{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/m/Y') : '' }}"
                               placeholder="dd/mm/yyyy"
                               class="w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               readonly>
                        <input type="hidden" name="start_date" id="start_date_hidden" value="{{ $startDate }}">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <i class="fas fa-calendar-alt text-gray-400"></i>
                        </div>
                    </div>
                </div>
                <div class="min-w-0 order-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">วันที่สิ้นสุด</label>
                    <div class="relative">
                        <input type="text"
                               id="end_date_display"
                               value="{{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d/m/Y') : '' }}"
                               placeholder="dd/mm/yyyy"
                               class="w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               readonly>
                        <input type="hidden" name="end_date" id="end_date_hidden" value="{{ $endDate }}">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <i class="fas fa-calendar-alt text-gray-400"></i>
                        </div>
                    </div>
                </div>
                <div class="min-w-0 order-3 lg:row-start-1 lg:col-start-3">
                    @include('partials.searchable-hospital-dropdown', [
                        'prefix' => 'filter_hospital',
                        'hiddenName' => 'hospital_id',
                        'hiddenId' => 'hospital_id',
                        'hospitals' => $hospitalsForDropdown,
                        'selectedId' => $request->input('hospital_id', ''),
                        'standalone' => true,
                        'required' => false,
                        'label' => 'โรงพยาบาล',
                        'labelClass' => 'block text-sm font-medium text-gray-700 mb-1',
                        'inputClass' => 'w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500',
                    ])
                </div>
                <p class="order-4 mt-0.5 text-xs text-gray-500 lg:order-none lg:col-start-3 lg:row-start-2 lg:-mt-0.5 lg:mb-1">
                    ทุกโรงพยาบาล — พิมพ์ค้นหาหรือคลิกเลือก (ล้าง = ทั้งหมด)
                </p>
                <div class="order-5 flex shrink-0 gap-2 lg:order-none lg:col-start-4 lg:row-start-1">
                    <button type="submit" class="min-w-[6rem] flex-1 whitespace-nowrap bg-primary-600 px-4 py-2 text-sm text-white rounded-lg transition-colors hover:bg-primary-700 lg:flex-none">
                        <i class="fas fa-search mr-1"></i>ค้นหา
                    </button>
                    <a href="{{ route('collection-satisfaction.export', request()->query()) }}"
                       class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                       title="Export รายการที่ประเมินแล้ว">
                        <i class="fas fa-file-csv text-emerald-600"></i>
                    </a>
                </div>
            </div>
        </form>
        <div class="px-4 py-3 bg-gray-50 border-t border-gray-100">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-gray-600">ตัวกรองด่วน:</span>
                @php
                    $quickFilters = [
                        ['label' => 'วันนี้', 'start' => now()->format('Y-m-d'), 'end' => now()->format('Y-m-d'), 'icon' => 'fas fa-calendar-day', 'iconColor' => 'text-blue-600'],
                        ['label' => 'เมื่อวาน', 'start' => now()->subDay()->format('Y-m-d'), 'end' => now()->subDay()->format('Y-m-d'), 'icon' => 'fas fa-calendar-minus', 'iconColor' => 'text-orange-600'],
                        ['label' => 'สัปดาห์นี้', 'start' => now()->startOfWeek()->format('Y-m-d'), 'end' => now()->endOfWeek()->format('Y-m-d'), 'icon' => 'fas fa-calendar-week', 'iconColor' => 'text-purple-600'],
                        ['label' => 'เดือนนี้', 'start' => now()->startOfMonth()->format('Y-m-d'), 'end' => now()->endOfMonth()->format('Y-m-d'), 'icon' => 'fas fa-calendar', 'iconColor' => 'text-indigo-600'],
                    ];
                @endphp
                @foreach($quickFilters as $filter)
                    @php $isActive = $startDate === $filter['start'] && $endDate === $filter['end']; @endphp
                    <button type="button"
                            onclick="setSatisfactionDateRange('{{ $filter['start'] }}', '{{ $filter['end'] }}')"
                            class="px-3 py-1 text-xs bg-white border border-gray-300 rounded-full hover:bg-gray-50 transition-colors {{ $isActive ? 'bg-primary-100 border-primary-300 text-primary-700' : 'text-gray-700' }}">
                        <i class="{{ $filter['icon'] }} mr-1 {{ $isActive ? 'text-primary-600' : $filter['iconColor'] }}"></i>
                        {{ $filter['label'] }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-x-auto">
        <div class="px-4 py-3 border-b border-gray-100">
            <h3 class="text-sm font-semibold text-gray-900">
                @if($isPendingView)
                    รายการรอประเมิน
                @elseif($surveyStatus === 'survey_low')
                    รายการคะแนนต่ำ
                @else
                    รายการที่ประเมินแล้ว
                @endif
                <span class="text-gray-500 font-normal">({{ number_format($rows->total()) }} รายการ)</span>
            </h3>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    @if($isPendingView)
                        <th class="px-4 py-3 text-left">วันที่เก็บขน</th>
                        <th class="px-4 py-3 text-left">รหัสงาน</th>
                        <th class="px-4 py-3 text-left">โรงพยาบาล</th>
                        <th class="px-4 py-3 text-left">พนักงานขับรถ</th>
                        <th class="px-4 py-3 text-left">เช็คเอาท์</th>
                        <th class="px-4 py-3 text-left">รายการ</th>
                    @else
                        <th class="px-4 py-3 text-left">วันที่ประเมิน</th>
                        <th class="px-4 py-3 text-left">รหัสงาน</th>
                        <th class="px-4 py-3 text-left">โรงพยาบาล</th>
                        <th class="px-4 py-3 text-left">พนักงานขับรถ</th>
                        <th class="px-4 py-3 text-left">คะแนน</th>
                        <th class="px-4 py-3 text-left">ความคิดเห็น</th>
                        <th class="px-4 py-3 text-left">รายการ</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($rows as $row)
                    @if($isPendingView)
                        @php $ref = \App\Support\TransactionRefNo::display($row->ref_no, (int) $row->transaction_id); @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($row->doc_date)->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $ref }}</td>
                            <td class="px-4 py-3">{{ $row->hospital_name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $row->driver_name ?? '—' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ $row->completed_at ? \Carbon\Carbon::parse($row->completed_at)->format('d/m/Y H:i') : '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('transactions.show', $row->transaction_id) }}" class="text-primary-600 hover:underline">ดูรายการ</a>
                            </td>
                        </tr>
                    @else
                        @php
                            $ref = \App\Support\TransactionRefNo::display($row->ref_no, (int) $row->transaction_id);
                            $badge = \App\Support\TransactionSurveyStatus::scoreBadgeClass((int) $row->score);
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap">{{ $row->submitted_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $ref }}</td>
                            <td class="px-4 py-3">{{ $row->hospital_name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $row->driver_name ?? '—' }}</td>
                            <td class="px-4 py-3"><span class="{{ $badge }}">{{ $row->score }}/5</span></td>
                            <td class="px-4 py-3 max-w-xs truncate" title="{{ $row->comment }}">{{ $row->comment ?: '—' }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('transactions.show', $row->transaction_id) }}" class="text-primary-600 hover:underline">ดูรายการ</a>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="{{ $isPendingView ? 6 : 7 }}" class="px-4 py-8 text-center text-gray-500">
                            ไม่มีข้อมูลในช่วงที่เลือก
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @if($rows->hasPages())
            <div class="px-4 py-3 border-t border-gray-100">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
.flatpickr-input { cursor: pointer; }
.flatpickr-calendar {
    font-family: inherit;
    border-radius: 0.5rem;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}
.flatpickr-day.selected { background: #3b82f6; border-color: #3b82f6; }
.flatpickr-day.today { border-color: #3b82f6; }
.flatpickr-day.today:hover { background: #3b82f6; color: white; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
let satisfactionStartPicker;
let satisfactionEndPicker;

document.addEventListener('DOMContentLoaded', function () {
    const dateConfig = {
        dateFormat: 'd/m/Y',
        allowInput: true,
        clickOpens: true,
        onChange: function (selectedDates, dateStr, instance) {
            const hiddenInput = instance.element.nextElementSibling;
            hiddenInput.value = selectedDates.length > 0
                ? instance.formatDate(selectedDates[0], 'Y-m-d')
                : '';
        },
    };

    const startEl = document.getElementById('start_date_display');
    const endEl = document.getElementById('end_date_display');
    if (startEl) satisfactionStartPicker = flatpickr(startEl, dateConfig);
    if (endEl) satisfactionEndPicker = flatpickr(endEl, dateConfig);
});

function setSatisfactionDateRange(startDate, endDate) {
    if (satisfactionStartPicker) {
        satisfactionStartPicker.setDate(startDate, true);
    } else {
        document.getElementById('start_date_hidden').value = startDate;
    }
    if (satisfactionEndPicker) {
        satisfactionEndPicker.setDate(endDate, true);
    } else {
        document.getElementById('end_date_hidden').value = endDate;
    }
    document.getElementById('satisfactionFilterForm').submit();
}
</script>
@include('partials.bind-searchable-hospital-filter-script', [
    'prefix' => 'filter_hospital',
    'hiddenId' => 'hospital_id',
    'hospitals' => $hospitalsForDropdown,
])
@endpush
