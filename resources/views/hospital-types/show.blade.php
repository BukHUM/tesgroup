@extends('layouts.app')

@section('title', 'รายละเอียดประเภทโรงพยาบาล - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">รายละเอียดประเภทโรงพยาบาล</h2>
                <p class="text-gray-600">{{ $hospitalType->type_name }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('hospital-types.edit', $hospitalType) }}" class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                    <i class="fas fa-edit mr-2"></i>แก้ไข
                </a>
                <a href="{{ route('hospital-types.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-arrow-left mr-2"></i>กลับ
                </a>
            </div>
        </div>
    </div>

    <div class="max-w-3xl">
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 bg-slate-50 px-6 py-4">
                <h3 class="text-lg font-semibold text-gray-900">ข้อมูลประเภท</h3>
            </div>
            <div class="p-6">
                <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">ชื่อประเภท</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">{{ $hospitalType->type_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">รหัส</dt>
                        <dd class="mt-1 text-sm text-gray-900">#{{ $hospitalType->id }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">สถานะ</dt>
                        <dd class="mt-1">
                            <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $hospitalType->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $hospitalType->status_text }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">โรงพยาบาลที่ใช้ประเภทนี้</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            {{ $hospitalType->hospitals_count }} แห่ง
                            @if($hospitalType->hospitals_count > 0)
                                <a href="{{ route('hospitals.index', ['type' => $hospitalType->type_name]) }}" class="ml-2 font-medium text-primary-600 hover:underline">ดูรายการ</a>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">อัปเดตล่าสุด</dt>
                        <dd class="mt-1 text-sm text-gray-900">@datetime($hospitalType->updated_at)</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">แก้ไขโดย</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $hospitalType->updater->name ?? 'ไม่ระบุ' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
