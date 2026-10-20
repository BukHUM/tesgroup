{{-- ตารางรายการรอส่งไปศูนย์กำจัด — สไตล์เดียวกับตารางหน้ารายการเก็บขน ใช้ร่วมหน้าเที่ยวทั้งหมดและกลุ่มงานในหน้า "รายการส่งต่อ" --}}
<div class="overflow-x-auto">
    <table class="w-full">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">รหัสรายการ</th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">วัน</th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">ทะเบียนหัว / พ่วง</th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">เจ้าหน้าที่ขนส่ง</th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">ปลายทาง</th>
                <th class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">น้ำหนักชั่ง (กก.)</th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">สถานะล่าสุด</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 bg-white">
            @forelse ($shipments as $s)
                <x-list-row :href="route('transfer-hub.shipments.show', $s)">
                    <td class="whitespace-nowrap px-6 py-4">
                        <div class="text-sm font-medium text-gray-900">{{ $s->trip_label ?: '#'.$s->id }}</div>
                    </td>
                    <td class="whitespace-nowrap px-6 py-4">
                        <div class="text-sm text-gray-900">{{ $s->shipment_date ? \App\Support\ThaiDate::short($s->shipment_date) : '—' }}</div>
                    </td>
                    <td class="px-6 py-4">
                        @if ($s->headCar?->car_no)
                            <div class="text-sm text-gray-900">
                                <span class="text-gray-500">หัว:</span> {{ $s->headCar->car_no }}
                            </div>
                        @endif
                        @if ($s->trailerCar?->car_no)
                            <div class="text-sm text-gray-900">
                                <span class="text-gray-500">พ่วง:</span> {{ $s->trailerCar->car_no }}
                            </div>
                        @endif
                        @if (! $s->headCar?->car_no && ! $s->trailerCar?->car_no)
                            @php $loadPlates = $s->loads->pluck('loadedOntoCar.car_no')->filter()->unique()->values(); @endphp
                            @forelse ($loadPlates as $plate)
                                <div class="text-sm text-gray-900">{{ $plate }}</div>
                            @empty
                                <div class="text-sm text-gray-400">ไม่ระบุ</div>
                            @endforelse
                        @endif
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm text-gray-900">{{ $s->driver?->full_name ?: ($s->driver?->uname ?? 'ยังไม่ระบุ') }}</div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm text-gray-900">{{ $s->destinationFactory?->full_name ?: ($s->destinationFactory?->shot_name ?? 'ยังไม่ระบุปลายทาง') }}</div>
                    </td>
                    <td class="whitespace-nowrap px-6 py-4 text-right">
                        <div class="text-sm tabular-nums text-gray-900">{{ $s->manifest_total_kg !== null ? number_format((float) $s->manifest_total_kg, 2) : '—' }}</div>
                    </td>
                    <td class="whitespace-nowrap px-6 py-4">
                        @php
                            $statusAt = match ($s->status->value) {
                                'departed' => $s->departed_at,
                                'arrived' => $s->arrived_at,
                                'completed' => $s->completed_at,
                                default => null,
                            };
                        @endphp
                        @include('transfer-hub.partials.shipment-status-badge', ['shipment' => $s])
                        @if ($statusAt)
                            <div class="mt-1 text-xs text-gray-500">{{ \App\Support\ThaiDate::shortDateTime($statusAt) }}</div>
                        @endif
                    </td>
                </x-list-row>
            @empty
                <tr>
                    <td colspan="7" class="px-6 py-4 text-center text-gray-500">ยังไม่มีรายการรอส่งไปศูนย์กำจัด</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
