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
                        <option value="tank_count" @selected($report === 'tank_count')>รายงานจำนวนถังตามสถานที่</option>
                    </select>
                </div>
                <div id="modeWrap" class="{{ $report === 'tank_count' ? 'hidden' : '' }} lg:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">รูปแบบผลลัพธ์</label>
                    <select name="mode" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="summary" @selected($mode === 'summary')>สรุปรวมน้ำหนัก (ตาม รพ.)</option>
                        <option value="inspection" @selected($mode === 'inspection')>ใบตรวจรับน้ำหนัก</option>
                        <option value="hospital" @selected($mode === 'hospital')>รายละเอียดต่อโรงพยาบาล</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ระหว่างวันที่</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ถึงวันที่</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">สายงาน</label>
                    <select name="route_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="">ทั้งหมด</option>
                        @foreach($filterOptions['routes'] as $route)
                            <option value="{{ $route->id }}" @selected((int)($f['route_id'] ?? 0) === (int)$route->id)>
                                {{ $route->routeListLabel() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">โรงพยาบาล</label>
                    <select name="hospital_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="">ทั้งหมด</option>
                        @foreach($filterOptions['hospitals'] as $h)
                            <option value="{{ $h->id }}" @selected((int)($f['hospital_id'] ?? 0) === (int)$h->id)>
                                {{ $h->hospital_code ? $h->hospital_code.' — ' : '' }}{{ $h->hospital_name }}
                            </option>
                        @endforeach
                    </select>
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
                    <label class="block text-sm font-medium text-gray-700 mb-1">พนักงานขับรถ</label>
                    <select name="driver_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="">ทั้งหมด</option>
                        @foreach($filterOptions['drivers'] as $d)
                            <option value="{{ $d->id }}" @selected((int)($f['driver_id'] ?? 0) === (int)$d->id)>
                                {{ $d->full_name ?: $d->uname }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ทะเบียนรถ</label>
                    <select name="car_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                        <option value="">ทั้งหมด</option>
                        @foreach($filterOptions['cars'] as $car)
                            <option value="{{ $car->id }}" @selected((int)($f['car_id'] ?? 0) === (int)$car->id)>{{ $car->car_no }}</option>
                        @endforeach
                    </select>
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
<script>
(function () {
    const reportSel = document.querySelector('select[name="report"]');
    const modeWrap = document.getElementById('modeWrap');
    if (!reportSel || !modeWrap) return;
    reportSel.addEventListener('change', function () {
        modeWrap.classList.toggle('hidden', reportSel.value === 'tank_count');
    });
})();
</script>
@endpush

@push('styles')
<style>
@media print {
    .tes-sidebar, .tes-header, .print\\:hidden, #sidebar, header, .tes-page-header a { display: none !important; }
    body { background: #fff !important; }
    .p-6 { padding: 0 !important; }
}
</style>
@endpush
