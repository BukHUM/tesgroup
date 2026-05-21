@php
    /** @var \App\Models\Hospital $hospital */
    $scheduleSummary = $hospital->collectionScheduleSummary(80);
@endphp
<div class="mt-1.5 flex flex-wrap gap-1.5">
    @if($hospital->collection_schedule_strict)
        <span class="inline-flex items-center rounded-full border border-red-300 bg-red-100 px-2 py-0.5 text-[10px] font-semibold text-red-800"
              title="ต้องเข้าเก็บตามเวลาที่กำหนดเท่านั้น">
            <i class="fas fa-circle-exclamation mr-1"></i>เข้าตามเวลา
        </span>
    @endif
    @if($hospital->hasCollectionScheduleContent())
        <span class="inline-flex items-center rounded-full bg-violet-100 px-2 py-0.5 text-[10px] font-medium text-violet-800"
              title="{{ $scheduleSummary }}">
            <i class="fas fa-clock mr-1"></i>มีตารางเวลา
        </span>
    @elseif($hospital->collection_schedule_strict)
        <span class="inline-flex items-center rounded-full bg-orange-100 px-2 py-0.5 text-[10px] font-medium text-orange-800">
            <i class="fas fa-exclamation-triangle mr-1"></i>ยังไม่มีตาราง
        </span>
    @endif
    @if($hospital->line_notify_enabled)
        <span class="inline-flex items-center rounded-full bg-sky-100 px-2 py-0.5 text-[10px] font-medium text-sky-800">
            <i class="fab fa-line mr-1"></i>LINE
        </span>
        @if(! $hospital->hasCoordinates())
            <span class="inline-flex items-center rounded-full bg-yellow-100 px-2 py-0.5 text-[10px] font-medium text-yellow-900">
                <i class="fas fa-map-marker-alt mr-1"></i>ไม่มีพิกัด
            </span>
        @endif
    @endif
    @if($hospital->contract_end_date && $hospital->contract_end_date->between(now()->startOfDay(), now()->addDays(30)->endOfDay()))
        <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-medium text-amber-900">
            <i class="fas fa-file-contract mr-1"></i>สัญญาใกล้หมด
        </span>
    @endif
</div>
@if($scheduleSummary !== '')
    <p class="mt-1 max-w-md truncate text-[11px] text-gray-500" title="{{ $scheduleSummary }}">{{ $scheduleSummary }}</p>
@endif
