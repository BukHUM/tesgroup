{{--
  สายงานที่รับผิดชอบของอุปกรณ์ — ใช้แหล่งเดียวกับหน้ารายละเอียด (parentZones pivot)
  อย่าใช้ hospital->workRouteDisplayLabel() เป็นตัวแทนการผูกสาย เพราะคนละความหมาย
--}}
@php
    $parentZones = $parentZones ?? collect();
    $hospital = $hospital ?? null;
    $boundZones = $parentZones instanceof \Illuminate\Support\Collection
        ? $parentZones
        : collect($parentZones);
    $hospitalRouteLabel = $hospital?->workRouteDisplayLabel();
@endphp

@if($boundZones->isNotEmpty())
    <div class="text-sm text-primary-700 font-medium max-w-xs" title="{{ $boundZones->map(fn ($z) => $z->routeHospitalDisplayLabel() ?? $z->display_label)->implode(', ') }}">
        @foreach($boundZones->take(2) as $zone)
            <div class="truncate">
                <i class="fas fa-road mr-1 text-primary-500 text-xs" aria-hidden="true"></i>{{ $zone->routeHospitalDisplayLabel() ?? $zone->display_label }}
            </div>
        @endforeach
        @if($boundZones->count() > 2)
            <div class="text-xs text-primary-600 font-normal">+{{ $boundZones->count() - 2 }} สาย</div>
        @endif
    </div>
@else
    <div class="text-sm text-gray-400 font-normal">สายงาน: ยังไม่ผูก</div>
    @if($hospitalRouteLabel)
        <div class="text-xs text-amber-700 max-w-xs truncate mt-0.5" title="โรงพยาบาลอยู่ {{ $hospitalRouteLabel }} แต่ยังไม่ได้ติ๊กผูกสายงานให้อุปกรณ์">
            รพ.อยู่ {{ $hospitalRouteLabel }}
        </div>
    @endif
@endif
