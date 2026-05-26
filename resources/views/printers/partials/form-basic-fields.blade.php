@php
    $printer = $printer ?? null;
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fg = $fg ?? 'gap-3';
@endphp

<div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
    <div>
        <label for="brand" class="{{ $fl }}">
            ยี่ห้อ <span class="text-red-500">*</span>
        </label>
        <select name="brand" id="brand" required class="{{ $fc }} @error('brand') border-red-500 @enderror">
            <option value="">เลือกยี่ห้อ</option>
            <option value="hp" {{ old('brand', $printer->brand ?? '') == 'hp' ? 'selected' : '' }}>HP</option>
            <option value="canon" {{ old('brand', $printer->brand ?? '') == 'canon' ? 'selected' : '' }}>Canon</option>
            <option value="epson" {{ old('brand', $printer->brand ?? '') == 'epson' ? 'selected' : '' }}>Epson</option>
            <option value="brother" {{ old('brand', $printer->brand ?? '') == 'brother' ? 'selected' : '' }}>Brother</option>
            <option value="samsung" {{ old('brand', $printer->brand ?? '') == 'samsung' ? 'selected' : '' }}>Samsung</option>
            <option value="xerox" {{ old('brand', $printer->brand ?? '') == 'xerox' ? 'selected' : '' }}>Xerox</option>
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
               value="{{ old('model', $printer->model ?? '') }}"
               placeholder="เช่น LaserJet Pro M404dn"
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
               value="{{ old('serial_number', $printer->serial_number ?? '') }}"
               placeholder="เช่น CN78K9J123"
               required
               class="{{ $fc }} font-mono @error('serial_number') border-red-500 @enderror">
        @error('serial_number')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="printer_type" class="{{ $fl }}">
            ประเภทปริ๊นเตอร์ <span class="text-red-500">*</span>
        </label>
        <select name="printer_type" id="printer_type" required class="{{ $fc }} @error('printer_type') border-red-500 @enderror">
            <option value="">เลือกประเภท</option>
            <option value="laser" {{ old('printer_type', $printer->printer_type ?? '') == 'laser' ? 'selected' : '' }}>Laser Printer</option>
            <option value="inkjet" {{ old('printer_type', $printer->printer_type ?? '') == 'inkjet' ? 'selected' : '' }}>Inkjet Printer</option>
            <option value="dot_matrix" {{ old('printer_type', $printer->printer_type ?? '') == 'dot_matrix' ? 'selected' : '' }}>Dot Matrix Printer</option>
            <option value="thermal" {{ old('printer_type', $printer->printer_type ?? '') == 'thermal' ? 'selected' : '' }}>Thermal Printer</option>
            <option value="multifunction" {{ old('printer_type', $printer->printer_type ?? '') == 'multifunction' ? 'selected' : '' }}>Multifunction Printer</option>
        </select>
        @error('printer_type')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="status" class="{{ $fl }}">
            สถานะ <span class="text-red-500">*</span>
        </label>
        <select name="status" id="status" required class="{{ $fc }} @error('status') border-red-500 @enderror">
            <option value="">เลือกสถานะ</option>
            <option value="active" {{ old('status', $printer->status ?? '') == 'active' ? 'selected' : '' }}>ใช้งาน</option>
            <option value="maintenance" {{ old('status', $printer->status ?? '') == 'maintenance' ? 'selected' : '' }}>ซ่อมบำรุง</option>
            <option value="inactive" {{ old('status', $printer->status ?? '') == 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
        </select>
        @error('status')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
