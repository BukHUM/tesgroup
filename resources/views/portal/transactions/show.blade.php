@extends('layouts.portal')

@section('title', $transaction->display_ref_no)

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'transactions'])
@endsection

@section('content')
<a href="{{ route('portal.transactions.index', ['tab' => $tab]) }}" class="portal-back-link">
    <i class="fas fa-arrow-left text-xs"></i> กลับรายการ
</a>

@php
    $confirm = $confirmationStatus ?? [];
    $review = $confirmReview ?? [];
    $portalSyncState = $review['portal_sync_state'] ?? '';
    $detailBanner = $review['detail_banner'] ?? [];
    $weights = $review['weights'] ?? [];
    $photos = $review['photos'] ?? [];
    $totalKg = (float) ($review['total_kg'] ?? 0);
    $isBagMode = !empty($review['is_bag_mode']);
    $bagCount = (int) ($review['bag_count'] ?? 0);
    $canConfirm = $portalSyncState === \App\Support\PortalSyncState::READY_TO_CONFIRM;
    $isConfirmed = $portalSyncState === \App\Support\PortalSyncState::CONFIRMED;
    $evidenceChecklist = $review['evidence_checklist'] ?? [];
    $evidenceSteps = $review['evidence_steps'] ?? [];
    $showEvidenceWorkflow = !empty($review['show_evidence_workflow']);
    $showWeightsTable = $totalKg > 0;
    $pinNotSet = $showEvidenceWorkflow
        && ! $canConfirm
        && ! $isConfirmed
        && empty($evidenceChecklist['pin_configured'])
        && \App\Support\TransactionListStatus::hasOperationalActivity($transaction);
@endphp

