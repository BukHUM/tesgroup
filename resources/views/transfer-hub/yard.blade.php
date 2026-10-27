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

        {{-- ตัวกรองศูนย์พัก: ช่องเดียว จึงเป็นแถบบรรทัดเดียว ไม่ใช้การ์ดเต็มความกว้าง --}}
        <form method="get" class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <label class="text-sm font-medium text-gray-700" for="transfer_factory_id">ศูนย์พัก</label>
            <select id="transfer_factory_id" name="transfer_factory_id" class="form-control w-full sm:w-64">
                <option value="0">ทั้งหมด</option>
                @foreach ($hubs as $hub)
                    <option value="{{ $hub->id }}" @selected($hubId === (int) $hub->id)>{{ $hub->shot_name ?: $hub->full_name }}</option>
                @endforeach
            </select>
            <button type="submit" class="inline-flex h-10 items-center justify-center whitespace-nowrap rounded-lg bg-primary-600 px-4 text-sm text-white transition-colors hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40">
                <i class="fas fa-search mr-1.5"></i>ค้นหา
            </button>
            @if ($hubId > 0)
                <a href="{{ route('transfer-hub.yard') }}" class="inline-flex h-10 items-center justify-center whitespace-nowrap rounded-lg px-3 text-sm text-gray-600 transition-colors hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40">
                    <i class="fas fa-times mr-1.5 text-gray-500"></i>ล้างตัวกรอง
                </a>
            @endif
        </form>

        <div class="rounded-lg border border-gray-200 bg-white px-2 pt-2 shadow-sm">
            <x-ui.tabs :tabs="$tabs" :current="$tab" label="กลุ่มงานส่งต่อ" />
        </div>

        @if ($tab === 'backlog')
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-900">รายการรอขึ้นรถ</h3>
                    <p class="mt-1 text-sm text-gray-600">รายการที่รับเข้าศูนย์พักแล้ว แต่ยังไม่ได้ถ่ายขึ้นรถ — กด <span class="font-medium text-primary-700">เพิ่มรายการส่งต่อ</span> มุมขวาบนเพื่อเลือกรายการและจัดเที่ยว</p>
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
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($transactions as $tx)
                                @php
                                    $forwardPayload = $forwardPayloads[$tx->id];
                                @endphp
                                <x-list-row :href="route('transactions.show', $tx)">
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
                                </x-list-row>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-4 text-center text-gray-500">ยังไม่มีรายการรอขึ้นรถ</td>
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
