@php
    use App\Services\UserQrCodeGenerator;

    $user = $user ?? null;
    $isCreate = $user === null;
    $fc = $fc ?? 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm font-mono bg-gray-50';
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fh = $fh ?? 'mt-2 text-[11px] leading-relaxed text-gray-500';

    $storedQr = $isCreate ? '' : trim((string) ($user->qrcode ?? ''));
    $userCode = old('user_code', $isCreate ? '' : ($user->user_code ?? ''));
    $previewQr = $storedQr;
    if ($previewQr === '' && filled($userCode)) {
        try {
            $previewQr = (new UserQrCodeGenerator)->fromEmployeeCode((string) $userCode);
        } catch (\Throwable) {
            $previewQr = '';
        }
    }
    $hasQr = $previewQr !== '';
@endphp

<div id="employee-qr-fields-root" data-is-create="{{ $isCreate ? '1' : '0' }}">
    <p class="{{ $fh }} mb-3">
        @if($storedQr !== '')
            รหัสบัตร QR บันทึกแล้ว — ไม่สามารถแก้ในฟอร์ม (ใช้ «ออกบัตรใหม่» ที่หน้าแสดงข้อมูล)
        @elseif($isCreate)
            บันทึกแล้วระบบสร้างอัตโนมัติเป็น <strong>EMP-รหัสพนักงาน</strong> (ต้องกรอกรหัสพนักงานก่อน)
        @else
            ยังไม่มี QR — บันทึกรหัสพนักงานแล้วกด «สร้าง QR» ที่หน้าแสดงข้อมูล หรือบันทึกฟอร์ม (ถ้ามีรหัสแล้ว)
        @endif
    </p>

    <label for="employee_qrcode_display" class="{{ $fl }}">รหัสบัตร QR</label>
    <input type="text"
           id="employee_qrcode_display"
           value="{{ $storedQr !== '' ? $storedQr : $previewQr }}"
           class="{{ $fc }} mb-3 w-full"
           placeholder="EMP-รหัสพนักงาน"
           readonly
           tabindex="-1"
           aria-readonly="true">

    <div id="employee-qr-preview" class="{{ $hasQr ? '' : 'hidden' }}">
        <div class="inline-flex flex-col items-center rounded-lg border border-gray-200 bg-white p-3">
            <div id="employee-qr-code-display"></div>
            <p id="employee-qr-code-label" class="mt-2 max-w-full break-all text-center font-mono text-xs text-gray-700">{{ $previewQr }}</p>
        </div>
    </div>
    <p id="employee-qr-preview-hint" class="{{ $hasQr ? 'hidden' : '' }} {{ $fh }} mt-2">
        กรอกรหัสพนักงานด้านบนเพื่อดูตัวอย่าง QR ก่อนบันทึก
    </p>
</div>
