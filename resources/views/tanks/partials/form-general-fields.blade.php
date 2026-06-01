@php
    $tank = $tank ?? null;
    $isCreate = $tank === null;
    $tankCodeValue = old('tank_code', $tank->tank_code ?? '');
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fh = $fh ?? 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fg = $fg ?? 'gap-3';
    $tankMaterials = $tankMaterials ?? collect();
    $tankColors = $tankColors ?? collect();
    $selMaterial = old('material', isset($tank) ? ($tank->resolvedMaterial() ?? '') : '');
    $selColor = old('color', isset($tank) ? ($tank->resolvedColor() ?? '') : '');
@endphp

<div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
    <div>
        <label for="tank_code" class="{{ $fl }}">
            รหัสถัง <span class="text-red-500">*</span>
        </label>
        <input type="text" id="tank_code" name="tank_code"
               value="{{ $tankCodeValue }}"
               class="{{ $fc }} font-mono @if(!$isCreate) bg-gray-50 @endif @error('tank_code') border-red-500 @enderror"
               placeholder="กรอกรหัสถัง (อย่างน้อย 5 ตัวอักษร)"
               minlength="5"
               maxlength="50"
               @if($isCreate) required autocomplete="off" @else readonly tabindex="-1" aria-readonly="true" @endif>
        <p class="{{ $fh }}">
            @if($isCreate)
                กรอกรหัสประจำถังเอง — อย่างน้อย 5 ตัวอักษร ระบบจะสร้าง QR Code ให้เมื่อรหัสถูกต้อง
            @else
                รหัสถังไม่สามารถแก้ไขได้หลังสร้างแล้ว
            @endif
        </p>
        @error('tank_code')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="tank_name" class="{{ $fl }}">ชื่อถัง</label>
        <input type="text" id="tank_name" name="tank_name"
               value="{{ old('tank_name', $tank->tank_name ?? '') }}"
               class="{{ $fc }} @error('tank_name') border-red-500 @enderror"
               placeholder="เช่น ถังขยะติดเชื้อขนาดกลาง (ไม่บังคับ)">
        @error('tank_name')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2 rounded-lg border border-dashed border-gray-200 bg-slate-50/70 p-3.5 sm:p-4">
        <p class="{{ $fl }}">QR Code</p>
        <p class="{{ $fh }} !mt-0 mb-3">QR Code สร้างจากรหัสถังที่กรอก — สแกนแล้วได้รหัสถังทันที</p>
        <div id="qr-preview" class="hidden">
            <div class="inline-flex flex-col items-center rounded-lg border border-gray-200 bg-white p-3">
                <div id="qr-code-display"></div>
                <p id="qr-code-label" class="mt-2 max-w-full break-all text-center font-mono text-xs text-gray-700"></p>
                <p class="mt-1 text-center text-xs text-gray-500">ตัวอย่าง QR Code</p>
            </div>
        </div>
        <p id="qr-preview-empty" class="text-sm text-gray-500">กรอกรหัสถังอย่างน้อย 5 ตัวอักษรเพื่อดูตัวอย่าง QR Code</p>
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
        <label for="tank_weight" class="{{ $fl }}">
            น้ำหนักถังเปล่า (กก.) <span class="text-red-500">*</span>
        </label>
        <input type="number" id="tank_weight" name="tank_weight" min="0" step="0.01"
               value="{{ old('tank_weight', $tank->tank_weight ?? '') }}"
               class="{{ $fc }} @error('tank_weight') border-red-500 @enderror"
               placeholder="เช่น 12.5" required>
        @error('tank_weight')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="material" class="{{ $fl }}">วัสดุ</label>
        <div class="flex flex-col gap-2 sm:flex-row sm:items-start">
            <select id="material" name="material"
                    class="{{ $fc }} min-w-0 flex-1 @error('material') border-red-500 @enderror">
                <option value="">— ไม่ระบุ —</option>
                @foreach($tankMaterials as $materialName)
                    <option value="{{ $materialName }}" {{ (string) $selMaterial === (string) $materialName ? 'selected' : '' }}>
                        {{ $materialName }}
                    </option>
                @endforeach
            </select>
            <button type="button" id="btn_add_tank_material"
                    class="inline-flex shrink-0 items-center justify-center rounded-md border border-primary-300 bg-primary-50 px-3 py-2.5 text-sm font-medium text-primary-700 hover:bg-primary-100"
                    title="เพิ่มวัสดุใหม่">
                <i class="fas fa-plus mr-1.5"></i><span class="whitespace-nowrap">เพิ่มวัสดุ</span>
            </button>
        </div>
        @error('material')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="color" class="{{ $fl }}">
            สีถัง <span class="text-red-500">*</span>
        </label>
        <div class="flex flex-col gap-2 sm:flex-row sm:items-start">
            <select id="color" name="color"
                    class="{{ $fc }} min-w-0 flex-1 @error('color') border-red-500 @enderror" required>
                <option value="">เลือกสีถัง</option>
                @foreach($tankColors as $colorName)
                    <option value="{{ $colorName }}" {{ (string) $selColor === (string) $colorName ? 'selected' : '' }}>
                        {{ $colorName }}
                    </option>
                @endforeach
            </select>
            <button type="button" id="btn_add_tank_color"
                    class="inline-flex shrink-0 items-center justify-center rounded-md border border-primary-300 bg-primary-50 px-3 py-2.5 text-sm font-medium text-primary-700 hover:bg-primary-100"
                    title="เพิ่มสีถังใหม่">
                <i class="fas fa-plus mr-1.5"></i><span class="whitespace-nowrap">เพิ่มสี</span>
            </button>
        </div>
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
