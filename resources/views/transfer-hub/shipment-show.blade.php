<x-layouts.app title="รายการ {{ $shipment->trip_label }}">
    @php
        extract(\App\Support\FormFieldTokens::vars(), EXTR_SKIP);

        $status = $shipment->status->value;
        $isDraft = $status === 'draft';
        $isActive = in_array($status, ['departed', 'arrived'], true);
        $isDone = $status === 'completed';
        $hasAddable = $isDraft && $addableRows->isNotEmpty();
        $addedIds = collect(old('add_transaction_ids', []))->map(fn ($id) => (int) $id)->all();
        $hubName = $shipment->transferFactory?->shot_name ?: $shipment->transferFactory?->full_name ?: '—';
        $destName = $shipment->destinationFactory?->shot_name ?: $shipment->destinationFactory?->full_name;
        $driverName = $shipment->driver?->full_name ?: $shipment->driver?->uname;

        // ช่องค้นหาคนขับ/รถ: ข้อมูลชุดเดียวกับหน้าเพิ่มรายการส่งต่อ
        $driverItems = $drivers->map(fn ($driver) => ['id' => $driver['id'], 'label' => $driver['name'], 'route_ids' => $driver['route_ids'], 'group' => null])->values();
        $kindLabels = collect(\App\Enums\VehicleKind::cases())->mapWithKeys(fn ($kind) => [$kind->value => $kind->label()]);
        $carItemsFor = fn (array $primaryKinds) => $cars
            ->sortBy(fn ($car) => ($pos = array_search($car['vehicle_kind'], $primaryKinds, true)) === false ? 99 : $pos)
            ->map(fn ($car) => [
                'id' => $car['id'],
                'label' => $car['car_no'],
                'route_ids' => $car['route_ids'],
                'group' => in_array($car['vehicle_kind'], $primaryKinds, true) ? ($kindLabels[$car['vehicle_kind']] ?? 'ทะเบียนอื่น ๆ') : 'ทะเบียนอื่น ๆ',
            ])
            ->values();
        $headItems = $carItemsFor(\App\Enums\VehicleKind::headGroupValues());
        $trailerItems = $carItemsFor(\App\Enums\VehicleKind::trailerGroupValues());

        // ค่าที่ใช้เติมช่องในโหมดแก้ไข (ค่าที่กรอกค้างหลังบันทึกไม่ผ่านมาก่อนค่าในฐานข้อมูล)
        $currentDestinationId = old('destination_factory_id', $shipment->destination_factory_id);
        $currentDriverId = old('driver_id', $shipment->driver_id);
        $currentHeadId = old('head_car_id', $shipment->head_car_id);
        $currentTrailerId = old('trailer_car_id', $shipment->trailer_car_id);
        $startEditing = session('shipment_edit_open') && $canEdit;

        // เช็กลิสต์ก่อนออกจากศูนย์พัก — ใช้กฎเดียวกับ markDeparted (TransferShipment::departureBlockers)
        $checklist = [
            ['label' => 'โรงกำจัดปลายทาง', 'ok' => ! isset($departureBlockers['destination'])],
            ['label' => 'ทะเบียนหัวรถ และพ่วง (ต้องมีทั้งสอง)', 'ok' => ! isset($departureBlockers['cars'])],
            ['label' => 'คนขับรถ (เจ้าหน้าที่ขนส่ง)', 'ok' => ! isset($departureBlockers['driver'])],
            ['label' => 'อย่างน้อย 1 รายการในเที่ยว', 'ok' => $shipment->loads->isNotEmpty()],
        ];
        $readyToDepart = collect($checklist)->every(fn ($item) => $item['ok']);

        $at = fn ($value) => $value ? \App\Support\ThaiDate::shortDateTime($value) : '';
        $steps = [
            ['label' => 'สร้างเที่ยว (ร่าง)', 'done' => true, 'current' => false, 'at' => $at($shipment->created_at)],
            ['label' => 'ออกจากศูนย์พัก', 'done' => ! $isDraft, 'current' => $isDraft, 'at' => $at($shipment->departed_at)],
            ['label' => 'ถึงปลายทาง', 'done' => $isDone || $status === 'arrived', 'current' => $status === 'departed', 'at' => $at($shipment->arrived_at)],
            ['label' => 'รับมอบ + ปิดเที่ยว', 'done' => $isDone, 'current' => $status === 'arrived', 'at' => $at($shipment->completed_at)],
        ];
    @endphp

    <div class="p-6" x-data="{ editing: @js($startEditing), added: @js(count($addedIds)) }"
         x-on:shipment-edit-cancel.window="editing = false">
        <a href="{{ route('transfer-hub.yard', ['tab' => 'shipments']) }}" class="inline-flex items-center gap-1.5 rounded text-sm font-medium text-brand-700 hover:underline focus:outline-none focus:ring-2 focus:ring-brand-600/40">
            <i class="fas fa-arrow-left text-xs"></i>รายการส่งต่อ
        </a>

        <div class="mb-6 mt-3 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between tes-page-header">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-2xl font-bold text-gray-900">รายการ {{ $shipment->trip_label ?: '#'.$shipment->id }}</h2>
                    @include('transfer-hub.partials.shipment-status-badge', ['shipment' => $shipment])
                    <span x-show="editing" x-cloak class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-200">กำลังแก้ไข</span>
                </div>
                <p class="mt-1 text-gray-600">ศูนย์พัก {{ $hubName }} · วันที่ {{ $shipment->shipment_date ? \App\Support\ThaiDate::short($shipment->shipment_date) : '—' }}</p>
            </div>
            @if ($canEdit)
                <div class="flex shrink-0 gap-2" x-show="!editing">
                    <button type="button" class="inline-flex h-10 items-center gap-2 rounded-md bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600/50"
                            x-on:click="editing = true; $nextTick(() => document.getElementById('destination_factory_id')?.focus())">
                        <i class="fas fa-pen-to-square"></i>แก้ไข
                    </button>
                </div>
            @endif
        </div>

        <x-ui.flash-alerts class="mb-6" />

        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                <p class="font-semibold"><i class="fas fa-circle-exclamation mr-1.5"></i>กรุณาตรวจสอบข้อมูลก่อนบันทึก</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ฟอร์มเดียวครอบทั้งหน้า: ทุกปุ่มตามสถานะส่งผ่าน name="action" เดิมของ updateShipment --}}
        <form id="shipment-form" method="post" action="{{ route('transfer-hub.shipments.update', $shipment) }}"
              @if ($canEdit)
              x-data="shipmentCrewForm({
                  destRoutes: @js($destinations->mapWithKeys(fn ($d) => [$d['id'] => $d['route_ids']])),
                  destRegions: @js($destinations->mapWithKeys(fn ($d) => [$d['id'] => implode(', ', $d['region_names'])])),
                  drivers: @js($driverItems),
                  heads: @js($headItems),
                  trailers: @js($trailerItems),
                  scheduleUrl: @js(route('transfer-hub.schedule')),
                  exceptId: {{ (int) $shipment->id }},
                  initialDate: @js(optional($shipment->shipment_date)->toDateString() ?: now()->toDateString()),
              })"
              @endif>
            @csrf

            <div class="grid grid-cols-1 gap-6 pb-24 lg:grid-cols-12 lg:pb-0">
                <div class="space-y-6 lg:col-span-8">
                    {{-- ยกการ์ดนี้ขึ้นชั้นบนสุด เพื่อให้ดรอปดาวน์ค้นหาคนขับ/รถที่ล้นออกมาไม่โดนการ์ดถัดไปทับ --}}
                    <div class="relative z-20">
                        <x-transaction-show-section title="โรงกำจัดปลายทางและทีมขนส่ง" icon="fa-industry" tone="cyan" :badge="$isDraft && ! $readyToDepart ? 'ข้อมูลยังไม่ครบ' : null">
                            {{-- โหมดดู --}}
                            <dl x-show="!editing" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                @component('partials.show-detail-field', ['label' => 'โรงกำจัดปลายทาง', 'colSpan' => 'sm:col-span-2 lg:col-span-3', 'value' => $destName ?: 'ยังไม่ระบุปลายทาง'])@endcomponent
                                @component('partials.show-detail-field', ['label' => 'วันที่ส่งต่อ', 'value' => $shipment->shipment_date ? \App\Support\ThaiDate::short($shipment->shipment_date) : null])@endcomponent
                                @component('partials.show-detail-field', ['label' => 'ศูนย์พัก', 'value' => $hubName])@endcomponent
                                @component('partials.show-detail-field', ['label' => 'คนขับรถ (เจ้าหน้าที่ขนส่ง)', 'value' => $driverName ?: 'ยังไม่ระบุ'])@endcomponent
                                @component('partials.show-detail-field', ['label' => 'ทะเบียนหัวรถ', 'value' => $shipment->headCar?->car_no ?: 'ยังไม่ระบุ'])@endcomponent
                                @component('partials.show-detail-field', ['label' => 'พ่วง', 'value' => $shipment->trailerCar?->car_no ?: 'ยังไม่ระบุ'])@endcomponent
                                @component('partials.show-detail-field', ['label' => 'หมายเหตุ', 'value' => $shipment->note ?: 'ไม่มีหมายเหตุ'])@endcomponent
                            </dl>

                            {{-- โหมดแก้ไข: ฟอร์มเดียวกับหน้าเพิ่มรายการส่งต่อ --}}
                            @if ($canEdit)
                                <div x-show="editing" x-cloak>
                                    <p class="mb-5 text-xs text-gray-500">ช่องที่มี <span class="font-semibold text-red-600">*</span> ต้องกรอก — เปลี่ยนโรงกำจัดปลายทางแล้วระบบจะแสดงเฉพาะคนขับและรถที่ผูกสายงานในภูมิภาคของปลายทางนั้น</p>
                                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                        <x-transaction-form-field label="โรงกำจัดปลายทาง" icon="fa-industry" :required="true" for="destination_factory_id">
                                            <select id="destination_factory_id" x-ref="destination" x-on:change="destinationChanged()" name="destination_factory_id" x-bind:disabled="!editing" class="{{ $fc }} @error('destination_factory_id') border-red-500 @enderror" required>
                                                <option value="">— เลือกโรงกำจัดปลายทาง —</option>
                                                @foreach ($destinations as $destination)
                                                    <option value="{{ $destination['id'] }}" @selected((string) $currentDestinationId === (string) $destination['id'])>{{ $destination['name'] }}</option>
                                                @endforeach
                                            </select>
                                            <p class="{{ $fh }}">ภูมิภาคที่โรงกำจัดรับ: <span class="font-medium text-gray-800" x-text="regionLabel">—</span></p>
                                        </x-transaction-form-field>

                                        <x-transaction-form-field label="วันที่ส่งต่อ" icon="fa-calendar-day" for="shipment_date_display">
                                            @if ($isDraft)
                                                @include('partials.flatpickr-date-field', [
                                                    'name' => 'shipment_date',
                                                    'id' => 'shipment_date',
                                                    'value' => old('shipment_date', optional($shipment->shipment_date)->toDateString() ?: now()->toDateString()),
                                                    'inputClass' => $fc.' pr-10',
                                                ])
                                            @else
                                                <input type="text" value="{{ $shipment->shipment_date ? \App\Support\ThaiDate::short($shipment->shipment_date) : '—' }}" disabled class="{{ $fc }} bg-gray-50 text-gray-500">
                                                <p class="{{ $fh }}">เปลี่ยนวันที่ไม่ได้หลังออกเดินทางแล้ว</p>
                                            @endif
                                        </x-transaction-form-field>

                                        <x-transaction-form-field label="คนขับรถ (เจ้าหน้าที่ขนส่ง)" icon="fa-id-card" :required="true" for="driver_search">
                                            <div class="relative" data-crew-select="driver">
                                                <input type="text" id="driver_search" autocomplete="off" disabled placeholder="ค้นหาชื่อคนขับ หรือคลิกเลือก..." class="{{ $fc }} pr-9 @error('driver_id') border-red-500 @enderror">
                                                <input type="hidden" id="driver_id" name="driver_id" value="{{ $currentDriverId }}" x-bind:disabled="!editing">
                                                <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400"><i class="fas fa-search text-sm"></i></span>
                                                <div class="crew-dropdown absolute z-50 mt-1 hidden max-h-80 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                                                    <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-xs text-gray-600">
                                                        <button type="button" class="crew-clear w-full rounded p-1 text-left transition-colors hover:bg-primary-50"><i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือก</button>
                                                    </div>
                                                    <div class="crew-suggestions"></div>
                                                </div>
                                            </div>
                                            <p class="{{ $fh }}">แสดงเฉพาะพนักงานขับรถ (501) ที่ผูกสายงานในภูมิภาคของโรงกำจัดปลายทาง — พิมพ์ค้นหาชื่อได้ ต้องระบุก่อนกด “ออกจากศูนย์พัก”</p>
                                        </x-transaction-form-field>

                                        <x-transaction-form-field label="หมายเหตุ" icon="fa-note-sticky" for="note">
                                            <input type="text" id="note" name="note" value="{{ old('note', $shipment->note) }}" maxlength="500" x-bind:disabled="!editing" class="{{ $fc }}">
                                        </x-transaction-form-field>

                                        <x-transaction-form-field label="ทะเบียนหัวรถ" icon="fa-truck" for="head_search">
                                            <div class="relative" data-crew-select="head">
                                                <input type="text" id="head_search" autocomplete="off" disabled placeholder="ค้นหาทะเบียนหัวรถ หรือคลิกเลือก..." class="{{ $fc }} pr-9">
                                                <input type="hidden" id="head_car_id" name="head_car_id" value="{{ $currentHeadId }}" x-bind:disabled="!editing">
                                                <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400"><i class="fas fa-search text-sm"></i></span>
                                                <div class="crew-dropdown absolute z-50 mt-1 hidden max-h-80 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                                                    <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-xs text-gray-600">
                                                        <button type="button" class="crew-clear w-full rounded p-1 text-left transition-colors hover:bg-primary-50"><i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกทะเบียนรถ</button>
                                                    </div>
                                                    <div class="crew-suggestions"></div>
                                                </div>
                                            </div>
                                            <p class="{{ $fh }}">ต้องมี<strong>ทั้งหัวและพ่วง</strong>ก่อนกด “ออกจากศูนย์พัก” — แสดงเฉพาะรถที่ผูกสายงานในภูมิภาคของปลายทาง</p>
                                        </x-transaction-form-field>

                                        <x-transaction-form-field label="พ่วง" icon="fa-trailer" for="trailer_search">
                                            <div class="relative" data-crew-select="trailer">
                                                <input type="text" id="trailer_search" autocomplete="off" disabled placeholder="ค้นหาทะเบียนพ่วง หรือคลิกเลือก..." class="{{ $fc }} pr-9">
                                                <input type="hidden" id="trailer_car_id" name="trailer_car_id" value="{{ $currentTrailerId }}" x-bind:disabled="!editing">
                                                <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400"><i class="fas fa-search text-sm"></i></span>
                                                <div class="crew-dropdown absolute z-50 mt-1 hidden max-h-80 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                                                    <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-xs text-gray-600">
                                                        <button type="button" class="crew-clear w-full rounded p-1 text-left transition-colors hover:bg-primary-50"><i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกทะเบียนรถ</button>
                                                    </div>
                                                    <div class="crew-suggestions"></div>
                                                </div>
                                            </div>
                                            <p class="{{ $fh }}">รายการที่เพิ่มใหม่จะถ่ายขึ้นพ่วงก่อน ถ้าไม่เลือกพ่วงจะถ่ายขึ้นหัวรถ</p>
                                        </x-transaction-form-field>
                                    </div>
                                </div>
                            @endif
                        </x-transaction-show-section>
                    </div>

                    <x-transaction-show-section title="รายการในเที่ยว" icon="fa-boxes-stacked" tone="amber"
                                                :badge="$shipment->loads->isNotEmpty() ? $shipment->loads->count().' รายการ · '.number_format((float) $shipment->manifest_total_kg, 2).' กก.' : 'ยังไม่มีรายการ'">
                        @if ($shipment->loads->isNotEmpty())
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-zinc-200 text-sm">
                                    <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wider text-gray-500">
                                        <tr>
                                            <th class="px-3 py-2 font-medium">เลขที่</th>
                                            <th class="px-3 py-2 font-medium">โรงพยาบาล</th>
                                            <th class="hidden px-3 py-2 font-medium sm:table-cell">ขึ้นรถ</th>
                                            <th class="px-3 py-2 text-right font-medium">น้ำหนัก (กก.)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-zinc-100">
                                        @foreach ($shipment->loads as $load)
                                            <tr>
                                                <td class="whitespace-nowrap px-3 py-2.5">
                                                    <a href="{{ route('transactions.show', $load->transaction_id) }}" class="font-medium text-brand-700 hover:underline">{{ $load->transaction?->ref_no ?? $load->transaction_id }}</a>
                                                </td>
                                                <td class="px-3 py-2.5">{{ $load->transaction?->hospital?->hospital_name ?? '—' }}</td>
                                                <td class="hidden px-3 py-2.5 sm:table-cell">{{ $load->loadedOntoCar?->car_no ?? '—' }}</td>
                                                <td class="px-3 py-2.5 text-right tabular-nums">{{ number_format((float) $load->weight_kg, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="rounded-md border border-dashed border-zinc-300 px-4 py-8 text-center text-sm text-gray-500">
                                ยังไม่มีรายการในเที่ยวนี้
                                @if ($hasAddable || $isDraft)
                                    — <span x-show="!editing">กด “แก้ไข” เพื่อเพิ่มจากคิวรอขึ้นรถ</span><span x-show="editing" x-cloak>เลือกจากรายการด้านล่าง</span>
                                @endif
                            </p>
                        @endif

                        {{-- เพิ่มรายการ: เฉพาะโหมดแก้ไข + เที่ยวร่าง — บันทึกพร้อมข้อมูลเที่ยวในครั้งเดียว --}}
                        @if ($isDraft)
                            <div x-show="editing" x-cloak class="mt-5 border-t border-zinc-100 pt-5">
                                <h4 class="text-sm font-semibold text-gray-900">เพิ่มรายการจากคิวรอขึ้นรถของศูนย์พักนี้</h4>
                                <p class="mt-1 text-sm text-gray-600">ติ๊กได้หลายรายการ — จะถ่ายขึ้นพ่วง (หรือหัวรถถ้าไม่เลือกพ่วง) ตามน้ำหนักคงเหลือ และรวมเข้าเที่ยวนี้เมื่อกดบันทึก</p>
                                @if ($addableRows->isEmpty())
                                    <p class="mt-3 rounded-md bg-zinc-50 px-3 py-6 text-center text-sm text-gray-500">ไม่มีรายการรอขึ้นรถของศูนย์พักนี้ให้เพิ่ม</p>
                                @else
                                    <div class="mt-3 overflow-x-auto rounded-md border border-zinc-200">
                                        <table class="min-w-full divide-y divide-zinc-200 text-sm">
                                            <tbody class="divide-y divide-zinc-100">
                                                @foreach ($addableRows as $row)
                                                    <tr class="hover:bg-zinc-50">
                                                        <td class="w-12 px-3 py-2 text-center">
                                                            <label class="tes-list-row-select-hit inline-flex cursor-pointer items-center justify-center">
                                                                <input type="checkbox" name="add_transaction_ids[]" value="{{ $row['id'] }}" x-bind:disabled="!editing"
                                                                       class="rounded border-zinc-300 text-primary-600 focus:ring-primary-500"
                                                                       x-on:change="added += $event.target.checked ? 1 : -1"
                                                                       @checked(in_array($row['id'], $addedIds, true)) aria-label="เลือก {{ $row['ref_no'] }}">
                                                            </label>
                                                        </td>
                                                        <td class="whitespace-nowrap px-3 py-2.5"><a href="{{ route('transactions.show', $row['id']) }}" class="font-medium text-brand-700 hover:underline">{{ $row['ref_no'] }}</a></td>
                                                        <td class="px-3 py-2.5">{{ $row['hospital_name'] }}</td>
                                                        <td class="hidden px-3 py-2.5 sm:table-cell">
                                                            @if ($row['has_pending'])
                                                                <span class="inline-flex rounded-full bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-800">ขึ้นรถแล้ว รอผูกเที่ยว</span>
                                                            @else
                                                                <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">รอขึ้นรถ</span>
                                                            @endif
                                                        </td>
                                                        <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ number_format($row['remaining_kg'], 2) }} กก.</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <p class="mt-2 text-sm text-gray-600">เลือกเพิ่ม <strong class="text-gray-900" x-text="added">0</strong> รายการ</p>
                                @endif
                            </div>
                        @elseif ($canEdit)
                            <p x-show="editing" x-cloak class="mt-4 rounded-md bg-zinc-50 px-3 py-2 text-sm text-gray-600">ออกเดินทางแล้ว — เพิ่มรายการเข้าเที่ยวไม่ได้ (แก้ได้เฉพาะปลายทาง ทีมขนส่ง ทะเบียน และหมายเหตุ)</p>
                        @endif
                    </x-transaction-show-section>

                    <x-transaction-show-section title="น้ำหนัก" icon="fa-weight-scale" tone="emerald" badge="Manifest จากขึ้นทบ. · NON ชั่งที่ปลายทาง">
                        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @component('partials.show-detail-field', ['label' => 'Manifest หัว', 'value' => number_format((float) $shipment->manifest_head_kg, 2)])@endcomponent
                            @component('partials.show-detail-field', ['label' => 'Manifest พ่วง', 'value' => number_format((float) $shipment->manifest_trailer_kg, 2)])@endcomponent
                            @component('partials.show-detail-field', ['label' => 'Manifest รวม', 'value' => number_format((float) $shipment->manifest_total_kg, 2)])@endcomponent
                            @component('partials.show-detail-field', ['label' => 'ผลต่าง (NON − Manifest)', 'value' => $shipment->diff_kg !== null ? number_format((float) $shipment->diff_kg, 2) : null])@endcomponent
                        </dl>

                        @if ($isActive)
                            <div class="mt-5 border-t border-zinc-100 pt-5">
                                <h4 class="text-sm font-semibold text-gray-900">รับมอบที่ปลายทาง</h4>
                                <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-3">
                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-gray-700" for="non_head_kg">NON หัว (กก.)</label>
                                        <input id="non_head_kg" type="number" step="0.01" min="0" name="non_head_kg" class="form-control text-right tabular-nums" value="{{ old('non_head_kg', $shipment->non_head_kg) }}" x-bind:disabled="editing">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-gray-700" for="non_trailer_kg">NON พ่วง (กก.)</label>
                                        <input id="non_trailer_kg" type="number" step="0.01" min="0" name="non_trailer_kg" class="form-control text-right tabular-nums" value="{{ old('non_trailer_kg', $shipment->non_trailer_kg) }}" x-bind:disabled="editing">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-gray-700" for="disposed_date_display">วันที่ลงขยะ</label>
                                        @include('partials.flatpickr-date-field', [
                                            'name' => 'disposed_date',
                                            'id' => 'disposed_date',
                                            'value' => old('disposed_date', optional($shipment->disposed_date)->toDateString() ?: now()->toDateString()),
                                            'inputClass' => 'form-control pr-10',
                                        ])
                                    </div>
                                </div>
                                <button type="submit" name="action" value="complete" x-bind:disabled="editing" class="mt-4 inline-flex h-10 items-center rounded-md bg-emerald-600 px-4 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50 disabled:cursor-not-allowed disabled:opacity-50">
                                    รับมอบ + ปิดเที่ยว
                                </button>
                                <p x-show="editing" x-cloak class="mt-2 text-xs text-gray-500">บันทึกหรือยกเลิกการแก้ไขก่อน แล้วจึงรับมอบได้</p>
                            </div>
                        @elseif ($isDone)
                            <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @component('partials.show-detail-field', ['label' => 'NON หัว', 'value' => number_format((float) $shipment->non_head_kg, 2)])@endcomponent
                                @component('partials.show-detail-field', ['label' => 'NON พ่วง', 'value' => number_format((float) $shipment->non_trailer_kg, 2)])@endcomponent
                                @component('partials.show-detail-field', ['label' => 'NON รวม', 'value' => number_format((float) $shipment->non_total_kg, 2)])@endcomponent
                            </dl>
                        @endif
                    </x-transaction-show-section>
                </div>

                <div class="lg:col-span-4">
                    <div class="space-y-4 lg:sticky lg:top-6">
                        <x-transaction-show-section title="ความคืบหน้าของเที่ยว" icon="fa-list-check" tone="blue">
                            <ol class="space-y-3 text-sm">
                                @foreach ($steps as $i => $step)
                                    <li class="flex gap-3">
                                        <span @class([
                                            'flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                            'bg-emerald-100 text-emerald-700' => $step['done'],
                                            'bg-brand-600 text-white' => ! $step['done'] && $step['current'],
                                            'bg-zinc-100 text-zinc-400' => ! $step['done'] && ! $step['current'],
                                        ])>@if ($step['done'])<i class="fas fa-check"></i>@else{{ $i + 1 }}@endif</span>
                                        <div>
                                            <p @class(['font-semibold', 'text-gray-900' => $step['done'] || $step['current'], 'text-gray-500' => ! $step['done'] && ! $step['current']])>{{ $step['label'] }}</p>
                                            <p class="text-xs text-gray-500">{{ $step['at'] !== '' ? $step['at'] : ($step['current'] ? 'ขั้นตอนปัจจุบัน' : '') }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </x-transaction-show-section>

                        {{-- โหมดดู: การทำงานตามสถานะ --}}
                        <div x-show="!editing" class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm">
                            @if ($isDraft)
                                <p class="text-sm font-semibold text-gray-900">ก่อนออกจากศูนย์พักต้องมี</p>
                                <ul class="mt-2 space-y-1.5 text-sm">
                                    @foreach ($checklist as $item)
                                        <li @class(['flex items-start gap-2', 'text-gray-700' => $item['ok'], 'text-red-600' => ! $item['ok']])>
                                            <i class="fas {{ $item['ok'] ? 'fa-check' : 'fa-xmark' }} mt-1 w-4 shrink-0 text-center text-xs"></i><span>{{ $item['label'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                <button type="submit" name="action" value="depart" @disabled(! $readyToDepart) x-bind:disabled="editing || {{ $readyToDepart ? 'false' : 'true' }}"
                                        class="mt-4 inline-flex h-10 w-full items-center justify-center rounded-md bg-emerald-600 px-4 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50 disabled:cursor-not-allowed disabled:opacity-50">
                                    ออกจากศูนย์พัก
                                </button>
                                @unless ($readyToDepart)
                                    <p class="mt-2 text-xs text-gray-500">กด “แก้ไข” เพื่อเติมข้อมูลที่ขาด แล้วกลับมากดออกเดินทาง</p>
                                @endunless
                            @elseif ($status === 'departed')
                                <p class="text-sm text-gray-700">เที่ยวนี้ออกจากศูนย์พักแล้ว เมื่อถึงปลายทางให้บันทึกที่นี่ หรือรับมอบ + ปิดเที่ยวได้เลยในส่วน “น้ำหนัก”</p>
                                <button type="submit" name="action" value="arrive" class="mt-4 inline-flex h-10 w-full items-center justify-center rounded-md border border-zinc-300 bg-white px-4 text-sm font-medium text-zinc-800 hover:bg-zinc-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600/40">ถึงปลายทาง</button>
                            @elseif ($status === 'arrived')
                                <p class="text-sm text-gray-700">เที่ยวนี้ถึงปลายทางแล้ว — กรอกน้ำหนัก NON แล้วกด “รับมอบ + ปิดเที่ยว” ในส่วน “น้ำหนัก”</p>
                            @elseif ($isDone)
                                <p class="text-sm text-gray-700">เที่ยวนี้รับมอบและปิดแล้ว — ดูได้อย่างเดียว แก้ไขไม่ได้</p>
                            @else
                                <p class="text-sm text-gray-700">เที่ยวนี้ถูกยกเลิกแล้ว — ดูได้อย่างเดียว</p>
                            @endif
                        </div>

                        {{-- โหมดแก้ไข: บันทึก / ยกเลิก --}}
                        @if ($canEdit)
                            <div x-show="editing" x-cloak class="hidden flex-col gap-3 rounded-lg border border-gray-200 bg-white p-4 shadow-sm lg:flex">
                                <p class="text-sm text-zinc-600" x-text="added > 0 ? 'จะเพิ่ม ' + added + ' รายการเข้าเที่ยวนี้' : 'ยังไม่ได้เพิ่มรายการใหม่'"></p>
                                <button type="submit" name="action" value="save" x-bind:disabled="!editing" class="inline-flex w-full items-center justify-center rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-600/50">
                                    <i class="fas fa-save mr-2"></i>บันทึกการแก้ไข
                                </button>
                                <a href="{{ route('transfer-hub.shipments.show', $shipment) }}" class="inline-flex w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition-colors hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-600/40">
                                    <i class="fas fa-times mr-2 text-gray-500"></i>ยกเลิก
                                </a>
                                <p class="text-xs text-gray-500">ยกเลิกแล้วค่าที่แก้จะไม่ถูกบันทึก</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- มือถือ: แถบบันทึกติดล่างจอในโหมดแก้ไข --}}
            @if ($canEdit)
                <div x-show="editing" x-cloak class="fixed inset-x-0 bottom-0 z-30 flex gap-3 border-t border-gray-200 bg-white px-4 py-3 shadow-[0_-8px_24px_-8px_rgba(15,23,42,0.12)] sm:px-6 lg:hidden">
                    <a href="{{ route('transfer-hub.shipments.show', $shipment) }}" class="inline-flex flex-1 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700">
                        <i class="fas fa-times mr-2 text-gray-500"></i>ยกเลิก
                    </a>
                    <button type="submit" name="action" value="save" x-bind:disabled="!editing" class="inline-flex flex-1 items-center justify-center rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm">
                        <i class="fas fa-save mr-2"></i>บันทึกการแก้ไข
                    </button>
                </div>
            @endif
        </form>
    </div>

    @include('partials.flatpickr-dmy-assets')
</x-layouts.app>
