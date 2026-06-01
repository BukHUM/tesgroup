@extends('layouts.portal')

@section('title', 'ติดตามรถเก็บขน')

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'tracking'])
@endsection

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
<div class="portal-track-page">
    @include('portal.tracking.partials.info', ['context' => $context])

    @include('portal.tracking.partials.map', [
        'apiUrl' => route('portal.tracking.data'),
        'pollSeconds' => $pollSeconds,
        'tileUrl' => $tileUrl,
        'tileAttribution' => $tileAttribution,
    ])
</div>
@endsection
