@php
    $selType = $selType ?? old('hospital_type');
    $fc = $fc ?? 'w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
@endphp

<div>
    <label for="hospital_type" class="{{ $fl }}">
        ประเภทโรงพยาบาล <span class="text-red-500">*</span>
    </label>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
        <select id="hospital_type" name="hospital_type"
                class="{{ $fc }} min-w-0 flex-1 @error('hospital_type') border-red-500 @enderror" required>
            <option value="">เลือกประเภทโรงพยาบาล</option>
            @foreach($hospitalTypes as $type)
                <option value="{{ $type->type_name }}" {{ (string) $selType === (string) $type->type_name ? 'selected' : '' }}>
                    {{ $type->type_name }}
                </option>
            @endforeach
        </select>
        <button type="button" id="btn_add_hospital_type"
                class="inline-flex shrink-0 items-center justify-center rounded-lg border border-primary-300 bg-primary-50 px-3 py-2.5 text-sm font-medium text-primary-700 transition hover:bg-primary-100"
                title="เพิ่มประเภทโรงพยาบาลใหม่">
            <i class="fas fa-plus mr-1.5"></i><span class="whitespace-nowrap">เพิ่มประเภทโรงพยาบาล</span>
        </button>
    </div>
    @error('hospital_type')
        <p class="{{ $fe }}">{{ $message }}</p>
    @enderror
</div>
