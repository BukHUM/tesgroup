@php
    $inverter = $inverter ?? null;
    $fc = $fc ?? '';
    $fl = $fl ?? '';
    $fe = $fe ?? '';
    $fg = $fg ?? 'gap-3';
@endphp

<div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
    <div>
        <label for="power_rating" class="{{ $fl }}">
            กำลังไฟ (kW) <span class="text-red-500">*</span>
        </label>
        <input type="number" name="power_rating" id="power_rating"
               value="{{ old('power_rating', $inverter->power_rating ?? '') }}"
               placeholder="เช่น 1.5" min="0.1" step="0.1" required
               class="{{ $fc }} @error('power_rating') border-red-500 @enderror">
        @error('power_rating')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="input_voltage" class="{{ $fl }}">
            แรงดันเข้า (V) <span class="text-red-500">*</span>
        </label>
        <input type="number" name="input_voltage" id="input_voltage"
               value="{{ old('input_voltage', $inverter->input_voltage ?? '') }}"
               placeholder="เช่น 380" min="0" step="0.1" required
               class="{{ $fc }} @error('input_voltage') border-red-500 @enderror">
        @error('input_voltage')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="output_voltage" class="{{ $fl }}">
            แรงดันออก (V) <span class="text-red-500">*</span>
        </label>
        <input type="number" name="output_voltage" id="output_voltage"
               value="{{ old('output_voltage', $inverter->output_voltage ?? '') }}"
               placeholder="เช่น 380" min="0" step="0.1" required
               class="{{ $fc }} @error('output_voltage') border-red-500 @enderror">
        @error('output_voltage')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="frequency" class="{{ $fl }}">ความถี่ (Hz)</label>
        <input type="number" name="frequency" id="frequency"
               value="{{ old('frequency', $inverter->frequency ?? '') }}"
               placeholder="เช่น 50" min="0" step="0.1"
               class="{{ $fc }} @error('frequency') border-red-500 @enderror">
        @error('frequency')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="efficiency" class="{{ $fl }}">ประสิทธิภาพ (%)</label>
        <input type="number" name="efficiency" id="efficiency"
               value="{{ old('efficiency', $inverter->efficiency ?? '') }}"
               placeholder="เช่น 95.5" min="0" max="100" step="0.01"
               class="{{ $fc }} @error('efficiency') border-red-500 @enderror">
        @error('efficiency')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
