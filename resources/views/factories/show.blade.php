@extends('layouts.app')

@section('title', 'รายละเอียดโรงกำจัดมูลฝอย - TES Group')

@section('content')
<div class="p-6">
    <div class="mb-8 tes-page-header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <a href="{{ route('factories.index') }}" class="mb-3 inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
                    <i class="fas fa-arrow-left mr-2"></i>กลับรายการโรงกำจัด
                </a>
                <h2 class="mb-2 text-2xl font-bold text-gray-900">รายละเอียดโรงกำจัดมูลฝอย</h2>
                <p class="text-gray-600">
                    {{ filled($factory->shot_name) ? $factory->shot_name : $factory->full_name }}
                    @if(filled($factory->factory_code))
                        <span class="text-gray-400">·</span>
                        <span class="font-mono text-sm">{{ $factory->factory_code }}</span>
                    @endif
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <a href="{{ route('factories.edit', ['factory' => $factory->id, 'return_to' => route('factories.show', $factory->id)]) }}"
                   class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-primary-700">
                    <i class="fas fa-edit mr-2"></i>แก้ไข
                </a>
                <a href="{{ route('factories.index') }}"
                   class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition-colors hover:bg-gray-50">
                    <i class="fas fa-arrow-left mr-2"></i>กลับ
                </a>
            </div>
        </div>
    </div>

    @include('factories.partials.save-success-alert')

    @if(session('error'))
        <div class="mb-6 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i class="fas fa-exclamation-circle mt-0.5 shrink-0"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="space-y-6 lg:col-span-8">
            @include('factories.partials.show-main', compact('factory'))
        </div>
        <div class="lg:col-span-4">
            @include('factories.partials.show-sidebar', compact('factory'))
        </div>
    </div>
</div>
@endsection
