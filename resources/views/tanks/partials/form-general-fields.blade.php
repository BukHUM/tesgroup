@php
    $tank = $tank ?? null;
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fg = $fg ?? 'gap-5';
@endphp

<div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
    <div>
        <label for="tank_code" class="{{ $fl }}">
            รหัสถัง <span class="text-red-500">*</span>
        </label>
        <input type="text" id="tank_code" name="tank_code"
               value="{{ old('tank_code', $tank->tank_code ?? '') }}"
               class="{{ $fc }} font-mono @error('tank_code') border-red-500 @enderror"
               placeholder="เช่น TES-T00001" required>
        @error('tank_code')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="tank_name" class="{{ $fl }}">
            ชื่อถัง <span class="text-red-500">*</span>
        </label>
        <input type="text" id="tank_name" name="tank_name"
               value="{{ old('tank_name', $tank->tank_name ?? '') }}"
               class="{{ $fc }} @error('tank_name') border-red-500 @enderror"
               placeholder="เช่น ถังขยะติดเชื้อขนาดกลาง" required>
        @error('tank_name')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="qrcode" class="{{ $fl }}">QR Code</label>
        <div class="flex flex-col gap-2 sm:flex-row sm:items-start">
            <input type="text" id="qrcode" name="qrcode"
                   value="{{ old('qrcode', $tank->qrcode ?? '') }}"
                   class="{{ $fc }} min-w-0 flex-1 font-mono @error('qrcode') border-red-500 @enderror"
                   placeholder="สร้างอัตโนมัติจากรหัสถัง" readonly>
            <button type="button" id="btn_generate_tank_qr"
                    class="inline-flex shrink-0 items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-sync-alt mr-1.5"></i>สร้าง QR
            </button>
        </div>
        @error('qrcode')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
        <div id="qr-preview" class="mt-4 hidden">
            <div class="inline-block rounded-md border border-gray-200 bg-gray-50 p-3">
                <div id="qr-code-display"></div>
                <p class="mt-2 text-center text-xs text-gray-500">ตัวอย่าง QR Code</p>
            </div>
        </div>
    </div>

    <div>
        <label for="capacity" class="{{ $fl }}">
            ความจุ (ลิตร) <span class="text-red-500">*</span>
        </label>
        <input type="number" id="capacity" name="capacity" min="0" step="0.01"
               value="{{ old('capacity', $tank->capacity ?? '') }}"
               class="{{ $fc }} @error('capacity') border-red-500 @enderror"
               placeholder="เช่น 120" required>
        @error('capacity')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="tank_weight" class="{{ $fl }}">น้ำหนักถังเปล่า (กก.)</label>
        <input type="number" id="tank_weight" name="tank_weight" min="0" step="0.01"
               value="{{ old('tank_weight', $tank->tank_weight ?? '') }}"
               class="{{ $fc }} @error('tank_weight') border-red-500 @enderror"
               placeholder="เช่น 12.5">
        @error('tank_weight')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="material" class="{{ $fl }}">
            วัสดุ <span class="text-red-500">*</span>
        </label>
        <input type="text" id="material" name="material"
               value="{{ old('material', $tank->material ?? '') }}"
               class="{{ $fc }} @error('material') border-red-500 @enderror"
               placeholder="เช่น พลาสติก, โลหะ" required>
        @error('material')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="color" class="{{ $fl }}">
            สีถัง <span class="text-red-500">*</span>
        </label>
        <input type="text" id="color" name="color"
               value="{{ old('color', $tank->color ?? '') }}"
               class="{{ $fc }} @error('color') border-red-500 @enderror"
               placeholder="เช่น แดง, เหลือง, เขียว" required>
        @error('color')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="inactive" class="{{ $fl }}">
            สถานะ <span class="text-red-500">*</span>
        </label>
        <select id="inactive" name="inactive"
                class="{{ $fc }} @error('inactive') border-red-500 @enderror" required>
            <option value="0" {{ (string) old('inactive', $tank->inactive ?? 0) === '0' ? 'selected' : '' }}>ใช้งาน</option>
            <option value="1" {{ (string) old('inactive', $tank->inactive ?? '') === '1' ? 'selected' : '' }}>หยุดใช้งาน</option>
            <option value="2" {{ (string) old('inactive', $tank->inactive ?? '') === '2' ? 'selected' : '' }}>ซ่อมบำรุง</option>
            <option value="3" {{ (string) old('inactive', $tank->inactive ?? '') === '3' ? 'selected' : '' }}>เสียหาย</option>
        </select>
        @error('inactive')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
