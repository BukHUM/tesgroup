@extends('layouts.portal')

@section('title', $transaction->display_ref_no)

@section('header')
    @include('portal.partials.header', [
        'hospital' => $hospital,
        'displayName' => $displayName,
        'allowedHospitalCount' => $allowedHospitalCount,
        'currentRoute' => 'transactions',
    ])
@endsection

@section('content')
<div class="mb-4">
    <a href="{{ route('portal.transactions.index', ['tab' => $tab]) }}"
       class="inline-flex items-center text-sm text-blue-700 hover:underline">
        <i class="fas fa-arrow-left mr-1.5 text-xs"></i> กลับรายการ
    </a>
</div>

<div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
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

    <dl class="mt-4 space-y-3 text-sm">
        <div class="grid grid-cols-2 gap-3">
            <div>
                <dt class="text-xs text-gray-500">เวลาเข้า (ตามแผน)</dt>
                <dd class="font-medium">{{ $timeIn ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">เวลาออก (ตามแผน)</dt>
                <dd class="font-medium">{{ $timeOut ?? '—' }}</dd>
            </div>
        </div>
        @if($transaction->wasteType)
            <div>
                <dt class="text-xs text-gray-500">ประเภทขยะ</dt>
                <dd class="font-medium">{{ $transaction->wasteType->waste_name }}</dd>
            </div>
        @endif
        <div>
            <dt class="text-xs text-gray-500">คนขับ</dt>
            <dd class="font-medium">{{ $driverName ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs text-gray-500">ผู้เก็บ</dt>
            <dd class="font-medium">
                @if(count($workerNames) > 0)
                    {{ implode(', ', $workerNames) }}
                @else
                    —
                @endif
            </dd>
        </div>
        @if($transaction->collectionSatisfaction)
            <div>
                <dt class="text-xs text-gray-500">คะแนนประเมิน</dt>
                <dd class="font-medium">
                    {{ $transaction->collectionSatisfaction->score }}/5
                    <span class="text-xs text-gray-500">
                        · {{ $transaction->collectionSatisfaction->submitted_at?->format('d/m/Y H:i') }}
                    </span>
                </dd>
            </div>
        @endif
    </dl>

    @if($links['track'] || $links['survey'])
        <div class="mt-4 flex flex-col gap-2 border-t border-gray-100 pt-4">
            @if($links['track'])
                <a href="{{ $links['track']['url'] }}" target="_blank" rel="noopener"
                   class="flex items-center justify-center gap-2 rounded-lg bg-sky-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-sky-700">
                    <i class="fas fa-map-marker-alt"></i>
                    {{ $links['track']['label'] }}
                </a>
            @endif
            @if($links['survey'])
                <a href="{{ $links['survey']['url'] }}" target="_blank" rel="noopener"
                   class="flex items-center justify-center gap-2 rounded-lg border border-blue-600 bg-white px-4 py-2.5 text-sm font-medium text-blue-700 hover:bg-blue-50">
                    <i class="fas fa-star"></i>
                    {{ $links['survey']['label'] }}
                </a>
            @endif
        </div>
    @endif
</div>
@endsection
