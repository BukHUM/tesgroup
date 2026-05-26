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
        <label for="brand" class="{{ $fl }}">
            ยี่ห้อ <span class="text-red-500">*</span>
        </label>
        <select name="brand" id="brand" required class="{{ $fc }} @error('brand') border-red-500 @enderror">
            <option value="">เลือกยี่ห้อ</option>
            @foreach([
                'tanita' => 'Tanita',
                'omron' => 'Omron',
                'seca' => 'Seca',
                'kern' => 'Kern',
                'avery' => 'Avery',
                'mettler' => 'Mettler Toledo',
            ] as $value => $label)
                <option value="{{ $value }}" {{ old('brand', $scale->brand ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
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
               value="{{ old('model', $scale->model ?? '') }}"
               placeholder="เช่น HD-350, HBF-375"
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
               value="{{ old('serial_number', $scale->serial_number ?? '') }}"
               placeholder="เช่น TN350001"
               required
               class="{{ $fc }} font-mono @error('serial_number') border-red-500 @enderror">
        @error('serial_number')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="scale_type" class="{{ $fl }}">
            ประเภทเครื่องชั่ง <span class="text-red-500">*</span>
        </label>
        <select name="scale_type" id="scale_type" required class="{{ $fc }} @error('scale_type') border-red-500 @enderror">
            <option value="">เลือกประเภท</option>
            @foreach([
                'digital' => 'เครื่องชั่งดิจิทัล',
                'analog' => 'เครื่องชั่งอนาล็อก',
                'body_weight' => 'เครื่องชั่งน้ำหนักตัว',
                'floor_scale' => 'เครื่องชั่งพื้น',
                'bench_scale' => 'เครื่องชั่งโต๊ะ',
            ] as $value => $label)
                <option value="{{ $value }}" {{ old('scale_type', $scale->scale_type ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('scale_type')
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
                <option value="{{ $value }}" {{ old('status', $scale->status ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
