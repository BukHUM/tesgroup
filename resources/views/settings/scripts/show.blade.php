@extends('layouts.app')

@section('title', $script['title'].' - เครื่องมือสคริปต์')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-8 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">{{ $script['title'] }}</h2>
            <p class="text-gray-600">{{ $script['description'] }}</p>
        </div>
        <a href="{{ route('settings.scripts.index') }}" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-2"></i>กลับรายการสคริปต์
        </a>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-1 space-y-4">
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-5">
                <h3 class="text-sm font-semibold text-gray-900 uppercase tracking-wide mb-3">ข้อมูลสคริปต์</h3>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500">คำสั่ง Artisan</dt>
                        <dd class="font-mono text-gray-800 mt-0.5">{{ $script['command'] }}</dd>
                    </div>
                    @if(!empty($script['cli_hint']))
                    <div>
                        <dt class="text-gray-500">CLI (เทอร์มินัล)</dt>
                        <dd class="font-mono text-xs text-gray-700 mt-0.5 break-all bg-gray-50 p-2 rounded">{{ $script['cli_hint'] }}</dd>
                    </div>
                    @endif
                    <div>
                        <dt class="text-gray-500">ระดับความเสี่ยง</dt>
                        <dd class="mt-0.5">
                            @php $d = $script['danger_level'] ?? 'low'; @endphp
                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium {{ $d === 'high' ? 'bg-red-100 text-red-800' : ($d === 'medium' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-700') }}">
                                {{ $d === 'high' ? 'สูง' : ($d === 'medium' ? 'ปานกลาง' : 'ต่ำ') }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900">
                <i class="fas fa-shield-alt mr-2"></i>
                @if(($script['options_view'] ?? '') === 'fill-hospital-coordinates')
                    การบันทึกพิกัดและที่อยู่มีผลต่อข้อมูลจริง — ตรวจสอบผล dry-run ให้ครบก่อนกดบันทึก
                @elseif(in_array($script['options_view'] ?? '', ['assign-hospital-regions', 'assign-factory-regions'], true))
                    การระบุภูมิภาคมีผลต่อข้อมูลจริง — ตรวจสอบผล dry-run ให้ครบก่อนบันทึก
                @elseif(($script['options_view'] ?? '') === 'create-tanks-bulk')
                    การสร้างถังมีผลต่อข้อมูลจริง — ตรวจสอบผล dry-run ให้ครบก่อนกดสร้างจริง
                @else
                    การลบจริงไม่สามารถย้อนกลับได้ ตรวจสอบผล dry-run ให้ครบก่อนกดลบ
                @endif
            </div>
        </div>

        <div class="xl:col-span-2">
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6">
                @if(($script['options_view'] ?? '') === 'delete-users-bulk')
                    @include('settings.scripts.partials.delete-users-bulk')
                @elseif(($script['options_view'] ?? '') === 'clear-hospital-routes')
                    @include('settings.scripts.partials.clear-hospital-routes')
                @elseif(($script['options_view'] ?? '') === 'clear-collection-transactions')
                    @include('settings.scripts.partials.clear-collection-transactions')
                @elseif(($script['options_view'] ?? '') === 'clear-factory-visit-workflow')
                    @include('settings.scripts.partials.clear-factory-visit-workflow')
                @elseif(($script['options_view'] ?? '') === 'assign-hospital-regions')
                    @include('settings.scripts.partials.assign-hospital-regions')
                @elseif(($script['options_view'] ?? '') === 'assign-factory-regions')
                    @include('settings.scripts.partials.assign-factory-regions')
                @elseif(($script['options_view'] ?? '') === 'fill-hospital-coordinates')
                    @include('settings.scripts.partials.fill-hospital-coordinates')
                @elseif(($script['options_view'] ?? '') === 'create-tanks-bulk')
                    @include('settings.scripts.partials.create-tanks-bulk', [
                        'parentZoneRoutes' => $parentZoneRoutes ?? collect(),
                        'hospitals' => $hospitals ?? collect(),
                    ])
                @elseif(($script['options_view'] ?? '') === 'reset-equipment-status')
                    @include('settings.scripts.partials.reset-equipment-status')
                @else
                    <p class="text-gray-500 text-sm">ยังไม่มีฟอร์มสำหรับสคริปต์นี้</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
