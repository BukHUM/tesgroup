@extends('layouts.app')

@php
    $seriesMode = $seriesMode ?? false;
    $collectionJobsQuery = static function (array $extra = []) use ($hospital, $seriesMode, $seriesId, $anchor, $request) {
        return route('hospitals.collection-jobs', array_filter(array_merge(
            ['hospital' => $hospital->id],
            $seriesMode ? ['series_id' => $seriesId, 'anchor' => $anchor?->id] : [],
            $request->except(['status', 'page']),
            $extra
        ), static fn ($value) => $value !== null && $value !== ''));
    };
@endphp

@section('title', ($seriesMode ? 'ชุดสร้างล่วงหน้า' : 'รายการเก็บขน').' — '.$hospital->hospital_name)

@section('content')
<div class="p-4 md:p-6">
    <div class="mb-6 tes-page-header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                @if($seriesMode && $anchor)
                    <a href="{{ route('transactions.show', $anchor) }}" class="mb-3 inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
                        <i class="fas fa-arrow-left mr-2"></i>กลับรายการที่เลือก
                    </a>
                @else
                    <a href="{{ route('hospitals.show', $hospital) }}" class="mb-3 inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
                        <i class="fas fa-arrow-left mr-2"></i>กลับรายละเอียดโรงพยาบาล
                    </a>
                @endif
                <h2 class="mb-2 text-2xl font-bold text-gray-900">
                    {{ $seriesMode ? 'ชุดสร้างล่วงหน้า' : 'รายการเก็บขน' }}
                </h2>
                <p class="text-gray-600">
                    {{ $hospital->hospital_name }}
                    @if($seriesMode && ($seriesContext['stats']['total'] ?? 0) > 0)
                        &middot; {{ $seriesContext['stats']['total'] }} รายการ
                    @endif
                </p>
                @unless($seriesMode)
                    <p class="mt-1 text-sm text-gray-500">
                        ค้นหารายการจากโรงพยาบาล — เหมาะเมื่อลูกค้าแจ้งเปลี่ยนเวลาแต่ไม่ทราบรหัสรายการ
                    </p>
                @endunless
            </div>
            @unless($seriesMode)
                <div class="flex shrink-0 flex-wrap gap-2">
                    <button type="button"
                            data-open-collection-job-form
                            data-title="เพิ่มรายการเก็บขน"
                            data-url="{{ route('transactions.create', ['embed' => 1, 'hospital_id' => $hospital->id, 'return_to' => $returnTo]) }}"
                            class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-700">
                        <i class="fas fa-plus mr-2"></i>เพิ่มรายการ
                    </button>
                </div>
            @endunless
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('success') }}</div>
    @endif
    @if(session('info'))
        <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">{{ session('info') }}</div>
    @endif

    @if($seriesMode)
        @include('hospitals.partials.collection-jobs-series-panel', [
            'seriesContext' => $seriesContext,
            'seriesId' => $seriesId,
            'returnTo' => $returnTo,
            'anchor' => $anchor,
        ])
    @endif

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach([
            '' => 'ทั้งหมด',
            'scheduled' => 'ตั้งล่วงหน้า',
            'pending' => 'รอวันนี้',
            'in_progress' => 'กำลังดำเนินการ',
            'overdue' => 'เกินกำหนด',
            'completed' => 'เสร็จแล้ว',
        ] as $statusKey => $statusLabel)
            <a href="{{ $collectionJobsQuery($statusKey !== '' ? ['status' => $statusKey] : []) }}"
               class="rounded-lg border px-3 py-1.5 text-xs font-medium transition-colors {{ ($request->input('status', '') === $statusKey) ? 'border-primary-600 bg-primary-600 text-white' : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300' }}">
                {{ $statusLabel }}
            </a>
        @endforeach
        @if($seriesMode)
            <a href="{{ route('hospitals.collection-jobs', $hospital) }}"
               class="rounded-lg border border-violet-200 bg-violet-50 px-3 py-1.5 text-xs font-medium text-violet-800 hover:border-violet-300">
                <i class="fas fa-list mr-1"></i>ดูรายการทั้งหมดของ รพ.
            </a>
        @endif
    </div>

    <div class="mb-6 rounded-lg border border-gray-200 bg-white shadow-sm">
        <form method="GET" action="{{ route('hospitals.collection-jobs', $hospital) }}" class="border-b border-gray-100 p-4">
            @if($seriesMode)
                <input type="hidden" name="series_id" value="{{ $seriesId }}">
                @if($anchor)
                    <input type="hidden" name="anchor" value="{{ $anchor->id }}">
                @endif
            @endif
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.2fr)_minmax(9rem,10.5rem)_minmax(9rem,10.5rem)_auto] lg:items-end">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">คำค้นหา</label>
                    <input type="text" name="search" value="{{ $request->input('search') }}"
                           placeholder="รหัสรายการ, หมายเหตุ…"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/30">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">วันที่เริ่มต้น</label>
                    <div class="relative">
                        <input type="text" id="hospital_jobs_start_display"
                               value="{{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/m/Y') : '' }}"
                               placeholder="dd/mm/yyyy" readonly
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 pr-10 text-sm">
                        <input type="hidden" name="start_date" id="hospital_jobs_start_hidden" value="{{ $startDate }}">
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                            <i class="fas fa-calendar-alt text-gray-400"></i>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">วันที่สิ้นสุด</label>
                    <div class="relative">
                        <input type="text" id="hospital_jobs_end_display"
                               value="{{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d/m/Y') : '' }}"
                               placeholder="dd/mm/yyyy" readonly
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 pr-10 text-sm">
                        <input type="hidden" name="end_date" id="hospital_jobs_end_hidden" value="{{ $endDate }}">
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                            <i class="fas fa-calendar-alt text-gray-400"></i>
                        </div>
                    </div>
                </div>
                <div class="flex gap-2">
                    @if($request->filled('status'))
                        <input type="hidden" name="status" value="{{ $request->input('status') }}">
                    @endif
                    <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm text-white hover:bg-primary-700">
                        <i class="fas fa-search mr-1.5"></i>ค้นหา
                    </button>
                    <a href="{{ $seriesMode ? route('hospitals.collection-jobs', array_filter(['hospital' => $hospital->id, 'series_id' => $seriesId, 'anchor' => $anchor?->id])) : route('hospitals.collection-jobs', $hospital) }}"
                       class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                        ล้าง
                    </a>
                </div>
            </div>
        </form>

        @php
            use App\Support\BacklogResolutionPolicy;
            $isOverdueView = $request->input('status') === 'overdue';
            $canUserResolveBacklog = auth()->user() && BacklogResolutionPolicy::canResolve(auth()->user());
            $showBacklogResolve = $isOverdueView && $canUserResolveBacklog;
        @endphp
        @if($showBacklogResolve)
            @include('transactions.partials.backlog-resolve-bar')
            <div class="px-6 py-2 text-sm text-amber-900 bg-amber-50/70 border-b border-amber-100">
                <i class="fas fa-info-circle mr-1"></i>
                งานค้างที่<strong>ยังไม่เริ่มเก็บ</strong> — เลือกแล้วกด「จัดการงานค้าง」เพื่อยกเลิกหรือรวมวัน
                · รายการที่<strong>เก็บเสร็จแล้ว</strong> (กำลังส่ง/รอรับที่โรงกำจัด) ให้กด「รับที่โรงกำจัด」หรือไปเมนู <strong>รถปฏิบัติงาน</strong>
            </div>
            @include('transactions.partials.backlog-resolve-modal')
        @endif

        @include('transactions.partials.index-table', [
            'transactions' => $transactions,
            'hideHospitalColumn' => true,
            'returnTo' => $returnTo,
            'useFormModal' => true,
            'highlightTransactionId' => $seriesMode ? ($anchor?->id) : null,
            'showBulkSelect' => ! $isOverdueView,
            'showBacklogResolveSelect' => $showBacklogResolve,
            'showBacklogOperationalOnly' => $isOverdueView && ! $canUserResolveBacklog,
            'emptyMessage' => $seriesMode
                ? 'ไม่มีรายการในชุดล่วงหน้านี้ในช่วงที่เลือก'
                : 'ไม่มีรายการเก็บขนของโรงพยาบาลนี้ในช่วงที่เลือก',
        ])
    </div>
</div>

@include('transactions.partials.delete-series-script', [
    'dynamic' => true,
    'transaction' => null,
])
@include('hospitals.partials.collection-job-form-modal', ['hospital' => $hospital])
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@if($request->input('status') === 'overdue')
    @include('transactions.partials.backlog-resolve-scripts')
@endif
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dateConfig = {
        dateFormat: 'd/m/Y',
        allowInput: true,
        clickOpens: true,
        onChange: function (selectedDates, dateStr, instance) {
            const hidden = instance.element.nextElementSibling;
            if (hidden) {
                hidden.value = selectedDates.length > 0
                    ? instance.formatDate(selectedDates[0], 'Y-m-d')
                    : '';
            }
        },
    };
    const startEl = document.getElementById('hospital_jobs_start_display');
    const endEl = document.getElementById('hospital_jobs_end_display');
    if (startEl) flatpickr(startEl, dateConfig);
    if (endEl) flatpickr(endEl, dateConfig);
});
</script>
@endpush
