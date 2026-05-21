@php
    $tank = $tank ?? null;
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fh = $fh ?? 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fStack = $fStack ?? 'space-y-5';
@endphp

<div class="{{ $fStack }}">
    <div>
        <label for="latitude" class="{{ $fl }}">ละติจูด</label>
        <input type="text" inputmode="decimal" id="latitude" name="latitude"
               value="{{ old('latitude', $tank->latitude ?? '') }}"
               class="{{ $fc }} font-mono text-[13px] @error('latitude') border-red-500 @enderror"
               placeholder="เช่น 13.7563">
        @error('latitude')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="longitude" class="{{ $fl }}">ลองติจูด</label>
        <input type="text" inputmode="decimal" id="longitude" name="longitude"
               value="{{ old('longitude', $tank->longitude ?? '') }}"
               class="{{ $fc }} font-mono text-[13px] @error('longitude') border-red-500 @enderror"
               placeholder="เช่น 100.5018">
        @error('longitude')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <p class="{{ $fh }}">
        ใส่พิกัดจุดตั้งถังเพื่อเปิดในแผนที่ได้จากหน้ารายละเอียด
        ·
        <a href="https://www.google.com/maps" target="_blank" rel="noopener" class="text-primary-600 hover:underline">เปิด Google Maps</a>
    </p>
</div>
