{{-- ตารางรายการรอส่งไปศูนย์กำจัด — ใช้ร่วมหน้าเที่ยวทั้งหมดและกลุ่มงานในหน้า "รายการส่งต่อ" --}}
<div class="overflow-x-auto rounded-lg border border-zinc-200 bg-white">
    <table class="min-w-full divide-y divide-zinc-200 text-sm">
        <thead class="bg-zinc-50 text-left text-ink-600">
            <tr>
                <th class="px-3 py-2 font-medium">รหัสรายการ</th>
                <th class="px-3 py-2 font-medium">วัน</th>
                <th class="px-3 py-2 font-medium">ทะเบียนหัว / พ่วง</th>
                <th class="px-3 py-2 font-medium">เจ้าหน้าที่ขนส่ง</th>
                <th class="px-3 py-2 font-medium">ปลายทาง</th>
                <th class="px-3 py-2 font-medium tabular-nums">น้ำหนักชั่ง (กก.)</th>
                <th class="px-3 py-2 font-medium">สถานะล่าสุด</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-zinc-100">
            @forelse ($shipments as $s)
                <tr>
                    <td class="px-3 py-2">
                        <a href="{{ route('transfer-hub.shipments.show', $s) }}" class="font-medium text-brand-700 hover:underline">{{ $s->trip_label ?: '#'.$s->id }}</a>
                    </td>
                    <td class="px-3 py-2">{{ $s->shipment_date ? \App\Support\ThaiDate::short($s->shipment_date) : '—' }}</td>
                    <td class="px-3 py-2">
                        @php
                            $plates = collect();
                            if ($s->headCar?->car_no) {
                                $plates->push('หัว '.$s->headCar->car_no);
                            }
                            if ($s->trailerCar?->car_no) {
                                $plates->push('พ่วง '.$s->trailerCar->car_no);
                            }
                            if ($plates->isEmpty()) {
                                $plates = $s->loads->pluck('loadedOntoCar.car_no')->filter()->unique()->values();
                            }
                        @endphp
                        {{ $plates->isNotEmpty() ? $plates->implode(' · ') : '—' }}
                    </td>
                    <td class="px-3 py-2">{{ $s->driver?->full_name ?: ($s->driver?->uname ?? 'ยังไม่ระบุ') }}</td>
                    <td class="px-3 py-2">{{ $s->destinationFactory?->full_name ?: ($s->destinationFactory?->shot_name ?? 'ยังไม่ระบุปลายทาง') }}</td>
                    <td class="px-3 py-2 tabular-nums">{{ $s->manifest_total_kg !== null ? number_format((float) $s->manifest_total_kg, 2) : '—' }}</td>
                    <td class="px-3 py-2">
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
                            <div class="mt-1 text-xs text-ink-500">{{ \App\Support\ThaiDate::shortDateTime($statusAt) }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-3 py-8 text-center text-ink-500">ยังไม่มีรายการรอส่งไปศูนย์กำจัด</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
