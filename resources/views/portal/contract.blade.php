@extends('layouts.portal')

@section('title', 'สัญญา')

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'dashboard'])
@endsection

@section('content')
<a href="{{ route('portal.dashboard') }}" class="portal-back-link">
    <i class="fas fa-arrow-left text-xs"></i> กลับภาพรวม
</a>

<div class="tes-card tes-card-static portal-card">
    <h1 class="portal-card__title"><i class="fas fa-file-contract"></i> สัญญาบริการเก็บขน</h1>
    <p class="text-sm text-gray-600">{{ $hospital->hospital_name }}</p>
    <div class="mt-4 border-t border-gray-100 pt-4">
        @include('portal.partials.contract-summary', [
            'contract' => $contract,
            'hasContractDocument' => $hasContractDocument ?? false,
            'compact' => false,
        ])
    </div>
</div>

@include('portal.partials.collection-schedule', compact('scheduleDisplay', 'scheduleStrict'))
@endsection
