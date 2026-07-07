@extends('layouts.portal')

@section('title', $transaction->display_ref_no)

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'transactions'])
@endsection

@section('content')
<a href="{{ route('portal.transactions.index', ['tab' => $tab]) }}" class="portal-back-link">
    <i class="fas fa-arrow-left text-xs"></i> กลับรายการ
</a>

<div class="tes-card tes-card-static portal-card">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <h1 class="font-mono text-lg font-bold text-gray-900">{{ $transaction->display_ref_no }}</h1>
            <p class="mt-1 text-sm text-gray-600">{{ $transaction->doc_date?->format('d/m/Y') }}</p>
        </div>
        <span class="{{ $status['badge_class'] }}">{{ $status['label'] }}</span>
    </div>

    @if($seriesBadge)
        <p class="mt-2 text-xs text-violet-700"><i class="fas fa-layer-group mr-1"></i>{{ $seriesBadge }}</p>
    @endif

    <dl class="mt-4 space-y-3 text-sm border-t border-gray-100 pt-4">
        <div class="grid grid-cols-2 gap-3">
            <div>
                <dt class="portal-label mb-0">เวลาเข้า (ตามแผน)</dt>
                <dd class="font-semibold">{{ $timeIn ?? '—' }}</dd>
            </div>
            <div>
                <dt class="portal-label mb-0">เวลาออก (ตามแผน)</dt>
                <dd class="font-semibold">{{ $timeOut ?? '—' }}</dd>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <dt class="portal-label mb-0">เวลาเข้าจริง</dt>
                <dd class="font-semibold {{ $actualTimeIn ? 'text-gray-900' : 'text-gray-400' }}">{{ $actualTimeIn ?? '—' }}</dd>
            </div>
            <div>
                <dt class="portal-label mb-0">เวลาออกจริง</dt>
                <dd class="font-semibold {{ $actualTimeOut ? 'text-gray-900' : 'text-gray-400' }}">{{ $actualTimeOut ?? '—' }}</dd>
            </div>
        </div>
        @if($transaction->wasteType)
            <div>
                <dt class="portal-label mb-0">ประเภทขยะ</dt>
                <dd class="font-semibold">{{ $transaction->wasteType->waste_name }}</dd>
            </div>
        @endif
        <div>
            <dt class="portal-label mb-0">คนขับ</dt>
            <dd class="font-semibold">{{ $driverName ?? '—' }}</dd>
        </div>
        <div>
            <dt class="portal-label mb-0">ผู้เก็บ</dt>
            <dd class="font-semibold">{{ count($workerNames) > 0 ? implode(', ', $workerNames) : '—' }}</dd>
        </div>
        @if($transaction->collectionSatisfaction)
            <div>
                <dt class="portal-label mb-0">คะแนนประเมิน</dt>
                <dd class="font-semibold">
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

    @php
        $confirm = $confirmationStatus ?? [];
        $review = $confirmReview ?? [];
        $portalSyncState = $review['portal_sync_state'] ?? '';
        $portalSyncLabel = $review['portal_sync_label'] ?? '';
        $weights = $review['weights'] ?? [];
        $photos = $review['photos'] ?? [];
        $totalKg = (float) ($review['total_kg'] ?? 0);
        $isBagMode = !empty($review['is_bag_mode']);
        $bagCount = (int) ($review['bag_count'] ?? 0);
        $canConfirm = $portalSyncState === \App\Support\PortalSyncState::READY_TO_CONFIRM;
        $isConfirmed = $portalSyncState === \App\Support\PortalSyncState::CONFIRMED;
        $evidenceChecklist = $review['evidence_checklist'] ?? [];
        $showWeightsTable = $totalKg > 0;
        $showEvidenceSection = in_array($portalSyncState, [
            \App\Support\PortalSyncState::SYNCING,
            \App\Support\PortalSyncState::AWAITING_EVIDENCE,
            \App\Support\PortalSyncState::READY_TO_CONFIRM,
            \App\Support\PortalSyncState::CONFIRMED,
        ], true);
    @endphp

    @if($portalSyncLabel !== '')
        <div class="mt-3 rounded-lg border px-3 py-2 text-sm
            @if($canConfirm) border-indigo-200 bg-indigo-50 text-indigo-900
            @elseif($isConfirmed) border-emerald-200 bg-emerald-50 text-emerald-900
            @else border-amber-200 bg-amber-50 text-amber-900 @endif">
            <i class="fas fa-info-circle mr-1"></i>{{ $portalSyncLabel }}
            @if($canConfirm)
                <span class="block mt-1 text-xs font-normal">กรอก PIN ด้านล่างเพื่อยืนยัน</span>
            @elseif($isConfirmed && !empty($confirmationConfirmer['line_user_id']))
                <span class="mt-1 block text-xs font-normal">
                    <i class="fab fa-line mr-0.5" aria-hidden="true"></i>
                    ยืนยันโดย LINE
                    <span class="font-mono">{{ $confirmationConfirmer['line_user_id'] }}</span>
                    @if(!empty($confirmationConfirmer['display_name']))
                        <span class="font-sans">({{ $confirmationConfirmer['display_name'] }})</span>
                    @endif
                </span>
            @endif
        </div>
    @endif

    @if($showEvidenceSection)
        <div class="mt-4 border-t border-gray-100 pt-4">
            <h2 class="portal-label mb-2">สรุปน้ำหนักและหลักฐาน</h2>

            @if(!$canConfirm && !$isConfirmed)
                <ul class="mb-3 space-y-1 text-sm text-gray-700">
                    <li>
                        @if(!empty($evidenceChecklist['weights_complete']))
                            <i class="fas fa-check-circle text-emerald-600 mr-1"></i>
                        @else
                            <i class="far fa-circle text-gray-400 mr-1"></i>
                        @endif
                        น้ำหนักบันทึกแล้ว
                    </li>
                    <li>
                        @if(!empty($evidenceChecklist['photos_complete']))
                            <i class="fas fa-check-circle text-emerald-600 mr-1"></i>
                        @else
                            <i class="far fa-circle text-gray-400 mr-1"></i>
                        @endif
                        รูปหลักฐานครบ
                    </li>
                    <li>
                        @if(!empty($evidenceChecklist['pin_active']))
                            <i class="fas fa-check-circle text-emerald-600 mr-1"></i>
                        @else
                            <i class="far fa-circle text-gray-400 mr-1"></i>
                        @endif
                        พร้อมยืนยัน PIN
                    </li>
                </ul>
            @endif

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
                <p class="text-sm text-gray-600">ข้อมูลน้ำหนักจะแสดงเมื่อทีมเก็บขนบันทึกเสร็จ</p>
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

    @if($canConfirm)
        <div class="mt-4 border-t border-gray-100 pt-4">
            <h2 class="portal-label mb-2">ยืนยันน้ำหนัก (PIN)</h2>
            <div class="portal-alert portal-alert--warning mb-3 text-sm">
                <i class="fas fa-info-circle shrink-0"></i>
                <span>
                    หากลูกค้าไม่อยู่หน้างาน สามารถตรวจสอบรูป/น้ำหนักด้านบนแล้วกรอก PIN 6 หลักที่โรงพยาบาลตั้งไว้ได้จากพอร์ทัลนี้
                    (ทีมภาคสนามจะดำเนินการต่อหลังยืนยัน)
                </span>
            </div>
            <form method="post" action="{{ route('portal.transactions.confirm', $transaction->id) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="flex-1">
                    <label for="pin" class="sr-only">PIN</label>
                    <input type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" name="pin" id="pin" required
                           class="portal-input w-full font-mono text-lg tracking-widest" placeholder="••••••" autocomplete="one-time-code">
                </div>
                <button type="submit" class="portal-btn portal-btn--primary">ยืนยันน้ำหนัก</button>
            </form>
        </div>
    @elseif($isConfirmed)
        <div class="mt-4 border-t border-gray-100 pt-4">
            <p class="text-sm font-semibold text-emerald-700">
                <i class="fas fa-check-circle mr-1"></i> ยืนยันน้ำหนักแล้ว
                @if(!empty($confirm['confirmed_at']))
                    · {{ \Carbon\Carbon::parse($confirm['confirmed_at'])->format('d/m/Y H:i') }}
                @endif
                @if(($confirm['confirmed_via'] ?? '') === 'portal')
                    <span class="font-normal text-gray-600">· ผ่านพอร์ทัลลูกค้า</span>
                @endif
            </p>
            @if(!empty($confirmationConfirmer['line_user_id']))
                <p class="mt-1 text-xs text-gray-600">
                    <i class="fab fa-line mr-0.5" aria-hidden="true"></i>
                    LINE ID ผู้ยืนยัน:
                    <span class="font-mono text-gray-800">{{ $confirmationConfirmer['line_user_id'] }}</span>
                    @if(!empty($confirmationConfirmer['display_name']))
                        <span>· {{ $confirmationConfirmer['display_name'] }}</span>
                    @endif
                </p>
            @endif
            <a href="{{ route('portal.transactions.receipt', $transaction->id) }}" class="portal-btn portal-btn--secondary mt-3 inline-flex">
                <i class="fas fa-receipt mr-1"></i> ดู/พิมพ์ใบเสร็จ
            </a>
        </div>
    @elseif(!$canConfirm && !$isConfirmed && empty($evidenceChecklist['pin_active']))
        <div class="mt-4 border-t border-gray-100 pt-4">
            <p class="text-sm text-amber-800">โรงพยาบาลยังไม่ได้ตั้ง PIN ลูกค้า — ติดต่อเจ้าหน้าที่โรงกำจัด</p>
        </div>
    @endif

    @if($links['track'] || $links['survey'])
        <div class="mt-4 flex flex-col gap-2 border-t border-gray-100 pt-4">
            @if($links['track'])
                <a href="{{ $links['track']['url'] }}" target="_blank" rel="noopener" class="portal-btn portal-btn--primary portal-btn--block !bg-sky-600 hover:!bg-sky-700">
                    <i class="fas fa-map-marker-alt"></i> {{ $links['track']['label'] }}
                </a>
            @endif
            @if($links['survey'])
                <a href="{{ $links['survey']['url'] }}" target="_blank" rel="noopener" class="portal-btn portal-btn--secondary portal-btn--block !text-primary-600 !border-primary-600">
                    <i class="fas fa-star"></i> {{ $links['survey']['label'] }}
                </a>
            @endif
        </div>
    @endif
</div>
@endsection
