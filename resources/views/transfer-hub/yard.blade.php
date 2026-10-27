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
            <div x-data="transferForward({
                drafts: @js($mergeableDrafts),
                payloads: @js($forwardPayloads),
                autoForward: @js($autoForward),
                autoBatch: @js($autoBatch),
                batchAction: @js(route('transfer-hub.forward-batch')),
                old: @js(old('forward_transaction_id') ? collect(old())->only(['transfer_factory_id', 'trailer_car_id', 'head_car_id', 'weight_kg', 'driver_id', 'destination_factory_id'])->all() : null),
            })">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-900">รายการรอขึ้นรถ</h3>
                    <p class="mt-1 text-sm text-gray-600">รายการที่รับเข้าศูนย์พักแล้ว แต่ยังไม่ได้ถ่ายขึ้นรถ — ติ๊กหลายรายการที่ขึ้นรถคันเดียวกันแล้วกด <span class="font-medium text-emerald-700">ส่งต่อที่เลือก</span> หรือกดปุ่ม <span class="font-medium text-emerald-700">ส่งต่อ</span> ท้ายรายการเพื่อทำทีละรายการ</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="w-12 px-4 py-3 text-center" data-no-row-nav>
                                    <label class="tes-list-row-select-hit inline-flex cursor-pointer items-center justify-center">
                                        <input type="checkbox" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                               aria-label="เลือกทั้งหมดในหน้านี้ (เฉพาะศูนย์พักเดียวกับรายการแรกที่เลือก)"
                                               title="เลือกทั้งหมดในหน้านี้ (เฉพาะศูนย์พักเดียวกัน)"
                                               x-bind:checked="allSelected" x-bind:indeterminate="someSelected"
                                               x-on:change="toggleAll($event.target.checked)">
                                    </label>
                                </th>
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
                                    $forwardPayload = $forwardPayloads[$tx->id];
                                @endphp
                                <x-list-row :href="route('transactions.show', $tx)" x-bind:class="{ 'bg-primary-50/60': isSelected({{ $tx->id }}), 'opacity-50': isBlocked({{ $tx->id }}) }">
                                    <td class="px-4 py-4 text-center align-middle tes-list-row-select" data-no-row-nav
                                        x-bind:title="isBlocked({{ $tx->id }}) ? 'ศูนย์พักไม่ตรงกับรายการที่เลือกไว้ — เที่ยวหนึ่งส่งได้จากศูนย์พักเดียว' : ''">
                                        <label class="tes-list-row-select-hit inline-flex items-center justify-center" x-bind:class="isBlocked({{ $tx->id }}) ? 'cursor-not-allowed' : 'cursor-pointer'">
                                            <input type="checkbox" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                                   aria-label="เลือก {{ $tx->ref_no }}"
                                                   x-bind:checked="isSelected({{ $tx->id }})" x-bind:disabled="isBlocked({{ $tx->id }})"
                                                   x-on:change="toggle({{ $tx->id }})">
                                        </label>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="text-sm font-medium text-gray-900">{{ $tx->ref_no }}</div>
                                        @if ($forwardPayload['hasPending'])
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
                                        <div class="text-sm tabular-nums text-gray-900">{{ number_format((float) $forwardPayload['remainingKg'], 2) }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="text-sm text-gray-900">{{ $tx->hub_received_at ? \App\Support\ThaiDate::shortDateTime($tx->hub_received_at) : '—' }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="tes-list-row-actions">
                                            <button type="button"
                                                class="inline-flex items-center rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/50"
                                                x-on:click="openForward(@js($forwardPayload))">
                                                <i class="fas fa-truck-fast mr-1.5"></i>ส่งต่อ
                                            </button>
                                        </div>
                                    </td>
                                </x-list-row>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-4 text-center text-gray-500">ยังไม่มีรายการรอขึ้นรถ</td>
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

            {{-- Modal ส่งต่อ: ถ่ายขึ้นพ่วง/หัว + เข้าเที่ยวในขั้นตอนเดียว (logic: resources/js/components/transfer-forward.js) --}}
            <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4"
                 role="dialog" aria-modal="true" aria-labelledby="forward_title"
                 x-on:keydown.escape.window="open && close()" x-on:keydown.tab="trapFocus($event)">
                <div class="absolute inset-0 bg-zinc-900/50" x-on:click="close()"></div>
                <div x-ref="dialog" class="relative flex max-h-full w-full flex-col rounded-t-xl bg-white shadow-xl sm:rounded-lg" x-bind:class="batch ? 'sm:max-w-3xl' : 'sm:max-w-2xl'">
                    <div class="flex items-start justify-between gap-3 border-b border-zinc-200 px-5 py-4">
                        <div class="min-w-0">
                            <h3 id="forward_title" class="text-base font-semibold text-gray-900" x-text="title">ส่งต่อรายการ</h3>
                            <p x-show="!batch" class="mt-0.5 truncate text-sm text-gray-500">
                                <span x-text="tx.hospital || '—'"></span><template x-if="tx.carNo"><span> · รถเก็บ <span x-text="tx.carNo"></span></span></template>
                            </p>
                            <p x-show="batch" x-cloak class="mt-0.5 truncate text-sm text-gray-500">ศูนย์พัก <span x-text="hubName()"></span> · ทุกรายการจะเข้าเที่ยวเดียวกัน</p>
                        </div>
                        <button type="button" class="grid size-9 shrink-0 place-items-center rounded-md text-gray-400 hover:bg-zinc-100 hover:text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40" x-on:click="close()" aria-label="ปิด">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <form method="post" enctype="multipart/form-data" x-bind:action="formAction" novalidate class="flex min-h-0 flex-1 flex-col" x-on:submit="submit($event)">
                        @csrf
                        <input type="hidden" name="transfer_factory_id" x-bind:value="hubId" x-bind:disabled="!batch">
                        <template x-if="batch">
                            <div>
                                <template x-for="(item, index) in items" :key="item.id">
                                    <div>
                                        <input type="hidden" x-bind:name="`items[${index}][transaction_id]`" x-bind:value="item.id">
                                        <input type="hidden" x-bind:name="`items[${index}][weight_kg]`" x-bind:value="item.hasPending ? '' : item.weight">
                                    </div>
                                </template>
                            </div>
                        </template>
                        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-4">
                            @if (session('error') && (old('forward_transaction_id') || old('forward_batch')))
                                <div class="flex items-start gap-2 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-900" role="alert">
                                    <i class="fas fa-exclamation-circle mt-0.5"></i>
                                    <div>
                                        @if (old('forward_batch') && session('success'))
                                            <p class="font-medium">{{ session('success') }}</p>
                                            <p class="mt-0.5">เหลือรายการที่ยังไม่ผ่านด้านล่าง — แก้ตามเหตุผลของแต่ละรายการแล้วกดส่งต่ออีกครั้ง ระบบจะรวมเข้าเที่ยวเดิมให้</p>
                                        @else
                                            <p>บันทึกไม่สำเร็จ: {{ session('error') }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <section x-show="batch" x-cloak aria-labelledby="forward_step_items">
                                <div class="flex items-center justify-between gap-2">
                                    <h4 id="forward_step_items" class="flex items-center gap-2 text-sm font-semibold text-gray-900">
                                        <span class="grid size-5 place-items-center rounded-full bg-zinc-800 text-[11px] text-white">1</span>รายการที่จะขึ้นรถ
                                    </h4>
                                    <p class="text-sm tabular-nums text-gray-600">รวม <strong class="font-semibold text-gray-900" x-text="Number(totalKg).toLocaleString('th-TH', { minimumFractionDigits: 2 })"></strong> กก.</p>
                                </div>
                                <ul class="mt-3 divide-y divide-zinc-200 rounded-md border border-zinc-200">
                                    <template x-for="(item, index) in items" :key="item.id">
                                        <li class="grid grid-cols-[1fr_auto] items-start gap-x-3 gap-y-1 px-3 py-2.5 sm:grid-cols-[1fr_11rem_auto]" x-bind:class="item.error && 'bg-red-50/60'">
                                            <div class="min-w-0">
                                                <p class="text-sm font-medium text-gray-900" x-text="item.refNo"></p>
                                                <p class="truncate text-xs text-gray-500" x-text="(item.hospital || '—') + ' · คงเหลือ ' + Number(item.remainingKg || 0).toLocaleString('th-TH', { minimumFractionDigits: 2 }) + ' กก.'"></p>
                                                <p x-show="item.error" x-cloak class="mt-1 text-xs text-red-600" x-text="item.error"></p>
                                            </div>
                                            <div class="col-span-2 sm:col-span-1">
                                                <div x-show="!item.hasPending">
                                                    <label class="sr-only" x-bind:for="'forward_item_weight_' + item.id" x-text="'น้ำหนักที่ถ่ายขึ้นของ ' + item.refNo"></label>
                                                    <div class="relative">
                                                        <input type="number" step="0.01" min="0.01" inputmode="decimal" x-model="item.weight" x-on:input="item.weightError = ''"
                                                               x-bind:id="'forward_item_weight_' + item.id" x-bind:max="item.remainingKg || null"
                                                               class="form-control pr-10 text-right tabular-nums" x-bind:class="item.weightError && 'form-control-invalid'"
                                                               x-bind:aria-invalid="item.weightError ? 'true' : 'false'">
                                                        <span class="pointer-events-none absolute inset-y-0 right-3 grid place-items-center text-sm text-gray-500">กก.</span>
                                                    </div>
                                                    <p x-show="item.weightError" x-cloak class="mt-1 text-xs text-red-600" x-text="item.weightError"></p>
                                                </div>
                                                <p x-show="item.hasPending" x-cloak class="rounded-md bg-sky-50 px-2.5 py-2 text-xs text-sky-900">ถ่ายขึ้นรถไว้แล้ว (<span x-text="item.pendingText"></span>) ไม่ต้องกรอกน้ำหนัก</p>
                                            </div>
                                            <button type="button" x-show="items.length > 1" class="row-start-1 grid size-9 place-items-center rounded-md text-gray-400 hover:bg-zinc-100 hover:text-red-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40 sm:row-start-auto"
                                                    x-bind:aria-label="'เอา ' + item.refNo + ' ออก'" x-on:click="removeItem(item.id)">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </li>
                                    </template>
                                </ul>
                                <p class="mt-1.5 text-xs text-gray-500">ค่าเริ่มต้นคือยอด Manifest คงเหลือของแต่ละรายการ — ถ่ายขึ้นบางส่วนให้แก้ตัวเลข ส่วนที่เหลือจะยังอยู่ในรายการรอขึ้นรถ</p>
                            </section>

                            <dl x-show="!batch" class="grid grid-cols-2 gap-x-4 gap-y-3 rounded-md bg-zinc-50 px-4 py-3 text-sm sm:grid-cols-3">
                                <div class="col-span-2 min-w-0 sm:col-span-1">
                                    <dt class="text-xs text-gray-500">ศูนย์พัก</dt>
                                    <dd x-show="!editHub" class="flex items-center gap-2">
                                        <span class="truncate font-medium text-gray-900" x-text="hubName()"></span>
                                        <button type="button" class="shrink-0 rounded text-xs font-medium text-primary-700 underline-offset-2 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40" x-on:click="editHub = true; $nextTick(() => $refs.hub.focus())">เปลี่ยน</button>
                                    </dd>
                                    <dd x-show="editHub" x-cloak class="mt-1">
                                        <label for="forward_hub_id" class="sr-only">ศูนย์พัก</label>
                                        <select id="forward_hub_id" x-ref="hub" name="transfer_factory_id" x-model="hubId" x-bind:disabled="batch" class="form-control" x-bind:aria-invalid="!hubId ? 'true' : 'false'" aria-describedby="forward_hub_hint">
                                            <option value="">— เลือกศูนย์พัก —</option>
                                            @foreach ($hubs as $hub)
                                                <option value="{{ $hub->id }}">{{ $hub->shot_name ?: $hub->full_name }}</option>
                                            @endforeach
                                        </select>
                                        <p id="forward_hub_hint" class="mt-1 text-xs text-gray-500">รายการเก็บขนจะเปลี่ยนศูนย์พักตามนี้ด้วย</p>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500">Manifest คงเหลือ</dt>
                                    <dd class="font-medium tabular-nums text-gray-900"><span x-text="Number(tx.remainingKg || 0).toLocaleString('th-TH', { minimumFractionDigits: 2 })"></span> กก.</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500">รับเข้าศูนย์</dt>
                                    <dd class="text-gray-900" x-text="tx.hubReceivedAt || '—'"></dd>
                                </div>
                            </dl>

                            <section aria-labelledby="forward_step_car" class="pt-0" x-bind:class="batch && 'border-t border-zinc-100 pt-5'">
                                <h4 id="forward_step_car" class="flex items-center gap-2 text-sm font-semibold text-gray-900">
                                    <span class="grid size-5 place-items-center rounded-full bg-zinc-800 text-[11px] text-white" x-text="batch ? '2' : '1'">1</span>ขึ้นรถคันไหน
                                </h4>

                                <div x-show="!batch && tx.hasPending" x-cloak class="mt-3 rounded-md border border-sky-200 bg-sky-50 px-3 py-2.5 text-sm text-sky-900">
                                    <p class="font-medium">ถ่ายขึ้นรถไว้แล้ว — ไม่ต้องกรอกน้ำหนักซ้ำ</p>
                                    <p class="mt-0.5 tabular-nums" x-text="tx.pendingText"></p>
                                </div>

                                <div class="mt-3 space-y-4">
                                    <p x-show="!carsOptional" class="text-sm text-gray-600">เลือก<strong class="font-medium text-gray-800">พ่วงหรือหัวรถ</strong>อย่างน้อย 1 คัน — ถ้าเลือกทั้งสองอย่าง ระบบจะผูกของไว้กับพ่วง</p>
                                    <p x-show="batch && !allPending" x-cloak class="text-xs text-gray-500">รายการที่ถ่ายขึ้นรถคันอื่นไว้แล้วจะแจ้งว่าไม่ผ่าน — ไม่เปลี่ยนรถให้เอง</p>
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div x-show="!carsOptional">
                                            <label class="mb-1 block text-sm font-medium text-gray-700" for="forward_trailer">พ่วง</label>
                                            <select id="forward_trailer" x-ref="trailer" name="trailer_car_id" x-model="trailerId" x-on:change="errors.car = ''" class="form-control"
                                                    x-bind:class="errors.car && 'form-control-invalid'" x-bind:aria-invalid="errors.car ? 'true' : 'false'" aria-describedby="forward_car_error">
                                                <option value="">ไม่ใช้พ่วง</option>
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
                                            <label class="mb-1 block text-sm font-medium text-gray-700" for="forward_head">หัวรถ<span x-show="carsOptional" class="font-normal text-gray-500"> (ถ้ามี)</span></label>
                                            <select id="forward_head" name="head_car_id" x-model="headId" x-on:change="errors.car = ''" class="form-control"
                                                    x-bind:class="errors.car && 'form-control-invalid'" x-bind:aria-invalid="errors.car ? 'true' : 'false'" aria-describedby="forward_car_error">
                                                <option value="">ไม่ระบุหัวรถ</option>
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
                                        </div>
                                    </div>
                                    <p id="forward_car_error" x-show="errors.car" x-cloak class="-mt-2 text-xs text-red-600" x-text="errors.car"></p>

                                    <div x-show="batch ? !allPending : !tx.hasPending" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div x-show="!batch">
                                            <label class="mb-1 block text-sm font-medium text-gray-700" for="forward_weight">น้ำหนักที่ถ่ายขึ้น <span class="text-red-600">*</span></label>
                                            <div class="relative">
                                                <input id="forward_weight" type="number" step="0.01" min="0.01" inputmode="decimal" name="weight_kg"
                                                       x-model="weight" x-on:input="errors.weight = ''" x-bind:disabled="batch || tx.hasPending"
                                                       class="form-control pr-12 text-right tabular-nums"
                                                       x-bind:class="errors.weight && 'form-control-invalid'" x-bind:aria-invalid="errors.weight ? 'true' : 'false'" aria-describedby="forward_weight_hint">
                                                <span class="pointer-events-none absolute inset-y-0 right-3 grid place-items-center text-sm text-gray-500">กก.</span>
                                            </div>
                                            <p id="forward_weight_hint" class="mt-1 text-xs" x-bind:class="errors.weight ? 'text-red-600' : 'text-gray-500'"
                                               x-text="errors.weight || (remaining > 0 ? 'ไม่เกินยอดคงเหลือ ' + Number(tx.remainingKg).toLocaleString('th-TH', { minimumFractionDigits: 2 }) + ' กก.' : 'ยังไม่มี Manifest ในรายการ')"></p>
                                            <button type="button" x-show="remaining > 0 && weight !== tx.remainingKg" class="mt-1 rounded text-xs font-medium text-primary-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40" x-on:click="useRemaining()">
                                                ใช้ยอดคงเหลือทั้งหมด
                                            </button>
                                        </div>
                                        <div>
                                            <span class="mb-1 block text-sm font-medium text-gray-700">รูปตอนถ่ายขึ้นรถ <span class="font-normal text-gray-500" x-text="batch ? '(ไม่บังคับ — ใช้รูปเดียวกับทุกรายการ)' : '(ไม่บังคับ)'">(ไม่บังคับ)</span></span>
                                            <label x-show="!photoName" class="flex h-[38px] cursor-pointer items-center gap-2 rounded-md border border-dashed border-zinc-300 px-3 text-sm text-gray-600 hover:bg-zinc-50 focus-within:ring-2 focus-within:ring-primary-500/40">
                                                <i class="fas fa-camera text-gray-400"></i>ถ่ายรูป / เลือกไฟล์
                                                <input id="forward_photo" x-ref="photo" type="file" name="photo" accept="image/*" class="sr-only" x-bind:disabled="!batch && tx.hasPending" x-on:change="pickPhoto($event)">
                                            </label>
                                            <div x-show="photoName" x-cloak class="flex h-[38px] items-center justify-between gap-2 rounded-md border border-zinc-300 px-3 text-sm">
                                                <span class="truncate text-gray-800" x-text="photoName"></span>
                                                <button type="button" class="shrink-0 rounded text-xs font-medium text-red-600 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/40" x-on:click="clearPhoto()">เอาออก</button>
                                            </div>
                                            <p class="mt-1 text-xs text-gray-500">ไฟล์รูป ไม่เกิน 5 MB</p>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section aria-labelledby="forward_step_trip" class="border-t border-zinc-100 pt-5">
                                <h4 id="forward_step_trip" class="flex items-center gap-2 text-sm font-semibold text-gray-900">
                                    <span class="grid size-5 place-items-center rounded-full bg-zinc-800 text-[11px] text-white" x-text="batch ? '3' : '2'">2</span>เที่ยวส่งต่อ
                                </h4>

                                <div class="mt-3 rounded-md border px-3 py-2.5 text-sm" aria-live="polite"
                                     x-bind:class="{
                                        'border-zinc-200 bg-zinc-50 text-gray-600': trip.kind === 'none',
                                        'border-emerald-200 bg-emerald-50 text-emerald-900': trip.kind === 'new',
                                        'border-amber-200 bg-amber-50 text-amber-900': trip.kind === 'merge',
                                     }">
                                    <p x-show="trip.kind === 'none'">เลือกรถก่อน แล้วระบบจะบอกว่าจะเปิดเที่ยวใหม่ หรือรวมกับเที่ยวที่เปิดอยู่</p>
                                    <p x-show="trip.kind === 'new'" x-cloak>จะเปิด<strong class="font-medium">เที่ยวใหม่</strong><span x-show="batch"> รวม <span x-text="items.length"></span> รายการ (<span class="tabular-nums" x-text="Number(totalKg).toLocaleString('th-TH', { minimumFractionDigits: 2 })"></span> กก.)</span> ให้ <span x-text="carSummary"></span></p>
                                    <template x-if="trip.kind === 'merge'">
                                        <div>
                                            <p><span x-text="carSummary"></span> มีเที่ยว <strong class="font-medium" x-text="trip.draft.label"></strong> ที่ยังไม่ออกเดินทาง — <span x-text="batch ? 'ทั้ง ' + items.length + ' รายการ' : 'รายการนี้'"></span>จะ<strong class="font-medium">รวมเข้าเที่ยวนั้น</strong></p>
                                            <p class="mt-0.5 tabular-nums text-amber-800">
                                                ตอนนี้มี <span x-text="trip.draft.itemCount"></span> รายการ · <span x-text="trip.draft.totalKg"></span> กก. ·
                                                <a x-bind:href="trip.draft.url" target="_blank" rel="noopener" class="font-medium underline underline-offset-2">ดูเที่ยว</a>
                                            </p>
                                        </div>
                                    </template>
                                </div>

                                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-gray-700" for="forward_driver">เจ้าหน้าที่ขนส่ง</label>
                                        <div x-show="trip.kind === 'merge' && trip.draft.driver" x-cloak class="form-control bg-zinc-50 text-gray-700">
                                            <span x-text="trip.kind === 'merge' ? trip.draft.driver : ''"></span> <span class="text-xs text-gray-500">(ตามเที่ยวเดิม)</span>
                                        </div>
                                        <select x-show="!(trip.kind === 'merge' && trip.draft.driver)" id="forward_driver" x-ref="driver" name="driver_id" x-model="driverId" class="form-control">
                                            <option value="">ยังไม่ระบุ</option>
                                            @foreach ($drivers ?? [] as $driver)
                                                <option value="{{ $driver->id }}">{{ $driver->full_name ?: $driver->uname }}</option>
                                            @endforeach
                                        </select>
                                        <p class="mt-1 text-xs text-gray-500">ใส่ภายหลังได้ แต่ต้องระบุก่อนออกเดินทาง</p>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-gray-700" for="forward_destination">โรงกำจัดปลายทาง</label>
                                        <div x-show="trip.kind === 'merge' && trip.draft.destination" x-cloak class="form-control bg-zinc-50 text-gray-700">
                                            <span x-text="trip.kind === 'merge' ? trip.draft.destination : ''"></span> <span class="text-xs text-gray-500">(ตามเที่ยวเดิม)</span>
                                        </div>
                                        <select x-show="!(trip.kind === 'merge' && trip.draft.destination)" id="forward_destination" name="destination_factory_id" x-model="destinationId" class="form-control">
                                            <option value="">ยังไม่ระบุ</option>
                                            @foreach ($destinations as $f)
                                                <option value="{{ $f->id }}">{{ $f->shot_name ?: $f->full_name }}</option>
                                            @endforeach
                                        </select>
                                        <p class="mt-1 text-xs text-gray-500">ถ้ายังไม่รู้ ค่อยใส่ตอนจัดเที่ยว</p>
                                    </div>
                                </div>
                            </section>
                        </div>

                        <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <p class="truncate text-xs tabular-nums text-gray-500 sm:text-sm" x-text="footerSummary"></p>
                            <div class="flex shrink-0 gap-2">
                                <button type="button" class="h-10 flex-1 rounded-md border border-zinc-300 bg-white px-4 text-sm font-medium text-zinc-800 hover:bg-zinc-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40 disabled:opacity-50 sm:flex-none" x-on:click="close()" x-bind:disabled="submitting">ยกเลิก</button>
                                <button type="submit" class="inline-flex h-10 flex-1 items-center justify-center gap-2 rounded-md bg-emerald-600 px-4 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50 disabled:cursor-wait disabled:opacity-70 sm:flex-none" x-bind:disabled="submitting">
                                    <i class="fas" x-bind:class="submitting ? 'fa-spinner fa-spin' : 'fa-truck-fast'"></i>
                                    <span x-text="submitLabel">บันทึกส่งต่อ</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- แถบรายการที่เลือก: ติดล่างจอเมื่อมีการเลือกอย่างน้อย 1 รายการ (z-40 ต่ำกว่า modal z-50) --}}
            <div x-show="selected.length" x-cloak role="region" aria-label="รายการที่เลือก" aria-live="polite"
                 class="fixed inset-x-0 bottom-0 z-40 border-t border-zinc-200 bg-white px-4 py-3 shadow-[0_-4px_12px_rgba(0,0,0,0.06)] sm:px-6 md:left-[var(--tes-sidebar-w,16rem)]">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <p class="text-sm text-gray-800">เลือกแล้ว <strong class="font-semibold" x-text="selected.length"></strong> รายการ
                        <span class="tabular-nums text-gray-600">· รวม <span x-text="Number(selectedKg).toLocaleString('th-TH', { minimumFractionDigits: 2 })"></span> กก.<template x-if="selectedHubName()"><span> · <span x-text="selectedHubName()"></span></span></template></span>
                    </p>
                    <div class="ml-auto flex gap-2">
                        <button type="button" class="h-10 rounded-md border border-zinc-300 bg-white px-4 text-sm font-medium text-zinc-800 hover:bg-zinc-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40" x-on:click="clearSelection()">ล้างที่เลือก</button>
                        <button type="button" class="inline-flex h-10 items-center gap-2 rounded-md bg-emerald-600 px-4 text-sm font-medium text-white hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50" x-on:click="openSelected()">
                            <i class="fas fa-truck-fast"></i>ส่งต่อที่เลือก (<span x-text="selected.length"></span>)
                        </button>
                    </div>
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
