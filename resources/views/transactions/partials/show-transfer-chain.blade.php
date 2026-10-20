@php
    $transferLoads = $transaction->transferLoads
        ->where('inactive', 0)
        ->sortBy([['loaded_at', 'asc'], ['id', 'asc']])
        ->values();
    $transferShipments = $transferLoads
        ->map(fn ($load) => $load->shipment)
        ->filter()
        ->unique('id')
        ->sortBy([['shipment_date', 'asc'], ['id', 'asc']])
        ->values();
    $unassignedTransferLoads = $transferLoads
        ->filter(fn ($load) => empty($load->transfer_shipment_id))
        ->values();
    $shipmentStatuses = $transferShipments->map(fn ($shipment) => $shipment->status->value);
    $transferStage = match (true) {
        $transaction->completed_at && $shipmentStatuses->contains('completed') => 'รับมอบที่ศูนย์กำจัดปลายทางแล้ว',
        $shipmentStatuses->contains('arrived') => 'ถึงศูนย์กำจัดปลายทางแล้ว รอรับมอบ',
        $shipmentStatuses->contains('departed') => 'กำลังส่งไปศูนย์กำจัด',
        $transferShipments->isNotEmpty() => 'สร้างรายการส่งต่อแล้ว รอออกเดินทาง',
        $transferLoads->isNotEmpty() => 'ถ่ายขึ้นรถแล้ว รอสร้างรายการส่งต่อ',
        (bool) $transaction->hub_received_at => 'รับเข้าศูนย์พักแล้ว รอถ่ายขึ้นรถ',
        default => 'รอรับเข้าศูนย์พัก',
    };
    $plannedDestinationName = $transaction->factory?->shot_name ?: $transaction->factory?->full_name;
    $destinationNames = $transferShipments
        ->map(fn ($shipment) => $shipment->destinationFactory?->shot_name ?: $shipment->destinationFactory?->full_name)
        ->filter()
        ->unique()
        ->values();
    if ($destinationNames->isEmpty() && $plannedDestinationName) {
        $destinationNames = collect([$plannedDestinationName]);
    }
    $latestTransferAt = collect([
        $transaction->hub_received_at,
        $transferLoads->max('loaded_at'),
        $transferShipments->max('departed_at'),
        $transferShipments->max('arrived_at'),
        $transferShipments->max('completed_at'),
    ])->filter()->sortDesc()->first();
    $transferOverviewUrl = route('transfer-hub.yard', array_filter([
        'tab' => $transferShipments->isNotEmpty() ? 'shipments' : 'backlog',
        'transfer_factory_id' => $transaction->transfer_factory_id ?: null,
    ]));
@endphp

