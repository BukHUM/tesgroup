@extends('layouts.app')

@section('title', 'รายงานน้ำหนัก / จำนวนถัง - TES Group')

@section('content')
@php
    $f = $filters ?? [];
    $dateFrom = $f['date_from'] ?? now()->subDays(30)->toDateString();
    $dateTo = $f['date_to'] ?? now()->toDateString();
    $mode = $f['mode'] ?? 'summary';
    $report = $report ?? 'weight';
    $perPage = (int) ($f['per_page'] ?? request('per_page', 20));
    if (! in_array($perPage, [20, 40, 100], true)) {
        $perPage = 20;
    }
@endphp
<div class="p-6">
    <div class="tes-page-header mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-1">รายงานเก็บขน (น้ำหนัก / จำนวนถัง)</h2>
            @include('partials.reports-nav-bar', [
                'catalog' => $catalog ?? [],
                'activeReportId' => $activeReportId ?? null,
                'wrapperClass' => 'mt-3',
            ])
        </div>
        <a href="{{ route('reports.index') }}" class="inline-flex items-center rounded-lg bg-gray-600 px-4 py-2 text-sm text-white hover:bg-gray-700">
            <i class="fas fa-arrow-left mr-2"></i>กลับเมนูรายงาน
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5 mb-6 print:hidden">
        <form method="GET" action="{{ route('reports.collection-weights') }}" id="collectionWeightForm" class="space-y-4">
            <input type="hidden" name="run" value="1">
            <input type="hidden" name="report" value="{{ $report }}">
            <input type="hidden" name="mode" value="{{ $report === 'tank_count' ? 'summary' : $mode }}">
            <input type="hidden" name="page" value="1">

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    @include('partials.flatpickr-date-field', [
                        'name' => 'date_from',
                        'id' => 'cw_date_from',
                        'displayId' => 'cw_date_from_display',
                        'value' => $dateFrom,
                        'label' => 'ระหว่างวันที่',
                        'required' => true,
                    ])
                </div>
                <div>
                    @include('partials.flatpickr-date-field', [
                        'name' => 'date_to',
                        'id' => 'cw_date_to',
                        'displayId' => 'cw_date_to_display',
                        'value' => $dateTo,
                        'label' => 'ถึงวันที่',
                        'required' => true,
                    ])
                </div>
                <div>
                    @include('partials.searchable-filter-dropdown', [
                        'prefix' => 'cw_route',
                        'hiddenName' => 'route_id',
                        'hiddenId' => 'cw_route_id',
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
                        'prefix' => 'cw_hospital',
                        'hiddenName' => 'hospital_id',
                        'hiddenId' => 'cw_hospital_id',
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
                    <select name="factory_id" id="cw_factory_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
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
                        'prefix' => 'cw_driver',
                        'hiddenName' => 'driver_id',
                        'hiddenId' => 'cw_driver_id',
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
                        'prefix' => 'cw_car',
                        'hiddenName' => 'car_id',
                        'hiddenId' => 'cw_car_id',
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
                    <select name="waste_type_id" id="cw_waste_type_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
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
            <input type="hidden" name="per_page" value="{{ $perPage }}">

            <div class="flex flex-wrap gap-2 pt-1">
                <button type="submit" class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                    <i class="fas fa-file-alt mr-2"></i>เรียกรายงาน
                </button>
                <a href="{{ route('reports.collection-weights', array_filter([
                        'report' => $report === 'tank_count' ? 'tank_count' : 'weight',
                        'mode' => $report === 'tank_count' ? null : ($mode === 'inspection' ? 'inspection' : 'summary'),
                    ])) }}"
                   class="inline-flex items-center rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                    <i class="fas fa-eraser mr-2"></i>เคลียร์ค่า
                </a>
            </div>
        </form>
    </div>

    @if(!empty($result))
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden print:shadow-none print:border-0">
            <div class="p-5 border-b border-gray-100">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <img src="{{ asset('logo-removebg-preview.png') }}" alt="TES Group" class="h-10 w-auto max-w-[140px] object-contain print:block">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">
                                @if($report === 'tank_count')
                                    รายงานจำนวนถังมูลฝอยตามสถานที่ต่างๆ
                                @elseif(($result['mode'] ?? '') === 'inspection')
                                    ใบตรวจรับน้ำหนักมูลฝอย
                                @elseif(($result['mode'] ?? '') === 'hospital')
                                    รายงานสรุปรวมน้ำหนักมูลฝอย (รายโรงพยาบาล)
                                @else
                                    รายงานสรุปรวมน้ำหนักมูลฝอย
                                @endif
                            </h3>
                            <p class="text-sm text-gray-600 mt-1">{{ $result['filter_label'] ?? '' }}</p>
                            @if(($result['mode'] ?? '') === 'inspection' && !empty($preparedByName))
                                <p class="text-sm text-gray-500 mt-1">ผู้จัดทำ: <span class="font-medium text-gray-800">{{ $preparedByName }}</span></p>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 print:hidden">
                        <form method="GET" action="{{ route('reports.collection-weights') }}" class="inline-flex items-center gap-2">
                            @foreach(request()->except(['per_page', 'page']) as $key => $value)
                                @if(is_array($value))
                                    @foreach($value as $v)
                                        <input type="hidden" name="{{ $key }}[]" value="{{ $v }}">
                                    @endforeach
                                @else
                                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                @endif
                            @endforeach
                            <input type="hidden" name="page" value="1">
                            <span class="text-sm text-gray-600 whitespace-nowrap">แสดง</span>
                            <select name="per_page"
                                    onchange="this.form.submit()"
                                    class="px-2 py-1 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-primary-500 focus:border-primary-500 bg-white hover:bg-gray-50">
                                @foreach([20, 40, 100] as $size)
                                    <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
                                @endforeach
                            </select>
                            <span class="text-sm text-gray-600 whitespace-nowrap">รายการ</span>
                        </form>
                        @if(($result['mode'] ?? '') === 'inspection')
                            <a href="{{ route('reports.collection-weights.export-pdf', array_merge(request()->query(), ['mode' => 'inspection', 'report' => 'weight'])) }}"
                               class="inline-flex items-center rounded-lg bg-rose-600 px-3 py-2 text-sm font-medium text-white hover:bg-rose-700"
                               target="_blank" rel="noopener">
                                <i class="fas fa-file-pdf mr-2"></i>ส่งออกรายงาน
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto p-5">
                @if($report === 'tank_count')
                    @include('reports.collection-weights.partials.tank-count-table')
                @elseif(($result['mode'] ?? '') === 'summary')
                    @include('reports.collection-weights.partials.summary-table')
                @else
                    @include('reports.collection-weights.partials.detail-table')
                @endif
            </div>

            <x-list-pagination :paginator="$result['rows']" class="print:hidden" />
        </div>
    @endif
