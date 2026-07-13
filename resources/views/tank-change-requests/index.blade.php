@extends('layouts.app')

@section('title', 'คำขอเปลี่ยนข้อมูลถัง - TES Group')

@section('content')
@php
    $filters = [
        'pending' => 'รออนุมัติ',
        'approved' => 'อนุมัติแล้ว',
        'rejected' => 'ปฏิเสธ',
        'cancelled' => 'ยกเลิก',
        'all' => 'ทั้งหมด',
    ];
@endphp
<div class="p-6">
    <div class="tes-page-header mb-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">คำขอเปลี่ยนข้อมูลถัง</h2>
                <p class="text-gray-600">รายการที่พนักงานส่งจากแอป — อนุมัติแล้วระบบจะอัปเดตข้อมูลถังจริง</p>
            </div>
            <a href="{{ route('tanks.index') }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-drum mr-2"></i>
                ไปหน้าข้อมูลถัง
            </a>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach($filters as $key => $label)
            <a href="{{ route('tank-change-requests.index', ['status' => $key]) }}"
               class="inline-flex items-center rounded-full px-3 py-1.5 text-sm font-medium ring-1
                      {{ ($status ?? 'pending') === $key
                            ? 'bg-teal-600 text-white ring-teal-600'
                            : 'bg-white text-gray-700 ring-gray-200 hover:bg-gray-50' }}">
                {{ $label }}
                @if($key === 'pending' && ($pendingCount ?? 0) > 0)
                    <span class="ml-1.5 inline-flex min-w-[1.1rem] items-center justify-center rounded-full bg-white/20 px-1.5 text-[10px] font-bold leading-4">
                        {{ $pendingCount }}
                    </span>
                @endif
            </a>
        @endforeach
    </div>

    @if(($rows ?? collect())->isEmpty())
        <div class="rounded-lg border border-gray-200 bg-white p-8 text-center text-gray-600">
            <i class="fas fa-clipboard-list text-3xl text-gray-300 mb-3"></i>
            <p class="font-medium text-gray-800">ไม่มีรายการในตัวกรองนี้</p>
            <p class="text-sm mt-1">เมื่อพนักงานร้องขอเปลี่ยนที่ผูกถังจากแอป รายการจะแสดงที่นี่</p>
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3">วันเวลา</th>
                            <th class="px-4 py-3">ผู้ร้องขอ</th>
                            <th class="px-4 py-3">ถัง</th>
                            <th class="px-4 py-3">ของเดิม → ของใหม่</th>
                            <th class="px-4 py-3">หมายเหตุ</th>
                            <th class="px-4 py-3">สถานะ</th>
                            <th class="px-4 py-3 text-right">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($rows as $row)
                            @php
                                $fromName = $row->from_snapshot['hospital_name']
                                    ?? $row->fromHospital?->hospital_name
                                    ?? ($row->from_snapshot['location_note'] ?? null)
                                    ?? '—';
                                $isHighlight = ($highlightId ?? 0) > 0 && (int) $row->id === (int) $highlightId;
                            @endphp
                            <tr id="tank-change-{{ $row->id }}"
                                class="{{ $isHighlight ? 'bg-amber-50' : 'bg-white' }} hover:bg-slate-50/80">
                                <td class="px-4 py-3 whitespace-nowrap text-gray-600">
                                    {{ optional($row->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">
                                        {{ $row->requester?->full_name ?: ($row->requester?->uname ?: '—') }}
                                    </div>
                                    @if($row->requester?->user_code)
                                        <div class="text-xs text-gray-500">{{ $row->requester->user_code }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-mono font-semibold text-gray-900">{{ $row->qrcode }}</div>
                                    @if(!empty($row->from_snapshot['tank_code']))
                                        <div class="text-xs text-gray-500">รหัส {{ $row->from_snapshot['tank_code'] }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-gray-600">{{ $fromName }}</div>
                                    <div class="mt-1 flex items-center gap-1 text-teal-800 font-medium">
                                        <i class="fas fa-arrow-right text-[10px]"></i>
                                        <span>{{ $row->destinationTypeLabel() }}: {{ $row->data_name }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-gray-600 max-w-[14rem]">
                                    <div class="truncate" title="{{ $row->note }}">{{ $row->note ?: '—' }}</div>
                                    @if($row->reject_reason)
                                        <div class="mt-1 text-xs text-rose-600">ปฏิเสธ: {{ $row->reject_reason }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @php
                                        $badge = match ($row->status) {
                                            'approved' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                                            'rejected' => 'bg-rose-50 text-rose-800 ring-rose-200',
                                            'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-200',
                                            default => 'bg-amber-50 text-amber-900 ring-amber-200',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold ring-1 {{ $badge }}">
                                        {{ $row->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if($row->isPending())
                                        <form action="{{ route('tank-change-requests.approve', $row) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                                                    onclick="return confirm('อนุมัติและอัปเดตข้อมูลถังนี้?')">
                                                อนุมัติ
                                            </button>
                                        </form>
                                        <button type="button"
                                                class="ml-1 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50"
                                                onclick="document.getElementById('reject-form-{{ $row->id }}').classList.toggle('hidden')">
                                            ปฏิเสธ
                                        </button>
                                        <form id="reject-form-{{ $row->id }}"
                                              action="{{ route('tank-change-requests.reject', $row) }}"
                                              method="POST"
                                              class="mt-2 hidden text-left">
                                            @csrf
                                            <textarea name="reject_reason"
                                                      rows="2"
                                                      maxlength="500"
                                                      placeholder="เหตุผล (ไม่บังคับ)"
                                                      class="mb-2 w-full rounded-lg border border-gray-300 px-2 py-1.5 text-xs"></textarea>
                                            <button type="submit"
                                                    class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700">
                                                ยืนยันปฏิเสธ
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
