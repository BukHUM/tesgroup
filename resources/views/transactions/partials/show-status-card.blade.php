@php
    if ((int) $transaction->inactive === 1) {
        $statusLabel = 'ถูกยกเลิก';
        $statusClass = 'bg-red-100 text-red-800 ring-red-200';
        $borderClass = 'border-l-red-500';
        $headerClass = 'bg-red-50';
        $iconBg = 'bg-red-100';
        $iconText = 'text-red-600';
        $statusIcon = 'fa-ban';
    } elseif ($transaction->time_out) {
        $statusLabel = 'เสร็จสิ้น';
        $statusClass = 'bg-emerald-100 text-emerald-800 ring-emerald-200';
        $borderClass = 'border-l-emerald-500';
        $headerClass = 'bg-emerald-50';
        $iconBg = 'bg-emerald-100';
        $iconText = 'text-emerald-600';
        $statusIcon = 'fa-check-circle';
    } elseif ($transaction->time_in) {
        $statusLabel = 'กำลังดำเนินการ';
        $statusClass = 'bg-blue-100 text-blue-800 ring-blue-200';
        $borderClass = 'border-l-blue-500';
        $headerClass = 'bg-blue-50';
        $iconBg = 'bg-blue-100';
        $iconText = 'text-blue-600';
        $statusIcon = 'fa-spinner';
    } else {
        $statusLabel = 'รอการดำเนินการ';
        $statusClass = 'bg-amber-100 text-amber-800 ring-amber-200';
        $borderClass = 'border-l-amber-500';
        $headerClass = 'bg-amber-50';
        $iconBg = 'bg-amber-100';
        $iconText = 'text-amber-600';
        $statusIcon = 'fa-clock';
    }
    $refNo = $transaction->ref_no ?? 'TN-' . str_pad($transaction->id, 6, '0', STR_PAD_LEFT);
    $totalWeight = $transaction->details->where('inactive', 0)->sum('tank_waste_weight');
@endphp

<div class="tes-card tes-card-static shadow-sm border border-gray-200 border-l-4 {{ $borderClass }} mb-6 lg:mb-0 overflow-hidden">
    <div class="px-5 py-3 border-b border-gray-200 {{ $headerClass }} flex items-center justify-between gap-2">
        <h3 class="text-sm font-semibold text-gray-900 flex items-center gap-2 min-w-0">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $iconBg }}">
                <i class="fas fa-clipboard-check text-xs {{ $iconText }}"></i>
            </span>
            สถานะรายการ
        </h3>
        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-full ring-1 shrink-0 {{ $statusClass }}">
            <i class="fas {{ $statusIcon }} text-[10px]"></i>
            {{ $statusLabel }}
        </span>
    </div>
    <div class="p-5 bg-white">
        <dl class="space-y-3 text-sm">
            <div class="flex items-start gap-2">
                <i class="fas fa-hashtag mt-0.5 text-gray-400 text-xs"></i>
                <div>
                    <dt class="text-gray-500">รหัสรายการ</dt>
                    <dd class="font-medium text-gray-900 mt-0.5">{{ $refNo }}</dd>
                </div>
            </div>
            <div class="flex items-start gap-2">
                <i class="fas fa-calendar-day mt-0.5 text-gray-400 text-xs"></i>
                <div>
                    <dt class="text-gray-500">วันที่เอกสาร</dt>
                    <dd class="font-medium text-gray-900 mt-0.5">{{ $transaction->doc_date->format('d/m/Y') }}</dd>
                </div>
            </div>
            @if($totalWeight > 0)
                <div class="flex items-start gap-2">
                    <i class="fas fa-weight-hanging mt-0.5 text-gray-400 text-xs"></i>
                    <div>
                        <dt class="text-gray-500">น้ำหนักรวม</dt>
                        <dd class="font-medium text-gray-900 mt-0.5">{{ number_format($totalWeight, 2) }} กก.</dd>
                    </div>
                </div>
            @endif
            @if($transaction->qty)
                <div class="flex items-start gap-2">
                    <i class="fas fa-list-ol mt-0.5 text-gray-400 text-xs"></i>
                    <div>
                        <dt class="text-gray-500">จำนวนรายการ</dt>
                        <dd class="font-medium text-gray-900 mt-0.5">{{ $transaction->qty }} รายการ</dd>
                    </div>
                </div>
            @endif
        </dl>
    </div>
</div>
