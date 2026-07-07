@php
    $fc = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-1.5 block text-sm font-medium text-gray-700';
    $fh = 'mt-1 text-xs leading-relaxed text-gray-500';
@endphp

<x-settings.toggle-row
    name="mobile_maintenance_enabled"
    label="เปิดโหมดปิดปรับปรุงแอป"
    hint="ผู้ใช้จะ login ไม่ได้จนกว่าจะปิด"
    hint-in-details
    :checked="$checked('mobile_maintenance_enabled')"
    accent="danger"
/>
<div>
    <label for="mobile_maintenance_message" class="{{ $fl }}">ข้อความแจ้งผู้ใช้</label>
    <textarea id="mobile_maintenance_message"
              name="mobile_maintenance_message"
              rows="3"
              maxlength="500"
              class="{{ $fc }} min-h-[5.5rem]"
              placeholder="ระบบปิดปรับปรุงชั่วคราว กรุณาลองใหม่ภายหลัง">{{ old('mobile_maintenance_message', $values['mobile_maintenance_message'] ?? '') }}</textarea>
    <p class="{{ $fh }}">สูงสุด 500 ตัวอักษร · แสดงบนหน้า login แอป</p>
</div>

<x-settings.toggle-row
    name="mobile_login_emergency_enabled"
    label="แสดงเมนู「ทำรายการฉุกเฉิน」บนหน้า login"
    hint="ปิดแล้วผู้ใช้จะไม่เห็นปุ่มทำรายการฉุกเฉินก่อนเข้าสู่ระบบ (ไม่กระทบเมนูหลัง login)"
    hint-in-details
    :checked="$checked('mobile_login_emergency_enabled')"
    accent="warning"
/>
