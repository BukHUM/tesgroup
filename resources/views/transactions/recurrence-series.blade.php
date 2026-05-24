@extends('layouts.app')

@section('title', 'จัดการชุดล่วงหน้า - TES Group')

@section('content')
@php
    $series = $seriesContext['series'] ?? null;
    $siblings = $seriesContext['siblings'] ?? collect();
    $stats = $seriesContext['stats'] ?? ['total' => 0, 'completed' => 0, 'pending' => 0, 'overdue' => 0, 'editable' => 0];
    $canExtend = $seriesContext['can_extend'] ?? false;
    $extendHint = $seriesContext['extend_hint'] ?? null;
    $hospitalName = $series?->hospital?->hospital_name ?? $anchor->hospital?->hospital_name ?? '-';
@endphp
<div class="p-6">
    <div class="mb-8 tes-page-header">
        <a href="{{ route('transactions.show', $anchor) }}" class="mb-3 inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
            <i class="fas fa-arrow-left mr-2"></i>กลับรายการที่เลือก
        </a>
        <h2 class="mb-1 text-2xl font-bold text-gray-900">ชุดสร้างล่วงหน้า</h2>
        <p class="text-gray-600">{{ $hospitalName }} &middot; {{ $stats['total'] }} รายการ</p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('success') }}</div>
    @endif
    @if(session('info'))
        <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">{{ session('info') }}</div>
    @endif

    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-5">
        <div class="rounded-xl border border-gray-200 bg-white p-4 text-center shadow-sm">
            <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] }}</p>
            <p class="mt-1 text-xs text-gray-500">ทั้งหมด</p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center">
            <p class="text-2xl font-bold text-emerald-800">{{ $stats['completed'] }}</p>
            <p class="mt-1 text-xs text-emerald-700">เสร็จสิ้น</p>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-center">
            <p class="text-2xl font-bold text-amber-800">{{ $stats['pending'] }}</p>
            <p class="mt-1 text-xs text-amber-700">รอดำเนินการ</p>
        </div>
        <div class="rounded-xl border border-orange-200 bg-orange-50 p-4 text-center">
            <p class="text-2xl font-bold text-orange-800">{{ $stats['overdue'] }}</p>
            <p class="mt-1 text-xs text-orange-700">เกินกำหนด</p>
        </div>
        <div class="rounded-xl border border-violet-200 bg-violet-50 p-4 text-center">
            <p class="text-2xl font-bold text-violet-800">{{ $stats['editable'] }}</p>
            <p class="mt-1 text-xs text-violet-700">แก้ไขได้</p>
        </div>
    </div>

    @if($series)
        <div class="mb-6 rounded-xl border border-gray-200 bg-white p-4 text-sm shadow-sm">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-gray-500">ความถี่</dt>
                    <dd class="font-medium">{{ match($series->frequency) {
                        'daily' => 'ทุกวัน', 'weekly' => 'ทุกสัปดาห์', 'biweekly' => 'ทุก 2 สัปดาห์',
                        'monthly' => 'ทุกเดือน', 'flexible' => 'ตารางยืดหยุ่น', default => $series->frequency,
                    } }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">ช่วงวันที่</dt>
                    <dd class="font-medium">{{ $series->doc_date_start->format('d/m/Y') }} – {{ $series->repeat_until->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">สร้างโดย</dt>
                    <dd class="font-medium">{{ $series->creator?->full_name ?? '-' }}</dd>
                </div>
            </dl>
            @if($canExtend)
                <form method="POST" action="{{ route('transactions.recurrence-series.extend', $seriesId) }}" class="mt-4"
                      onsubmit="return confirm('ขยายชุดล่วงหน้าโดยสร้างรายการเพิ่มตามความถี่เดิม?')">
                    @csrf
                    <button type="submit" class="inline-flex items-center rounded-lg bg-violet-600 px-4 py-2 text-sm font-medium text-white hover:bg-violet-700">
                        <i class="fas fa-plus-circle mr-2"></i>ขยายชุด (สร้างรายการเพิ่ม)
                    </button>
                </form>
            @elseif($extendHint)
                <p class="mt-3 text-xs text-gray-500"><i class="fas fa-info-circle mr-1"></i>{{ $extendHint }}</p>
            @endif
        </div>
    @else
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            ชุดนี้สร้างก่อนมี metadata — ดูและแก้ไขรายการทีละรายการได้ แต่ไม่สามารถขยายอัตโนมัติได้
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">รหัส</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">วันที่</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">เวลา</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">สถานะ</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($siblings as $row)
                        @php
                            $status = \App\Support\TransactionListStatus::resolve($row);
                            $refNo = $row->display_ref_no ?? \App\Support\TransactionRefNo::display($row->ref_no ?? null, $row->id);
                            $canEditRow = \App\Support\TransactionEditEligibility::canEdit($row);
                        @endphp
                        <tr class="{{ (int) $row->id === (int) $anchor->id ? 'bg-violet-50/50' : '' }}">
                            <td class="whitespace-nowrap px-4 py-3">
                                {{ (int) $row->recurrence_index + 1 }}
                                @if($row->recurrence_overridden ?? false)
                                    <span class="text-amber-600" title="แก้ไขเฉพาะรายการ">*</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $refNo }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $row->doc_date?->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                                {{ $row->time_in ?? '-' }}@if($row->time_out) – {{ $row->time_out }}@endif
                            </td>
                            <td class="px-4 py-3"><span class="{{ $status['badge_class'] }}">{{ $status['label'] }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right space-x-2">
                                <a href="{{ route('transactions.show', $row->id) }}" class="text-primary-600 hover:underline">ดู</a>
                                @if($canEditRow)
                                    <a href="{{ route('transactions.edit', $row->id) }}" class="text-success-600 hover:underline">แก้ไข</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection