@php
    /** @var \App\Models\Hospital $hospital */
    $scheduleSummary = $hospital->collectionScheduleSummary(80);
    $lineRecipientCount = (int) ($hospital->active_line_recipients_count ?? 0);
    $lineRecipientNames = $hospital->relationLoaded('activeLineRecipients')
        ? $hospital->activeLineRecipients->pluck('display_name')->filter()->values()
        : collect();
    $lineTooltip = $lineRecipientCount > 0
        ? ($lineRecipientNames->isNotEmpty()
            ? 'ผู้รับ LINE: '.$lineRecipientNames->implode(', ').($lineRecipientCount > $lineRecipientNames->count() ? ' …' : '')
            : 'มีผู้รับ LINE '.$lineRecipientCount.' รายการ')
        : '';
    $lineCountSuffix = $lineRecipientCount > 1 ? ' ('.$lineRecipientCount.')' : '';
    $lineNameSuffix = $lineRecipientCount > 1 ? '+'.($lineRecipientCount - 1) : '';
    $activeTxCount = (int) ($hospital->active_collection_transactions_count ?? 0);
@endphp
<div class="mt-1.5 flex flex-wrap gap-1.5">
    @if($hospital->collection_schedule_strict)
        <span class="inline-flex items-center rounded-full border border-red-300 bg-red-100 px-2 py-0.5 text-[10px] font-semibold text-red-800"
              title="ต้องเข้าเก็บตามเวลาที่กำหนดเท่านั้น">
            <i class="fas fa-circle-exclamation mr-1"></i>เข้าตามเวลา
        </span>
    @endif
    @if($activeTxCount > 0)
        <span class="inline-flex items-center rounded-full bg-violet-100 px-2 py-0.5 text-[10px] font-medium text-violet-800"
              title="มีรายการเก็บขน {{ number_format($activeTxCount) }} รายการ">
            <i class="fas fa-truck-loading mr-1"></i>มีรายการเก็บขน{{ $activeTxCount > 1 ? ' ('.number_format($activeTxCount).')' : '' }}
        </span>
    @elseif($hospital->hasCollectionScheduleContent())
        <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-medium text-gray-600"
              title="{{ $scheduleSummary ?: 'ตั้งตารางเวลาไว้ในโปรไฟล์ รพ. แต่ยังไม่มีรายการเก็บขน' }}">
            <i class="fas fa-clock mr-1"></i>ตั้งเวลาไว้
        </span>
    @elseif($hospital->collection_schedule_strict)
        <span class="inline-flex items-center rounded-full bg-orange-100 px-2 py-0.5 text-[10px] font-medium text-orange-800">
            <i class="fas fa-exclamation-triangle mr-1"></i>ยังไม่มีตาราง
        </span>
    @endif
    @if($lineRecipientCount > 0)
        <span class="inline-flex items-center rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-medium text-green-800"
              title="{{ $lineTooltip }}">
            <i class="fab fa-line mr-1"></i>ผูก LINE{{ $lineCountSuffix }}
        </span>
        @if($lineRecipientNames->isNotEmpty())
            <span class="max-w-[12rem] truncate text-[10px] text-green-800" title="{{ $lineTooltip }}">
                {{ $lineRecipientNames->first() }}{{ $lineNameSuffix }}
            </span>
        @endif
    @endif
    @if($lineRecipientCount > 0 && ! $hospital->hasCoordinates())
        <span class="inline-flex items-center rounded-full bg-yellow-100 px-2 py-0.5 text-[10px] font-medium text-yellow-900"
              title="มีผู้รับ LINE แต่ยังไม่มีพิกัด — ระบบจะข้ามแจ้ง &quot;ใกล้จะถึง&quot;">
            <i class="fas fa-map-marker-alt mr-1"></i>ไม่มีพิกัด
        </span>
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
