@php
    $rowOffset = method_exists($result['rows'], 'firstItem') ? (($result['rows']->firstItem() ?? 1) - 1) : 0;
@endphp
<table class="min-w-full divide-y divide-gray-200 text-sm">
    <thead>
        <tr class="bg-gray-50 text-left text-gray-600">
            <th class="px-3 py-2 text-center w-14">ลำดับ</th>
            <th class="px-3 py-2">สาย(ถัง)</th>
            <th class="px-3 py-2 text-right">จำนวนถัง</th>
            <th class="px-3 py-2">ทะเบียนรถ / โรงพยาบาล / ศูนย์กำจัดมูลฝอย</th>
            <th class="px-3 py-2">สาย(รพ.)</th>
            <th class="px-3 py-2">หมายเหตุ</th>
        </tr>
    </thead>
    <tbody class="bg-white divide-y divide-gray-200">
        @forelse($result['rows'] as $i => $row)
            <tr class="hover:bg-gray-50">
                <td class="px-3 py-2 text-center text-gray-500">{{ $rowOffset + $i + 1 }}</td>
                <td class="px-3 py-2 tabular-nums">{{ $row->route_tank ?: '—' }}</td>
                <td class="px-3 py-2 text-right font-semibold tabular-nums text-gray-900">{{ number_format((int) $row->tank_count) }}</td>
                <td class="px-3 py-2 font-medium text-gray-900">{{ $row->location_label }}</td>
                <td class="px-3 py-2 tabular-nums">{{ $row->route_hospital ?: '—' }}</td>
                <td class="px-3 py-2 text-gray-400">—</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-3 py-8 text-center text-gray-500">ไม่พบข้อมูลตามเงื่อนไข</td>
            </tr>
        @endforelse
    </tbody>
    @if($result['rows']->total() > 0)
        <tfoot>
            <tr class="bg-gray-50 font-semibold border-t border-gray-200">
                <td class="px-3 py-2 text-right" colspan="2">รวมจำนวนถัง</td>
                <td class="px-3 py-2 text-right tabular-nums">{{ number_format((int) $result['totals']['tank_count']) }}</td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    @endif
</table>

@if($result['rows']->total() > 0)
    <div class="mt-10 grid grid-cols-2 gap-8 max-w-xl mx-auto text-center text-sm text-gray-700 print:mt-16">
        <div>
            <p class="mb-12">ผู้จัดทำ</p>
            <p>........................................</p>
        </div>
        <div>
            <p class="mb-12">ผู้ตรวจสอบ</p>
            <p>........................................</p>
        </div>
    </div>
@endif
