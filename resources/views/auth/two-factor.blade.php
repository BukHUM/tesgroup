<x-layouts.app title="ความปลอดภัยบัญชี - TES Group">
<div class="p-6">
    <div class="tes-page-header mb-6">
        <h2 class="mb-2 text-2xl font-bold text-gray-900">ความปลอดภัยบัญชี</h2>
        <p class="text-gray-600">ยืนยันตัวตนสองขั้นตอนด้วยแอป Authenticator (เช่น Google Authenticator, Microsoft Authenticator)</p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</div>
    @endif
    @if($mustSetup)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
            ต้องเปิดยืนยันตัวตนสองขั้นตอนก่อนใช้เมนูอื่น — หมดวันผ่อนผันแล้ว
        </div>
    @elseif($shouldNudge && $graceEndsAt)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
            ผู้มีสิทธิ์ตั้งค่าระบบควรเปิดยืนยันตัวตนสองขั้นตอนภายใน {{ \App\Support\ThaiDate::short($graceEndsAt) }}
        </div>
    @endif

    @if(is_array($recoveryCodes) && $recoveryCodes !== [])
        <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 p-4">
            <p class="font-medium text-rose-950">รหัสกู้คืน (แสดงครั้งเดียว — คัดลอกเก็บไว้)</p>
            <ul class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm text-rose-900">
                @foreach($recoveryCodes as $code)
                    <li>{{ $code }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mx-auto max-w-2xl space-y-4">
        @if($enabled)
            <div class="rounded-lg border border-green-200 bg-white p-6 shadow-sm">
                <p class="font-medium text-green-800"><i class="fas fa-shield-halved mr-2" aria-hidden="true"></i>เปิดแล้ว</p>
                <p class="mt-1 text-sm text-gray-600">ตอนเข้าสู่ระบบต้องกรอกรหัสจากแอปทุกครั้ง</p>

                <form method="POST" action="{{ route('two-factor.recovery') }}" class="mt-6 space-y-3 border-t border-gray-100 pt-4">
                    @csrf
                    <p class="text-sm font-medium text-gray-800">สร้างรหัสกู้คืนชุดใหม่</p>
                    <input type="password" name="password" class="form-control max-w-sm" placeholder="รหัสผ่านปัจจุบัน" required>
                    @error('password')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm hover:bg-gray-50">สร้างชุดใหม่</button>
                </form>

                <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-6 space-y-3 border-t border-gray-100 pt-4">
                    @csrf
                    <p class="text-sm font-medium text-gray-800">ปิดยืนยันตัวตนสองขั้นตอน</p>
                    <input type="password" name="password" class="form-control max-w-sm" placeholder="รหัสผ่านปัจจุบัน" required>
                    <button type="submit" class="rounded-md bg-red-600 px-3 py-2 text-sm font-medium text-white hover:bg-red-700">ปิด</button>
                </form>
            </div>
        @elseif($enrollment)
            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                <p class="font-medium text-gray-900">1) สแกน QR ด้วยแอป Authenticator</p>
                @if($enrollment['qr_data_uri'] !== '')
                    <img src="{{ $enrollment['qr_data_uri'] }}" alt="QR สำหรับตั้งค่า MFA" class="mx-auto mt-4 h-48 w-48">
                @endif
                <p class="mt-4 text-sm text-gray-600">หรือใส่รหัสลับเอง:</p>
                <p class="mt-1 break-all font-mono text-sm font-semibold text-gray-900">{{ $enrollment['secret'] }}</p>

                <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-6 space-y-3">
                    @csrf
                    <label for="code" class="form-label">2) กรอกรหัส 6 หลักจากแอป</label>
                    <input type="text" name="code" id="code" inputmode="numeric" autocomplete="one-time-code"
                           class="form-control max-w-xs @error('code') form-control-invalid @enderror" required>
                    @error('code')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="rounded-md bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">ยืนยันแล้วเปิดใช้</button>
                </form>
            </div>
        @else
            <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                <p class="text-sm text-gray-600">ยังไม่ได้เปิดยืนยันตัวตนสองขั้นตอน</p>
                <form method="POST" action="{{ route('two-factor.start') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="rounded-md bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                        เริ่มตั้งค่า
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>
</x-layouts.app>
