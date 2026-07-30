@extends('layouts.app')

@section('title', 'ความพึงพอใจการเก็บขน — TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-1">ความพึงพอใจการเก็บขน</h2>
            <p class="text-gray-600 text-sm">ติดตามแบบประเมินจากลูกค้า (โรงพยาบาล) หลังเช็คเอาท์</p>
            @include('partials.reports-nav-bar', [
                'catalog' => $catalog ?? [],
                'activeReportId' => $activeReportId ?? 'satisfaction',
                'wrapperClass' => 'mt-3',
            ])
        </div>
        <a href="{{ route('reports.index') }}" class="inline-flex items-center rounded-lg bg-gray-600 px-4 py-2 text-sm text-white hover:bg-gray-700">
            <i class="fas fa-arrow-left mr-2"></i>กลับเมนูรายงาน
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
        <form method="GET" action="{{ route('collection-satisfaction.index') }}" id="satisfactionFilterForm" class="p-5 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    @include('partials.flatpickr-date-field', [
                        'name' => 'start_date',
                        'id' => 'start_date_hidden',
                        'displayId' => 'start_date_display',
                        'value' => $startDate,
                        'label' => 'วันที่เริ่มต้น',
                        'inputClass' => 'w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500',
                    ])
                </div>
                <div>
                    @include('partials.flatpickr-date-field', [
                        'name' => 'end_date',
                        'id' => 'end_date_hidden',
                        'displayId' => 'end_date_display',
                        'value' => $endDate,
                        'label' => 'วันที่สิ้นสุด',
                        'inputClass' => 'w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500',
                    ])
                </div>
                <div>
                    <label for="survey_status" class="block text-sm font-medium text-gray-700 mb-1">สถานะประเมิน</label>
                    <select id="survey_status" name="survey_status"
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="rated" @selected($surveyStatus === 'rated')>
                            ประเมินแล้ว ({{ number_format($surveyCounts['rated']) }})
                        </option>
                        <option value="survey_pending" @selected($surveyStatus === 'survey_pending')>
                            รอประเมิน ({{ number_format($surveyCounts['pending']) }})
                        </option>
                        <option value="survey_low" @selected($surveyStatus === 'survey_low')>
                            คะแนนต่ำ ≤2 ({{ number_format($surveyCounts['low']) }})
                        </option>
                    </select>
                </div>
                <div>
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
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm text-white transition-colors hover:bg-primary-700">
                    <i class="fas fa-search mr-2"></i>เรียกรายงาน
                </button>
                @if($summary['avg_score'] !== null || $summary['response_rate'] !== null)
                    <p class="text-xs text-gray-500">
                        @if($summary['avg_score'] !== null)
                            ค่าเฉลี่ย {{ $summary['avg_score'] }}/5
                        @endif
                        @if($summary['avg_score'] !== null && $summary['response_rate'] !== null)
                            ·
                        @endif
                        @if($summary['response_rate'] !== null)
                            อัตราตอบกลับ {{ $summary['response_rate'] }}%
                        @endif
                    </p>
                @endif
            </div>
        </form>
        <div class="px-5 py-3 bg-gray-50 border-t border-gray-100">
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

@include('partials.flatpickr-dmy-assets')

@push('scripts')
<script>
function setSatisfactionDateRange(startDate, endDate) {
    const startEl = document.getElementById('start_date_display');
    const endEl = document.getElementById('end_date_display');
    if (startEl && startEl._flatpickr) {
        startEl._flatpickr.setDate(startDate, true);
    } else {
        document.getElementById('start_date_hidden').value = startDate;
    }
    if (endEl && endEl._flatpickr) {
        endEl._flatpickr.setDate(endDate, true);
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
