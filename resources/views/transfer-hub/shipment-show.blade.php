<x-layouts.app title="รายการ {{ $shipment->trip_label }}">
    <div class="p-6 space-y-6">
        <div>
            <a href="{{ route('transfer-hub.yard', ['tab' => 'shipments']) }}" class="text-sm text-brand-700 hover:underline">← รายการเที่ยว</a>
            <h1 class="mt-2 text-2xl font-bold text-gray-900">รายการ {{ $shipment->trip_label ?: '#'.$shipment->id }}</h1>
            <p class="mt-2 text-gray-600">{{ $shipment->status->label() }} · ศูนย์ {{ $shipment->transferFactory?->shot_name ?: $shipment->transferFactory?->full_name }}</p>
        </div>

        <x-ui.flash-alerts />

        <form method="post" action="{{ route('transfer-hub.shipments.update', $shipment) }}" class="space-y-6">
            @csrf
            <x-ui.panel key="transfer-hub.shipment.meta" title="ข้อมูลเที่ยว" description="แก้ปลายทาง / หัว / พ่วง ก่อนออกเดินทาง" :open="true">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium">ปลายทาง</label>
                        <select name="destination_factory_id" class="form-control" @disabled($shipment->status->value === 'completed')>
                            <option value="">—</option>
                            @foreach ($destinations as $f)
                                <option value="{{ $f->id }}" @selected((int) $shipment->destination_factory_id === (int) $f->id)>{{ $f->shot_name ?: $f->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">หัว</label>
                        <select name="head_car_id" class="form-control">
                            <option value="">—</option>
                            @foreach ($cars as $car)
                                <option value="{{ $car->id }}" @selected((int) $shipment->head_car_id === (int) $car->id)>{{ $car->car_no }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">พ่วง</label>
                        <select name="trailer_car_id" class="form-control">
                            <option value="">—</option>
                            @foreach ($cars as $car)
                                <option value="{{ $car->id }}" @selected((int) $shipment->trailer_car_id === (int) $car->id)>{{ $car->car_no }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium" for="haul_driver_id">คนขับทีมลาก (ทีมงานถัดไป)</label>
                        <select id="haul_driver_id" name="driver_id" class="form-control" @disabled($shipment->status->value === 'completed')>
                            <option value="">— ยังไม่ระบุ —</option>
                            @foreach ($drivers ?? [] as $driver)
                                <option value="{{ $driver->id }}" @selected((int) $shipment->driver_id === (int) $driver->id)>{{ $driver->full_name ?: $driver->uname }}</option>
                            @endforeach
                            @if ($shipment->driver && ! ($drivers ?? collect())->contains('id', (int) $shipment->driver_id))
                                <option value="{{ $shipment->driver_id }}" selected>{{ $shipment->driver->full_name ?: $shipment->driver->uname }}</option>
                            @endif
                        </select>
                        <p class="mt-1 text-xs text-ink-500">ต้องระบุก่อนกด "ออกจากศูนย์พัก"</p>
                    </div>
                    <div class="md:col-span-3">
                        <label class="mb-1 block text-sm font-medium">หมายเหตุ</label>
                        <input type="text" name="note" class="form-control" value="{{ old('note', $shipment->note) }}">
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="submit" name="action" value="save" class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50">บันทึก</button>
                    @if ($shipment->status->value === 'draft')
                        <button type="submit" name="action" value="depart" class="rounded-md bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">ออกจากศูนย์พัก</button>
                    @endif
                    @if ($shipment->status->value === 'departed')
                        <button type="submit" name="action" value="arrive" class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50">ถึงปลายทาง</button>
                    @endif
                </div>
            </x-ui.panel>

            <x-ui.panel key="transfer-hub.shipment.weights" title="น้ำหนัก" description="Manifest จากขึ้นทบ. · NON ชั่งที่ปลายทาง" :open="true">
                <dl class="grid grid-cols-2 gap-3 text-sm md:grid-cols-4">
                    <div><dt class="text-ink-500">Manifest หัว</dt><dd class="tabular-nums font-medium">{{ number_format((float) $shipment->manifest_head_kg, 2) }}</dd></div>
                    <div><dt class="text-ink-500">Manifest พ่วง</dt><dd class="tabular-nums font-medium">{{ number_format((float) $shipment->manifest_trailer_kg, 2) }}</dd></div>
                    <div><dt class="text-ink-500">Manifest รวม</dt><dd class="tabular-nums font-medium">{{ number_format((float) $shipment->manifest_total_kg, 2) }}</dd></div>
                    <div><dt class="text-ink-500">ผลต่าง</dt><dd class="tabular-nums font-medium">{{ $shipment->diff_kg !== null ? number_format((float) $shipment->diff_kg, 2) : '—' }}</dd></div>
                </dl>
                @if (in_array($shipment->status->value, ['departed', 'arrived'], true))
                    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium">NON หัว (กก.)</label>
                            <input type="number" step="0.01" min="0" name="non_head_kg" class="form-control" value="{{ old('non_head_kg', $shipment->non_head_kg) }}" required>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium">NON พ่วง (กก.)</label>
                            <input type="number" step="0.01" min="0" name="non_trailer_kg" class="form-control" value="{{ old('non_trailer_kg', $shipment->non_trailer_kg) }}" required>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium">วันที่ลงขยะ</label>
                            <input type="date" name="disposed_date" class="form-control" value="{{ old('disposed_date', optional($shipment->disposed_date)->toDateString() ?: now()->toDateString()) }}">
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" name="action" value="complete" class="rounded-md bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">รับมอบ + ปิดเที่ยว</button>
                    </div>
                @elseif ($shipment->status->value === 'completed')
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm md:grid-cols-3">
                        <div><dt class="text-ink-500">NON หัว</dt><dd class="tabular-nums">{{ number_format((float) $shipment->non_head_kg, 2) }}</dd></div>
                        <div><dt class="text-ink-500">NON พ่วง</dt><dd class="tabular-nums">{{ number_format((float) $shipment->non_trailer_kg, 2) }}</dd></div>
                        <div><dt class="text-ink-500">NON รวม</dt><dd class="tabular-nums">{{ number_format((float) $shipment->non_total_kg, 2) }}</dd></div>
                    </dl>
                @endif
            </x-ui.panel>
        </form>

        <x-ui.panel key="transfer-hub.shipment.items" title="รายการในเที่ยว" description="ถ่ายขึ้นทบ. ที่รวมในเที่ยวนี้" :open="true">
            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                <thead class="bg-zinc-50 text-left">
                    <tr>
                        <th class="px-3 py-2">TX</th>
                        <th class="px-3 py-2">รพ.</th>
                        <th class="px-3 py-2">ขึ้นทะเบียน</th>
                        <th class="px-3 py-2 text-right">กก.</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ($shipment->loads as $load)
                        <tr>
                            <td class="px-3 py-2">
                                <a href="{{ route('transactions.show', $load->transaction_id) }}" class="text-brand-700 hover:underline">{{ $load->transaction?->ref_no ?? $load->transaction_id }}</a>
                            </td>
                            <td class="px-3 py-2">{{ $load->transaction?->hospital?->hospital_name ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $load->loadedOntoCar?->car_no }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $load->weight_kg, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.panel>
    </div>
</x-layouts.app>
