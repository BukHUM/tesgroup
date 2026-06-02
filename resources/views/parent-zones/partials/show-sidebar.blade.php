@php
    $isRoute = $parentZone->isRoute();
    $backUrl = $isRoute ? route('parent-zones.routes.index') : route('parent-zones.regions.index');
    $hospitalCount = $hospitalsPaginator->total();
    $factoryCount = $factoriesPaginator->total();
    $carCount = $isRoute ? $parentZone->cars->count() : null;
    $staffCount = $isRoute ? $parentZone->users->count() : null;
@endphp

<div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm xl:sticky xl:top-4">
    <div class="border-b border-gray-200 bg-slate-50 px-4 py-5 text-center">
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-xl shadow-sm ring-4 ring-white {{ $isRoute ? 'bg-blue-100' : 'bg-indigo-100' }}">
            <i class="fas {{ $isRoute ? 'fa-route text-blue-600' : 'fa-map text-indigo-600' }} text-xl"></i>
        </div>
        <h3 class="text-base font-semibold text-gray-900">{{ $isRoute ? 'สายงาน' : 'ภูมิภาค' }}</h3>
        @if(filled($parentZone->parent_zone_code))
            <p class="mt-0.5 font-mono text-sm text-gray-600">{{ $parentZone->parent_zone_code }}</p>
        @endif
        <div class="mt-3 flex flex-wrap justify-center gap-2">
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $parentZone->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                <i class="fas {{ $parentZone->inactive == 0 ? 'fa-check-circle' : 'fa-ban' }} mr-1"></i>
                {{ $parentZone->inactive == 0 ? 'ใช้งาน' : 'หยุดใช้งาน' }}
            </span>
            @if($isRoute && $parentZone->isAllRegionsRoute())
                <span class="inline-flex rounded-full bg-violet-100 px-2.5 py-0.5 text-xs font-semibold text-violet-800">ทุกภูมิภาค</span>
            @endif
        </div>
    </div>

    <div class="space-y-4 p-4">
        <dl class="grid grid-cols-2 gap-2 text-center text-sm">
            <div class="rounded-lg border border-gray-100 bg-slate-50/80 px-2 py-2.5">
                <dt class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">โรงพยาบาล</dt>
                <dd class="mt-0.5 text-lg font-semibold text-gray-900">{{ number_format($hospitalCount) }}</dd>
            </div>
            <div class="rounded-lg border border-gray-100 bg-slate-50/80 px-2 py-2.5">
                <dt class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">โรงกำจัด</dt>
                <dd class="mt-0.5 text-lg font-semibold text-gray-900">{{ number_format($factoryCount) }}</dd>
            </div>
            @if($isRoute)
                <div class="rounded-lg border border-gray-100 bg-slate-50/80 px-2 py-2.5">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">รถ</dt>
                    <dd class="mt-0.5 text-lg font-semibold text-gray-900">{{ number_format($carCount ?? 0) }}</dd>
                </div>
                <div class="rounded-lg border border-gray-100 bg-slate-50/80 px-2 py-2.5">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">เจ้าหน้าที่</dt>
                    <dd class="mt-0.5 text-lg font-semibold text-gray-900">{{ number_format($staffCount ?? 0) }}</dd>
                </div>
            @elseif($parentZone->childZones->isNotEmpty())
                <div class="col-span-2 rounded-lg border border-gray-100 bg-slate-50/80 px-2 py-2.5">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">สายงานย่อย</dt>
                    <dd class="mt-0.5 text-lg font-semibold text-gray-900">{{ number_format($parentZone->childZones->count()) }}</dd>
                </div>
            @endif
        </dl>

        <div class="space-y-2 border-t border-gray-100 pt-3">
            @if($isRoute)
                <button type="button"
                        class="btn-edit-route inline-flex w-full items-center justify-center rounded-md bg-primary-600 px-3 py-2 text-sm font-medium text-white hover:bg-primary-700"
                        data-route='@json($routeFormPayload ?? [])'>
                    <i class="fas fa-edit mr-1.5"></i>แก้ไขข้อมูล
                </button>
            @else
                <a href="{{ route('parent-zones.edit', $parentZone) }}"
                   class="inline-flex w-full items-center justify-center rounded-md bg-primary-600 px-3 py-2 text-sm font-medium text-white hover:bg-primary-700">
                    <i class="fas fa-edit mr-1.5"></i>แก้ไขข้อมูล
                </a>
            @endif
            <a href="{{ $backUrl }}"
               class="inline-flex w-full items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-1.5"></i>กลับรายการ
            </a>
            <button type="button" onclick="deleteParentZone({{ $parentZone->id }})"
                    class="inline-flex w-full items-center justify-center rounded-md border border-red-200 bg-white px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                <i class="fas fa-trash mr-1.5"></i>ลบรายการ
            </button>
        </div>
    </div>
</div>
