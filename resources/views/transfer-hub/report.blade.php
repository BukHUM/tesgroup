<x-layouts.app title="รายงานขนถ่าย">
    <div class="p-6 space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 mb-2">รายงานสรุปขนถ่าย</h1>
            <p class="text-gray-600">โครงใกล้ Excel สรุปรายงานขนถ่าย — Manifest / NON / ผลต่าง / วันลงขยะ</p>
        </div>

        <form method="get" class="flex flex-wrap items-end gap-3 rounded-lg border border-zinc-200 bg-white p-4">
            <div>
                <label class="mb-1 block text-sm font-medium" for="transfer_factory_id">ศูนย์พัก</label>
                <select id="transfer_factory_id" name="transfer_factory_id" class="form-control">
                    <option value="0">ทั้งหมด</option>
                    @foreach ($hubs as $hub)
                        <option value="{{ $hub->id }}" @selected($hubId === (int) $hub->id)>{{ $hub->shot_name ?: $hub->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="from_display">จาก</label>
                @include('partials.flatpickr-date-field', [
                    'name' => 'from',
                    'id' => 'from',
                    'value' => $from,
                    'inputClass' => 'form-control pr-10',
                ])
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="to_display">ถึง</label>
                @include('partials.flatpickr-date-field', [
                    'name' => 'to',
                    'id' => 'to',
                    'value' => $to,
                    'inputClass' => 'form-control pr-10',
                ])
            </div>
            <button type="submit" class="rounded-md bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">แสดง</button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-zinc-200 bg-white">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left text-ink-600">
                    <tr>
                        <th class="px-3 py-2 font-medium">รหัสรายการ</th>
                        <th class="px-3 py-2 font-medium">วันออก</th>
                        <th class="px-3 py-2 font-medium">วันลงขยะ</th>
                        <th class="px-3 py-2 font-medium">หัว</th>
                        <th class="px-3 py-2 font-medium">พ่วง</th>
                        <th class="px-3 py-2 font-medium tabular-nums">Manifest</th>
                        <th class="px-3 py-2 font-medium tabular-nums">NON หัว</th>
                        <th class="px-3 py-2 font-medium tabular-nums">NON พ่วง</th>
                        <th class="px-3 py-2 font-medium tabular-nums">NON รวม</th>
                        <th class="px-3 py-2 font-medium tabular-nums">ผลต่าง</th>
                        <th class="px-3 py-2 font-medium tabular-nums">%</th>
                        <th class="px-3 py-2 font-medium">สถานะ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($shipments as $s)
                        <tr>
                            <td class="px-3 py-2">
                                <a href="{{ route('transfer-hub.shipments.show', $s) }}" class="text-brand-700 hover:underline">{{ $s->trip_label ?: '#'.$s->id }}</a>
                            </td>
                            <td class="px-3 py-2">{{ $s->shipment_date ? \App\Support\ThaiDate::short($s->shipment_date) : '—' }}</td>
                            <td class="px-3 py-2">{{ $s->disposed_date ? \App\Support\ThaiDate::short($s->disposed_date) : '—' }}</td>
                            <td class="px-3 py-2">{{ $s->headCar?->car_no ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $s->trailerCar?->car_no ?? '—' }}</td>
                            <td class="px-3 py-2 tabular-nums">{{ number_format((float) $s->manifest_total_kg, 2) }}</td>
                            <td class="px-3 py-2 tabular-nums">{{ $s->non_head_kg !== null ? number_format((float) $s->non_head_kg, 2) : '—' }}</td>
                            <td class="px-3 py-2 tabular-nums">{{ $s->non_trailer_kg !== null ? number_format((float) $s->non_trailer_kg, 2) : '—' }}</td>
                            <td class="px-3 py-2 tabular-nums">{{ $s->non_total_kg !== null ? number_format((float) $s->non_total_kg, 2) : '—' }}</td>
                            <td class="px-3 py-2 tabular-nums">{{ $s->diff_kg !== null ? number_format((float) $s->diff_kg, 2) : '—' }}</td>
                            <td class="px-3 py-2 tabular-nums">{{ $s->diff_pct !== null ? number_format((float) $s->diff_pct * 100, 2).'%' : '—' }}</td>
                            <td class="px-3 py-2">{{ $s->status->label() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-3 py-8 text-center text-ink-500">ไม่พบเที่ยวในช่วงวันที่เลือก</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('partials.flatpickr-dmy-assets')
</x-layouts.app>
