@extends('layouts.app')

@section('title', 'เอกสาร ตช. - TES Group')

@section('content')
@php
    $f = $filters ?? [];
    $dateFrom = $f['date_from'] ?? now()->subDays(7)->toDateString();
    $dateTo = $f['date_to'] ?? now()->toDateString();
@endphp
<div class="p-6 space-y-6">
    <div class="tes-page-header flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-1">เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ (ตช.)</h2>
            <p class="text-gray-600 text-sm">ค้นหารายการที่เริ่มเดินทางและเช็คเอาท์จากหน้างานแล้ว แล้วพิมพ์ ตช.01–05 (A5 แนวนอน) — แสดงลายเซ็นจากแอปมือถือเมื่อมี</p>
            @include('partials.reports-nav-bar', [
                'catalog' => $catalog ?? [],
                'activeReportId' => $activeReportId ?? 'tor-chor',
                'wrapperClass' => 'mt-3',
            ])
        </div>
        <a href="{{ route('reports.index') }}" class="inline-flex items-center rounded-lg bg-gray-600 px-4 py-2 text-sm text-white hover:bg-gray-700">
            <i class="fas fa-arrow-left mr-2"></i>กลับเมนูรายงาน
        </a>
    </div>

    <div class="bg-sky-50 border border-sky-100 rounded-xl p-4 text-sm text-sky-900">
        <p class="font-medium mb-1">ฉบับเอกสาร</p>
        <ul class="grid grid-cols-1 md:grid-cols-2 gap-1 text-sky-800">
            @foreach($doc_meta as $meta)
                <li><span class="font-semibold">{{ $meta['code'] }}</span> — {{ $meta['copy_note'] }}</li>
            @endforeach
        </ul>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 print:hidden">
        <form method="GET" action="{{ route('reports.tor-chor') }}" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    @include('partials.flatpickr-date-field', [
                        'name' => 'date_from',
                        'id' => 'tor_chor_date_from',
                        'displayId' => 'tor_chor_date_from_display',
                        'value' => $dateFrom,
                        'label' => 'ระหว่างวันที่',
                        'required' => true,
                    ])
                </div>
                <div>
                    @include('partials.flatpickr-date-field', [
                        'name' => 'date_to',
                        'id' => 'tor_chor_date_to',
                        'displayId' => 'tor_chor_date_to_display',
                        'value' => $dateTo,
                        'label' => 'ถึงวันที่',
                        'required' => true,
                    ])
                </div>
                <div>
                    @include('partials.searchable-filter-dropdown', [
                        'prefix' => 'tc_route',
                        'hiddenName' => 'route_id',
                        'hiddenId' => 'tc_route_id',
                        'label' => 'สายงาน',
                        'placeholder' => 'พิมพ์ค้นหาสายงาน...',
                        'clearLabel' => 'ทุกสายงาน',
                        'icon' => 'fa-route',
                        'items' => $filterOptions['routesForDropdown'] ?? [],
                        'selectedId' => $f['route_id'] ?? '',
                    ])
                </div>
                <div>
                    @include('partials.searchable-filter-dropdown', [
                        'prefix' => 'tc_hospital',
                        'hiddenName' => 'hospital_id',
                        'hiddenId' => 'tc_hospital_id',
                        'label' => 'โรงพยาบาล',
                        'placeholder' => 'พิมพ์ค้นหาโรงพยาบาล...',
                        'clearLabel' => 'ล้างโรงพยาบาล (ทั้งหมด)',
                        'icon' => 'fa-hospital',
                        'items' => $filterOptions['hospitalsForDropdown'] ?? [],
                        'selectedId' => $f['hospital_id'] ?? '',
                    ])
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ศูนย์กำจัด</label>
                    <select name="factory_id" id="tc_factory_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="">ทั้งหมด</option>
                        @foreach($filterOptions['factories'] ?? [] as $fac)
                            @php
                                $facId = is_array($fac) ? ($fac['id'] ?? 0) : $fac->id;
                                $facLabel = is_array($fac)
                                    ? (($fac['shot_name'] ?? null) ?: ($fac['full_name'] ?? ''))
                                    : ($fac->shot_name ?: $fac->full_name);
                            @endphp
                            <option value="{{ $facId }}" @selected((int)($f['factory_id'] ?? 0) === (int)$facId)>
                                {{ $facLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    @include('partials.searchable-filter-dropdown', [
                        'prefix' => 'tc_driver',
                        'hiddenName' => 'driver_id',
                        'hiddenId' => 'tc_driver_id',
                        'label' => 'พนักงานขับรถ',
                        'placeholder' => 'พิมพ์ค้นหาพนักงานขับรถ...',
                        'clearLabel' => 'ล้างพนักงานขับรถ (ทั้งหมด)',
                        'icon' => 'fa-user',
                        'items' => $filterOptions['driversForDropdown'] ?? [],
                        'selectedId' => $f['driver_id'] ?? '',
                    ])
                </div>
                <div>
                    @include('partials.searchable-filter-dropdown', [
                        'prefix' => 'tc_car',
                        'hiddenName' => 'car_id',
                        'hiddenId' => 'tc_car_id',
                        'label' => 'ทะเบียนรถ',
                        'placeholder' => 'พิมพ์ค้นหาทะเบียนรถ...',
                        'clearLabel' => 'ล้างทะเบียนรถ (ทั้งหมด)',
                        'icon' => 'fa-truck',
                        'items' => $filterOptions['carsForDropdown'] ?? [],
                        'selectedId' => $f['car_id'] ?? '',
                    ])
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ประเภทมูลฝอย</label>
                    <select name="waste_type_id" id="tc_waste_type_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="">ทั้งหมด</option>
                        @foreach($filterOptions['wasteTypes'] ?? [] as $wt)
                            @php
                                $wtId = is_array($wt) ? ($wt['id'] ?? 0) : $wt->id;
                                $wtName = is_array($wt) ? ($wt['waste_name'] ?? '') : $wt->waste_name;
                            @endphp
                            <option value="{{ $wtId }}" @selected((int)($f['waste_type_id'] ?? 0) === (int)$wtId)>{{ $wtName }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">เลขที่บันทึก</label>
                    <input type="text" name="record_no" value="{{ $f['record_no'] ?? '' }}" placeholder="id หรือ ref_no"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
            </div>

            <div class="flex flex-wrap gap-2 pt-1">
                <button type="submit" class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                    <i class="fas fa-file-alt mr-2"></i>เรียกรายงาน
                </button>
                <a href="{{ route('reports.tor-chor') }}"
                   class="inline-flex items-center rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                    <i class="fas fa-eraser mr-2"></i>เคลียร์ค่า
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-900">รายการ (สูงสุด 50 รายการ)</h3>
            <span class="text-xs text-gray-500">{{ $transactions->count() }} รายการ</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3">วันที่</th>
                        <th class="px-4 py-3">เลขที่</th>
                        <th class="px-4 py-3">โรงพยาบาล</th>
                        <th class="px-4 py-3">รถ / คนขับ</th>
                        <th class="px-4 py-3 text-right">พิมพ์</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ $tx->doc_date ? \Carbon\Carbon::parse($tx->doc_date)->format('d/m/Y') : '—' }}
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-900">
                                {{ $tx->display_ref_no ?? ($tx->ref_no ?: '#'.$tx->id) }}
                            </td>
                            <td class="px-4 py-3">{{ $tx->hospital?->hospital_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-600">
                                {{ $tx->car?->car_no ?? '—' }}
                                <span class="text-gray-400">·</span>
                                {{ $tx->driver?->full_name ?? $tx->driver?->uname ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('transactions.tor-chor.all', $tx) }}"
                                   class="inline-flex items-center rounded-md bg-sky-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-sky-700"
                                   target="_blank" rel="noopener">
                                    <i class="fas fa-file-pdf mr-1"></i>ตช. ทั้งชุด
                                </a>
                                <a href="{{ route('transactions.show', $tx) }}"
                                   class="inline-flex items-center rounded-md border border-gray-300 px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50 ml-1">
                                    รายละเอียด
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-gray-500">ไม่พบรายการในช่วงที่เลือก</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@include('partials.flatpickr-dmy-assets')

@include('partials.bind-searchable-filter-dropdown-script', [
    'prefix' => 'tc_route',
    'hiddenId' => 'tc_route_id',
    'items' => $filterOptions['routesForDropdown'] ?? [],
    'emptyText' => 'ไม่พบสายงาน — ลองค้นหาด้วยรหัสหรือชื่อ',
    'icon' => 'fa-route',
    'allOptionLabel' => 'ทุกสายงาน',
])
@include('partials.bind-searchable-filter-dropdown-script', [
    'prefix' => 'tc_hospital',
    'hiddenId' => 'tc_hospital_id',
    'items' => $filterOptions['hospitalsForDropdown'] ?? [],
    'emptyText' => 'ไม่พบโรงพยาบาล — ลองค้นหาด้วยชื่อหรือรหัส',
    'icon' => 'fa-hospital',
    'subField' => 'code',
])
@include('partials.bind-searchable-filter-dropdown-script', [
    'prefix' => 'tc_driver',
    'hiddenId' => 'tc_driver_id',
    'items' => $filterOptions['driversForDropdown'] ?? [],
    'emptyText' => 'ไม่พบพนักงานขับรถ — ลองค้นหาด้วยชื่อ',
    'icon' => 'fa-user',
    'subField' => 'uname',
])
@include('partials.bind-searchable-filter-dropdown-script', [
    'prefix' => 'tc_car',
    'hiddenId' => 'tc_car_id',
    'items' => $filterOptions['carsForDropdown'] ?? [],
    'emptyText' => 'ไม่พบทะเบียนรถ — ลองค้นหาด้วยเลขทะเบียน',
    'icon' => 'fa-truck',
])
@include('partials.reports-cascade-filter-options-script', [
    'dateFromId' => 'tor_chor_date_from',
    'dateToId' => 'tor_chor_date_to',
    'routePrefix' => 'tc_route',
    'routeHiddenId' => 'tc_route_id',
    'hospitalPrefix' => 'tc_hospital',
    'driverPrefix' => 'tc_driver',
    'carPrefix' => 'tc_car',
    'factorySelectId' => 'tc_factory_id',
    'wasteSelectId' => 'tc_waste_type_id',
])
