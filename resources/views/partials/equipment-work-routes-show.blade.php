@php
    $parentZones = $parentZones ?? collect();
@endphp

@if($parentZones->isEmpty())
    <p class="text-sm text-gray-500">ยังไม่ได้ผูกสายงาน — แก้ไขข้อมูลแล้วเลือกสายได้</p>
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
