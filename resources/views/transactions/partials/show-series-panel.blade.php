@php
    $series = $seriesContext['series'] ?? null;
    $siblings = $seriesContext['siblings'] ?? collect();
    $stats = $seriesContext['stats'] ?? ['total' => 0, 'completed' => 0, 'pending' => 0, 'overdue' => 0, 'editable' => 0];
    $canExtend = $seriesContext['can_extend'] ?? false;
    $extendHint = $seriesContext['extend_hint'] ?? null;
    $seriesId = $transaction->recurrence_series_id ?? null;
    $previewLimit = 8;
@endphp

@if($seriesId && $siblings->isNotEmpty())
<x-transaction-show-section title="ชุดสร้างล่วงหน้า" icon="fa-layer-group" tone="violet">
    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
        <span class="inline-flex items-center rounded-full bg-violet-100 px-2.5 py-1 text-xs font-semibold text-violet-800">
            {{ \App\Support\TransactionListStatus::seriesBadge($seriesId, (int) ($transaction->recurrence_index ?? 0)) }}
        </span>
        @if($transaction->recurrence_overridden ?? false)
            <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-900">
                แก้ไขเฉพาะรายการแล้ว
            </span>
        @endif
        <a href="{{ route('hospitals.collection-jobs', ['hospital' => $transaction->hospital_id, 'series_id' => $seriesId, 'anchor' => $transaction->id]) }}"
           class="text-xs font-medium text-primary-600 hover:underline">
            จัดการชุดทั้งหมด
        </a>
    </div>

    @if($series)
        <dl class="mb-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-gray-500">ความถี่</dt>
                <dd class="font-medium text-gray-900">{{ match($series->frequency) {
                    'daily' => 'ทุกวัน',
                    'weekly' => 'ทุกสัปดาห์',
                    'biweekly' => 'ทุก 2 สัปดาห์',
                    'monthly' => 'ทุกเดือน',
                    'flexible' => 'ตารางยืดหยุ่น',
                    default => $series->frequency,
                } }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">ช่วงวันที่</dt>
                <dd class="font-medium text-gray-900">
                    {{ $series->doc_date_start->format('d/m/Y') }} – {{ $series->repeat_until->format('d/m/Y') }}
                </dd>
            </div>
        </dl>
    @endif

    <div class="mb-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
        <div class="rounded-lg border border-gray-100 bg-gray-50 px-3 py-2 text-center">
            <p class="text-lg font-bold text-gray-900">{{ $stats['total'] }}</p>
            <p class="text-xs text-gray-500">ทั้งหมด</p>
        </div>
        <div class="rounded-lg border border-emerald-100 bg-emerald-50/80 px-3 py-2 text-center">
            <p class="text-lg font-bold text-emerald-800">{{ $stats['completed'] }}</p>
            <p class="text-xs text-emerald-700">เสร็จสิ้น</p>
        </div>
        <div class="rounded-lg border border-amber-100 bg-amber-50/80 px-3 py-2 text-center">
            <p class="text-lg font-bold text-amber-800">{{ $stats['pending'] }}</p>
            <p class="text-xs text-amber-700">รอดำเนินการ</p>
        </div>
        <div class="rounded-lg border border-orange-100 bg-orange-50/80 px-3 py-2 text-center">
            <p class="text-lg font-bold text-orange-800">{{ $stats['overdue'] }}</p>
            <p class="text-xs text-orange-700">เกินกำหนด</p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-100">
        <table class="min-w-full divide-y divide-gray-100 text-sm">
            <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-3 py-2 text-left">#</th>
                    <th class="px-3 py-2 text-left">วันที่</th>
                    <th class="px-3 py-2 text-left">สถานะ</th>
                    <th class="px-3 py-2 text-right">ดู</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 bg-white">
                @foreach($siblings->take($previewLimit) as $sibling)
                    @php
                        $siblingStatus = \App\Support\TransactionListStatus::resolve($sibling);
                        $isCurrent = (int) $sibling->id === (int) $transaction->id;
                    @endphp
                    <tr class="{{ $isCurrent ? 'bg-violet-50/60' : '' }}">
                        <td class="whitespace-nowrap px-3 py-2 text-gray-600">
                            {{ (int) $sibling->recurrence_index + 1 }}
                            @if($sibling->recurrence_overridden ?? false)
                                <span class="text-amber-600" title="แก้ไขเฉพาะรายการ">*</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-3 py-2">{{ $sibling->doc_date?->format('d/m/Y') ?? '-' }}</td>
                        <td class="px-3 py-2">
                            <span class="{{ $siblingStatus['badge_class'] }}">{{ $siblingStatus['label'] }}</span>
                        </td>
                        <td class="whitespace-nowrap px-3 py-2 text-right">
                            @if($isCurrent)
                                <span class="text-xs font-medium text-violet-700">รายการนี้</span>
                            @else
                                <a href="{{ route('transactions.show', $sibling->id) }}" class="text-primary-600 hover:underline">เปิด</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($siblings->count() > $previewLimit)
        <p class="mt-2 text-xs text-gray-500">
            แสดง {{ $previewLimit }} จาก {{ $siblings->count() }} รายการ —
            <a href="{{ route('hospitals.collection-jobs', ['hospital' => $transaction->hospital_id, 'series_id' => $seriesId, 'anchor' => $transaction->id]) }}" class="text-primary-600 hover:underline">ดูทั้งหมด</a>
        </p>
    @endif

    @unless(!empty($isArchived))
        @if($canExtend)
            <form method="POST" action="{{ route('transactions.recurrence-series.extend', $seriesId) }}" class="mt-4"
                  onsubmit="return confirm('ขยายชุดล่วงหน้าโดยสร้างรายการเพิ่มตามความถี่เดิม?')">
                @csrf
                <input type="hidden" name="return_to" value="{{ route('hospitals.collection-jobs', ['hospital' => $transaction->hospital_id, 'series_id' => $seriesId, 'anchor' => $transaction->id]) }}">
                <button type="submit"
                        class="inline-flex items-center rounded-lg border border-violet-300 bg-violet-50 px-3 py-2 text-sm font-medium text-violet-900 hover:bg-violet-100">
                    <i class="fas fa-plus-circle mr-2"></i>ขยายชุดล่วงหน้า
                </button>
            </form>
        @elseif($extendHint)
            <p class="mt-3 text-xs text-gray-500"><i class="fas fa-info-circle mr-1"></i>{{ $extendHint }}</p>
        @endif
    @endunless
</x-transaction-show-section>
@endif