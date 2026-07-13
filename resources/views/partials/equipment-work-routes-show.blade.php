@php
    $parentZones = $parentZones ?? collect();
    $hospital = $hospital ?? null;
    $hospitalRouteLabel = $hospital?->workRouteDisplayLabel();
@endphp

@if($parentZones->isEmpty())
    <p class="text-sm text-gray-500">ยังไม่ได้ผูกสายงาน — แก้ไขข้อมูลแล้วเลือกสายได้</p>
    @if($hospitalRouteLabel)
        <p class="mt-2 text-xs text-amber-800 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2">
            โรงพยาบาลที่ผูกอยู่สาย <span class="font-medium">{{ $hospitalRouteLabel }}</span>
            แต่ยังไม่ได้ติ๊ก「สายงานที่รับผิดชอบ」ให้อุปกรณ์นี้ — แอปจะใช้สายของโรงพยาบาลชั่วคราวจนกว่าจะผูกในฟอร์ม
        </p>
    @endif
@else
    <ul class="divide-y divide-gray-100 rounded-lg border border-gray-100">
        @foreach($parentZones as $zone)
            <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-3 text-sm">
                <x-parent-zone-route-label :route="$zone" />
                <a href="{{ route('parent-zones.show', $zone) }}"
                   class="shrink-0 font-medium text-primary-600 hover:text-primary-800">ดูสาย</a>
            </li>
        @endforeach
    </ul>
@endif
