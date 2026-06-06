@extends('layouts.app')

@section('title', 'รายละเอียดโรงพยาบาล - TES Group')

@section('content')
<div class="p-4 md:p-6">
    <div class="mb-6 tes-page-header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <a href="{{ route('hospitals.index') }}" class="mb-3 inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
                    <i class="fas fa-arrow-left mr-2"></i>กลับรายการโรงพยาบาล
                </a>
                <h2 class="mb-2 text-2xl font-bold text-gray-900">รายละเอียดโรงพยาบาล</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-gray-600">{{ $hospital->hospital_name }}</p>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $hospital->inactive == 0 ? 'bg-emerald-100 text-emerald-800 ring-emerald-200' : 'bg-red-100 text-red-800 ring-red-200' }}">
                        {{ $hospital->inactive == 0 ? 'ใช้งาน' : 'ระงับ' }}
                    </span>
                    @if(filled($hospital->hospital_code))
                        <span class="rounded-md bg-gray-100 px-2 py-0.5 font-mono text-xs text-gray-600">{{ $hospital->hospital_code }}</span>
                    @endif
                    @if(filled($hospital->resolvedHospitalType()))
                        <span class="text-sm text-gray-500">{{ $hospital->resolvedHospitalType() }}</span>
                    @endif
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <a href="{{ route('hospitals.edit', $hospital->id) }}"
                   class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-primary-700">
                    <i class="fas fa-edit mr-2"></i>แก้ไขข้อมูล
                </a>
                <a href="{{ route('hospitals.index') }}"
                   class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition-colors hover:bg-gray-50">
                    <i class="fas fa-list mr-2"></i>รายการทั้งหมด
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

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <div class="space-y-6 xl:col-span-8">
            @include('hospitals.partials.show-main', compact('hospital'))
        </div>
        <div class="xl:col-span-4">
            @include('hospitals.partials.show-sidebar', compact('hospital'))
        </div>
    </div>

    <div class="mt-6 space-y-6">
        @include('hospitals.partials.show-collection-stats', compact('hospital', 'statsFilter', 'collectionReport', 'linkedTanks'))
        @include('hospitals.partials.show-collection-jobs', compact('collectionJobs'))
    </div>
</div>
@endsection
