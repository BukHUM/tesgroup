@include('dashboard.partials.kpi-cards')

@include('dashboard.partials.pending-device-registration')

@if(!empty($admin_routes))
    <div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
        <div class="p-5 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">สรุปทุกสายงาน (วันนี้)</h3>
        </div>
        <div class="p-5 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500 border-b">
                        <th class="pb-2 pr-4">สายงาน</th>
                        <th class="pb-2 pr-3 text-center">ทั้งหมด</th>
                        <th class="pb-2 pr-3 text-center">รอ</th>
                        <th class="pb-2 pr-3 text-center">กำลังขน</th>
                        <th class="pb-2 pr-3 text-center">รอลงโรงกำจัด</th>
                        <th class="pb-2 pr-3 text-center">เสร็จ</th>
                        <th class="pb-2 text-center">ค้าง</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($admin_routes as $panel)
                        @php $s = $panel['stats']; @endphp
                        <tr class="border-b border-gray-50">
                            <td class="py-2 pr-4">
                                <a href="{{ $panel['transactions_url'] }}" class="text-primary-600 hover:underline">{{ $panel['label'] }}</a>
                            </td>
                            <td class="py-2 pr-3 text-center font-medium">{{ $s['total'] }}</td>
                            <td class="py-2 pr-3 text-center">{{ $s['pending'] }}</td>
                            <td class="py-2 pr-3 text-center">{{ $s['in_transit'] }}</td>
                            <td class="py-2 pr-3 text-center">{{ $s['en_route_factory'] }}</td>
                            <td class="py-2 pr-3 text-center text-success-600">{{ $s['completed'] }}</td>
                            <td class="py-2 text-center text-error-600">{{ $s['overdue'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if(!empty($alerts))
    <div class="mb-6 space-y-2">
        @foreach($alerts as $alert)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <i class="fas fa-bell mr-2"></i>{{ $alert }}
            </div>
        @endforeach
    </div>
@endif

<div class="mb-8">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @include('dashboard.partials.recent-activities')
        @include('dashboard.partials.live-users')
    </div>
</div>
