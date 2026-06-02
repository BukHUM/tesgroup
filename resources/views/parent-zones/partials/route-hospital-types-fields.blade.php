@php
    $hospitalTypeOptions = $hospitalTypeOptions ?? collect();
    $hospitalTypesSelectId = $hospitalTypesSelectId ?? 'hospital_type_ids';
    $hospitalTypesSectionId = $hospitalTypesSectionId ?? 'routeHospitalTypesSection';
    $selectedTypeIds = collect(old('hospital_type_ids', $selectedHospitalTypeIds ?? []))
        ->map(fn ($id) => (int) $id)
        ->filter(fn ($id) => $id > 0)
        ->values();
@endphp

<div id="{{ $hospitalTypesSectionId }}" class="mb-6 {{ !empty($showHospitalTypes) ? '' : 'hidden' }} rounded-lg border border-violet-100 bg-violet-50/50 p-4">
    <label for="{{ $hospitalTypesSelectId }}" class="block text-sm font-medium text-gray-800 mb-2">
        ประเภทโรงพยาบาลที่สายนี้เก็บขน <span class="text-red-500">*</span>
    </label>
    <select name="hospital_type_ids[]" id="{{ $hospitalTypesSelectId }}" multiple
            class="w-full min-h-[8rem] px-3 py-2 border border-violet-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-violet-500 @error('hospital_type_ids') border-red-500 @enderror">
        @forelse($hospitalTypeOptions as $type)
            <option value="{{ $type->id }}" @selected($selectedTypeIds->contains($type->id))>{{ $type->type_name }}</option>
        @empty
            <option value="" disabled>ยังไม่มีประเภทโรงพยาบาลในระบบ</option>
        @endforelse
    </select>
    <p class="mt-1 text-xs text-violet-900/80">เลือกได้หลายประเภท เช่น คลินิก, โรงพยาบาลขนาดเล็ก — ใช้กับสายงานทุกภูมิภาค</p>
    @error('hospital_type_ids')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
    @error('hospital_type_ids.*')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
