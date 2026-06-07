@php
    $ops = $operations ?? ['summary' => [], 'routes' => [], 'urgent' => []];
    $summary = $ops['summary'];
@endphp

<div class="tes-card bg-white p-4 mb-6 flex flex-wrap gap-4 items-center">
    <span class="text-sm text-gray-600">สรุปวันนี้ (สายที่รับผิดชอบ):</span>
    <span class="text-sm"><strong>{{ ($summary['pending'] ?? 0) + ($summary['in_transit'] ?? 0) + ($summary['en_route_factory'] ?? 0) + ($summary['completed'] ?? 0) }}</strong> ทั้งหมด</span>
    <span class="text-sm text-success-600"><strong>{{ $summary['completed'] ?? 0 }}</strong> เสร็จ</span>
    <span class="text-sm text-error-600"><strong>{{ $summary['overdue'] ?? 0 }}</strong> ค้าง</span>
</div>

@if(empty($ops['routes']))
    <div class="tes-card bg-white p-8 text-center text-gray-500">
        <i class="fas fa-route text-3xl mb-3 text-gray-300"></i>
        <p>ยังไม่มีสายงานที่มอบให้บัญชีนี้ — ตั้งค่าที่หน้าแก้ไขพนักงาน</p>
    </div>
@else
    <div class="space-y-4 mb-8">
        @foreach($ops['routes'] as $panel)
            @php $s = $panel['stats']; @endphp
            <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-lg font-semibold text-gray-900">{{ $panel['label'] }}</h3>
                    <a href="{{ $panel['transactions_url'] }}" class="text-sm text-primary-600 hover:underline">ดูรายการวันนี้</a>
                </div>
                <div class="p-5 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    <div class="text-center p-3 rounded-lg bg-gray-50">
                        <p class="text-xs text-gray-500">ทั้งหมด</p>
                        <p class="text-xl font-bold text-gray-900">{{ $s['total'] }}</p>
                    </div>
                    <div class="text-center p-3 rounded-lg bg-amber-50">
                        <p class="text-xs text-amber-700">รอ</p>
                        <p class="text-xl font-bold text-amber-800">{{ $s['pending'] }}</p>
                    </div>
                    <div class="text-center p-3 rounded-lg bg-blue-50">
                        <p class="text-xs text-blue-700">กำลังขน</p>
                        <p class="text-xl font-bold text-blue-800">{{ $s['in_transit'] }}</p>
                    </div>
                    <div class="text-center p-3 rounded-lg bg-orange-50">
                        <p class="text-xs text-orange-700">รอลงโรงกำจัด</p>
                        <p class="text-xl font-bold text-orange-800">{{ $s['en_route_factory'] }}</p>
                    </div>
                    <div class="text-center p-3 rounded-lg bg-green-50">
                        <p class="text-xs text-green-700">รับแล้ว</p>
                        <p class="text-xl font-bold text-green-800">{{ $s['completed'] }}</p>
                    </div>
                    <div class="text-center p-3 rounded-lg bg-red-50">
                        <p class="text-xs text-red-700">ค้าง</p>
                        <p class="text-xl font-bold text-red-800">{{ $s['overdue'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

@if(!empty($ops['urgent']))
    <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-5 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">งานค้างเร่งด่วน</h3>
        </div>
        <div class="p-5 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 border-b">
                        <th class="pb-2 pr-4">วันที่</th>
                        <th class="pb-2 pr-4">รหัส</th>
                        <th class="pb-2">โรงพยาบาล</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ops['urgent'] as $row)
                        <tr class="border-b border-gray-50">
                            <td class="py-2 pr-4">@date($row->doc_date)</td>
                            <td class="py-2 pr-4 font-mono text-xs">{{ $row->ref_no }}</td>
                            <td class="py-2">{{ $row->hospital_name }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
