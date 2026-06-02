@extends('layouts.app')

@section('title', 'รายละเอียดภูมิภาค / สายงาน - TES Group')

@section('content')
<div class="p-6">
    @if(session('success'))
        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
    @endif

    <div class="tes-page-header mb-8 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">รายละเอียด</h2>
            <p class="text-gray-600">{{ $parentZone->display_label }}</p>
        </div>
        <div class="flex space-x-3">
            <a href="{{ $parentZone->isRoute() ? route('parent-zones.routes.index') : route('parent-zones.regions.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600">กลับ</a>
            <a href="{{ route('parent-zones.edit', $parentZone) }}" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700">แก้ไข</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">ข้อมูลหลัก</h3>
                </div>
                <div class="p-6">
                    <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">ระดับ</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                @if($parentZone->isRegion())
                                    <span class="px-2 py-1 text-xs font-semibold rounded bg-indigo-100 text-indigo-800">ภูมิภาค</span>
                                @else
                                    <span class="px-2 py-1 text-xs font-semibold rounded bg-gray-200 text-gray-800">สายงาน</span>
                                @endif
                            </dd>
                        </div>
                        @if($parentZone->isRoute() && $parentZone->parentZone)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">ภูมิภาค</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $parentZone->parentZone->parent_zone_name }}</dd>
                        </div>
                        @endif
                        <div>
                            <dt class="text-sm font-medium text-gray-500">{{ $parentZone->isRoute() ? 'รหัสสาย' : 'รหัส' }}</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $parentZone->parent_zone_code ?: 'ไม่ระบุ' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">{{ $parentZone->isRoute() ? 'รายละเอียดสายงาน' : 'ชื่อภูมิภาค' }}</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $parentZone->parent_zone_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">สถานะ</dt>
                            <dd class="mt-1">
                                @if($parentZone->inactive == 0)
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">ใช้งาน</span>
                                @else
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">หยุดใช้งาน</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">จำนวนสายย่อย</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $parentZone->isRegion() ? $parentZone->childZones->count() : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">โรงพยาบาลที่อ้างอิงโดยตรง</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $parentZone->hospitals->count() }} แห่ง</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">โรงกำจัดมูลฝอยที่อ้างอิงโดยตรง</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $parentZone->factories->count() }} โรง</dd>
                        </div>
                        @if($parentZone->isRoute())
                        <div>
                            <dt class="text-sm font-medium text-gray-500">รถที่ผูกกับสายนี้</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $parentZone->cars->count() }} คัน</dd>
                        </div>
                        @endif
                    </dl>
                </div>
            </div>

            @if($parentZone->isRegion() && $parentZone->childZones->isNotEmpty())
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">สายงานภายใต้ภูมิภาคนี้</h3>
                    <p class="text-sm text-gray-600 mt-1">จำนวน รพ. / โรงกำจัด / รถ ต่อสาย (ตาม mapping ปัจจุบัน)</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">
                            <tr>
                                <th class="px-6 py-3">รหัสสาย</th>
                                <th class="px-6 py-3">รายละเอียดสายงาน</th>
                                <th class="px-6 py-3 text-right">โรงพยาบาล</th>
                                <th class="px-6 py-3 text-right">โรงกำจัดมูลฝอย</th>
                                <th class="px-6 py-3 text-right">รถ</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($parentZone->childZones as $c)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 text-gray-600">{{ $c->parent_zone_code ?: '—' }}</td>
                                <td class="px-6 py-3 text-gray-900">{{ $c->parent_zone_name }}</td>
                                <td class="px-6 py-3 text-right font-medium">{{ $c->hospitals_count ?? 0 }}</td>
                                <td class="px-6 py-3 text-right font-medium">{{ $c->factories_count ?? 0 }}</td>
                                <td class="px-6 py-3 text-right font-medium">{{ $c->cars_count ?? 0 }}</td>
                                <td class="px-6 py-3 text-right">
                                    <a href="{{ route('parent-zones.show', $c) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">รายการโรงพยาบาล</h3>
                        <p class="text-sm text-gray-600 mt-1">
                            {{ $parentZone->isRegion() ? 'ทั้งหมดในภูมิภาค (รวมสายงาน)' : 'ในสายงานนี้' }}
                            — {{ $hospitalsList->count() }} แห่ง
                        </p>
                    </div>
                    @if($parentZone->isRegion())
                    <a href="{{ route('hospitals.index', ['zone' => $parentZone->id]) }}" class="text-sm text-primary-600 hover:text-primary-900 whitespace-nowrap">
                        ดูในระบบโรงพยาบาล <i class="fas fa-external-link-alt ml-1 text-xs"></i>
                    </a>
                    @endif
                </div>
                @if($hospitalsList->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">
                            <tr>
                                <th class="px-6 py-3">ชื่อโรงพยาบาล</th>
                                <th class="px-6 py-3">รหัส</th>
                                @if($parentZone->isRegion())
                                <th class="px-6 py-3">อ้างอิง</th>
                                @endif
                                <th class="px-6 py-3">สถานะ</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($hospitalsList as $hospital)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 text-gray-900 font-medium">{{ $hospital->hospital_name }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $hospital->hospital_code ?: '—' }}</td>
                                @if($parentZone->isRegion())
                                <td class="px-6 py-3 text-gray-600">
                                    @php
                                        $zoneRef = $hospital->parentZone;
                                        $refLabel = (!$zoneRef || $zoneRef->parent_id === null)
                                            ? 'ภูมิภาคโดยตรง'
                                            : trim(($zoneRef->parent_zone_code ? $zoneRef->parent_zone_code.' — ' : '').$zoneRef->parent_zone_name);
                                    @endphp
                                    {{ $refLabel }}
                                </td>
                                @endif
                                <td class="px-6 py-3">
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $hospital->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $hospital->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน' }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-right">
                                    <a href="{{ route('hospitals.show', $hospital) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="px-6 py-8 text-center text-sm text-gray-500">ไม่มีโรงพยาบาลใน{{ $parentZone->isRegion() ? 'ภูมิภาค' : 'สายงาน' }}นี้</p>
                @endif
            </div>

            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">รายการโรงกำจัดมูลฝอย</h3>
                        <p class="text-sm text-gray-600 mt-1">
                            {{ $parentZone->isRegion() ? 'ทั้งหมดในภูมิภาค (รวมสายงาน)' : 'ในสายงานนี้' }}
                            — {{ $factoriesList->count() }} โรง
                        </p>
                    </div>
                    @if($parentZone->isRegion())
                    <a href="{{ route('factories.index', ['zone' => $parentZone->id]) }}" class="text-sm text-primary-600 hover:text-primary-900 whitespace-nowrap">
                        ดูในระบบโรงกำจัด <i class="fas fa-external-link-alt ml-1 text-xs"></i>
                    </a>
                    @endif
                </div>
                @if($factoriesList->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase">
                            <tr>
                                <th class="px-6 py-3">ชื่อโรง</th>
                                <th class="px-6 py-3">รหัส</th>
                                @if($parentZone->isRegion())
                                <th class="px-6 py-3">อ้างอิง</th>
                                @endif
                                <th class="px-6 py-3">สถานะ</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($factoriesList as $factory)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-3 text-gray-900 font-medium">{{ $factory->shot_name }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $factory->factory_code ?: '—' }}</td>
                                @if($parentZone->isRegion())
                                <td class="px-6 py-3 text-gray-600">
                                    @php
                                        $zoneRef = $factory->parentZone;
                                        $refLabel = (!$zoneRef || $zoneRef->parent_id === null)
                                            ? 'ภูมิภาคโดยตรง'
                                            : trim(($zoneRef->parent_zone_code ? $zoneRef->parent_zone_code.' — ' : '').$zoneRef->parent_zone_name);
                                    @endphp
                                    {{ $refLabel }}
                                </td>
                                @endif
                                <td class="px-6 py-3">
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $factory->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $factory->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน' }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-right">
                                    <a href="{{ route('factories.show', $factory) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="px-6 py-8 text-center text-sm text-gray-500">ไม่มีโรงกำจัดมูลฝอยใน{{ $parentZone->isRegion() ? 'ภูมิภาค' : 'สายงาน' }}นี้</p>
                @endif
            </div>

            @if($parentZone->isRoute() && $parentZone->cars->isNotEmpty())
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">รถที่ผูกกับสายนี้</h3>
                </div>
                <ul class="divide-y divide-gray-200">
                    @foreach($parentZone->cars as $car)
                    <li class="px-6 py-3 flex justify-between items-center text-sm">
                        <span class="text-gray-900 font-medium">{{ $car->car_no }}</span>
                        <span class="text-gray-600">{{ $car->brand }} {{ $car->model }}</span>
                        <a href="{{ route('vehicles.show', $car) }}" class="text-primary-600">ดูรถ</a>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="bg-blue-50 rounded-lg border border-blue-200 p-4 text-sm text-blue-800">
                <p class="font-medium mb-1">หมายเหตุ</p>
                <p>โรงพยาบาลยังเลือกรายการจากภาคหรือสายได้ตามเดิม หากต้องการให้เลือกเฉพาะสายงานเท่านั้น สามารถปรับในขั้นถัดไปของแผน</p>
            </div>
            <button type="button" onclick="deleteParentZone({{ $parentZone->id }})" class="w-full bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
                <i class="fas fa-trash mr-2"></i>ลบรายการ
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function deleteParentZone(id) {
    submitListDelete({
        url: `/parent-zones/${id}`,
        confirmText: 'ต้องการลบรายการนี้หรือไม่?',
    });
}
</script>
@endpush
