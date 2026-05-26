@php
    $inverter = $inverter ?? null;
    $fc = $fc ?? '';
    $fl = $fl ?? '';
    $fe = $fe ?? '';
    $fh = $fh ?? '';
    $fg = $fg ?? 'gap-3';
@endphp

<div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
    <div>
        <label for="brand" class="{{ $fl }}">
            ยี่ห้อ <span class="text-red-500">*</span>
        </label>
        <select name="brand" id="brand" required class="{{ $fc }} @error('brand') border-red-500 @enderror">
            <option value="">เลือกยี่ห้อ</option>
            @foreach([
                'schneider' => 'Schneider Electric',
                'abb' => 'ABB',
                'siemens' => 'Siemens',
                'mitsubishi' => 'Mitsubishi Electric',
                'omron' => 'Omron',
                'delta' => 'Delta Electronics',
                'yaskawa' => 'Yaskawa',
                'fuji' => 'Fuji Electric',
            ] as $value => $label)
                <option value="{{ $value }}" {{ old('brand', $inverter->brand ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('brand')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="model" class="{{ $fl }}">
            รุ่น <span class="text-red-500">*</span>
        </label>
        <input type="text" name="model" id="model"
               value="{{ old('model', $inverter->model ?? '') }}"
               placeholder="เช่น ATV320U15N4C, ACS550-01-03A3-4"
               required
               class="{{ $fc }} @error('model') border-red-500 @enderror">
        @error('model')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="serial_number" class="{{ $fl }}">
            หมายเลขซีเรียล <span class="text-red-500">*</span>
        </label>
        <input type="text" name="serial_number" id="serial_number"
               value="{{ old('serial_number', $inverter->serial_number ?? '') }}"
               placeholder="เช่น SCH320001"
               required
               class="{{ $fc }} @error('serial_number') border-red-500 @enderror">
        @error('serial_number')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="inverter_type" class="{{ $fl }}">
            ประเภทเครื่องแปลงไฟ <span class="text-red-500">*</span>
        </label>
        <select name="inverter_type" id="inverter_type" required class="{{ $fc }} @error('inverter_type') border-red-500 @enderror">
            <option value="">เลือกประเภท</option>
            @foreach([
                'ac_drive' => 'AC Drive (VFD)',
                'dc_drive' => 'DC Drive',
                'servo_drive' => 'Servo Drive',
                'frequency_converter' => 'Frequency Converter',
                'power_inverter' => 'Power Inverter',
                'ups_inverter' => 'UPS Inverter',
            ] as $value => $label)
                <option value="{{ $value }}" {{ old('inverter_type', $inverter->inverter_type ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('inverter_type')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="status" class="{{ $fl }}">
            สถานะ <span class="text-red-500">*</span>
        </label>
        <select name="status" id="status" required class="{{ $fc }} @error('status') border-red-500 @enderror">
            <option value="">เลือกสถานะ</option>
            @foreach([
                'active' => 'ใช้งาน',
                'maintenance' => 'ซ่อมบำรุง',
                'inactive' => 'หยุดใช้งาน',
            ] as $value => $label)
                <option value="{{ $value }}" {{ old('status', $inverter->status ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
