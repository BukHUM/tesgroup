@php
    $provinceSelectId = $provinceSelectId ?? 'thailand_province_ids';
    $provinceSectionId = $provinceSectionId ?? 'routeProvinceSection';
    $selectedProvinceIds = collect(old('thailand_province_ids', $selectedProvinceIds ?? []))
        ->map(fn ($id) => (int) $id)
        ->filter(fn ($id) => $id > 0)
        ->values();
@endphp

<div id="{{ $provinceSectionId }}" class="mb-6 @if($hideInitially ?? false) hidden @endif">
    <label for="{{ $provinceSelectId }}" class="block text-sm font-medium text-gray-700 mb-2">
        จังหวัด <span class="text-gray-400">(ไม่บังคับ — เลือกได้หลายจังหวัด)</span>
    </label>
    <select name="thailand_province_ids[]" id="{{ $provinceSelectId }}" multiple
            class="w-full min-h-[10rem] px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('thailand_province_ids') border-red-500 @enderror"
            data-selected='@json($selectedProvinceIds->all())'>
    </select>
    <p id="{{ $provinceSelectId }}_hint" class="mt-1 text-xs text-gray-500">เลือกภูมิภาคก่อน แล้วจึงเลือกจังหวัดในภูมิภาคนั้น (Ctrl/Cmd + คลิก เพื่อเลือกหลายจังหวัด)</p>
    @error('thailand_province_ids')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
    @error('thailand_province_ids.*')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
