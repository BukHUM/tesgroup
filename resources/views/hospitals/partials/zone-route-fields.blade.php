@php
    $selRegion = $selRegion ?? old('region_id');
    $selRoute = $selRoute ?? old('route_id');
    $fc = $fc ?? 'w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fg = $fg ?? 'gap-5';
    $sectionId = $sectionId ?? 'zone';
@endphp

<div class="grid grid-cols-1 {{ $fg }} lg:grid-cols-3">
    <div class="lg:col-span-1">
        <label for="region_id" class="{{ $fl }}">
            ภูมิภาค <span class="text-red-500">*</span>
        </label>
        <select id="region_id" name="region_id" class="{{ $fc }} @error('region_id') border-red-500 @enderror" required>
            <option value="">เลือกภูมิภาค</option>
            @foreach($regions as $region)
                <option value="{{ $region->id }}" {{ (string) $selRegion === (string) $region->id ? 'selected' : '' }}>
                    {{ $region->parent_zone_name }}
                </option>
            @endforeach
        </select>
        @error('region_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
    <div class="lg:col-span-2">
        <label for="route_id" class="{{ $fl }}">
            สายงาน <span class="text-red-500" id="route_required_mark">*</span>
        </label>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
            <select id="route_id" name="route_id"
                    class="{{ $fc }} flex-1 min-w-0 @error('route_id') border-red-500 @enderror"
                    disabled>
                <option value="">เลือกภูมิภาคก่อน</option>
            </select>
            <button type="button" id="btn_add_route"
                    class="inline-flex shrink-0 items-center justify-center rounded-lg border border-primary-300 bg-primary-50 px-3 py-2.5 text-sm font-medium text-primary-700 transition hover:bg-primary-100 disabled:cursor-not-allowed disabled:opacity-50"
                    disabled
                    title="เลือกภูมิภาคก่อน">
                <i class="fas fa-plus mr-1.5"></i>เพิ่มสายงาน
            </button>
        </div>
        <p id="route_help" class="mt-3 hidden text-xs leading-relaxed text-gray-600">
            <i class="fas fa-info-circle mr-1 text-primary-500"></i>
            ภาคนี้ยังไม่มีสายงาน — กด「เพิ่มสายงาน」เพื่อสร้างสายใหม่ หรือระบบจะบันทึกผูกที่ภูมิภาคโดยตรง
        </p>
        @error('route_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
