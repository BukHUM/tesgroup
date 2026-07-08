@php
    $tank = $tank ?? null;
    $hospitals = $hospitals ?? collect();
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fh = $fh ?? 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fStack = $fStack ?? 'space-y-4';
    $fc = $fc ?? 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm shadow-sm';
@endphp

<div class="{{ $fStack }}">
    @include('partials.searchable-hospital-dropdown', [
        'prefix' => 'tank_hospital',
        'hiddenName' => 'hospital_id',
        'hiddenId' => 'hospital_id',
        'hospitals' => $hospitals,
        'selectedId' => old('hospital_id', $tank->hospital_id ?? ''),
        'inputClass' => $fc,
        'labelClass' => $fl,
        'hintId' => 'tank-hospital-hint',
        'standalone' => true,
        'label' => 'โรงพยาบาล (ไม่บังคับ)',
    ])

    <div>
        <label for="location_note" class="{{ $fl }}">ตำแหน่ง / พื้นที่ตั้งถัง</label>
        <textarea id="location_note" name="location_note" rows="3"
                  class="{{ $fc }} @error('location_note') border-red-500 @enderror"
                  placeholder="อาคาร ชั้น จุดตั้งถัง ฯลฯ">{{ old('location_note', $tank->location_note ?? '') }}</textarea>
        @error('location_note')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