<div class="tes-card tes-card-static portal-card">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="font-mono text-lg font-bold text-gray-900">{{ $transaction->display_ref_no }}</h1>
            <p class="portal-txn-card__meta mt-1">
                <i class="fas fa-calendar-day" aria-hidden="true"></i>
                <span>{{ $transaction->doc_date?->format('d/m/Y') }}</span>
            </p>
        </div>
        <span class="{{ $portalBadge['badge_class'] }} shrink-0">
            <i class="fas {{ $portalBadge['icon'] }}" aria-hidden="true"></i>
            {{ $portalBadge['label'] }}
        </span>
    </div>

    @if(!empty($detailBanner['label']))
        <div class="portal-detail-banner portal-detail-banner--{{ $detailBanner['modifier'] ?? 'pending' }} mt-4">
            <div class="portal-detail-banner__icon" aria-hidden="true">
                <i class="fas {{ $detailBanner['icon'] ?? 'fa-truck-clock' }}"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="portal-detail-banner__title">{{ $detailBanner['label'] }}</p>
                @if($isConfirmed)
                    <p class="portal-detail-banner__hint mt-1">
                        @if(!empty($confirm['confirmed_at']))
                            ยืนยันเมื่อ {{ \Carbon\Carbon::parse($confirm['confirmed_at'])->format('d/m/Y H:i') }}
                        @endif
                        @if(($confirm['confirmed_via'] ?? '') === 'portal')
                            <span>· ผ่านพอร์ทัลลูกค้า</span>
                        @endif
                    </p>
                    @if(!empty($confirmationConfirmer['line_label']))
                        <p class="portal-detail-banner__hint mt-1">
                            <i class="fab fa-line" aria-hidden="true"></i>
                            ผู้ยืนยัน: {{ $confirmationConfirmer['line_label'] }}
                        </p>
                    @elseif(!empty($confirmationConfirmer['display_name']))
                        <p class="portal-detail-banner__hint mt-1">
                            <i class="fab fa-line" aria-hidden="true"></i>
                            ผู้ยืนยัน: {{ $confirmationConfirmer['display_name'] }}
                        </p>
                    @endif
                    <a href="{{ route('portal.transactions.receipt', $transaction->id) }}" class="portal-btn portal-btn--secondary mt-3 inline-flex">
                        <i class="fas fa-receipt mr-1"></i> ดู/พิมพ์ใบเสร็จ
                    </a>
                @elseif(!empty($detailBanner['hint']))
                    <p class="portal-detail-banner__hint">{{ $detailBanner['hint'] }}</p>
                @endif
            </div>
        </div>
    @elseif($isConfirmed)
        <div class="portal-detail-banner portal-detail-banner--confirmed mt-4">
            <div class="portal-detail-banner__icon" aria-hidden="true">
                <i class="fas fa-circle-check"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="portal-detail-banner__title">ยืนยันการเก็บขนแล้ว</p>
                @if(!empty($confirm['confirmed_at']))
                    <p class="portal-detail-banner__hint mt-1">
                        ยืนยันเมื่อ {{ \Carbon\Carbon::parse($confirm['confirmed_at'])->format('d/m/Y H:i') }}
                        @if(($confirm['confirmed_via'] ?? '') === 'portal')
                            <span>· ผ่านพอร์ทัลลูกค้า</span>
                        @endif
                    </p>
                @endif
                @if(!empty($confirmationConfirmer['line_label']))
                    <p class="portal-detail-banner__hint mt-1">
                        <i class="fab fa-line" aria-hidden="true"></i>
                        ผู้ยืนยัน: {{ $confirmationConfirmer['line_label'] }}
                    </p>
                @elseif(!empty($confirmationConfirmer['display_name']))
                    <p class="portal-detail-banner__hint mt-1">
                        <i class="fab fa-line" aria-hidden="true"></i>
                        ผู้ยืนยัน: {{ $confirmationConfirmer['display_name'] }}
                    </p>
                @endif
                <a href="{{ route('portal.transactions.receipt', $transaction->id) }}" class="portal-btn portal-btn--secondary mt-3 inline-flex">
                    <i class="fas fa-receipt mr-1"></i> ดู/พิมพ์ใบเสร็จ
                </a>
            </div>
        </div>
    @endif

    @if($pinNotSet)
        <div class="portal-alert portal-alert--warning mt-4 mb-0 text-sm">
            <i class="fas fa-triangle-exclamation shrink-0"></i>
            <span>โรงพยาบาลยังไม่ได้ตั้ง PIN ลูกค้า — ติดต่อเจ้าหน้าที่โรงกำจัด</span>
        </div>
    @endif

    @if($canConfirm)
        <div class="portal-pin-panel mt-4">
            <h2 class="portal-pin-panel__title"><i class="fas fa-key" aria-hidden="true"></i> ยืนยันน้ำหนัก (PIN)</h2>
            <ol class="portal-pin-steps">
                <li class="portal-pin-steps__item portal-pin-steps__item--done">ตรวจสอบรูปและน้ำหนักด้านล่าง</li>
                <li class="portal-pin-steps__item portal-pin-steps__item--active">กรอก PIN 6 หลักจากโรงพยาบาล</li>
                <li class="portal-pin-steps__item">กดยืนยันเพื่อปิดงาน</li>
            </ol>
            <div class="portal-alert portal-alert--warning mb-3 text-sm">
                <i class="fas fa-info-circle shrink-0"></i>
                <span>หากลูกค้าไม่อยู่หน้างาน สามารถยืนยันผ่านพอร์ทัลนี้ได้ — ทีมภาคสนามจะดำเนินการต่อหลังยืนยัน</span>
            </div>
            <form method="post" action="{{ route('portal.transactions.confirm', $transaction->id) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end" id="portal-confirm-form">
                @csrf
                <input type="hidden" name="latitude" id="portal-confirm-latitude" value="">
                <input type="hidden" name="longitude" id="portal-confirm-longitude" value="">
                <div class="flex-1">
                    <label for="pin" class="sr-only">PIN</label>
                    <input type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" name="pin" id="pin" required
                           class="portal-input w-full font-mono text-lg tracking-widest" placeholder="••••••" autocomplete="one-time-code">
                </div>
                <button type="submit" class="portal-btn portal-btn--primary">ยืนยันน้ำหนัก</button>
            </form>
        </div>
    @endif

    <dl class="mt-4 space-y-3 text-sm border-t border-gray-100 pt-4 portal-detail-facts">
        <div class="grid grid-cols-2 gap-3">
            <div class="portal-detail-fact">
                <dt class="portal-detail-fact__label"><i class="fas fa-clock" aria-hidden="true"></i> เวลาเข้า (ตามแผน)</dt>
                <dd class="portal-detail-fact__value">{{ $timeIn ?? '—' }}</dd>
            </div>
            <div class="portal-detail-fact">
                <dt class="portal-detail-fact__label"><i class="fas fa-clock" aria-hidden="true"></i> เวลาออก (ตามแผน)</dt>
                <dd class="portal-detail-fact__value">{{ $timeOut ?? '—' }}</dd>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="portal-detail-fact">
                <dt class="portal-detail-fact__label"><i class="fas fa-right-to-bracket" aria-hidden="true"></i> เวลาเข้าจริง</dt>
                <dd class="portal-detail-fact__value {{ $actualTimeIn ? '' : 'portal-detail-fact__value--muted' }}">{{ $actualTimeIn ?? '—' }}</dd>
            </div>
            <div class="portal-detail-fact">
                <dt class="portal-detail-fact__label"><i class="fas fa-right-from-bracket" aria-hidden="true"></i> เวลาออกจริง</dt>
                <dd class="portal-detail-fact__value {{ $actualTimeOut ? '' : 'portal-detail-fact__value--muted' }}">{{ $actualTimeOut ?? '—' }}</dd>
            </div>
        </div>
        @if($transaction->wasteType)
            <div class="portal-detail-fact">
                <dt class="portal-detail-fact__label"><i class="fas fa-recycle" aria-hidden="true"></i> ประเภทขยะ</dt>
                <dd class="portal-detail-fact__value">{{ $transaction->wasteType->waste_name }}</dd>
            </div>
        @endif
        <div class="portal-detail-fact">
            <dt class="portal-detail-fact__label"><i class="fas fa-id-card" aria-hidden="true"></i> คนขับ</dt>
            <dd class="portal-detail-fact__value">{{ $driverName ?? '—' }}</dd>
        </div>
        <div class="portal-detail-fact">
            <dt class="portal-detail-fact__label"><i class="fas fa-people-carry-box" aria-hidden="true"></i> ผู้เก็บ</dt>
            <dd class="portal-detail-fact__value">{{ count($workerNames) > 0 ? implode(', ', $workerNames) : '—' }}</dd>
        </div>
        @if($transaction->collectionSatisfaction)
            <div class="portal-detail-fact">
                <dt class="portal-detail-fact__label"><i class="fas fa-star" aria-hidden="true"></i> คะแนนประเมิน</dt>
                <dd class="portal-detail-fact__value">
                    {{ $transaction->collectionSatisfaction->score }}/5
                    <span class="text-xs font-normal text-gray-500">
                        · {{ $transaction->collectionSatisfaction->submitted_at?->format('d/m/Y H:i') }}
                    </span>
                </dd>
            </div>
        @endif
    </dl>

    @if(!empty($resolutionEvents))
        <div class="mt-4 border-t border-gray-100 pt-4">
            <h2 class="portal-label mb-2">ประวัติการจัดการงานค้าง</h2>
            <ul class="space-y-3 text-sm">
                @foreach($resolutionEvents as $event)
                    <li class="rounded-lg border border-gray-100 bg-gray-50 px-3 py-2">
                        <p class="font-semibold text-gray-900">{{ $event['action_label'] }}</p>
                        <p class="mt-1 text-gray-600">
                            เหตุผล: {{ $event['reason_label'] }}
                            @if(!empty($event['reason_note']))
                                — {{ $event['reason_note'] }}
                            @endif
                        </p>
                        @if(!empty($event['target_doc_date']))
                            <p class="text-gray-600">วันใหม่: {{ $event['target_doc_date'] }}</p>
                        @endif
                        <p class="mt-1 text-xs text-gray-500">
                            {{ $event['resolved_at'] }} · แก้ไขโดย {{ $event['resolved_by_name'] ?: '—' }}
                        </p>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($showEvidenceWorkflow)
        <div class="mt-4 border-t border-gray-100 pt-4">
            <h2 class="portal-section-title"><i class="fas fa-clipboard-list" aria-hidden="true"></i> สรุปน้ำหนักและหลักฐาน</h2>

            @include('portal.partials.evidence-stepper', ['evidenceSteps' => $evidenceSteps])

            @if($showWeightsTable && !empty($weights))
                <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs text-gray-600">
                            <tr>
                                @if($isBagMode)
                                    <th class="px-3 py-2 font-medium">รายการ</th>
                                    <th class="px-3 py-2 font-medium text-right">จำนวนถุง</th>
                                    <th class="px-3 py-2 font-medium text-right">น้ำหนักรวม (กก.)</th>
                                @else
                                    <th class="px-3 py-2 font-medium">ถัง</th>
                                    <th class="px-3 py-2 font-medium text-right">น้ำหนักรวม (กก.)</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($weights as $line)
                                <tr>
                                    <td class="px-3 py-2 font-mono text-gray-900">{{ $line['tank_code'] }}</td>
                                    @if($isBagMode)
                                        <td class="px-3 py-2 text-right font-semibold tabular-nums">
                                            {{ (int) ($line['bag_count'] ?? $bagCount) }}
                                        </td>
                                    @endif
                                    <td class="px-3 py-2 text-right font-semibold tabular-nums">
                                        {{ number_format((float) $line['tank_waste_weight'], 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        @if($totalKg > 0)
                            <tfoot class="bg-gray-50">
                                <tr>
                                    <td class="px-3 py-2 text-sm font-semibold text-gray-800" @if($isBagMode) colspan="2" @endif>
                                        รวมทั้งหมด{{ $isBagMode && $bagCount > 0 ? ' ('.$bagCount.' ถุง)' : '' }}
                                    </td>
                                    <td class="px-3 py-2 text-right text-sm font-bold tabular-nums text-primary-700">
                                        {{ number_format($totalKg, 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            @elseif(!$showWeightsTable)
                <p class="portal-detail-note">
                    <i class="fas fa-scale-balanced" aria-hidden="true"></i>
                    ข้อมูลน้ำหนักจะแสดงเมื่อทีมเก็บขนบันทึกเสร็จ
                </p>
            @endif

            @if(!empty($photos))
                <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach($photos as $index => $photo)
                        @if(!empty($photo['url']))
                            <button type="button"
                                    class="portal-lightbox-trigger group block w-full overflow-hidden rounded-lg border border-gray-100 bg-gray-50"
                                    data-lightbox-src="{{ $photo['url'] }}"
                                    data-lightbox-title="รูปหลักฐาน"
                                    aria-label="ดูรูปหลักฐานขนาดใหญ่">
                                <img src="{{ $photo['url'] }}" alt="รูปหลักฐาน" class="aspect-[4/3] w-full object-cover transition group-hover:opacity-90 group-active:opacity-80">
                            </button>
                        @endif
                    @endforeach
                </div>
                @include('portal.partials.image-lightbox')
            @endif
        </div>
    @endif

    @if($links['track'] || $links['survey'])
        <div class="mt-4 flex flex-col gap-2 border-t border-gray-100 pt-4">
            @if($links['track'])
                <a href="{{ $links['track']['url'] }}" target="_blank" rel="noopener" class="portal-btn portal-btn--track portal-btn--block">
                    <i class="fas fa-map-marker-alt"></i> {{ $links['track']['label'] }}
                </a>
            @endif
            @if($links['survey'])
                <a href="{{ $links['survey']['url'] }}" target="_blank" rel="noopener" class="portal-btn portal-btn--survey portal-btn--block">
                    <i class="fas fa-star"></i> {{ $links['survey']['label'] }}
                </a>
            @endif
        </div>
    @endif
</div>

@push('scripts')
<x-csp-script>
(function () {
    var latInput = document.getElementById('portal-confirm-latitude');
    var lngInput = document.getElementById('portal-confirm-longitude');
    if (!latInput || !lngInput || !navigator.geolocation) {
        return;
    }

    navigator.geolocation.getCurrentPosition(function (position) {
        latInput.value = position.coords.latitude;
        lngInput.value = position.coords.longitude;
    });
})();
</x-csp-script>
@endpush
@endsection
