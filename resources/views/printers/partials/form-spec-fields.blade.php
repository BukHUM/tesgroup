@php
    $printer = $printer ?? null;
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fg = $fg ?? 'gap-3';
@endphp

<div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
    <div>
        <label for="print_speed" class="{{ $fl }}">ความเร็วในการพิมพ์</label>
        <input type="text" name="print_speed" id="print_speed"
               value="{{ old('print_speed', $printer->print_speed ?? '') }}"
               placeholder="เช่น 30 หน้า/นาที"
               class="{{ $fc }} @error('print_speed') border-red-500 @enderror">
        @error('print_speed')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="resolution" class="{{ $fl }}">ความละเอียด</label>
        <input type="text" name="resolution" id="resolution"
               value="{{ old('resolution', $printer->resolution ?? '') }}"
               placeholder="เช่น 1200 x 1200 dpi"
               class="{{ $fc }} @error('resolution') border-red-500 @enderror">
        @error('resolution')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="paper_size" class="{{ $fl }}">ขนาดกระดาษรองรับ</label>
        <input type="text" name="paper_size" id="paper_size"
               value="{{ old('paper_size', $printer->paper_size ?? '') }}"
               placeholder="เช่น A4, A3, Letter"
               class="{{ $fc }} @error('paper_size') border-red-500 @enderror">
        @error('paper_size')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="connectivity" class="{{ $fl }}">การเชื่อมต่อ</label>
        <select name="connectivity" id="connectivity" class="{{ $fc }} @error('connectivity') border-red-500 @enderror">
            <option value="">เลือกการเชื่อมต่อ</option>
            <option value="usb" {{ old('connectivity', $printer->connectivity ?? '') == 'usb' ? 'selected' : '' }}>USB</option>
            <option value="wifi" {{ old('connectivity', $printer->connectivity ?? '') == 'wifi' ? 'selected' : '' }}>WiFi</option>
            <option value="ethernet" {{ old('connectivity', $printer->connectivity ?? '') == 'ethernet' ? 'selected' : '' }}>Ethernet</option>
            <option value="bluetooth" {{ old('connectivity', $printer->connectivity ?? '') == 'bluetooth' ? 'selected' : '' }}>Bluetooth</option>
            <option value="multiple" {{ old('connectivity', $printer->connectivity ?? '') == 'multiple' ? 'selected' : '' }}>หลายแบบ</option>
        </select>
        @error('connectivity')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
