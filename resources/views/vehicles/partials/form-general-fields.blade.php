@php
    $car = $car ?? null;
    extract(\App\Support\EquipmentFormFieldClasses::tokens(), EXTR_SKIP);
@endphp

<div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
    <div>
        <label for="car_no" class="{{ $fl }}">
            ป้ายทะเบียน <span class="text-red-500">*</span>
        </label>
        <input type="text" id="car_no" name="car_no"
               value="{{ old('car_no', $car->car_no ?? '') }}"
               class="{{ $fc }} @error('car_no') border-red-500 @enderror"
               placeholder="ป้ายทะเบียนรถ" required>
        @error('car_no')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    @if(\App\Support\SchemaCache::hasColumn('tb_car', 'vehicle_kind'))
    <div>
        <label for="vehicle_kind" class="{{ $fl }}">ชนิดรถ</label>
        <select id="vehicle_kind" name="vehicle_kind" class="{{ $fc }} @error('vehicle_kind') border-red-500 @enderror">
            @foreach(\App\Enums\VehicleKind::cases() as $kind)
                <option value="{{ $kind->value }}" @selected(old('vehicle_kind', $car->vehicle_kind ?? 'truck') === $kind->value)>{{ $kind->label() }}</option>
            @endforeach
        </select>
        @error('vehicle_kind')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
    @endif

    <div>
        <label for="brand" class="{{ $fl }}">ยี่ห้อรถ</label>
        <input type="text" id="brand" name="brand"
               value="{{ old('brand', $car->brand ?? '') }}"
               class="{{ $fc }} @error('brand') border-red-500 @enderror"
               placeholder="เช่น Toyota, Isuzu">
        @error('brand')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="model" class="{{ $fl }}">รุ่นรถ</label>
        <input type="text" id="model" name="model"
               value="{{ old('model', $car->model ?? '') }}"
               class="{{ $fc }} @error('model') border-red-500 @enderror"
               placeholder="เช่น Hilux, D-Max">
        @error('model')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="gen_lot" class="{{ $fl }}">รุ่น/ล็อต</label>
        <input type="text" id="gen_lot" name="gen_lot"
               value="{{ old('gen_lot', $car->gen_lot ?? '') }}"
               class="{{ $fc }} @error('gen_lot') border-red-500 @enderror"
               placeholder="รุ่นหรือล็อตรถ">
        @error('gen_lot')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="mile_number" class="{{ $fl }}">ไมล์</label>
        <input type="number" id="mile_number" name="mile_number" min="0"
               value="{{ old('mile_number', $car->mile_number ?? '') }}"
               class="{{ $fc }} @error('mile_number') border-red-500 @enderror"
               placeholder="จำนวนไมล์">
        @error('mile_number')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="buy_id" class="{{ $fl }}">รหัสซื้อ</label>
        <input type="number" id="buy_id" name="buy_id" min="0"
               value="{{ old('buy_id', $car->buy_id ?? '') }}"
               class="{{ $fc }} @error('buy_id') border-red-500 @enderror"
               placeholder="รหัสการซื้อ">
        @error('buy_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="inactive" class="{{ $fl }}">
            สถานะ <span class="text-red-500">*</span>
        </label>
        <select id="inactive" name="inactive"
                class="{{ $fc }} @error('inactive') border-red-500 @enderror" required>
            <option value="0" {{ (string) old('inactive', $car->inactive ?? 0) === '0' ? 'selected' : '' }}>ใช้งาน</option>
            <option value="1" {{ (string) old('inactive', $car->inactive ?? '') === '1' ? 'selected' : '' }}>หยุดใช้งาน</option>
        </select>
        @error('inactive')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2 rounded-lg border border-dashed border-gray-200 bg-slate-50/70 p-3.5 sm:p-4">
        <label for="qrcode" class="{{ $fl }}">QR Code</label>
        <p class="{{ $fh }} !mt-0 mb-3">สร้าง QR จากป้ายทะเบียน — กดปุ่มสร้างหรือแก้ไขป้ายทะเบียนเพื่ออัปเดต</p>
        <div class="flex flex-col gap-2 sm:flex-row sm:items-start">
            <input type="text" id="qrcode" name="qrcode" readonly
                   value="{{ old('qrcode', $car->qrcode ?? '') }}"
                   class="{{ $fc }} min-w-0 flex-1 font-mono bg-gray-50 @error('qrcode') border-red-500 @enderror"
                   placeholder="ยังไม่มี QR Code">
            <button type="button" id="btn-generate-vehicle-qr"
                    class="inline-flex shrink-0 items-center justify-center rounded-lg border border-primary-300 bg-primary-50 px-4 py-2.5 text-sm font-medium text-primary-700 transition-colors hover:bg-primary-100">
                <i class="fas fa-sync-alt mr-1.5"></i>สร้าง QR
            </button>
        </div>
        @error('qrcode')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
        <div id="qr-preview" class="mt-4 hidden">
            <div class="inline-flex flex-col items-center rounded-lg border border-gray-200 bg-white p-3">
                <div id="qr-code-display"></div>
                <p id="qr-code-label" class="mt-2 max-w-full break-all text-center font-mono text-xs text-gray-700"></p>
                <p class="mt-1 text-center text-xs text-gray-500">ตัวอย่าง QR Code</p>
            </div>
        </div>
        <p id="qr-preview-empty" class="mt-3 text-sm text-gray-500">ยังไม่มีตัวอย่าง QR — กดสร้าง QR หรือกรอกป้ายทะเบียน</p>
    </div>
</div>