<x-transaction-show-section title="การส่งต่อไปศูนย์กำจัด" icon="fa-truck-fast" tone="cyan" :badge="$transferStage">
    <div class="space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <x-transaction-show-field label="ศูนย์พัก" icon="fa-warehouse">
                <p class="font-medium">{{ $transaction->transferFactory?->shot_name ?: ($transaction->transferFactory?->full_name ?? 'ยังไม่ระบุ') }}</p>
                <p class="mt-0.5 text-xs text-gray-500">
                    {{ $transaction->hub_received_at ? 'รับเข้าเมื่อ '.\App\Support\ThaiDate::shortDateTime($transaction->hub_received_at) : 'ยังไม่ได้รับเข้าศูนย์พัก' }}
                </p>
            </x-transaction-show-field>
            <x-transaction-show-field label="ศูนย์กำจัดปลายทาง" icon="fa-industry">
                <p class="font-medium">{{ $destinationNames->isNotEmpty() ? $destinationNames->implode(' · ') : 'ยังไม่ระบุ' }}</p>
                <p class="mt-0.5 text-xs text-gray-500">
                    {{ $latestTransferAt ? 'ความคืบหน้าล่าสุด '.\App\Support\ThaiDate::shortDateTime($latestTransferAt) : 'ยังไม่มีความเคลื่อนไหวหลังสร้างรายการ' }}
                </p>
            </x-transaction-show-field>
        </div>

        @forelse($transferShipments as $shipment)
            @php
                $shipmentLoads = $transferLoads->where('transfer_shipment_id', $shipment->id)->values();
                $transactionShipmentWeight = (float) $shipmentLoads->sum('weight_kg');
                $plates = collect();
                if ($shipment->headCar?->car_no) {
                    $plates->push('หัว '.$shipment->headCar->car_no);
                }
                if ($shipment->trailerCar?->car_no) {
                    $plates->push('พ่วง '.$shipment->trailerCar->car_no);
                }
                if ($plates->isEmpty()) {
                    $plates = $shipmentLoads->map(fn ($load) => $load->loadedOntoCar?->car_no)->filter()->unique()->values();
                }
            @endphp
            <div class="overflow-hidden rounded-lg border border-cyan-200 bg-cyan-50/40">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-cyan-100 bg-white/70 px-4 py-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('transfer-hub.shipments.show', $shipment) }}" class="font-semibold text-cyan-800 hover:underline">
                            {{ $shipment->trip_label ?: '#'.$shipment->id }}
                        </a>
                        @include('transfer-hub.partials.shipment-status-badge', ['shipment' => $shipment])
                    </div>
                    <p class="text-sm text-gray-600">
                        รายการนี้ <span class="font-semibold tabular-nums text-gray-900">{{ number_format($transactionShipmentWeight, 2) }}</span> กก.
                        <span class="text-gray-400">/</span>
                        ทั้งรายการ <span class="font-semibold tabular-nums text-gray-900">{{ number_format((float) $shipment->manifest_total_kg, 2) }}</span> กก.
                    </p>
                </div>
                <div class="grid grid-cols-1 gap-4 px-4 py-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="text-xs font-medium text-gray-500">หัว / พ่วง</p>
                        <p class="mt-1 font-medium text-gray-900">{{ $plates->isNotEmpty() ? $plates->implode(' · ') : 'ยังไม่ระบุ' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500">เจ้าหน้าที่ขนส่ง</p>
                        <p class="mt-1 font-medium text-gray-900">{{ $shipment->driver?->full_name ?: ($shipment->driver?->uname ?? 'ยังไม่ระบุ') }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500">ศูนย์กำจัดปลายทาง</p>
                        <p class="mt-1 font-medium text-gray-900">{{ $shipment->destinationFactory?->shot_name ?: ($shipment->destinationFactory?->full_name ?? $plannedDestinationName ?? 'ยังไม่ระบุ') }}</p>
                        @if(! $shipment->destinationFactory && $plannedDestinationName)
                            <p class="mt-0.5 text-xs text-gray-500">กำหนดจากรายการต้นทาง</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500">วันที่สร้างรายการส่งต่อ</p>
                        <p class="mt-1 font-medium text-gray-900">{{ \App\Support\ThaiDate::short($shipment->shipment_date) }}</p>
                    </div>
                    @if($shipment->departed_at)
                        <div>
                            <p class="text-xs font-medium text-gray-500">ออกจากศูนย์พัก</p>
                            <p class="mt-1 text-gray-900">{{ \App\Support\ThaiDate::shortDateTime($shipment->departed_at) }}</p>
                        </div>
                    @endif
                    @if($shipment->arrived_at)
                        <div>
                            <p class="text-xs font-medium text-gray-500">ถึงศูนย์กำจัด</p>
                            <p class="mt-1 text-gray-900">{{ \App\Support\ThaiDate::shortDateTime($shipment->arrived_at) }}</p>
                        </div>
                    @endif
                    @if($shipment->completed_at)
                        <div>
                            <p class="text-xs font-medium text-gray-500">รับมอบแล้ว</p>
                            <p class="mt-1 text-gray-900">{{ \App\Support\ThaiDate::shortDateTime($shipment->completed_at) }}</p>
                            @if($shipment->non_total_kg !== null)
                                <p class="mt-0.5 text-xs text-gray-500">น้ำหนัก NON รวม {{ number_format((float) $shipment->non_total_kg, 2) }} กก.</p>
                            @endif
                        </div>
                    @endif
                </div>
                <div class="border-t border-cyan-100 px-4 py-3">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-cyan-800">ส่วนของรายการนี้ที่ถ่ายขึ้นรถ</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($shipmentLoads as $load)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-xs font-medium text-gray-700 ring-1 ring-cyan-100">
                                <i class="fas fa-truck text-cyan-600"></i>
                                {{ $load->loadedOntoCar?->car_no ?? 'ไม่ระบุทะเบียน' }}
                                <span class="tabular-nums">{{ number_format((float) $load->weight_kg, 2) }} กก.</span>
                                <span class="text-gray-400">{{ \App\Support\ThaiDate::shortDateTime($load->loaded_at) }}</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            @if($unassignedTransferLoads->isEmpty())
                <div class="rounded-lg border border-dashed border-cyan-200 bg-cyan-50/50 px-4 py-3 text-sm text-cyan-900">
                    <i class="fas fa-route mr-1.5 text-cyan-600"></i>
                    {{ $transaction->hub_received_at ? 'รายการนี้รับเข้าศูนย์พักแล้ว กำลังรอถ่ายขึ้นรถเพื่อส่งต่อไปศูนย์กำจัด' : 'รายการนี้วางแผนส่งผ่านศูนย์พัก กำลังรอรับเข้าศูนย์พักก่อนส่งต่อไปศูนย์กำจัด' }}
                </div>
            @endif
        @endforelse

        @if($unassignedTransferLoads->isNotEmpty())
            <div class="rounded-lg border border-amber-200 bg-amber-50/70 px-4 py-3">
                <p class="text-sm font-semibold text-amber-900">
                    <i class="fas fa-clock mr-1.5"></i>ถ่ายขึ้นรถแล้ว แต่ยังไม่ได้ผูกกับรายการส่งต่อ
                </p>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach($unassignedTransferLoads as $load)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-1 text-xs font-medium text-gray-700 ring-1 ring-amber-200">
                            <i class="fas fa-truck text-amber-600"></i>
                            {{ $load->loadedOntoCar?->car_no ?? 'ไม่ระบุทะเบียน' }}
                            <span class="tabular-nums">{{ number_format((float) $load->weight_kg, 2) }} กก.</span>
                            <span class="text-gray-400">{{ \App\Support\ThaiDate::shortDateTime($load->loaded_at) }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">
            <p class="text-xs text-gray-500">ข้อมูลเชื่อมจากรายการถ่ายขึ้นรถและรายการส่งต่อของศูนย์พักชุดเดียวกัน</p>
            <a href="{{ $transferOverviewUrl }}" class="inline-flex items-center gap-2 rounded-lg bg-cyan-600 px-3 py-2 text-sm font-medium text-white transition-colors hover:bg-cyan-700">
                <i class="fas fa-route text-xs"></i>เปิดหน้าติดตามรายการส่งต่อ
            </a>
        </div>
    </div>
</x-transaction-show-section>
