@php
    $inverter = $inverter ?? null;
    $isCreate = $inverter === null;
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fh = $fh ?? 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $suggestedQrCode = $suggestedQrCode ?? null;
    $qrValue = old('qr_code', $inverter->qr_code ?? $suggestedQrCode ?? '');
    $hasQr = filled($qrValue);
@endphp

<div>
    <p class="{{ $fh }} mb-3">
        @if($isCreate || ! filled($inverter->qr_code ?? null))
            สร้างรหัส QR อัตโนมัติ — รูปแบบ INV-YYMMDDXXXX · สแกนแล้วระบุเครื่องแปลงไฟได้ทันที
        @else
            รหัส QR ไม่สามารถแก้ไขได้หลังสร้างแล้ว
        @endif
    </p>
    <input type="text" id="qr_code" name="qr_code"
           value="{{ $qrValue }}"
           class="{{ $fc }} mb-3 w-full font-mono bg-gray-50 @error('qr_code') border-red-500 @enderror"
           placeholder="INV-YYMMDDXXXX" readonly tabindex="-1" aria-readonly="true">
    @error('qr_code')
        <p class="{{ $fe }}">{{ $message }}</p>
    @enderror
    <div id="qr-preview" class="{{ $hasQr ? '' : 'hidden' }}">
        <div class="inline-flex flex-col items-center rounded-lg border border-gray-200 bg-white p-3">
            <div id="qr-code-display"></div>
            <p id="qr-code-label" class="mt-2 max-w-full break-all text-center font-mono text-xs text-gray-700">{{ $qrValue }}</p>
        </div>
    </div>
</div>
