<x-layouts.app title="เพิ่มรายการส่งต่อ">
    @php
        extract(\App\Support\FormFieldTokens::vars(), EXTR_SKIP);
        $oldItems = collect(old('transaction_ids', []))->map(fn ($id) => (int) $id)->all();
        $groupedItems = $backlogTransactions->groupBy('hub_id');

        // ข้อมูลสำหรับช่องค้นหาคนขับ/รถ (แสดงเฉพาะทะเบียนรถ ไม่มีวงเล็บชนิดรถ)
        $driverItems = $drivers
            ->map(fn ($driver) => ['id' => $driver['id'], 'label' => $driver['name'], 'route_ids' => $driver['route_ids'], 'group' => null])
            ->values();
        // จัดกลุ่มตามประเภทรถ: ชนิดหลักของช่องนั้นมาก่อน (หัวพ่วง/สิบล้อ หรือตัวพ่วง) ที่เหลือเป็น "ทะเบียนอื่น ๆ"
        $kindLabels = collect(\App\Enums\VehicleKind::cases())->mapWithKeys(fn ($kind) => [$kind->value => $kind->label()]);
        $carItemsFor = fn (array $primaryKinds) => $cars
            ->sortBy(fn ($car) => ($pos = array_search($car['vehicle_kind'], $primaryKinds, true)) === false ? 99 : $pos)
            ->map(fn ($car) => [
                'id' => $car['id'],
                'label' => $car['car_no'],
                'route_ids' => $car['route_ids'],
                'group' => in_array($car['vehicle_kind'], $primaryKinds, true)
                    ? ($kindLabels[$car['vehicle_kind']] ?? 'ทะเบียนอื่น ๆ')
                    : 'ทะเบียนอื่น ๆ',
            ])
            ->values();
        $headItems = $carItemsFor(\App\Enums\VehicleKind::headGroupValues());
        $trailerItems = $carItemsFor(\App\Enums\VehicleKind::trailerGroupValues());
    @endphp

    <div class="p-6">
        <a href="{{ route('transfer-hub.yard') }}" class="inline-flex items-center gap-1.5 rounded text-sm font-medium text-brand-700 hover:underline focus:outline-none focus:ring-2 focus:ring-brand-600/40">
            <i class="fas fa-arrow-left text-xs"></i>รายการส่งต่อ
        </a>

        <div class="mb-8 mt-3 tes-page-header">
            <div class="min-w-0">
                <h2 class="mb-1 text-2xl font-bold text-gray-900">เพิ่มรายการส่งต่อ</h2>
                <p class="text-gray-600">สร้างรายการส่งต่อจากศูนย์พักไปโรงกำจัดปลายทาง — ไม่ต้องออกไปเก็บที่ลูกค้า เลือกรายการที่รับเข้าศูนย์พักแล้วได้เลย</p>
            </div>
        </div>

        <x-ui.flash-alerts />

        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                <p class="font-semibold"><i class="fas fa-circle-exclamation mr-1.5"></i>กรุณาตรวจสอบข้อมูลก่อนบันทึก</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="transfer-create-form" action="{{ route('transfer-hub.shipments.create.store') }}" method="POST">
            @csrf

            <div class="mb-6 flex items-start gap-2 rounded-lg border border-blue-100 bg-blue-50/80 px-4 py-3 text-sm text-blue-950">
                <i class="fas fa-info-circle mt-0.5 shrink-0 text-blue-600"></i>
                <span>ช่องที่มี <span class="font-semibold text-red-600">*</span> ต้องกรอก — เลือก<strong>โรงกำจัดปลายทาง</strong>ก่อน แล้วระบบจะแสดงเฉพาะคนขับและรถที่ผูกสายงานในภูมิภาคของปลายทางนั้น ส่วน<strong>ศูนย์พัก</strong>ไม่ต้องเลือก เพราะรายการที่รอส่งต่ออยู่ที่ศูนย์พักตามที่ตั้งไว้ตั้งแต่ตอนเก็บขนแล้ว</span>
            </div>

            <div class="grid grid-cols-1 gap-6 pb-24 lg:grid-cols-12 lg:pb-0">
                <div class="space-y-6 lg:col-span-8">
                    {{-- ยกการ์ดนี้ขึ้นชั้นบนสุด เพื่อให้ดรอปดาวน์ค้นหาคนขับ/รถที่ล้นออกมาด้านล่างไม่โดนการ์ดถัดไปทับ --}}
                    <div class="relative z-20">
                    <x-transaction-show-section title="โรงกำจัดปลายทางและทีมขนส่ง" icon="fa-industry" tone="cyan">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <x-transaction-form-field label="โรงกำจัดปลายทาง" icon="fa-industry" :required="true" for="destination_factory_id">
                                <select id="destination_factory_id" name="destination_factory_id" class="{{ $fc }} @error('destination_factory_id') border-red-500 @enderror" required>
                                    <option value="">— เลือกโรงกำจัดปลายทาง —</option>
                                    @foreach ($destinations as $destination)
                                        <option value="{{ $destination['id'] }}" @selected((string) old('destination_factory_id') === (string) $destination['id'])>{{ $destination['name'] }}</option>
                                    @endforeach
                                </select>
                                <p class="{{ $fh }}">ภูมิภาคที่โรงกำจัดรับ: <span id="destination_region" class="font-medium text-gray-800">—</span></p>
                                @error('destination_factory_id')
                                    <p class="{{ $fe }}">{{ $message }}</p>
                                @enderror
                            </x-transaction-form-field>

                            <x-transaction-form-field label="วันที่ส่งต่อ" icon="fa-calendar-day" for="shipment_date_display">
                                @include('partials.flatpickr-date-field', [
                                    'name' => 'shipment_date',
                                    'id' => 'shipment_date',
                                    'value' => old('shipment_date', now()->toDateString()),
                                    'inputClass' => $fc.' pr-10',
                                ])
                                @error('shipment_date')
                                    <p class="{{ $fe }}">{{ $message }}</p>
                                @enderror
                            </x-transaction-form-field>

                            <x-transaction-form-field label="คนขับรถ (เจ้าหน้าที่ขนส่ง)" icon="fa-id-card" :required="true" for="driver_search">
                                <div class="relative" data-crew-select="driver">
                                    <input type="text" id="driver_search" autocomplete="off" disabled
                                           placeholder="ค้นหาชื่อคนขับ หรือคลิกเลือก..."
                                           class="{{ $fc }} pr-9 @error('driver_id') border-red-500 @enderror">
                                    <input type="hidden" id="driver_id" name="driver_id" value="{{ old('driver_id') }}">
                                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                                        <i class="fas fa-search text-sm"></i>
                                    </span>
                                    <div class="crew-dropdown absolute z-50 mt-1 hidden max-h-80 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                                        <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-xs text-gray-600">
                                            <button type="button" class="crew-clear w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                                                <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือก
                                            </button>
                                        </div>
                                        <div class="crew-suggestions"></div>
                                    </div>
                                </div>
                                <p class="{{ $fh }}">แสดงเฉพาะพนักงานขับรถ (501) ที่ผูกสายงานในภูมิภาคของโรงกำจัดปลายทาง — พิมพ์ค้นหาชื่อได้</p>
                                @error('driver_id')
                                    <p class="{{ $fe }}">{{ $message }}</p>
                                @enderror
                            </x-transaction-form-field>

                            <x-transaction-form-field label="หมายเหตุ" icon="fa-note-sticky" for="note">
                                <input type="text" id="note" name="note" value="{{ old('note') }}" maxlength="500" class="{{ $fc }}">
                            </x-transaction-form-field>

                            <x-transaction-form-field label="ทะเบียนหัวรถ" icon="fa-truck" for="head_search">
                                <div class="relative" data-crew-select="head">
                                    <input type="text" id="head_search" autocomplete="off" disabled
                                           placeholder="ค้นหาทะเบียนหัวรถ หรือคลิกเลือก..."
                                           class="{{ $fc }} pr-9 @error('head_car_id') border-red-500 @enderror">
                                    <input type="hidden" id="head_car_id" name="head_car_id" value="{{ old('head_car_id') }}">
                                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                                        <i class="fas fa-search text-sm"></i>
                                    </span>
                                    <div class="crew-dropdown absolute z-50 mt-1 hidden max-h-80 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                                        <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-xs text-gray-600">
                                            <button type="button" class="crew-clear w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                                                <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกทะเบียนรถ
                                            </button>
                                        </div>
                                        <div class="crew-suggestions"></div>
                                    </div>
                                </div>
                                <p class="{{ $fh }}">เลือกหัวรถหรือพ่วงอย่างน้อยหนึ่งอย่าง — แสดงเฉพาะรถที่ผูกสายงานในภูมิภาคของปลายทาง พิมพ์ค้นหาทะเบียนได้</p>
                                @error('head_car_id')
                                    <p class="{{ $fe }}">{{ $message }}</p>
                                @enderror
                            </x-transaction-form-field>

                            <x-transaction-form-field label="พ่วง" icon="fa-trailer" for="trailer_search">
                                <div class="relative" data-crew-select="trailer">
                                    <input type="text" id="trailer_search" autocomplete="off" disabled
                                           placeholder="ค้นหาทะเบียนพ่วง หรือคลิกเลือก..."
                                           class="{{ $fc }} pr-9 @error('trailer_car_id') border-red-500 @enderror">
                                    <input type="hidden" id="trailer_car_id" name="trailer_car_id" value="{{ old('trailer_car_id') }}">
                                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                                        <i class="fas fa-search text-sm"></i>
                                    </span>
                                    <div class="crew-dropdown absolute z-50 mt-1 hidden max-h-80 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                                        <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-xs text-gray-600">
                                            <button type="button" class="crew-clear w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                                                <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกทะเบียนรถ
                                            </button>
                                        </div>
                                        <div class="crew-suggestions"></div>
                                    </div>
                                </div>
                                <p class="{{ $fh }}">รายการที่เลือกจะถ่ายขึ้นพ่วงก่อน ถ้าไม่เลือกพ่วงจะถ่ายขึ้นหัวรถ</p>
                                @error('trailer_car_id')
                                    <p class="{{ $fe }}">{{ $message }}</p>
                                @enderror
                            </x-transaction-form-field>
                        </div>
                    </x-transaction-show-section>
                    </div>

                    <x-transaction-show-section title="รายการที่รอส่งต่อ" icon="fa-boxes-stacked" tone="amber" badge="{{ $backlogTransactions->count() }} รายการรอส่งต่อ">
                        <p class="{{ $fh }} mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-amber-950">
                            <i class="fas fa-warehouse mr-1"></i>รายการด้านล่างรับเข้าศูนย์พักแล้วตั้งแต่ตอนเก็บขน — เลือกได้หลายรายการ แต่หนึ่งรายการส่งต่อออกเดินทางจาก<strong>ศูนย์พักเดียว</strong> พอติ๊กรายการแรกของศูนย์ใด ระบบจะปิดรายการของศูนย์อื่นให้อัตโนมัติ
                            @if ($viewerScoped ?? false)
                                <span class="mt-1 block"><i class="fas fa-route mr-1"></i>ตอนนี้แสดงเฉพาะรายการใน<strong>สายงานของคุณ</strong>เท่านั้น</span>
                            @endif
                        </p>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-zinc-200 text-sm">
                                <thead class="bg-zinc-50 text-left text-ink-600">
                                    <tr>
                                        <th class="px-3 py-2 font-medium">เลือก</th>
                                        <th class="px-3 py-2 font-medium">เลขที่</th>
                                        <th class="px-3 py-2 font-medium">โรงพยาบาล</th>
                                        <th class="px-3 py-2 font-medium">รถเก็บ</th>
                                        <th class="px-3 py-2 text-right font-medium">คงเหลือ (กก.)</th>
                                        <th class="px-3 py-2 font-medium">รับศูนย์เมื่อ</th>
                                        <th class="px-3 py-2 font-medium">สถานะ</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-100">
                                    @forelse ($groupedItems as $hubItems)
                                        @php $hubRow = $hubItems->first(); @endphp
                                        <tr class="bg-zinc-50/80">
                                            <td colspan="7" class="px-3 py-2">
                                                <label class="inline-flex cursor-pointer items-center gap-2 font-medium text-gray-800">
                                                    <input type="checkbox" class="hub-select-all h-4 w-4 rounded border-zinc-300 accent-brand-600 focus:ring-2 focus:ring-brand-600/40" data-hub-id="{{ $hubRow['hub_id'] }}" aria-label="เลือกทั้งหมดของศูนย์พัก {{ $hubRow['hub_name'] }}">
                                                    ศูนย์พัก {{ $hubRow['hub_name'] }}
                                                    <span class="text-xs font-normal text-zinc-500">({{ $hubItems->count() }} รายการ)</span>
                                                </label>
                                            </td>
                                        </tr>
                                        @foreach ($hubItems as $item)
                                            <tr class="hover:bg-zinc-50">
                                                <td class="px-3 py-2">
                                                    <input type="checkbox" name="transaction_ids[]" value="{{ $item['id'] }}"
                                                           class="transfer-item h-4 w-4 rounded border-zinc-300 accent-brand-600 focus:ring-2 focus:ring-brand-600/40"
                                                           data-hub-id="{{ $item['hub_id'] }}" data-hub-name="{{ $item['hub_name'] }}" data-kg="{{ $item['remaining_kg'] }}"
                                                           @checked(in_array($item['id'], $oldItems, true))
                                                           aria-label="เลือก {{ $item['ref_no'] }}">
                                                </td>
                                                <td class="px-3 py-2">
                                                    <a href="{{ route('transactions.show', $item['id']) }}" class="font-medium text-brand-700 hover:underline">{{ $item['ref_no'] }}</a>
                                                </td>
                                                <td class="px-3 py-2">{{ $item['hospital_name'] }}</td>
                                                <td class="px-3 py-2">{{ $item['car_no'] }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums">{{ number_format($item['remaining_kg'], 2) }}</td>
                                                <td class="px-3 py-2">{{ $item['hub_received_at'] ? \App\Support\ThaiDate::shortDateTime($item['hub_received_at']) : '—' }}</td>
                                                <td class="px-3 py-2">
                                                    @if ($item['has_pending'])
                                                        <span class="inline-flex rounded-full bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-800">ขึ้นรถแล้ว รอผูกเที่ยว</span>
                                                    @else
                                                        <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">รอขึ้นรถ</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-3 py-8 text-center text-zinc-500">ยังไม่มีรายการรอส่งต่อที่รับเข้าศูนย์พักแล้ว</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-4 text-sm text-zinc-600">
                            เลือกแล้ว <span class="js-selected-count font-semibold text-gray-900">0</span> รายการ ·
                            น้ำหนักคงเหลือรวม <span class="js-selected-kg font-semibold text-gray-900">0.00</span> กก. ·
                            ศูนย์พัก: <span class="js-selected-hub font-semibold text-gray-900">—</span>
                        </p>
                        @error('transaction_ids')
                            <p class="{{ $fe }}">{{ $message }}</p>
                        @enderror
                    </x-transaction-show-section>
                </div>

                <div class="lg:col-span-4">
                    <div class="space-y-4 lg:sticky lg:top-6">
                        <x-transaction-show-section title="ขั้นตอนการกรอก" icon="fa-shoe-prints" tone="blue" badge="แนะนำ">
                            <ol class="space-y-3 text-sm">
                                <li class="flex gap-3">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-cyan-100 text-xs font-bold text-cyan-700">1</span>
                                    <div><p class="font-semibold text-gray-900">โรงกำจัดปลายทาง</p><p class="text-xs leading-relaxed text-gray-600">เลือกว่าจะส่งไปกำจัดที่ไหน — ทีมงานและรถจะถูกกรองตามภูมิภาคของปลายทาง</p></div>
                                </li>
                                <li class="flex gap-3">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-violet-100 text-xs font-bold text-violet-700">2</span>
                                    <div><p class="font-semibold text-gray-900">ทีมขนส่งและรถ</p><p class="text-xs leading-relaxed text-gray-600">เลือกคนขับรถ หัวรถ และพ่วงที่จะขนไปปลายทาง</p></div>
                                </li>
                                <li class="flex gap-3">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-700">3</span>
                                    <div><p class="font-semibold text-gray-900">รายการที่รอส่งต่อ</p><p class="text-xs leading-relaxed text-gray-600">ติ๊กรายการที่รับเข้าศูนย์พักแล้ว ได้หลายรายการจากศูนย์พักเดียวกัน</p></div>
                                </li>
                                <li class="flex gap-3">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">4</span>
                                    <div><p class="font-semibold text-gray-900">บันทึก</p><p class="text-xs leading-relaxed text-gray-600">ระบบสร้างรายการส่งต่อ (TS-…) แล้วพาไปหน้ารายละเอียดเพื่อออกเดินทางต่อ</p></div>
                                </li>
                            </ol>
                        </x-transaction-show-section>

                        <div class="hidden flex-col gap-3 rounded-lg border border-gray-200 bg-white p-4 shadow-sm lg:flex">
                            <p class="text-sm text-zinc-600">
                                เลือกแล้ว <span class="js-selected-count font-semibold text-gray-900">0</span> รายการ ·
                                <span class="js-selected-kg font-semibold text-gray-900">0.00</span> กก.<br>
                                ศูนย์พัก: <span class="js-selected-hub font-semibold text-gray-900">—</span>
                            </p>
                            <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-600/50">
                                <i class="fas fa-save mr-2"></i>บันทึกรายการส่งต่อ
                            </button>
                            <a href="{{ route('transfer-hub.yard') }}" class="inline-flex w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition-colors hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-brand-600/40">
                                <i class="fas fa-times mr-2 text-gray-500"></i>ยกเลิก
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="fixed inset-x-0 bottom-0 z-30 flex gap-3 border-t border-gray-200 bg-white/95 px-4 py-3 shadow-[0_-8px_24px_-8px_rgba(15,23,42,0.12)] backdrop-blur-md sm:px-6 lg:hidden">
                <a href="{{ route('transfer-hub.yard') }}" class="inline-flex flex-1 items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700">
                    <i class="fas fa-times mr-2 text-gray-500"></i>ยกเลิก
                </a>
                <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm">
                    <i class="fas fa-save mr-2"></i>บันทึกรายการส่งต่อ
                </button>
            </div>
        </form>
    </div>

    @include('partials.flatpickr-dmy-assets')

    @push('scripts')
        <script>
            (function () {
                const destRoutes = @js($destinations->mapWithKeys(fn ($d) => [$d['id'] => $d['route_ids']]));
                const destRegions = @js($destinations->mapWithKeys(fn ($d) => [$d['id'] => implode(', ', $d['region_names'])]));
                const destSelect = document.getElementById('destination_factory_id');
                const regionEl = document.getElementById('destination_region');

                // ช่องค้นหาคนขับ/รถ แบบเดียวกับฟอร์มเพิ่มรายการเก็บขน: พิมพ์ค้นหา หรือคลิกเลือกจากรายการ
                // รายการถูกกรองตามสายงานในภูมิภาคของโรงกำจัดปลายทางที่เลือกก่อน
                function setupCrewSearch(key, items) {
                    const wrap = document.querySelector('[data-crew-select="' + key + '"]');
                    if (!wrap) return null;
                    const input = wrap.querySelector('input[type="text"]');
                    const hidden = wrap.querySelector('input[type="hidden"]');
                    const dropdown = wrap.querySelector('.crew-dropdown');
                    const list = wrap.querySelector('.crew-suggestions');
                    const clearBtn = wrap.querySelector('.crew-clear');
                    let allowed; // undefined = ยังไม่เลือกปลายทาง, null = ทุกภูมิภาค
                    let selectedLabel = '';

                    function matchesRoute(item) {
                        if (allowed === null || allowed === undefined) return allowed !== undefined;
                        return (item.route_ids || []).some((id) => allowed.includes(Number(id)));
                    }

                    function render() {
                        const query = input.value.trim() === selectedLabel ? '' : input.value.trim().toLowerCase();
                        const visible = items.filter((item) => matchesRoute(item)
                            && (query === '' || item.label.toLowerCase().includes(query)));
                        list.innerHTML = '';
                        if (visible.length === 0) {
                            const empty = document.createElement('p');
                            empty.className = 'px-3 py-2 text-sm text-gray-500';
                            empty.textContent = 'ไม่พบรายการที่ตรงกัน';
                            list.appendChild(empty);
                            return;
                        }
                        let lastGroup = undefined;
                        visible.forEach((item) => {
                            if (item.group && item.group !== lastGroup) {
                                lastGroup = item.group;
                                const header = document.createElement('p');
                                header.className = 'sticky top-9 bg-white px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wide text-gray-400';
                                header.textContent = item.group;
                                list.appendChild(header);
                            }
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'block w-full px-3 py-2 text-left text-sm text-gray-800 transition-colors hover:bg-primary-50'
                                + (String(item.id) === hidden.value ? ' bg-primary-50 font-medium' : '');
                            btn.textContent = item.label;
                            btn.addEventListener('click', () => {
                                hidden.value = item.id;
                                selectedLabel = item.label;
                                input.value = item.label;
                                close();
                            });
                            list.appendChild(btn);
                        });
                    }

                    function open() {
                        if (input.disabled) return;
                        render();
                        dropdown.classList.remove('hidden');
                    }

                    function close() {
                        dropdown.classList.add('hidden');
                    }

                    function setAllowed(routeIds) {
                        allowed = routeIds;
                        input.disabled = routeIds === undefined;
                        if (hidden.value) {
                            const current = items.find((item) => String(item.id) === hidden.value);
                            if (!current || !matchesRoute(current)) {
                                hidden.value = '';
                                selectedLabel = '';
                                input.value = '';
                            }
                        }
                        if (!dropdown.classList.contains('hidden')) render();
                    }

                    // ค่าเดิมหลัง validation ไม่ผ่าน
                    if (hidden.value) {
                        const current = items.find((item) => String(item.id) === hidden.value);
                        if (current) {
                            selectedLabel = current.label;
                            input.value = current.label;
                        }
                    }

                    input.addEventListener('focus', open);
                    input.addEventListener('click', open);
                    input.addEventListener('input', () => {
                        if (input.value.trim() !== selectedLabel) {
                            hidden.value = '';
                            selectedLabel = '';
                        }
                        open();
                    });
                    input.addEventListener('keydown', (event) => {
                        if (event.key === 'Escape') close();
                    });
                    clearBtn.addEventListener('click', () => {
                        hidden.value = '';
                        selectedLabel = '';
                        input.value = '';
                        render();
                        input.focus();
                    });
                    document.addEventListener('click', (event) => {
                        if (!wrap.contains(event.target)) close();
                    });

                    return { setAllowed };
                }

                const crewSearches = [
                    setupCrewSearch('driver', @js($driverItems)),
                    setupCrewSearch('head', @js($headItems)),
                    setupCrewSearch('trailer', @js($trailerItems)),
                ].filter(Boolean);

                function applyCrewFilter() {
                    const destId = destSelect.value;
                    const allowed = destId ? (destRoutes[destId] ?? null) : undefined;
                    regionEl.textContent = destId ? (destRegions[destId] || 'ทุกภูมิภาค') : '—';
                    crewSearches.forEach((search) => search.setAllowed(allowed));
                }

                destSelect.addEventListener('change', applyCrewFilter);
                applyCrewFilter();

                const itemBoxes = Array.from(document.querySelectorAll('.transfer-item'));
                const countEls = document.querySelectorAll('.js-selected-count');
                const kgEls = document.querySelectorAll('.js-selected-kg');
                const hubEls = document.querySelectorAll('.js-selected-hub');

                function refreshItems() {
                    const checked = itemBoxes.filter((box) => box.checked);
                    const hubId = checked.length ? checked[0].dataset.hubId : null;
                    const hubName = checked.length ? checked[0].dataset.hubName : '—';
                    const totalKg = checked.reduce((sum, box) => sum + parseFloat(box.dataset.kg || '0'), 0);

                    itemBoxes.forEach((box) => {
                        box.disabled = Boolean(hubId) && !box.checked && box.dataset.hubId !== hubId;
                    });
                    document.querySelectorAll('.hub-select-all').forEach((box) => {
                        box.disabled = Boolean(hubId) && box.dataset.hubId !== hubId;
                        const siblings = itemBoxes.filter((b) => b.dataset.hubId === box.dataset.hubId);
                        box.checked = siblings.length > 0 && siblings.every((b) => b.checked);
                    });

                    countEls.forEach((el) => el.textContent = checked.length);
                    kgEls.forEach((el) => el.textContent = totalKg.toFixed(2));
                    hubEls.forEach((el) => el.textContent = hubName);
                }

                itemBoxes.forEach((box) => box.addEventListener('change', refreshItems));
                document.querySelectorAll('.hub-select-all').forEach((box) => {
                    box.addEventListener('change', function () {
                        itemBoxes
                            .filter((b) => b.dataset.hubId === this.dataset.hubId)
                            .forEach((b) => { b.checked = this.checked; });
                        refreshItems();
                    });
                });
                refreshItems();
            })();
        </script>
    @endpush
</x-layouts.app>
