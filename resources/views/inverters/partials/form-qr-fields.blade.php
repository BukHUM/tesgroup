@php
    $existingQr = old('qr_code', optional($inverter ?? null)->qr_code ?? '');
@endphp
<div class="md:col-span-2 pt-4 border-t border-gray-100">
    <label for="qr_code" class="block text-sm font-medium text-gray-700 mb-2">
        QR Code
    </label>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-start">
        <input type="text"
               name="qr_code"
               id="qr_code"
               value="{{ $existingQr }}"
               readonly
               class="w-full min-w-0 flex-1 rounded-lg border border-gray-300 bg-gray-50 px-4 py-2 font-mono text-sm text-gray-800 focus:outline-none focus:ring-1 focus:ring-blue-500 @error('qr_code') border-red-500 @enderror"
               placeholder="กด Generate QR Code เพื่อสร้างรหัส">
        @if(!$existingQr)
            <button type="button"
                    id="btn_generate_inverter_qr"
                    class="inline-flex shrink-0 items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-700 transition-colors">
                <i class="fas fa-qrcode mr-2"></i>Generate QR Code
            </button>
        @endif
    </div>
    @error('qr_code')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
    <p class="text-xs text-gray-500 mt-1">
        @if($existingQr)
            บันทึกฟอร์มเพื่อเก็บรหัส QR — สแกนได้จากรูปด้านล่าง
        @else
            กรอกหมายเลขซีเรียลก่อน แล้วกด Generate QR Code
        @endif
    </p>
    <div id="inverter-qr-preview" class="mt-4 {{ $existingQr ? '' : 'hidden' }}">
        <div class="inline-block rounded-lg border border-gray-200 bg-gray-50 p-4">
            <div id="inverter-qr-code-display"></div>
            <p id="inverter-qr-code-label" class="mt-2 text-center text-xs text-gray-500 font-mono"></p>
        </div>
    </div>
</div>
