@php
    $series = $seriesContext['series'] ?? null;
    $stats = $seriesContext['stats'] ?? ['total' => 0, 'completed' => 0, 'pending' => 0, 'overdue' => 0, 'editable' => 0];
    $canExtend = $seriesContext['can_extend'] ?? false;
    $extendHint = $seriesContext['extend_hint'] ?? null;
@endphp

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
                <input type="hidden" name="return_to" value="{{ $returnTo }}">
                <button type="submit" class="inline-flex items-center rounded-lg bg-violet-600 px-4 py-2 text-sm font-medium text-white hover:bg-violet-700">
                    <i class="fas fa-plus-circle mr-2"></i>ขยายชุด (สร้างรายการเพิ่ม)
                </button>
            </form>
        @elseif($extendHint)
            <p class="mt-3 text-xs text-gray-500"><i class="fas fa-info-circle mr-1"></i>{{ $extendHint }}</p>
        @endif
        @if(($stats['editable'] ?? 0) > 0 && ($anchor ?? null))
            <div class="mt-4 border-t border-gray-100 pt-4">
                <button type="button"
                        onclick="openTxDeleteEntireSeries('{{ route('transactions.destroy', $anchor) }}')"
                        class="inline-flex items-center rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                    <i class="fas fa-trash-alt mr-2"></i>ลบทั้งชุด ({{ $stats['editable'] }} รายการที่ลบได้)
                </button>
                <p class="mt-2 text-xs text-gray-500">รายการที่เริ่มดำเนินการหรือเสร็จแล้วจะไม่ถูกลบ</p>
            </div>
        @endif
    </div>
@else
    <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
        ชุดนี้สร้างก่อนมี metadata — ดูและแก้ไขรายการทีละรายการได้ แต่ไม่สามารถขยายอัตโนมัติได้
    </div>
@endif
