@extends('layouts.portal')

@section('title', 'ติดตาม '.$transaction->display_ref_no)

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'tracking'])
@endsection

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
<a href="{{ route('portal.tracking.index') }}" class="portal-back-link">
    <i class="fas fa-arrow-left text-xs"></i> รายการติดตาม
</a>

<div class="tes-card tes-card-static portal-card mb-3 !py-3">
    <p class="font-mono text-sm font-semibold">{{ $transaction->display_ref_no }}</p>
    <p class="text-sm text-gray-600">
        {{ $transaction->doc_date?->format('d/m/Y') }}
        @if($driverName) · คนขับ {{ $driverName }} @endif
    </p>
    <span class="mt-2 inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $tracking['badge_class'] }}">
        {{ $tracking['label'] }}
    </span>
</div>

@if($tracking['can_poll'])
    @include('portal.tracking.partials.map', [
        'apiUrl' => route('portal.tracking.data', $transaction->id),
        'pollSeconds' => $pollSeconds,
        'tileUrl' => $tileUrl,
        'tileAttribution' => $tileAttribution,
    ])
@else
    <div class="portal-alert portal-alert--warning mb-0">
        <i class="fas fa-circle-info shrink-0 mt-0.5"></i>
        <span>{{ $tracking['message'] }}</span>
    </div>
@endif
@endsection
