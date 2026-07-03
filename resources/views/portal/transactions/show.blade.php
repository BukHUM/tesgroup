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
        $canConfirm = empty($confirm['confirmed']) && !empty($confirm['photos_complete']);
    @endphp
    @if($canConfirm)
        <div class="mt-4 border-t border-gray-100 pt-4">
            <h2 class="portal-label mb-2">ยืนยันน้ำหนัก (PIN)</h2>
            <p class="mb-3 text-sm text-gray-600">กรอก PIN 6 หลักที่พนักงานแจ้งให้</p>
            <form method="post" action="{{ route('portal.transactions.confirm', $transaction->id) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="flex-1">
                    <label for="pin" class="sr-only">PIN</label>
                    <input type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" name="pin" id="pin" required
                           class="portal-input w-full font-mono text-lg tracking-widest" placeholder="••••••" autocomplete="one-time-code">
                </div>
                <button type="submit" class="portal-btn portal-btn--primary">ยืนยัน</button>
            </form>
        </div>
    @elseif(!empty($confirm['confirmed']))
        <div class="mt-4 border-t border-gray-100 pt-4">
            <p class="text-sm font-semibold text-emerald-700">
                <i class="fas fa-check-circle mr-1"></i> ยืนยันน้ำหนักแล้ว
                @if(!empty($confirm['confirmed_at']))
                    · {{ \Carbon\Carbon::parse($confirm['confirmed_at'])->format('d/m/Y H:i') }}
                @endif
            </p>
            <a href="{{ route('portal.transactions.receipt', $transaction->id) }}" class="portal-btn portal-btn--secondary mt-3 inline-flex">
                <i class="fas fa-receipt mr-1"></i> ดู/พิมพ์ใบเสร็จ
            </a>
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
