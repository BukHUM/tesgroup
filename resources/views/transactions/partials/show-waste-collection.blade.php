@php
    use App\Support\TransactionCollectionMode;

    $isBagMode = TransactionCollectionMode::isBagOnly($transaction->tankcar);
    $activeDetails = $transaction->details
        ->where('inactive', 0)
        ->filter(fn ($d) => empty($d->delete_at))
        ->sortBy('seq')
        ->values();
    $sumTankWeight = round((float) $activeDetails->sum('tank_weight'), 2);
    $sumWasteWeight = round((float) $activeDetails->sum('waste_weight'), 2);
    $sumTotalWeight = round((float) $activeDetails->sum('tank_waste_weight'), 2);
    $lineCount = $activeDetails->count();
    $bagCount = $isBagMode && (int) $transaction->qty > 0
        ? (int) $transaction->qty
        : $lineCount;
    $countLabel = $isBagMode ? 'ถุง' : 'ถัง';
@endphp

<x-transaction-show-section
    title="ข้อมูลขยะและปริมาณ"
    icon="fa-biohazard"
    tone="rose"
    :badge="$lineCount > 0 ? $bagCount . ' ' . $countLabel : null"
    :no-padding="$lineCount > 0">
    <div class="px-5 py-5 space-y-5 {{ $lineCount > 0 ? 'border-b border-gray-100' : '' }}">
        @if($isBagMode)
            <div class="rounded-lg border border-amber-200 bg-amber-50/80 px-4 py-3 text-sm text-amber-950">
                <i class="fas fa-shopping-bag mr-1"></i>โหมดขยะโยน — ชั่งน้ำหนักรวมได้หลายรอบ (ไม่สแกน QR ถัง)
            </div>
        @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-transaction-show-field label="ประเภทขยะ" icon="fa-trash-alt">
                <p class="font-medium">{{ $transaction->wasteType->waste_name ?? 'ไม่ระบุ' }}</p>
            </x-transaction-show-field>
            <x-transaction-show-field :label="$isBagMode ? 'จำนวนถุง' : 'จำนวนถังที่ชั่ง'" icon="fa-dumpster">
                <p class="font-medium tabular-nums">{{ $bagCount }} {{ $countLabel }}</p>
            </x-transaction-show-field>
            @unless($isBagMode)
                <x-transaction-show-field label="รวมน้ำหนักถัง" icon="fa-weight">
                    <p class="font-medium tabular-nums">
                        {{ $lineCount > 0 ? number_format($sumTankWeight, 2).' กก.' : '—' }}
                    </p>
                </x-transaction-show-field>
                <x-transaction-show-field label="รวมน้ำหนักขยะ" icon="fa-biohazard">
                    <p class="font-semibold tabular-nums text-rose-700">
                        {{ $lineCount > 0 ? number_format($sumWasteWeight, 2).' กก.' : '—' }}
                    </p>
                </x-transaction-show-field>
            @endunless
        </div>
        @if($lineCount > 0)
            <div class="rounded-lg border border-rose-100 bg-rose-50/50 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                <span class="text-gray-600">{{ $isBagMode ? 'น้ำหนักรวมถุงติดเชื้อ' : 'น้ำหนักรวมทั้งหมด (ถัง + ขยะ)' }}</span>
                <span class="font-bold tabular-nums text-rose-800">{{ number_format($sumTotalWeight, 2) }} กก.</span>
            </div>
        @else
            <p class="text-sm text-gray-500 rounded-lg border border-dashed border-gray-200 bg-gray-50 px-4 py-3">
                ยังไม่มีข้อมูลการชั่ง — ปกติพนักงานเก็บขนบันทึกจากแอปมือถือ หรือกรอกตอนเช็คเอาท์ รพ. (ทดสอบ flow)
            </p>
        @endif
    </div>

    @if($lineCount > 0 && $isBagMode)
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-rose-50/80">
                    <tr>
                        <th class="px-4 py-2.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">รหัส</th>
                        <th class="px-4 py-2.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">รายการ</th>
                        <th class="px-4 py-2.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">จำนวนถุง</th>
                        <th class="px-4 py-2.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">น้ำหนักรวม (กก.)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr class="hover:bg-rose-50/40">
                        <td class="px-4 py-3 font-mono text-xs text-gray-800">{{ \App\Support\TransactionCollectionMode::BAG_CODE_DISPLAY }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ \App\Support\TransactionCollectionMode::BAG_DISPLAY_LABEL }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-gray-900">{{ $bagCount }}</td>
                        <td class="px-4 py-3 text-right tabular-nums font-bold text-rose-800">{{ number_format($sumTotalWeight, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @elseif($lineCount > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-rose-50/80">
                    <tr>
                        <th class="px-4 py-2.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">ลำดับ</th>
                        <th class="px-4 py-2.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wide">รหัส</th>
                        <th class="px-4 py-2.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">น้ำหนักถัง</th>
                        <th class="px-4 py-2.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">น้ำหนักขยะ</th>
                        <th class="px-4 py-2.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wide">น้ำหนักรวม</th>
                        <th class="px-4 py-2.5 text-center text-xs font-semibold text-gray-600 uppercase tracking-wide">สแกน</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($activeDetails as $detail)
                        <tr class="hover:bg-rose-50/40">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $detail->seq }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-800">
                                {{ $detail->displayQrcode() ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-900">
                                {{ number_format((float) $detail->tank_weight, 2) }} กก.
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums font-medium text-rose-800">
                                {{ number_format((float) $detail->waste_weight, 2) }} กก.
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-900">
                                {{ number_format((float) $detail->tank_waste_weight, 2) }} กก.
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full
                                    {{ $detail->is_scan === 'Y' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $detail->is_scan === 'Y' ? 'สแกน' : 'กรอกเอง' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 border-t border-gray-200">
                    <tr>
                        <td colspan="2" class="px-4 py-2.5 text-right text-xs font-semibold text-gray-600">รวม</td>
                        <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-gray-900">{{ number_format($sumTankWeight, 2) }} กก.</td>
                        <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-rose-800">{{ number_format($sumWasteWeight, 2) }} กก.</td>
                        <td class="px-4 py-2.5 text-right tabular-nums font-bold text-gray-900">{{ number_format($sumTotalWeight, 2) }} กก.</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</x-transaction-show-section>
