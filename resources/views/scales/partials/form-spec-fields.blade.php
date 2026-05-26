@php
    $scale = $scale ?? null;
    $fc = $fc ?? '';
    $fl = $fl ?? '';
    $fe = $fe ?? '';
    $fh = $fh ?? '';
    $fg = $fg ?? 'gap-3';
@endphp

<div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
    <div>
        <label for="max_capacity" class="{{ $fl }}">
            ความจุสูงสุด (กก.) <span class="text-red-500">*</span>
        </label>
        <input type="number" name="max_capacity" id="max_capacity"
               value="{{ old('max_capacity', $scale->max_capacity ?? '') }}"
               placeholder="เช่น 300"
               min="0.1"
               step="0.1"
               required
               class="{{ $fc }} @error('max_capacity') border-red-500 @enderror">
        @error('max_capacity')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="accuracy" class="{{ $fl }}">ความแม่นยำ (กก.)</label>
        <input type="text" name="accuracy" id="accuracy"
               value="{{ old('accuracy', $scale->accuracy ?? '') }}"
               placeholder="เช่น ±0.1"
               class="{{ $fc }} @error('accuracy') border-red-500 @enderror">
        @error('accuracy')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="display_type" class="{{ $fl }}">ประเภทหน้าจอ</label>
        <select name="display_type" id="display_type" class="{{ $fc }} @error('display_type') border-red-500 @enderror">
            <option value="">เลือกประเภทหน้าจอ</option>
            @foreach(['lcd' => 'LCD', 'led' => 'LED', 'oled' => 'OLED', 'analog' => 'Analog'] as $value => $label)
                <option value="{{ $value }}" {{ old('display_type', $scale->display_type ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('display_type')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="power_source" class="{{ $fl }}">แหล่งพลังงาน</label>
        <select name="power_source" id="power_source" class="{{ $fc }} @error('power_source') border-red-500 @enderror">
            <option value="">เลือกแหล่งพลังงาน</option>
            @foreach([
                'battery' => 'แบตเตอรี่',
                'ac_adapter' => 'AC Adapter',
                'both' => 'ทั้งสองแบบ',
            ] as $value => $label)
                <option value="{{ $value }}" {{ old('power_source', $scale->power_source ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('power_source')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
