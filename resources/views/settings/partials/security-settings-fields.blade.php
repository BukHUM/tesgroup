@php
    $s = $report['settings'];
@endphp

<form method="POST" action="{{ route('settings.security.update') }}" class="space-y-4">
    @csrf

    <x-ui.panel key="settings.security.lockout" title="ล็อกอินผิดหลายครั้ง"
                description="ผิดครบแล้วพักชั่วคราว — กันเดารหัสผ่าน"
                :open="($openPanel ?? null) === 'lockout'"
                :fields="['max_login_attempts', 'lockout_minutes']">
        <x-ui.hint>
            <x-slot:why>กันเดารหัสผ่าน — ผิดครบจำนวนที่ตั้งไว้ ระบบจะพักบัญชีชั่วคราว (แยกจากตัวจำกัดความถี่ต่อนาที)</x-slot:why>
            <ol>
                <li>ตั้งว่าผิดได้กี่ครั้ง (แนะนำ 5)</li>
                <li>ตั้งว่าพักกี่นาที (แนะนำ 15)</li>
                <li>บันทึกแล้วลองใส่รหัสผิดบนบัญชีทดสอบ</li>
            </ol>
        </x-ui.hint>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-ui.input
                name="max_login_attempts"
                label="ผิดได้กี่ครั้ง"
                type="number"
                :value="old('max_login_attempts', $s['max_login_attempts'])"
                min="3"
                max="20"
                required
            />
            <x-ui.input
                name="lockout_minutes"
                label="พักกี่นาที"
                type="number"
                :value="old('lockout_minutes', $s['lockout_minutes'])"
                min="1"
                max="1440"
                required
            />
        </div>
    </x-ui.panel>

    <x-ui.panel key="settings.security.session" title="ค้างอยู่ในระบบ"
                description="เข้าสู่ระบบแล้วอยู่ได้นานแค่ไหน"
                :open="($openPanel ?? null) === 'session'"
                :fields="['session_timeout_minutes']">
        <x-ui.hint>
            <x-slot:why>กำหนดว่าเข้าสู่ระบบแล้วค้างได้นานกี่นาที — ครบเวลาต้องล็อกอินใหม่</x-slot:why>
        </x-ui.hint>

        <div class="mt-4 max-w-xs">
            <x-ui.input
                name="session_timeout_minutes"
                label="ค้างได้นาน (นาที)"
                type="number"
                :value="old('session_timeout_minutes', $s['session_timeout_minutes'])"
                hint="อย่างน้อย 15 นาที ไม่เกิน 480 นาที (8 ชั่วโมง)"
                min="15"
                max="480"
                required
            />
        </div>
    </x-ui.panel>

    <x-ui.panel key="settings.security.notifications" title="แจ้งเตือนเมื่อเข้าสู่ระบบ"
                description="เก็บค่าไว้ก่อน — เปิดใช้จริงเมื่อตั้งช่องทางแจ้งเตือนครบ"
                :open="($openPanel ?? null) === 'notifications'"
                :fields="['login_notifications']">
        <label class="mt-2 inline-flex items-center gap-2 text-sm text-ink-800">
            <input type="hidden" name="login_notifications" value="0">
            <input type="checkbox" name="login_notifications" value="1" class="rounded border-line-strong text-brand-600 focus:ring-brand-600/30"
                   @checked(old('login_notifications', $s['login_notifications']))>
            เปิดแจ้งเตือนเมื่อมีคนเข้าสู่ระบบ
        </label>
    </x-ui.panel>

    <x-ui.panel key="settings.security.mfa" title="ยืนยันตัวตนสองขั้นตอน (MFA)"
                description="บังคับผู้มีสิทธิ์ตั้งค่าระบบให้เปิด MFA เมื่อหมดวันผ่อนผัน"
                :open="($openPanel ?? null) === 'mfa'"
                :fields="['mfa_enforce_mode', 'mfa_grace_days']">
        <x-ui.hint>
            <x-slot:why>กันบัญชีผู้ดูแลถูกล็อกอินด้วยรหัสผ่านอย่างเดียว — ต้องมีรหัสจากแอป Authenticator ด้วย</x-slot:why>
            <ol>
                <li>เมื่อพร้อม ให้เลือก «บังคับผู้มีสิทธิ์ตั้งค่าระบบ»</li>
                <li>ตั้งวันผ่อนผันให้ทีมเปิด MFA ให้ครบ</li>
                <li>แต่ละคนไปที่เมนูผู้ใช้ → ความปลอดภัยบัญชี</li>
            </ol>
        </x-ui.hint>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <label for="mfa_enforce_mode" class="form-label">การบังคับใช้</label>
                <select name="mfa_enforce_mode" id="mfa_enforce_mode" class="form-control @error('mfa_enforce_mode') form-control-invalid @enderror" required>
                    <option value="off" @selected(old('mfa_enforce_mode', $s['mfa_enforce_mode'] ?? 'off') === 'off')>ปิด (ใครจะเปิดก็ได้)</option>
                    <option value="admins" @selected(old('mfa_enforce_mode', $s['mfa_enforce_mode'] ?? 'off') === 'admins')>บังคับผู้มีสิทธิ์ตั้งค่าระบบ</option>
                </select>
                @error('mfa_enforce_mode')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
            <x-ui.input
                name="mfa_grace_days"
                label="ผ่อนผันกี่วัน หลังเปิดบังคับ"
                type="number"
                :value="old('mfa_grace_days', $s['mfa_grace_days'] ?? 14)"
                min="0"
                max="90"
                required
            />
        </div>
    </x-ui.panel>

    <div class="flex justify-end">
        <button type="submit" class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600/40">
            <i class="fas fa-save mr-2" aria-hidden="true"></i>บันทึก
        </button>
    </div>
</form>
