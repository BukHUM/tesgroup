@php
    $row = $row ?? [];
    $type = $row['condition_type'] ?? '';
@endphp
<div class="rounded-lg border border-gray-200 bg-white p-3" data-condition-row>
    @if(!empty($row['id']))
        <input type="hidden" name="conditions[{{ $index }}][id]" value="{{ $row['id'] }}">
    @endif
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="sm:col-span-2">
            <label class="block text-xs font-medium text-gray-600 mb-1">ประเภท</label>
            <select name="conditions[{{ $index }}][condition_type]" class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-sm">
                <option value="">— เลือก —</option>
                @foreach($conditionTypeOptions as $key => $label)
                    <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">หัก (บาท)</label>
            <input type="number" name="conditions[{{ $index }}][deduction_amount]" step="0.01" min="0"
                   value="{{ $row['deduction_amount'] ?? '' }}"
                   class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">หัก (%)</label>
            <input type="number" name="conditions[{{ $index }}][deduction_percent]" step="0.01" min="0" max="100"
                   value="{{ $row['deduction_percent'] ?? '' }}"
                   class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-sm">
        </div>
        @if($type === 'low_csat' || $type === '')
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">คะแนน CSAT ≤</label>
                <input type="number" name="conditions[{{ $index }}][max_score]" min="1" max="5"
                       value="{{ $row['max_score'] ?? 2 }}"
                       class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-sm">
            </div>
        @endif
        @if($type === 'require_min_qty' || $type === '')
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">ขั้นต่ำ (กก.)</label>
                <input type="number" name="conditions[{{ $index }}][min_kg]" step="0.01" min="0"
                       value="{{ $row['min_kg'] ?? '' }}"
                       class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-sm">
            </div>
        @endif
        <div class="flex items-end gap-2">
            <label class="inline-flex items-center gap-1 text-xs text-gray-600">
                <input type="checkbox" name="conditions[{{ $index }}][inactive]" value="1" @checked(!empty($row['inactive']))>
                ปิด
            </label>
            <button type="button" data-remove-condition class="text-xs text-red-600 hover:underline">ลบ</button>
        </div>
    </div>
</div>
