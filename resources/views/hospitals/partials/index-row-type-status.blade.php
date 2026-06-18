@php
    /** @var \App\Models\Hospital $hospital */
    $activeTxCount = (int) ($hospital->active_collection_transactions_count ?? 0);
@endphp

<div class="text-sm text-gray-900">{{ $hospital->resolvedHospitalType() ?? 'ไม่ระบุ' }}</div>

<div class="mt-1.5 flex flex-wrap items-center gap-1.5">
    @if($activeTxCount > 0)
        <span class="inline-flex items-center rounded-full bg-violet-100 px-2 py-0.5 text-[11px] font-medium text-violet-800"
              title="มีรายการเก็บขน {{ number_format($activeTxCount) }} รายการ">
            <i class="fas fa-truck-loading mr-1"></i>มีรายการเก็บขน{{ $activeTxCount > 1 ? ' ('.number_format($activeTxCount).')' : '' }}
        </span>
    @elseif($hospital->hasCollectionScheduleContent())
        <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-700"
              title="ตั้งตารางเวลาเก็บขนไว้ แต่ยังไม่มีรายการเก็บขน">
            <i class="fas fa-clock mr-1"></i>ตั้งเวลาเก็บขนไว้
        </span>
    @elseif($hospital->collection_schedule_strict)
        <span class="inline-flex items-center rounded-full bg-orange-100 px-2 py-0.5 text-[11px] font-medium text-orange-800">
            <i class="fas fa-exclamation-triangle mr-1"></i>ยังไม่มีตารางเวลา
        </span>
    @else
        <span class="text-xs text-gray-500">ไม่มีรายการเก็บขน</span>
    @endif

    @if($hospital->collection_schedule_strict)
        <span class="inline-flex items-center rounded-full border border-red-200 bg-red-50 px-2 py-0.5 text-[10px] font-semibold text-red-800"
              title="ต้องเข้าเก็บตามเวลาที่กำหนดเท่านั้น">
            <i class="fas fa-circle-exclamation mr-1"></i>เข้าตามเวลา
        </span>
    @endif
</div>
