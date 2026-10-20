<x-layouts.app title="รายการส่งต่อ">
    <div class="p-6 space-y-6">
        <x-page-header title="รายการส่งต่อ" subtitle="รวมงานส่งต่อจากศูนย์พักไว้ในหน้าเดียว — รอขึ้นรถและจัดเที่ยว · ติดตามเที่ยวและสถานะล่าสุดจากแอปมือถือ">
            <x-slot:actions>
                <a href="{{ route('transfer-hub.shipments.create') }}"
                   class="inline-flex items-center gap-1.5 rounded-md bg-cyan-600 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2">
                    <i class="fas fa-plus"></i>เพิ่มรายการส่งต่อ
                </a>
            </x-slot:actions>
        </x-page-header>

        <x-ui.flash-alerts />

        @php
            $groupCards = [
                ['title' => 'รอขึ้นรถ', 'value' => $groupCounts['backlog'], 'unit' => 'รายการ', 'icon' => 'fas fa-warehouse', 'iconBg' => 'bg-amber-100', 'iconText' => 'text-amber-600', 'hoverBorder' => 'hover:border-amber-300', 'href' => request()->fullUrlWithQuery(['tab' => 'backlog', 'page' => null]), 'desc' => 'รับที่ศูนย์พักแล้ว ยังไม่ได้ถ่ายขึ้นหัว/พ่วง'],
                ['title' => 'รอออกเดินทาง', 'value' => $groupCounts['draft'], 'unit' => 'เที่ยว', 'icon' => 'fas fa-clock', 'iconBg' => 'bg-violet-100', 'iconText' => 'text-violet-600', 'hoverBorder' => 'hover:border-violet-300', 'href' => request()->fullUrlWithQuery(['tab' => 'shipments', 'page' => null]), 'desc' => 'สร้างเที่ยวแล้ว รอเจ้าหน้าที่ขนส่งออกเดินทาง'],
                ['title' => 'กำลังส่งต่อ', 'value' => $groupCounts['in_transit'], 'unit' => 'เที่ยว', 'icon' => 'fas fa-truck', 'iconBg' => 'bg-sky-100', 'iconText' => 'text-sky-600', 'hoverBorder' => 'hover:border-sky-300', 'href' => request()->fullUrlWithQuery(['tab' => 'shipments', 'page' => null]), 'desc' => 'ออกเดินทางแล้ว / ถึงปลายทาง รอปิดเที่ยว'],
                ['title' => 'ปิดเที่ยวแล้ว', 'value' => $groupCounts['completed'], 'unit' => 'เที่ยว', 'icon' => 'fas fa-circle-check', 'iconBg' => 'bg-emerald-100', 'iconText' => 'text-emerald-600', 'hoverBorder' => 'hover:border-emerald-300', 'href' => route('transfer-hub.shipments'), 'desc' => 'รับมอบที่โรงกำจัดปลายทางครบแล้ว'],
            ];
        @endphp
        <div class="tes-stats-cards-scroll -mx-1 px-1 py-2">
            <div class="flex gap-3 min-w-max lg:min-w-0 lg:grid lg:grid-cols-4 lg:gap-3">
                @foreach ($groupCards as $card)
                    <a href="{{ $card['href'] }}" class="stats-card block flex-shrink-0 w-[11.5rem] lg:w-auto overflow-hidden bg-white p-4 rounded-lg shadow-sm border-2 border-gray-200 {{ $card['hoverBorder'] }} transition-all duration-200 hover:shadow-md" title="{{ $card['desc'] }}">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-gray-600 leading-tight">{{ $card['title'] }}</p>
                                <p class="text-xl font-bold text-gray-900 mt-0.5">{{ number_format($card['value']) }}</p>
                                <p class="text-[10px] text-gray-500">{{ $card['unit'] }}</p>
                            </div>
                            <div class="w-9 h-9 shrink-0 {{ $card['iconBg'] }} rounded-lg flex items-center justify-center">
                                <i class="{{ $card['icon'] }} {{ $card['iconText'] }} text-sm"></i>
                            </div>
                        </div>
                        <div class="pt-2 border-t border-gray-100">
                            <p class="text-[10px] text-gray-500 leading-snug line-clamp-2">{{ $card['desc'] }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Search and Filter (รูปแบบเดียวกับหน้ารายการเก็บขน) -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <form method="get" class="p-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(12rem,20rem)_auto] xl:items-end">
                    <div class="min-w-0">
                        <label class="block text-sm font-medium text-gray-700 mb-1" for="transfer_factory_id">ศูนย์พัก</label>
                        <select id="transfer_factory_id" name="transfer_factory_id" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/40">
                            <option value="0">ทั้งหมด</option>
                            @foreach ($hubs as $hub)
                                <option value="{{ $hub->id }}" @selected($hubId === (int) $hub->id)>{{ $hub->shot_name ?: $hub->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex shrink-0 gap-2 sm:col-span-2 xl:col-span-1">
                        <button type="submit" class="inline-flex min-w-[5.5rem] flex-1 items-center justify-center whitespace-nowrap rounded-lg bg-primary-600 px-4 py-2 text-sm text-white transition-colors hover:bg-primary-700 xl:flex-none">
                            <i class="fas fa-search mr-1.5"></i>ค้นหา
                        </button>
                        <a href="{{ route('transfer-hub.yard') }}" class="inline-flex items-center justify-center whitespace-nowrap rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 transition-colors hover:bg-gray-50">
                            <i class="fas fa-times mr-1.5 text-gray-500"></i>ล้าง
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white px-2 pt-2 shadow-sm">
            <x-ui.tabs :tabs="$tabs" :current="$tab" label="กลุ่มงานส่งต่อ" />
        </div>

        @if ($tab === 'backlog')
            <div x-data="{
                forwardOpen: false,
                forwardAction: '',
                forwardRefNo: '',
                forwardHubId: '',
                forwardWeightKg: '',
                forwardHasPending: false,
                forwardPendingText: '',
                autoForward: @js($autoForward),
                openForward(tx) {
                    this.forwardAction = tx.action;
                    this.forwardRefNo = tx.refNo;
                    this.forwardHubId = tx.hubId;
                    this.forwardWeightKg = tx.weightKg;
                    this.forwardHasPending = tx.hasPending;
                    this.forwardPendingText = tx.pendingText;
                    this.forwardOpen = true;
                }
            }" x-init="if (autoForward) openForward(autoForward)">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-900">รายการรอขึ้นรถ</h3>
                    <p class="mt-1 text-sm text-gray-600">รายการที่รับเข้าศูนย์พักแล้ว แต่ยังไม่ได้ถ่ายขึ้นรถ — กดปุ่ม <span class="font-medium text-emerald-700">ส่งต่อ</span> ท้ายรายการ เพื่อถ่ายขึ้นพ่วง/หัวและจัดเที่ยวในขั้นตอนเดียว</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">เลขที่</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">โรงพยาบาล</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">รถเก็บ</th>
                                <th class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Manifest คงเหลือ (กก.)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">รับศูนย์เมื่อ</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">ดำเนินการ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($transactions as $tx)
                                @php
                                    $hubService = app(\App\Services\Transfer\TransferHubService::class);
                                    $remaining = $hubService->remainingManifestKg($tx);
                                    $pendingLoads = $tx->transferLoads->filter(fn ($l) => ! $l->inactive && empty($l->transfer_shipment_id));
                                    $pendingText = $pendingLoads
                                        ->map(fn ($l) => ($l->loadedOntoCar?->car_no ?? '—').' '.number_format((float) $l->weight_kg, 2).' กก.')
                                        ->implode(' · ');
                                @endphp
                                <x-list-row :href="route('transactions.show', $tx)">
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="text-sm font-medium text-gray-900">{{ $tx->ref_no }}</div>
                                        @if ($pendingLoads->isNotEmpty())
                                            <div class="mt-1">
                                                <span class="inline-flex items-center rounded-full bg-sky-50 px-2 py-0.5 text-xs font-medium text-sky-800 ring-1 ring-inset ring-sky-200">ขึ้นรถแล้ว รอผูกเที่ยว</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-gray-900">{{ $tx->hospital?->hospital_name ?? '—' }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="text-sm text-gray-900">{{ $tx->car?->car_no ?? '—' }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <div class="text-sm tabular-nums text-gray-900">{{ number_format($remaining, 2) }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="text-sm text-gray-900">{{ $tx->hub_received_at ? \App\Support\ThaiDate::shortDateTime($tx->hub_received_at) : '—' }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="tes-list-row-actions">
                                            <button type="button"
                                                class="inline-flex items-center rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/50"
                                                x-on:click="openForward(@js(['action' => route('transfer-hub.forward', $tx), 'refNo' => $tx->ref_no, 'hubId' => (string) ($tx->transfer_factory_id ?? ''), 'weightKg' => $remaining > 0 ? number_format($remaining, 2, '.', '') : '', 'hasPending' => $pendingLoads->isNotEmpty(), 'pendingText' => $pendingText]))">
                                                <i class="fas fa-truck-fast mr-1.5"></i>ส่งต่อ
                                            </button>
                                        </div>
                                    </td>
                                </x-list-row>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">ยังไม่มีรายการรอขึ้นรถ</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($transactions->hasPages())
                    <div class="border-t border-gray-200 px-6 py-4">
                        <div class="flex items-center justify-between">
                            <div class="text-sm text-gray-700">
                                แสดง <span class="font-medium">{{ $transactions->firstItem() }}</span> ถึง <span class="font-medium">{{ $transactions->lastItem() }}</span>
                                จากทั้งหมด <span class="font-medium">{{ $transactions->total() }}</span> รายการ
                            </div>
                            <div>{{ $transactions->links() }}</div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Modal ส่งต่อ: ถ่ายขึ้นพ่วง/หัว + เข้าเที่ยวในขั้นตอนเดียว --}}
            <div x-show="forwardOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" x-on:keydown.escape.window="forwardOpen = false">
                <div class="absolute inset-0 bg-zinc-900/50" x-on:click="forwardOpen = false"></div>
                <div class="relative w-full max-w-2xl rounded-lg bg-white shadow-xl">
                    <div class="flex items-start justify-between border-b border-zinc-200 px-5 py-4">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">ส่งต่อรายการ <span x-text="forwardRefNo"></span></h3>
                            <p class="mt-0.5 text-xs text-gray-500">ถ่ายขึ้นพ่วง/หัวแล้ว ระบบจะเปิดเที่ยวส่งต่อให้ทันที (ถ้าพ่วงคันนี้มีเที่ยวร่างเปิดอยู่ จะรวมเข้าเที่ยวเดียวกัน)</p>
                        </div>
                        <button type="button" class="rounded-md p-1.5 text-gray-400 hover:bg-zinc-100 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-primary-500/40" x-on:click="forwardOpen = false" aria-label="ปิด">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <form method="post" enctype="multipart/form-data" x-bind:action="forwardAction" class="space-y-4 px-5 py-4">
                        @csrf
                        <div x-show="forwardHasPending" x-cloak class="flex items-start gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-sm text-sky-900">
                            <i class="fas fa-circle-info mt-0.5 text-sky-600"></i>
                            <p>รายการนี้ถ่ายขึ้นรถแล้ว: <span class="font-medium" x-text="forwardPendingText"></span> — ระบบจะผูกเข้าเที่ยวส่งต่อให้เลย ไม่ต้องกรอกน้ำหนักและพ่วงซ้ำ</p>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700" for="forward_hub_id">ศูนย์พัก</label>
                                <select id="forward_hub_id" name="transfer_factory_id" x-model="forwardHubId" class="form-control" required>
                                    <option value="">— เลือกศูนย์พัก —</option>
                                    @foreach ($hubs as $hub)
                                        <option value="{{ $hub->id }}">{{ $hub->shot_name ?: $hub->full_name }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">ค่าที่แสดงคือศูนย์พักที่เลือกไว้ตอนสร้างรายการเก็บขน — ถ้าเปลี่ยนตรงนี้ ระบบจะอัปเดตในรายการเก็บขนให้ตรงกัน</p>
                            </div>
                            <div x-show="!forwardHasPending">
                                <label class="mb-1 block text-sm font-medium text-gray-700" for="forward_weight">น้ำหนักที่ถ่ายขึ้น (กก.)</label>
                                <input id="forward_weight" type="number" step="0.01" min="0.01" name="weight_kg" x-model="forwardWeightKg" class="form-control" x-bind:required="!forwardHasPending">
                            </div>
                            <div x-show="!forwardHasPending">
                                <label class="mb-1 block text-sm font-medium text-gray-700" for="forward_trailer">พ่วงที่ถ่ายขึ้น</label>
                                <select id="forward_trailer" name="trailer_car_id" class="form-control">
                                    <option value="">— เลือกพ่วง —</option>
                                    <optgroup label="ตัวพ่วง">
                                        @foreach ($cars->where('vehicle_kind', 'trailer') as $car)
                                            <option value="{{ $car->id }}">{{ $car->car_no }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="ทะเบียนอื่น ๆ">
                                        @foreach ($cars as $car)
                                            @if ($car->vehicle_kind !== 'trailer')
                                                <option value="{{ $car->id }}">{{ $car->car_no }}</option>
                                            @endif
                                        @endforeach
                                    </optgroup>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700" for="forward_head">หัวรถ</label>
                                <select id="forward_head" name="head_car_id" class="form-control">
                                    <option value="">— เลือกหัวรถ —</option>
                                    <optgroup label="หัวพ่วง">
                                        @foreach ($cars->where('vehicle_kind', 'head') as $car)
                                            <option value="{{ $car->id }}">{{ $car->car_no }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="สิบล้อ">
                                        @foreach ($cars->where('vehicle_kind', 'head_10w') as $car)
                                            <option value="{{ $car->id }}">{{ $car->car_no }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="ทะเบียนอื่น ๆ">
                                        @foreach ($cars as $car)
                                            @if (! in_array($car->vehicle_kind, ['head', 'head_10w'], true))
                                                <option value="{{ $car->id }}">{{ $car->car_no }}</option>
                                            @endif
                                        @endforeach
                                    </optgroup>
                                </select>
                                <p class="mt-1 text-xs text-gray-500">เลือกอย่างน้อยหนึ่งอย่าง: พ่วงหรือหัวรถ (ของจะผูกกับพ่วงก่อน ถ้าไม่ได้เลือกพ่วงจะผูกกับหัวรถ)</p>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700" for="forward_driver">เจ้าหน้าที่ขนส่ง (ทีมงานที่จะขนย้ายต่อ)</label>
                                <select id="forward_driver" name="driver_id" class="form-control">
                                    <option value="">— เลือกภายหลังได้ (ต้องระบุก่อนออกเดินทาง) —</option>
                                    @foreach ($drivers ?? [] as $driver)
                                        <option value="{{ $driver->id }}">{{ $driver->full_name ?: $driver->uname }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700" for="forward_destination">ปลายทาง (ถ้าทราบ)</label>
                                <select id="forward_destination" name="destination_factory_id" class="form-control">
                                    <option value="">— ยังไม่ระบุ —</option>
                                    @foreach ($destinations as $f)
                                        <option value="{{ $f->id }}">{{ $f->shot_name ?: $f->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2" x-show="!forwardHasPending">
                                <label class="mb-1 block text-sm font-medium text-gray-700" for="forward_photo">รูปถ่ายตอนถ่ายขึ้นรถ (ถ้ามี)</label>
                                <input id="forward_photo" type="file" name="photo" accept="image/*" class="form-control text-sm">
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-zinc-100 pt-4">
                            <button type="button" class="rounded-md border border-zinc-300 bg-white px-4 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-primary-500/40" x-on:click="forwardOpen = false">ยกเลิก</button>
                            <button type="submit" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/50">
                                <i class="fas fa-truck-fast mr-1.5"></i>บันทึกส่งต่อ
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            </div>
        @endif

        @if ($tab === 'shipments')
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-900">รายการรอส่งไปศูนย์กำจัด</h3>
                    <p class="mt-1 text-sm text-gray-600">เที่ยวล่าสุดและสถานะจากแอปมือถือของเจ้าหน้าที่ขนส่ง</p>
                </div>
                @include('transfer-hub.partials.shipments-table', ['shipments' => $recentShipments])
                <div class="border-t border-gray-200 px-6 py-4">
                    <a href="{{ route('transfer-hub.report') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50">
                        <i class="fas fa-file-lines mr-1.5 text-gray-500"></i>รายงานขนถ่าย
                    </a>
                </div>
            </div>
        @endif

    </div>
</x-layouts.app>
