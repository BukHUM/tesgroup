@extends('layouts.app')

@section('title', 'รายงานพิกัดเช็คอิน - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-1">รายงานพิกัดเช็คอินเริ่มงาน</h2>
            <p class="text-gray-600 text-sm">เปรียบเทียบจุดสแกนจริงกับโรงกำจัดที่เลือก (สายวิ่งหลายจังหวัด)</p>
            @include('partials.reports-nav-bar', [
                'catalog' => $catalog ?? [],
                'activeReportId' => $activeReportId ?? 'checkin',
                'wrapperClass' => 'mt-3',
            ])
        </div>
        <a href="{{ route('reports.index') }}" class="inline-flex items-center rounded-lg bg-gray-600 px-4 py-2 text-sm text-white hover:bg-gray-700">
            <i class="fas fa-arrow-left mr-2"></i>กลับเมนูรายงาน
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5 mb-6 print:hidden">
        <form method="GET" action="{{ route('reports.checkin-location') }}" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    @include('partials.flatpickr-date-field', [
                        'name' => 'date_from',
                        'id' => 'checkin_date_from',
                        'value' => $dateFrom,
                        'label' => 'จากวันที่',
                    ])
                </div>
                <div>
                    @include('partials.flatpickr-date-field', [
                        'name' => 'date_to',
                        'id' => 'checkin_date_to',
                        'value' => $dateTo,
                        'label' => 'ถึงวันที่',
                    ])
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">โรงกำจัด</label>
                    <select name="factory_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">ทั้งหมด</option>
                        @foreach($factories as $factory)
                            <option value="{{ $factory->id }}" @selected((string) $factoryId === (string) $factory->id)>
                                {{ $factory->shot_name ?: $factory->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">สายงาน</label>
                    <select name="route_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">ทุกสายงาน</option>
                        @foreach($routes as $route)
                            <option value="{{ $route->id }}" @selected((string) $routeId === (string) $route->id)>
                                {{ $route->routeListLabel() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ประเภท</label>
                    <select name="checkin_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">ทั้งหมด</option>
                        <option value="emp" @selected($checkinType === 'emp')>พนักงาน</option>
                        <option value="car" @selected($checkinType === 'car')>รถ</option>
                        <option value="other" @selected($checkinType === 'other')>อุปกรณ์</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-search mr-2"></i>เรียกรายงาน
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-x-auto">
        <div class="px-4 py-3 border-b border-gray-100">
            <h3 class="text-sm font-semibold text-gray-900">
                รายการเช็คอิน
                <span class="text-gray-500 font-normal">({{ number_format($rows->count()) }} รายการ)</span>
            </h3>
        </div>
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">วันเวลา</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">ประเภท</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">รายการ</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">โรงกำจัด</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">พิกัดสแกน</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">ระยะ (กม.)</th>
                    <th class="px-4 py-3 text-center font-medium text-gray-600">นอกพื้นที่</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-600">ผู้บันทึก</th>
                    <th class="px-4 py-3 text-center font-medium text-gray-600">แผนที่</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($rows as $row)
                    <tr class="{{ !empty($row->outside_factory) ? 'bg-amber-50/60' : '' }}">
                        <td class="px-4 py-2 whitespace-nowrap">{{ $row->checkin_at }}</td>
                        <td class="px-4 py-2">{{ $row->checkin_type }}</td>
                        <td class="px-4 py-2">{{ $row->entity_name }}</td>
                        <td class="px-4 py-2">{{ $row->factory_name ?: '—' }}</td>
                        <td class="px-4 py-2 font-mono text-xs">
                            @if($row->latitude && $row->longitude)
                                {{ $row->latitude }}, {{ $row->longitude }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-2 text-right">
                            {{ $row->distance_km !== null ? number_format($row->distance_km, 2) : '—' }}
                        </td>
                        <td class="px-4 py-2 text-center">
                            @if(!empty($row->outside_factory))
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">นอกพื้นที่</span>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-2">{{ $row->recorded_by_name ?: '—' }}</td>
                        <td class="px-4 py-2 text-center whitespace-nowrap">
                            @if($row->maps_url)
                                <a href="{{ $row->maps_url }}" target="_blank" rel="noopener" class="text-primary-600 hover:underline">สแกน</a>
                            @endif
                            @if($row->factory_maps_url)
                                <a href="{{ $row->factory_maps_url }}" target="_blank" rel="noopener" class="text-gray-600 hover:underline ml-2">โรง</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-gray-500">ไม่พบข้อมูลในช่วงที่เลือก</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@include('partials.flatpickr-dmy-assets')
