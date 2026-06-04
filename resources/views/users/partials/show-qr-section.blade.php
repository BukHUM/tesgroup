@php
    $qrcode = trim((string) ($user->qrcode ?? ''));
    $hasQr = $qrcode !== '';
@endphp

@component('hospitals.partials.form-section', [
    'id' => 'section-employee-qr',
    'title' => 'บัตร QR พนักงาน',
    'icon' => 'fas fa-qrcode',
    'iconClass' => 'text-indigo-600',
    'tone' => 'line',
])
    @if($hasQr)
        <div class="flex flex-col items-center">
            <div id="employeeShowQrDisplay" class="flex items-center justify-center rounded-xl border border-gray-100 bg-slate-50/80 p-4"></div>
            <p class="mt-3 w-full break-all text-center font-mono text-sm font-medium text-gray-900">{{ $qrcode }}</p>
            <p class="mt-1 text-xs text-gray-500 text-center">สแกนด้วยแอปมือถือเพื่อยืนยันตัวตนบนรายการเก็บขน</p>
        </div>
    @else
        <p class="text-sm text-gray-600">
            @if(filled($user->user_code))
                ยังไม่มีรหัสบัตร QR — กดสร้างด้านล่าง (รูปแบบ EMP-{{ strtoupper(preg_replace('/\s+/', '', (string) $user->user_code)) }})
            @else
                ต้องระบุ <strong>รหัสพนักงาน</strong> ในแก้ไขข้อมูลก่อนสร้าง QR
            @endif
        </p>
    @endif

    @if($canManage)
        <div class="mt-4 flex flex-wrap gap-2 justify-center">
            @if($hasQr)
                <button type="button"
                        class="inline-flex items-center rounded-md bg-primary-600 px-3 py-2 text-sm font-medium text-white hover:bg-primary-700"
                        onclick="showEmployeeQRCodeModal(@js($qrcode), @js($user->display_name))">
                    <i class="fas fa-expand mr-1.5"></i>ดู QR
                </button>
                <button type="button"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        onclick="printEmployeeQRCode(@js($qrcode), @js($user->display_name))">
                    <i class="fas fa-print mr-1.5"></i>พิมพ์
                </button>
                <button type="button"
                        class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-medium text-amber-900 hover:bg-amber-100"
                        data-user-rotate-qr
                        data-url="{{ route('users.rotate-qr', $user) }}">
                    <i class="fas fa-sync-alt mr-1.5"></i>ออกบัตรใหม่
                </button>
            @elseif(filled($user->user_code))
                <button type="button"
                        class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                        data-user-generate-qr
                        data-url="{{ route('users.generate-qr', $user) }}">
                    <i class="fas fa-qrcode mr-1.5"></i>สร้าง QR Code
                </button>
            @endif
        </div>
    @endif
@endcomponent