</div>
@endsection

@include('partials.flatpickr-dmy-assets')

@include('partials.bind-searchable-filter-dropdown-script', [
    'prefix' => 'cw_route',
    'hiddenId' => 'cw_route_id',
    'items' => $filterOptions['routesForDropdown'] ?? [],
    'emptyText' => 'ไม่พบสายงาน — ลองค้นหาด้วยรหัสหรือชื่อ',
    'icon' => 'fa-route',
    'allOptionLabel' => 'ทุกสายงาน',
])
@include('partials.bind-searchable-filter-dropdown-script', [
    'prefix' => 'cw_hospital',
    'hiddenId' => 'cw_hospital_id',
    'items' => $filterOptions['hospitalsForDropdown'] ?? [],
    'emptyText' => 'ไม่พบโรงพยาบาล — ลองค้นหาด้วยชื่อหรือรหัส',
    'icon' => 'fa-hospital',
    'subField' => 'code',
])
@include('partials.bind-searchable-filter-dropdown-script', [
    'prefix' => 'cw_driver',
    'hiddenId' => 'cw_driver_id',
    'items' => $filterOptions['driversForDropdown'] ?? [],
    'emptyText' => 'ไม่พบพนักงานขับรถ — ลองค้นหาด้วยชื่อ',
    'icon' => 'fa-user',
    'subField' => 'uname',
])
@include('partials.bind-searchable-filter-dropdown-script', [
    'prefix' => 'cw_car',
    'hiddenId' => 'cw_car_id',
    'items' => $filterOptions['carsForDropdown'] ?? [],
    'emptyText' => 'ไม่พบทะเบียนรถ — ลองค้นหาด้วยเลขทะเบียน',
    'icon' => 'fa-truck',
])
@include('partials.reports-cascade-filter-options-script', [
    'dateFromId' => 'cw_date_from',
    'dateToId' => 'cw_date_to',
    'routePrefix' => 'cw_route',
    'routeHiddenId' => 'cw_route_id',
    'hospitalPrefix' => 'cw_hospital',
    'driverPrefix' => 'cw_driver',
    'carPrefix' => 'cw_car',
    'factorySelectId' => 'cw_factory_id',
    'wasteSelectId' => 'cw_waste_type_id',
])

@push('styles')
<style>
@media print {
    .tes-sidebar, .tes-header, .print\\:hidden, #sidebar, header, .tes-page-header a { display: none !important; }
    body { background: #fff !important; }
    .p-6 { padding: 0 !important; }
}
</style>
@endpush
