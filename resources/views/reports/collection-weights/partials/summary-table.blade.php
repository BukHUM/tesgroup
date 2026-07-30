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
            <th class="px-3 py-2">สาย</th>
            <th class="px-3 py-2">รหัส รพ.</th>
            <th class="px-3 py-2">โรงพยาบาล</th>
            <th class="px-3 py-2">ประเภทมูลฝอย</th>
            <th class="px-3 py-2 text-right">นน.ถัง</th>
            <th class="px-3 py-2 text-right">นน.มูลฝอย</th>
            <th class="px-3 py-2 text-right">นน.ถัง+มูลฝอย</th>
            <th class="px-3 py-2 text-center print:hidden">รายละเอียด</th>
        </tr>
    </thead>
    <tbody class="bg-white divide-y divide-gray-200">
        @forelse($result['rows'] as $i => $row)
            @php
                [$tw, $twC] = $fmt($row->tank_weight);
                [$ww, $wwC] = $fmt($row->waste_weight);
                [$tt, $ttC] = $fmt($row->total_weight);
            @endphp
            <tr class="hover:bg-gray-50">
                <td class="px-3 py-2 text-center text-gray-500">{{ $rowOffset + $i + 1 }}</td>
                <td class="px-3 py-2 tabular-nums">{{ $row->route_code ?: '—' }}</td>
                <td class="px-3 py-2">{{ $row->hospital_code ?: '—' }}</td>
                <td class="px-3 py-2 font-medium text-gray-900">{{ $row->hospital_name ?: '—' }}</td>
                <td class="px-3 py-2 text-gray-700">{{ $row->waste_name ?: '—' }}</td>
                <td class="px-3 py-2 text-right {{ $twC }}">{{ $tw }}</td>
                <td class="px-3 py-2 text-right {{ $wwC }}">{{ $ww }}</td>
                <td class="px-3 py-2 text-right {{ $ttC }}">{{ $tt }}</td>
                <td class="px-3 py-2 text-center print:hidden">
                    @if($row->hospital_id)
                        <a href="{{ route('reports.collection-weights', array_merge(request()->query(), [
                            'report' => 'weight',
                            'mode' => 'hospital',
                            'hospital_id' => $row->hospital_id,
                            'run' => 1,
                            'page' => 1,
                        ])) }}" class="text-primary-600 hover:underline text-xs">ดูรายการ</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="px-3 py-8 text-center text-gray-500">ไม่พบข้อมูลตามเงื่อนไข</td>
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
                <td class="px-3 py-2 text-right" colspan="5">รวมน้ำหนัก (ทั้งหมด {{ number_format($result['rows']->total()) }} รายการ)</td>
                <td class="px-3 py-2 text-right {{ $twC }}">{{ $tw }}</td>
                <td class="px-3 py-2 text-right {{ $wwC }}">{{ $ww }}</td>
                <td class="px-3 py-2 text-right {{ $ttC }}">{{ $tt }}</td>
                <td class="print:hidden"></td>
            </tr>
        </tfoot>
    @endif
</table>
