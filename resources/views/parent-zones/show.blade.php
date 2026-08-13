@extends('layouts.app')

@section('title', ($parentZone->isRoute() ? 'รายละเอียดสายงาน' : 'รายละเอียดภูมิภาค').' - TES Group')

@section('content')
@php
    $isRoute = $parentZone->isRoute();
    $fg = 'gap-3';
    $sectionActionBtn = 'inline-flex items-center rounded-md border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm hover:bg-gray-50';
@endphp

<div class="p-4 md:p-6">
    <div class="mb-4">
        <h2 class="text-xl font-bold text-gray-900">{{ $isRoute ? 'รายละเอียดสายงาน' : 'รายละเอียดภูมิภาค' }}</h2>
        <p class="truncate text-sm text-gray-600">{{ $parentZone->display_label }}</p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">
            <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12 xl:gap-6">
        <div class="space-y-6 xl:col-span-8">
            @component('partials.show-section', [
                'id' => 'zone-show-main',
                'title' => 'ข้อมูลหลัก',
                'icon' => $isRoute ? 'fas fa-route' : 'fas fa-map',
                'accent' => $isRoute ? 'sky' : 'indigo',
            ])
                <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
                    @component('partials.show-detail-field', ['label' => 'ระดับ'])
                        @slot('slot')
                            @if($parentZone->isRegion())
                                <span class="inline-flex rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-800">ภูมิภาค</span>
                            @else
                                <span class="inline-flex rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-800">สายงาน</span>
                            @endif
                        @endslot
                    @endcomponent

                    @if($isRoute)
                        @component('partials.show-detail-field', ['label' => 'ภูมิภาค', 'value' => $parentZone->routeRegionLabel()])
                        @endcomponent
                    @endif

                    @component('partials.show-detail-field', [
                        'label' => $isRoute ? 'รหัสสาย' : 'รหัสภูมิภาค',
                        'value' => $parentZone->parent_zone_code,
                        'mono' => true,
                    ])
                    @endcomponent

                    @component('partials.show-detail-field', [
                        'label' => $isRoute ? 'รายละเอียดสายงาน' : 'ชื่อภูมิภาค',
                        'value' => $parentZone->parent_zone_name,
                    ])
                    @endcomponent

                    @if($isRoute && $parentZone->thailandProvinceNamesText() !== '')
                        @component('partials.show-detail-field', [
                            'label' => 'จังหวัด',
                            'value' => $parentZone->thailandProvinceNamesText(),
                            'colSpan' => 'sm:col-span-2',
                        ])
                        @endcomponent
                    @endif

                    @if($parentZone->isAllRegionsRoute())
                        @component('partials.show-detail-field', [
                            'label' => 'ประเภทโรงพยาบาลที่เก็บขน',
                            'value' => $parentZone->hospitalTypeNamesText() !== '' ? $parentZone->hospitalTypeNamesText() : null,
                            'colSpan' => 'sm:col-span-2',
                        ])
                        @endcomponent
                    @endif

                    @if($parentZone->isRegion())
                        @component('partials.show-detail-field', [
                            'label' => 'จำนวนสายงาน',
                            'value' => number_format($parentZone->childZones->count()).' สาย',
                        ])
                        @endcomponent
                    @endif
                </dl>
            @endcomponent

            @if($isRoute)
                @component('partials.show-section', [
                    'id' => 'zone-show-staff',
                    'title' => 'เจ้าหน้าที่ในสายงาน',
                    'icon' => 'fas fa-users',
                    'accent' => 'emerald',
                ])
                    @slot('actions')
                        <button type="button" id="btnOpenAssignStaffModal" class="{{ $sectionActionBtn }}">
                            <i class="fas fa-user-plus mr-1"></i>เลือกเจ้าหน้าที่
                        </button>
                    @endslot
                    <p class="mb-3 text-xs text-gray-500">แสดงตามสายงานที่กำหนดในข้อมูลพนักงาน — เหมือนรถที่ผูกสายงาน</p>
                    @include('parent-zones.partials.route-staff-summary', ['route' => $parentZone])
                @endcomponent
            @endif

            @if($parentZone->isRegion() && $parentZone->childZones->isNotEmpty())
                @component('partials.show-section', [
                    'id' => 'zone-show-routes',
                    'title' => 'สายงานภายใต้ภูมิภาค',
                    'icon' => 'fas fa-route',
                    'accent' => 'sky',
                    'bodyClass' => 'p-0 overflow-hidden',
                ])
                    <p class="border-b border-gray-100 px-4 py-3 text-xs text-gray-500 sm:px-5">
                        จำนวน รพ. / โรงกำจัด / รถ ต่อสาย (ตาม mapping ปัจจุบัน)
                    </p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-5 py-3">รหัสสาย</th>
                                    <th class="px-5 py-3">รายละเอียดสายงาน</th>
                                    <th class="px-5 py-3 text-right">โรงพยาบาล</th>
                                    <th class="px-5 py-3 text-right">โรงกำจัด</th>
                                    <th class="px-5 py-3 text-right">รถ</th>
                                    <th class="px-5 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($parentZone->childZones as $c)
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-5 py-3 font-mono text-gray-600">{{ $c->parent_zone_code ?: '—' }}</td>
                                    <td class="px-5 py-3 font-medium text-gray-900">{{ $c->parent_zone_name }}</td>
                                    <td class="px-5 py-3 text-right font-medium">{{ $c->hospitals_count ?? 0 }}</td>
                                    <td class="px-5 py-3 text-right font-medium">{{ $c->factories_count ?? 0 }}</td>
                                    <td class="px-5 py-3 text-right font-medium">{{ $c->cars_count ?? 0 }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('parent-zones.show', $c) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endcomponent
            @endif

            @component('partials.show-section', [
                'id' => 'zone-show-hospitals',
                'title' => 'รายการโรงพยาบาล',
                'icon' => 'fas fa-hospital',
                'accent' => 'primary',
                'bodyClass' => $hospitalsPaginator->total() > 0 ? 'p-0 overflow-hidden' : '',
            ])
                @if($isRoute)
                    @slot('actions')
                        <button type="button" id="btnOpenAssignHospitalsModal" class="{{ $sectionActionBtn }}">
                            <i class="fas fa-hospital mr-1"></i>เลือกโรงพยาบาล
                        </button>
                    @endslot
                @endif
                <div class="mb-0 flex flex-col gap-2 border-b border-gray-100 px-4 pb-3 sm:flex-row sm:items-center sm:justify-between sm:px-5 {{ $hospitalsPaginator->total() > 0 ? '' : 'hidden' }}">
                    <p class="text-xs text-gray-500">
                        {{ $parentZone->isRegion()
                            ? 'ทั้งหมดในภูมิภาค (รวมสายงาน)'
                            : 'ตามสายงานที่กำหนดในข้อมูลโรงพยาบาล' }}
                        — {{ number_format($hospitalsPaginator->total()) }} แห่ง
                    </p>
                    @if($parentZone->isRegion())
                        <a href="{{ route('hospitals.index', ['zone' => $parentZone->id]) }}" class="text-xs font-medium text-primary-600 hover:text-primary-900 whitespace-nowrap">
                            ดูในระบบโรงพยาบาล <i class="fas fa-external-link-alt ml-1"></i>
                        </a>
                    @endif
                </div>
                @if($hospitalsPaginator->total() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-5 py-3">ชื่อโรงพยาบาล</th>
                                    <th class="px-5 py-3">รหัส</th>
                                    @if($parentZone->isRegion())
                                    <th class="px-5 py-3">อ้างอิง</th>
                                    @endif
                                    <th class="px-5 py-3">สถานะ</th>
                                    <th class="px-5 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($hospitalsPaginator as $hospital)
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-5 py-3 font-medium text-gray-900">{{ $hospital->hospital_name }}</td>
                                    <td class="px-5 py-3 font-mono text-gray-600">{{ $hospital->hospital_code ?: '—' }}</td>
                                    @if($parentZone->isRegion())
                                    <td class="px-5 py-3 text-gray-600">
                                        @php
                                            $zoneRef = $hospital->parentZone;
                                            $refLabel = (!$zoneRef || ! $zoneRef->isRoute())
                                                ? 'ภูมิภาคโดยตรง'
                                                : trim(($zoneRef->parent_zone_code ? $zoneRef->parent_zone_code.' — ' : '').$zoneRef->parent_zone_name);
                                        @endphp
                                        {{ $refLabel }}
                                    </td>
                                    @endif
                                    <td class="px-5 py-3">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $hospital->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                            {{ $hospital->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('hospitals.show', $hospital) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($hospitalsPaginator->hasPages())
                        <x-list-pagination :paginator="$hospitalsPaginator" :query="request()->query()" />
                    @endif
                @else
                    <div class="flex flex-col items-center py-8 text-center">
                        <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-gray-100">
                            <i class="fas fa-hospital text-gray-400"></i>
                        </div>
                        <p class="text-sm text-gray-500">ไม่มีโรงพยาบาลใน{{ $parentZone->isRegion() ? 'ภูมิภาค' : 'สายงาน' }}นี้</p>
                    </div>
                @endif
            @endcomponent

            @component('partials.show-section', [
                'id' => 'zone-show-factories',
                'title' => 'รายการโรงกำจัดมูลฝอย',
                'icon' => 'fas fa-industry',
                'accent' => 'amber',
                'bodyClass' => $factoriesPaginator->total() > 0 ? 'p-0 overflow-hidden' : '',
            ])
                @if($isRoute)
                    @slot('actions')
                        <button type="button" id="btnOpenAssignFactoriesModal" class="{{ $sectionActionBtn }}">
                            <i class="fas fa-industry mr-1"></i>เลือกโรงกำจัด
                        </button>
                    @endslot
                @endif
                <div class="mb-0 flex flex-col gap-2 border-b border-gray-100 px-4 pb-3 sm:flex-row sm:items-center sm:justify-between sm:px-5 {{ $factoriesPaginator->total() > 0 ? '' : 'hidden' }}">
                    <p class="text-xs text-gray-500">
                        {{ $parentZone->isRegion()
                            ? 'ทั้งหมดในภูมิภาค (รวมสายงาน)'
                            : 'ตามภูมิภาคที่ตั้งในข้อมูลโรงกำจัด' }}
                        — {{ number_format($factoriesPaginator->total()) }} โรง
                    </p>
                    @if($parentZone->isRegion())
                        <a href="{{ route('factories.index', ['zone' => $parentZone->id]) }}" class="text-xs font-medium text-primary-600 hover:text-primary-900 whitespace-nowrap">
                            ดูในระบบโรงกำจัด <i class="fas fa-external-link-alt ml-1"></i>
                        </a>
                    @endif
                </div>
                @if($factoriesPaginator->total() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-5 py-3">ชื่อโรง</th>
                                    <th class="px-5 py-3">รหัส</th>
                                    @if($parentZone->isRegion())
                                    <th class="px-5 py-3">อ้างอิง</th>
                                    @endif
                                    <th class="px-5 py-3">สถานะ</th>
                                    <th class="px-5 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($factoriesPaginator as $factory)
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-5 py-3 font-medium text-gray-900">{{ $factory->shot_name }}</td>
                                    <td class="px-5 py-3 font-mono text-gray-600">{{ $factory->factory_code ?: '—' }}</td>
                                    @if($parentZone->isRegion())
                                    <td class="px-5 py-3 text-gray-600">
                                        @php
                                            $zoneRef = $factory->parentZone;
                                            $refLabel = (!$zoneRef || ! $zoneRef->isRoute())
                                                ? 'ภูมิภาคโดยตรง'
                                                : trim(($zoneRef->parent_zone_code ? $zoneRef->parent_zone_code.' — ' : '').$zoneRef->parent_zone_name);
                                        @endphp
                                        {{ $refLabel }}
                                    </td>
                                    @endif
                                    <td class="px-5 py-3">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $factory->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                            {{ $factory->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('factories.show', $factory) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($factoriesPaginator->hasPages())
                        <x-list-pagination :paginator="$factoriesPaginator" :query="request()->query()" />
                    @endif
                @else
                    <div class="flex flex-col items-center py-8 text-center">
                        <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-gray-100">
                            <i class="fas fa-industry text-gray-400"></i>
                        </div>
                        <p class="text-sm text-gray-500">ไม่มีโรงกำจัดมูลฝอยใน{{ $parentZone->isRegion() ? 'ภูมิภาค' : 'สายงาน' }}นี้</p>
                    </div>
                @endif
            @endcomponent

            @if($isRoute)
                @component('partials.show-section', [
                    'id' => 'zone-show-cars',
                    'title' => 'รถที่ผูกกับสายนี้',
                    'icon' => 'fas fa-truck',
                    'accent' => 'violet',
                    'bodyClass' => $parentZone->cars->isNotEmpty() ? 'p-0 overflow-hidden' : '',
                ])
                    @if($parentZone->cars->isNotEmpty())
                        <ul class="divide-y divide-gray-100">
                            @foreach($parentZone->cars as $car)
                            <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm hover:bg-gray-50/80">
                                <span class="font-mono font-medium text-gray-900">{{ $car->car_no }}</span>
                                <span class="text-gray-600">{{ trim($car->brand.' '.$car->model) ?: '—' }}</span>
                                <a href="{{ route('vehicles.show', $car) }}" class="text-primary-600 hover:text-primary-900">ดูรถ</a>
                            </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="flex flex-col items-center py-8 text-center">
                            <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-gray-100">
                                <i class="fas fa-truck text-gray-400"></i>
                            </div>
                            <p class="text-sm text-gray-500">ยังไม่มีรถที่ผูกสายงานนี้</p>
                        </div>
                    @endif
                @endcomponent
            @endif
        </div>

        <div class="xl:col-span-4">
            @include('parent-zones.partials.show-sidebar', compact('parentZone', 'hospitalsPaginator', 'factoriesPaginator', 'routeFormPayload'))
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
@if($isRoute)
    @include('parent-zones.partials.route-form-modals')
    @include('parent-zones.partials.route-form-modals-script')
    @include('parent-zones.partials.route-assign-modals')
    @include('parent-zones.partials.route-assign-modals-script')
@endif
@endpush
