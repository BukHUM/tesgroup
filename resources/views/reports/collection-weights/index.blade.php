@extends('layouts.app')

@section('title', 'รายงานน้ำหนัก / จำนวนถัง - TES Group')

@section('content')
@php
    $f = $filters ?? [];
    $dateFrom = $f['date_from'] ?? now()->toDateString();
    $dateTo = $f['date_to'] ?? now()->toDateString();
    $mode = $f['mode'] ?? 'summary';
    $report = $report ?? 'weight';
@endphp
<div class="p-6">
    <div class="tes-page-header mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-1">รายงานเก็บขน (น้ำหนัก / จำนวนถัง)</h2>
            <p class="text-gray-600 text-sm">เรียกได้เฉพาะสายงาน — ไม่บังคับเลือกโรงพยาบาล (แก้ปัญหาแอพเก่า)</p>
            <div class="mt-2 flex flex-wrap gap-2 text-xs">
                <a href="{{ route('reports.collection-weights', ['report' => 'weight', 'mode' => 'summary']) }}" class="rounded-full px-2.5 py-1 {{ ($report === 'weight' && $mode === 'summary') ? 'bg-indigo-100 text-indigo-800' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">สรุปน้ำหนัก</a>
                <a href="{{ route('reports.collection-weights', ['report' => 'weight', 'mode' => 'inspection']) }}" class="rounded-full px-2.5 py-1 {{ ($report === 'weight' && $mode === 'inspection') ? 'bg-violet-100 text-violet-800' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">ใบตรวจน้ำหนัก</a>
                <a href="{{ route('reports.collection-weights', ['report' => 'tank_count']) }}" class="rounded-full px-2.5 py-1 {{ $report === 'tank_count' ? 'bg-fuchsia-100 text-fuchsia-800' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">จำนวนถัง</a>
                <a href="{{ route('reports.tor-chor') }}" class="rounded-full px-2.5 py-1 bg-gray-100 text-gray-600 hover:bg-sky-100 hover:text-sky-800">เอกสาร ตช.</a>
            </div>
        </div>
        <a href="{{ route('reports.index') }}" class="inline-flex items-center rounded-lg bg-gray-600 px-4 py-2 text-sm text-white hover:bg-gray-700">
            <i class="fas fa-arrow-left mr-2"></i>กลับเมนูรายงาน
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-5 mb-6 print:hidden">
        <form method="GET" action="{{ route('reports.collection-weights') }}" id="collectionWeightForm" class="space-y-4">
            <input type="hidden" name="run" value="1">

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="lg:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">ประเภทรายงาน</label>
                    <select name="report" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="weight" @selected($report === 'weight')>รายงานน้ำหนักมูลฝอย</option>
                        <option value="tank_count" @selected($report === 'tank_count')>รายงานจำนวนถังมูลฝอย</option>
                    </select>
                </div>
                <div id="modeWrap" class="{{ $report === 'tank_count' ? 'hidden' : '' }} lg:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">รูปแบบผลลัพธ์</label>
                    <select name="mode" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="summary" @selected($mode === 'summary')>สรุปรวมน้ำหนักมูลฝอย</option>
                        <option value="inspection" @selected($mode === 'inspection')>ใบตรวจน้ำหนักมูลฝอย</option>
                        <option value="hospital" @selected($mode === 'hospital')>รายละเอียดต่อโรงพยาบาล</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ระหว่างวันที่</label>
                    <div class="relative">
                        <input type="text"
                               id="cw_date_from_display"
                               value="{{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }}"
                               placeholder="วว/ดด/ปปปป"
                               class="w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               readonly
                               aria-required="true">
                        <input type="hidden" name="date_from" id="cw_date_from" value="{{ $dateFrom }}" required>
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <i class="fas fa-calendar-alt text-gray-400"></i>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ถึงวันที่</label>
                    <div class="relative">
                        <input type="text"
                               id="cw_date_to_display"
                               value="{{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}"
                               placeholder="วว/ดด/ปปปป"
                               class="w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                               readonly
                               aria-required="true">
                        <input type="hidden" name="date_to" id="cw_date_to" value="{{ $dateTo }}" required>
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <i class="fas fa-calendar-alt text-gray-400"></i>
                        </div>
                    </div>
                </div>
                <div>
                    @include('partials.searchable-filter-dropdown', [
                        'prefix' => 'cw_route',
                        'hiddenName' => 'route_id',
                        'hiddenId' => 'cw_route_id',
                        'label' => 'สายงาน',
                        'placeholder' => 'พิมพ์ค้นหาสายงาน...',
                        'clearLabel' => 'ล้างสายงาน (ทั้งหมด)',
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
                    <select name="factory_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="">ทั้งหมด</option>
                        @foreach($filterOptions['factories'] as $fac)
                            <option value="{{ $fac->id }}" @selected((int)($f['factory_id'] ?? 0) === (int)$fac->id)>
                                {{ $fac->shot_name ?: $fac->full_name }}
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
                    <select name="waste_type_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="">ทั้งหมด</option>
                        @foreach($filterOptions['wasteTypes'] as $wt)
                            <option value="{{ $wt->id }}" @selected((int)($f['waste_type_id'] ?? 0) === (int)$wt->id)>{{ $wt->waste_name }}</option>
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
                <a href="{{ route('reports.collection-weights') }}"
                   class="inline-flex items-center rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                    <i class="fas fa-eraser mr-2"></i>เคลียร์ค่า
                </a>
                @if(!empty($result))
                    <a href="{{ route('reports.collection-weights.export', request()->query()) }}"
                       class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                        <i class="fas fa-download mr-2"></i>ส่งออก CSV
                    </a>
                    <button type="button" onclick="window.print()"
                            class="inline-flex items-center rounded-lg bg-slate-700 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                        <i class="fas fa-print mr-2"></i>พิมพ์
                    </button>
                @endif
            </div>
        </form>
    </div>

    @if(!empty($result))
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden print:shadow-none print:border-0">
            <div class="p-5 border-b border-gray-100">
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
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
(function () {
    const reportSel = document.querySelector('select[name="report"]');
    const modeWrap = document.getElementById('modeWrap');
    if (reportSel && modeWrap) {
        reportSel.addEventListener('change', function () {
            modeWrap.classList.toggle('hidden', reportSel.value === 'tank_count');
        });
    }

    const dateConfig = {
        dateFormat: 'd/m/Y',
        allowInput: false,
        clickOpens: true,
        disableMobile: true,
        onChange: function (selectedDates, dateStr, instance) {
            const hiddenInput = instance.element.nextElementSibling;
            if (!hiddenInput || hiddenInput.type !== 'hidden') return;
            hiddenInput.value = selectedDates.length > 0
                ? instance.formatDate(selectedDates[0], 'Y-m-d')
                : '';
        },
    };

    document.addEventListener('DOMContentLoaded', function () {
        const fromEl = document.getElementById('cw_date_from_display');
        const toEl = document.getElementById('cw_date_to_display');
        if (fromEl && typeof flatpickr !== 'undefined') {
            flatpickr(fromEl, dateConfig);
        }
        if (toEl && typeof flatpickr !== 'undefined') {
            flatpickr(toEl, dateConfig);
        }
    });
})();
</script>
@endpush

@include('partials.bind-searchable-filter-dropdown-script', [
    'prefix' => 'cw_route',
    'hiddenId' => 'cw_route_id',
    'items' => $filterOptions['routesForDropdown'] ?? [],
    'emptyText' => 'ไม่พบสายงาน — ลองค้นหาด้วยรหัสหรือชื่อ',
    'icon' => 'fa-route',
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
@media print {
    .tes-sidebar, .tes-header, .print\\:hidden, #sidebar, header, .tes-page-header a { display: none !important; }
    body { background: #fff !important; }
    .p-6 { padding: 0 !important; }
}
</style>
@endpush
