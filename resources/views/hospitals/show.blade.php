@extends('layouts.app')

@section('title', 'รายละเอียดโรงพยาบาล - TES Group')

@section('content')
<div class="p-4 md:p-6">
    {{-- Header --}}
    <div class="mb-5">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <a href="{{ route('hospitals.index') }}" class="mb-2 inline-flex items-center text-sm text-gray-500 hover:text-gray-800">
                    <i class="fas fa-arrow-left mr-1.5 text-xs"></i>กลับรายการโรงพยาบาล
                </a>
                <h2 class="text-xl font-bold text-gray-900 sm:text-2xl">รายละเอียดโรงพยาบาล</h2>
                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                    <span class="font-medium text-gray-700">{{ $hospital->hospital_name }}</span>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $hospital->inactive == 0 ? 'bg-emerald-100 text-emerald-800 ring-emerald-200' : 'bg-red-100 text-red-800 ring-red-200' }}">
                        {{ $hospital->inactive == 0 ? 'ใช้งาน' : 'ระงับ' }}
                    </span>
                    @if(filled($hospital->hospital_code))
                        <span class="rounded-md bg-gray-100 px-2 py-0.5 font-mono text-xs text-gray-600">{{ $hospital->hospital_code }}</span>
                    @endif
                    @if(filled($hospital->resolvedHospitalType()))
                        <span class="text-xs text-gray-500">{{ $hospital->resolvedHospitalType() }}</span>
                    @endif
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <a href="{{ route('hospitals.collection-jobs', $hospital) }}"
                   class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-800 shadow-sm transition-colors hover:bg-emerald-100">
                    <i class="fas fa-truck mr-2"></i>รายการเก็บขน
                </a>
                <a href="{{ route('hospitals.edit', $hospital->id) }}"
                   class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-primary-700">
                    <i class="fas fa-edit mr-2"></i>แก้ไขข้อมูล
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 flex items-start gap-2 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="fas fa-check-circle mt-0.5 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i class="fas fa-exclamation-circle mt-0.5 shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Dashboard สถิติ — ด้านบน ผู้บริหารเห็นภาพรวมก่อน --}}
    <div class="mb-8">
        @include('hospitals.partials.show-collection-stats', compact('hospital', 'statsFilter', 'collectionReport', 'dashboardMetrics', 'linkedTanks'))
    </div>

    {{-- รายละเอียดโรงพยาบาล --}}
    <div class="border-t border-gray-200 pt-6">
        <h3 class="mb-5 text-sm font-semibold uppercase tracking-wide text-gray-500">ข้อมูลโรงพยาบาล</h3>
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <div class="space-y-6 xl:col-span-8">
                @include('hospitals.partials.show-main', compact('hospital', 'factoryMapping', 'factoriesById'))
            </div>
            <div class="xl:col-span-4">
                @include('hospitals.partials.show-sidebar', compact('hospital'))
            </div>
        </div>
    </div>
</div>
@endsection
