@php
    $tank = $tank ?? null;
    $hospitals = $hospitals ?? collect();
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fh = $fh ?? 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fStack = $fStack ?? 'space-y-5';
@endphp

<div class="{{ $fStack }}">
    <div>
        <label for="hospital_id" class="{{ $fl }}">โรงพยาบาล / สถานที่ตั้งถัง</label>
        <select id="hospital_id" name="hospital_id"
                class="{{ $fc }} @error('hospital_id') border-red-500 @enderror">
            <option value="">— ไม่ระบุ —</option>
            @foreach($hospitals as $h)
                <option value="{{ $h->id }}" {{ (string) old('hospital_id', $tank->hospital_id ?? '') === (string) $h->id ? 'selected' : '' }}>
                    {{ $h->hospital_name }}
                </option>
            @endforeach
        </select>
        <p class="{{ $fh }}">เลือกโรงพยาบาลที่ติดตั้งถัง — ช่วยในการค้นหาและรายงานตามหน่วยงาน</p>
        @error('hospital_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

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
