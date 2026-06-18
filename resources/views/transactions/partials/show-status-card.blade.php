@php
    if ((int) $transaction->inactive === 1) {
        $statusLabel = 'ถูกยกเลิก';
        $statusClass = 'bg-red-100 text-red-800 ring-red-200';
        $borderClass = 'border-l-red-500';
        $headerClass = 'bg-red-50';
        $iconBg = 'bg-red-100';
        $iconText = 'text-red-600';
        $statusIcon = 'fa-ban';
    } elseif (\App\Support\TransactionListStatus::hasCompleted($transaction)) {
        $statusLabel = 'เสร็จสิ้น';
        $statusClass = 'bg-emerald-100 text-emerald-800 ring-emerald-200';
        $borderClass = 'border-l-emerald-500';
        $headerClass = 'bg-emerald-50';
        $iconBg = 'bg-emerald-100';
        $iconText = 'text-emerald-600';
        $statusIcon = 'fa-check-circle';
    } elseif (\App\Support\TransactionListStatus::hasCheckedIn($transaction)) {
        $statusLabel = 'กำลังดำเนินการ';
        $statusClass = 'bg-blue-100 text-blue-800 ring-blue-200';
        $borderClass = 'border-l-blue-500';
        $headerClass = 'bg-blue-50';
        $iconBg = 'bg-blue-100';
        $iconText = 'text-blue-600';
        $statusIcon = 'fa-spinner';
    } elseif (\App\Support\TransactionListStatus::isDeparting($transaction)) {
        $phase = \App\Support\TransactionListStatus::resolveOperationalPhase($transaction);
        $statusLabel = $phase['label'];
        $statusClass = ($phase['key'] === 'near_arrival')
            ? 'bg-violet-100 text-violet-800 ring-violet-200'
            : 'bg-sky-100 text-sky-800 ring-sky-200';
        $borderClass = ($phase['key'] === 'near_arrival') ? 'border-l-violet-500' : 'border-l-sky-500';
        $headerClass = ($phase['key'] === 'near_arrival') ? 'bg-violet-50' : 'bg-sky-50';
        $iconBg = ($phase['key'] === 'near_arrival') ? 'bg-violet-100' : 'bg-sky-100';
        $iconText = ($phase['key'] === 'near_arrival') ? 'text-violet-600' : 'text-sky-600';
        $statusIcon = ($phase['key'] === 'near_arrival') ? 'fa-location-arrow' : 'fa-truck';
    } else {
        $statusLabel = 'รอการดำเนินการ';
        $statusClass = 'bg-amber-100 text-amber-800 ring-amber-200';
        $borderClass = 'border-l-amber-500';
        $headerClass = 'bg-amber-50';
        $iconBg = 'bg-amber-100';
        $iconText = 'text-amber-600';
        $statusIcon = 'fa-clock';
    }
    $refNo = $transaction->display_ref_no;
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
            @if($transaction->departure_started_at)
                <div class="flex items-start gap-2">
                    <i class="fas fa-truck mt-0.5 text-sky-500 text-xs"></i>
                    <div>
                        <dt class="text-gray-500">เริ่มเดินทาง</dt>
                        <dd class="font-medium text-gray-900 mt-0.5">
                            {{ \Carbon\Carbon::parse($transaction->departure_started_at)->format('d/m/Y H:i') }}
                        </dd>
                    </div>
                </div>
            @endif
            @if($transaction->line_near_arrival_sent_at)
                <div class="flex items-start gap-2">
                    <i class="fab fa-line mt-0.5 text-green-600 text-xs"></i>
                    <div>
                        <dt class="text-gray-500">แจ้งใกล้ถึง (LINE)</dt>
                        <dd class="font-medium text-gray-900 mt-0.5">
                            {{ \Carbon\Carbon::parse($transaction->line_near_arrival_sent_at)->format('d/m/Y H:i') }}
                        </dd>
                    </div>
                </div>
            @endif
            @if(\App\Support\TransactionListStatus::hasCheckedIn($transaction))
                <div class="flex items-start gap-2">
                    <i class="fas fa-map-marker-alt mt-0.5 text-blue-500 text-xs"></i>
                    <div>
                        <dt class="text-gray-500">เช็คอินจริง (ถึงหน้างาน)</dt>
                        <dd class="font-medium text-gray-900 mt-0.5">
                            {{ \Carbon\Carbon::parse($transaction->checked_in_at)->format('d/m/Y H:i') }}
                        </dd>
                    </div>
                </div>
            @endif
            @if($transaction->hospital_checked_out_at)
                <div class="flex items-start gap-2">
                    <i class="fas fa-sign-out-alt mt-0.5 text-amber-500 text-xs"></i>
                    <div>
                        <dt class="text-gray-500">เช็คเอาท์ รพ.</dt>
                        <dd class="font-medium text-gray-900 mt-0.5">
                            {{ $transaction->hospital_checked_out_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                        </dd>
                    </div>
                </div>
            @endif
        </dl>

        @if(\App\Support\TransactionListStatus::hasCompleted($transaction))
            <div class="mt-4 pt-4 border-t border-gray-100">
                <p class="text-xs text-gray-500">เสร็จสิ้นจริง (เช็คเอาท์)</p>
                <p class="text-sm font-medium text-gray-900 mt-0.5">
                    {{ \Carbon\Carbon::parse($transaction->completed_at)->format('d/m/Y H:i') }}
                </p>
            </div>
            @if($transaction->survey_token)
                <div class="mt-3">
                    <p class="text-xs text-gray-500">ลิงก์ประเมินลูกค้า</p>
                    <a href="{{ route('survey.show', $transaction->survey_token) }}" target="_blank" rel="noopener"
                       class="text-xs text-primary-600 hover:underline break-all">
                        {{ route('survey.show', $transaction->survey_token) }}
                    </a>
                    @if($transaction->collectionSatisfaction)
                        <p class="text-xs text-green-700 mt-1">
                            ประเมินแล้ว: {{ $transaction->collectionSatisfaction->score }}/5
                        </p>
                    @endif
                </div>
            @endif
        @endif

        @unless(!empty($isArchived))
            @include('transactions.partials.show-collection-flow', ['layout' => 'sidebar'])
        @endunless
    </div>
</div>
