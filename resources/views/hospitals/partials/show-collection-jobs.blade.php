@component('partials.show-section', [
    'id' => 'show-collection-jobs',
    'title' => 'รายการเก็บขน',
    'icon' => 'fas fa-truck',
    'accent' => 'emerald',
])
    <p class="mb-4 text-xs text-gray-500">
        แสดงรายการในช่วงที่เลือก และรายการที่ตั้งล่วงหน้า (วันเก็บขนยังไม่ถึง) ทั้งหมด
    </p>

    <div class="overflow-hidden rounded-xl border border-gray-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">รหัสรายการ</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">วันที่</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">เวลาแผน</th>
                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">สถานะ</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">น้ำหนักถัง</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">น้ำหนักมูลฝอย</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">รวม</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($collectionJobs as $job)
                        @php
                            $seriesNote = \App\Support\TransactionListStatus::seriesBadge(
                                $job->recurrence_series_id ?? null,
                                (int) ($job->recurrence_index ?? 0)
                            );
                        @endphp
                        <tr class="hover:bg-gray-50/80">
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="font-medium text-gray-900">{{ \App\Support\TransactionRefNo::display($job->ref_no, $job->id) }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">
                                @date($job->doc_date)
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">
                                @if($job->time_in || $job->time_out)
                                    {{ $job->time_in ? 'เข้า '.$job->time_in : '' }}
                                    {{ $job->time_out ? 'ออก '.$job->time_out : '' }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="{{ $job->list_status['badge_class'] }}">{{ $job->list_status['label'] }}</span>
                                @if($seriesNote)
                                    <div class="mt-1 text-xs text-violet-700">
                                        <i class="fas fa-layer-group mr-0.5"></i>{{ $seriesNote }}
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-700">
                                {{ $job->tank_weight > 0 ? number_format($job->tank_weight, 2) : '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-700">
                                {{ $job->waste_weight > 0 ? number_format($job->waste_weight, 2) : '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums font-medium text-gray-900">
                                {{ $job->total_weight > 0 ? number_format($job->total_weight, 2) : '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('transactions.show', $job->id) }}" class="text-primary-600 hover:underline">ดู</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-gray-500">ยังไม่มีรายการเก็บขนในช่วงที่เลือก</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endcomponent
