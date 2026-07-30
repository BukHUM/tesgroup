@php
    $fmt = function ($n) {
        $v = (float) $n;
        if (abs($v) < 0.005) {
            return ['—', 'text-gray-300'];
        }
        return [number_format($v, 2), 'font-semibold tabular-nums text-gray-900'];
    };
    $rowOffset = method_exists($result['rows'], 'firstItem') ? (($result['rows']->firstItem() ?? 1) - 1) : 0;
@endphp
<table class="min-w-full divide-y divide-gray-200 text-sm">
    <thead>
        <tr class="bg-gray-50 text-left text-gray-600">
            <th class="px-3 py-2 text-center w-14">ลำดับ</th>
            <th class="px-3 py-2">วันที่</th>
            <th class="px-3 py-2">เลขที่บันทึก</th>
            <th class="px-3 py-2">เอกสารอ้างอิง</th>
            <th class="px-3 py-2 text-right">นน.ถัง</th>
            <th class="px-3 py-2 text-right">นน.มูลฝอย</th>
            <th class="px-3 py-2 text-right">นน.ถัง+มูลฝอย</th>
            <th class="px-3 py-2">พนง.ขับรถ</th>
            <th class="px-3 py-2">หมายเหตุ</th>
            <th class="px-3 py-2 print:hidden">ตช.</th>
        </tr>
    </thead>
    <tbody class="bg-white divide-y divide-gray-200">
        @forelse($result['rows'] as $i => $row)
            @php
                [$tw, $twC] = $fmt($row->tank_weight);
                [$ww, $wwC] = $fmt($row->waste_weight);
                [$tt, $ttC] = $fmt($row->total_weight);
                $date = $row->doc_date ? \Carbon\Carbon::parse($row->doc_date)->format('d/m/Y') : '—';
                $ref = $row->ref_no ?? $row->transaction_id ?? '—';
            @endphp
            <tr class="hover:bg-gray-50">
                <td class="px-3 py-2 text-center text-gray-500">{{ $rowOffset + $i + 1 }}</td>
                <td class="px-3 py-2 tabular-nums">{{ $date }}</td>
                <td class="px-3 py-2 tabular-nums">{{ $ref }}</td>
                <td class="px-3 py-2 text-gray-400">{{ $row->reference_doc ?: '—' }}</td>
                <td class="px-3 py-2 text-right {{ $twC }}">{{ $tw }}</td>
                <td class="px-3 py-2 text-right {{ $wwC }}">{{ $ww }}</td>
                <td class="px-3 py-2 text-right {{ $ttC }}">{{ $tt }}</td>
                <td class="px-3 py-2">{{ $row->driver_name ?: '—' }}</td>
                <td class="px-3 py-2 text-gray-600">{{ $row->note ?? $row->waste_name ?? '—' }}</td>
                <td class="px-3 py-2 print:hidden whitespace-nowrap">
                    @if(!empty($row->transaction_id))
                            <a href="{{ route('transactions.tor-chor.all', ['transaction' => $row->transaction_id]) }}"
                               class="text-primary-600 hover:underline text-xs" target="_blank" rel="noopener">ตช. 6 ฉบับ</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="10" class="px-3 py-8 text-center text-gray-500">ไม่พบข้อมูลตามเงื่อนไข</td>
            </tr>
        @endforelse
    </tbody>
    @if($result['rows']->total() > 0)
        @php
            [$tw, $twC] = $fmt($result['totals']['tank_weight']);
            [$ww, $wwC] = $fmt($result['totals']['waste_weight']);
            [$tt, $ttC] = $fmt($result['totals']['total_weight']);
        @endphp
        <tfoot>
            <tr class="bg-gray-50 font-semibold border-t border-gray-200">
                <td class="px-3 py-2 text-right" colspan="4">รวมน้ำหนัก (ทั้งหมด {{ number_format($result['rows']->total()) }} รายการ)</td>
                <td class="px-3 py-2 text-right {{ $twC }}">{{ $tw }}</td>
                <td class="px-3 py-2 text-right {{ $wwC }}">{{ $ww }}</td>
                <td class="px-3 py-2 text-right {{ $ttC }}">{{ $tt }}</td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    @endif
</table>

@if($result['rows']->total() > 0 && ($result['mode'] ?? '') === 'inspection')
    <div class="mt-10 grid grid-cols-2 gap-8 max-w-xl mx-auto text-center text-sm text-gray-700 print:mt-16">
        <div>
            <p class="mb-2">ผู้จัดทำ</p>
            <p class="font-semibold text-gray-900 mt-8">{{ $preparedByName ?? '—' }}</p>
        </div>
        <div>
            <p class="mb-12">ผู้ตรวจสอบ</p>
            <p>........................................</p>
        </div>
    </div>
@endif
