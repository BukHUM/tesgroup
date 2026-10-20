<x-layouts.app title="รายการ {{ $shipment->trip_label }}">
    <div class="p-6 space-y-6">
        <div>
            <a href="{{ route('transfer-hub.yard', ['tab' => 'shipments']) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-700 hover:underline focus:outline-none focus:ring-2 focus:ring-brand-600/40 rounded">
                <i class="fas fa-arrow-left text-xs"></i>รายการส่งต่อ
            </a>
            <x-page-header class="mt-3" title="รายการ {{ $shipment->trip_label ?: '#'.$shipment->id }}"
                           subtitle="ศูนย์พัก {{ $shipment->transferFactory?->shot_name ?: $shipment->transferFactory?->full_name ?: '—' }} · วันที่ {{ $shipment->shipment_date ? \App\Support\ThaiDate::short($shipment->shipment_date) : '—' }}">
                <x-slot:actions>
                    @include('transfer-hub.partials.shipment-status-badge', ['shipment' => $shipment])
                </x-slot:actions>
            </x-page-header>
        </div>

        <x-ui.flash-alerts />

        <form method="post" action="{{ route('transfer-hub.shipments.update', $shipment) }}" class="space-y-6">
            @csrf
            <x-ui.panel key="transfer-hub.shipment.meta" title="ข้อมูลรายการส่งต่อ" description="เลือกปลายทางที่จะส่งไป ทะเบียนหัวรถ พ่วง และคนขับรถ ก่อนออกเดินทาง" :open="true">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium">ส่งไปที่ (ปลายทาง)</label>
                        <select name="destination_factory_id" class="form-control" @disabled($shipment->status->value === 'completed')>
                            <option value="">—</option>
                            @foreach ($destinations as $f)
                                <option value="{{ $f->id }}" @selected((int) $shipment->destination_factory_id === (int) $f->id)>{{ $f->shot_name ?: $f->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">ทะเบียนหัวรถ</label>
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
                        <label class="mb-1 block text-sm font-medium" for="haul_driver_id">คนขับรถ (เจ้าหน้าที่ขนส่ง)</label>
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
                    <button type="submit" name="action" value="save" class="rounded-md bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-600/50">บันทึก</button>
                    @if ($shipment->status->value === 'draft')
                        <button type="submit" name="action" value="depart" class="rounded-md bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/50">ออกจากศูนย์พัก</button>
                    @endif
                    @if ($shipment->status->value === 'departed')
                        <button type="submit" name="action" value="arrive" class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-brand-600/40">ถึงปลายทาง</button>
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
                            <label class="mb-1 block text-sm font-medium" for="disposed_date_display">วันที่ลงขยะ</label>
                            @include('partials.flatpickr-date-field', [
                                'name' => 'disposed_date',
                                'id' => 'disposed_date',
                                'value' => old('disposed_date', optional($shipment->disposed_date)->toDateString() ?: now()->toDateString()),
                                'inputClass' => 'form-control pr-10',
                            ])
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

        @if ($shipment->status->value === 'draft')
            <x-ui.panel key="transfer-hub.shipment.add-items" title="เพิ่มรายการในเที่ยว" description="เลือกจากคิวรอขึ้นรถของศูนย์พักนี้ ได้หลายรายการในครั้งเดียว" :open="true">
                @if (! $shipment->trailer_car_id && ! $shipment->head_car_id)
                    <div class="mb-4 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                        <i class="fas fa-triangle-exclamation mt-0.5"></i>
                        <p>กรุณาเลือก <span class="font-medium">พ่วง</span> หรือ <span class="font-medium">ทะเบียนหัวรถ</span> ในแผงข้อมูลรายการส่งต่อ แล้วกดบันทึกก่อนเพิ่มรายการ (รายการที่ถ่ายขึ้นรถแล้วไม่ต้องใช้)</p>
                    </div>
                @endif
                <form method="post" action="{{ route('transfer-hub.shipments.items.store', $shipment) }}">
                    @csrf
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-zinc-200 text-sm">
                            <thead class="bg-zinc-50 text-left">
                                <tr>
                                    <th class="px-3 py-2 font-medium">เลือก</th>
                                    <th class="px-3 py-2 font-medium">เลขที่</th>
                                    <th class="px-3 py-2 font-medium">โรงพยาบาล</th>
                                    <th class="px-3 py-2 font-medium">รถเก็บ</th>
                                    <th class="px-3 py-2 font-medium text-right">คงเหลือ (กก.)</th>
                                    <th class="px-3 py-2 font-medium">รับศูนย์เมื่อ</th>
                                    <th class="px-3 py-2 font-medium">สถานะ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100">
                                @php $hasAvailable = false; @endphp
                                @foreach ($availableTransactions as $availableTx)
                                    @php
                                        $manifestKg = round((float) $availableTx->details->sum('waste_weight'), 2);
                                        $loadedKg = round((float) $availableTx->transferLoads->where('inactive', 0)->sum('weight_kg'), 2);
                                        $remainingKg = round(max(0, $manifestKg - $loadedKg), 2);
                                        $pendingLoads = $availableTx->transferLoads->filter(fn ($load) => empty($load->transfer_shipment_id));
                                        $alreadyInShipment = in_array((int) $availableTx->id, $shipmentTransactionIds, true);
                                        $selectable = ! $alreadyInShipment && ($remainingKg > 0 || $pendingLoads->isNotEmpty());
                                        $hasAvailable = $hasAvailable || $selectable;
                                    @endphp
                                    @if ($selectable)
                                        <tr class="hover:bg-zinc-50">
                                            <td class="px-3 py-2">
                                                <input type="checkbox" name="transaction_ids[]" value="{{ $availableTx->id }}" class="h-4 w-4 rounded border-zinc-300 accent-brand-600 focus:ring-2 focus:ring-brand-600/40" aria-label="เลือก {{ $availableTx->ref_no }}">
                                            </td>
                                            <td class="px-3 py-2">
                                                <a href="{{ route('transactions.show', $availableTx) }}" class="font-medium text-brand-700 hover:underline">{{ $availableTx->ref_no }}</a>
                                            </td>
                                            <td class="px-3 py-2">{{ $availableTx->hospital?->hospital_name ?? '—' }}</td>
                                            <td class="px-3 py-2">{{ $availableTx->car?->car_no ?? '—' }}</td>
                                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format($remainingKg, 2) }}</td>
                                            <td class="px-3 py-2">{{ $availableTx->hub_received_at ? \App\Support\ThaiDate::shortDateTime($availableTx->hub_received_at) : '—' }}</td>
                                            <td class="px-3 py-2">
                                                @if ($pendingLoads->isNotEmpty())
                                                    <span class="inline-flex rounded-full bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-800">ขึ้นรถแล้ว รอผูกเที่ยว</span>
                                                @else
                                                    <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">รอขึ้นรถ</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                                @unless ($hasAvailable)
                                    <tr>
                                        <td colspan="7" class="px-3 py-8 text-center text-zinc-500">ไม่มีรายการรอขึ้นรถของศูนย์พักนี้ให้เพิ่ม</td>
                                    </tr>
                                @endunless
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs text-zinc-500">รายการที่เลือกจะถ่ายขึ้นพ่วง (หรือหัวรถ ถ้าไม่เลือกพ่วง) ตามน้ำหนักคงเหลือ และรวมเข้าเที่ยวนี้ทันที</p>
                        <button type="submit" class="rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-600/50">
                            <i class="fas fa-plus mr-1.5"></i>เพิ่มรายการที่เลือกเข้าเที่ยว
                        </button>
                    </div>
                </form>
            </x-ui.panel>
        @endif

        <x-ui.panel key="transfer-hub.shipment.items" title="รายการในเที่ยว" description="รายการที่ถ่ายขึ้นรถและรวมในเที่ยวนี้แล้ว" :open="true">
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
                    @forelse ($shipment->loads as $load)
                        <tr>
                            <td class="px-3 py-2">
                                <a href="{{ route('transactions.show', $load->transaction_id) }}" class="text-brand-700 hover:underline">{{ $load->transaction?->ref_no ?? $load->transaction_id }}</a>
                            </td>
                            <td class="px-3 py-2">{{ $load->transaction?->hospital?->hospital_name ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $load->loadedOntoCar?->car_no }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $load->weight_kg, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-8 text-center text-zinc-500">ยังไม่มีรายการในเที่ยว — เลือกจากแผง “เพิ่มรายการในเที่ยว” ด้านบน</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            @if ($shipment->loads->isNotEmpty())
                <p class="mt-3 text-right text-sm text-zinc-600">รวม {{ $shipment->loads->count() }} รายการ · {{ number_format((float) $shipment->manifest_total_kg, 2) }} กก.</p>
            @endif
        </x-ui.panel>
    </div>

    @include('partials.flatpickr-dmy-assets')
</x-layouts.app>
