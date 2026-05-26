@extends('layouts.app')

@section('title', 'รายละเอียดโรงพยาบาล - TES Group')

@section('content')
<div class="p-4 md:p-6">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h2 class="text-xl font-bold text-gray-900">รายละเอียดโรงพยาบาล</h2>
            <p class="truncate text-sm text-gray-600">{{ $hospital->hospital_name }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('hospitals.edit', $hospital->id) }}"
               class="inline-flex items-center rounded-md bg-primary-600 px-3 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <i class="fas fa-edit mr-1.5"></i>แก้ไขข้อมูล
            </a>
            <a href="{{ route('hospitals.index') }}"
               class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-1.5"></i>กลับ
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">
            <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            <i class="fas fa-exclamation-circle mr-1"></i>{{ session('error') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50 px-4 py-3">
            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $hospital->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                    {{ $hospital->inactive == 0 ? 'ใช้งาน' : 'ระงับ' }}
                </span>
                @if(filled($hospital->hospital_code))
                    <span class="font-mono text-sm text-gray-600">{{ $hospital->hospital_code }}</span>
                @endif
                @if(filled($hospital->resolvedHospitalType()))
                    <span class="text-sm text-gray-600">{{ $hospital->resolvedHospitalType() }}</span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 p-5 xl:grid-cols-12 xl:gap-6 xl:p-6">
            <div class="space-y-6 xl:col-span-8">
                @include('hospitals.partials.show-main', compact('hospital'))
            </div>
            <div class="xl:col-span-4">
                @include('hospitals.partials.show-sidebar', compact('hospital'))
            </div>
        </div>
    </div>
</div>
@endsection
