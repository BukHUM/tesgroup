<x-layouts.app title="รอส่งไปศูนย์กำจัด">
    <div class="p-6 space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 mb-2">รอส่งไปศูนย์กำจัด</h1>
                <p class="text-gray-600">รายการเที่ยวหัว+พ่วงจากศูนย์พักไปโรงกำจัดปลายทาง</p>
            </div>
            <form method="get" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-ink-600" for="transfer_factory_id">ศูนย์พัก</label>
                    <select id="transfer_factory_id" name="transfer_factory_id" class="form-control min-w-[12rem]">
                        <option value="0">ทั้งหมด</option>
                        @foreach ($hubs as $hub)
                            <option value="{{ $hub->id }}" @selected($hubId === (int) $hub->id)>{{ $hub->shot_name ?: $hub->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-50">กรอง</button>
                <a href="{{ route('transfer-hub.yard') }}" class="text-sm text-brand-700 hover:underline">ไปรายการส่งต่อ</a>
            </form>
        </div>

        <x-ui.flash-alerts />

        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            @include('transfer-hub.partials.shipments-table', ['shipments' => $shipments])
            @if ($shipments->hasPages())
                <div class="border-t border-gray-200 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            แสดง <span class="font-medium">{{ $shipments->firstItem() }}</span> ถึง <span class="font-medium">{{ $shipments->lastItem() }}</span>
                            จากทั้งหมด <span class="font-medium">{{ $shipments->total() }}</span> รายการ
                        </div>
                        <div>{{ $shipments->links() }}</div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
