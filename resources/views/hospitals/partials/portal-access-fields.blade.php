@php
    $hospitalId = $hospital->id ?? null;
@endphp
<div id="portal-access-panel" class="space-y-4" data-hospital-id="{{ $hospitalId }}"
     data-index-url="{{ $hospitalId ? route('hospitals.portal-access.index', $hospital) : '' }}"
     data-store-url="{{ $hospitalId ? route('hospitals.portal-access.store', $hospital) : '' }}"
     data-base-url="{{ $hospitalId ? url('hospitals/'.$hospitalId.'/portal-access') : '' }}">
    <p class="text-sm text-gray-600">
        สำหรับทีมหลังบ้านที่<strong>ไม่ได้ผูก LINE</strong> แต่ต้องเข้าพอร์ทัลด้วยอีเมลและรหัสผ่าน ·
        <span class="text-gray-500">ไม่บังคับ</span>
        ·
        <a href="{{ route('portal.login') }}"
           target="_blank"
           rel="noopener noreferrer"
           class="inline-flex items-center gap-1 text-primary-600 hover:underline font-medium">
            เปิดพอร์ทัลลูกค้า
            <i class="fas fa-external-link-alt text-[10px]" aria-hidden="true"></i>
        </a>
    </p>

    @if(!$hospitalId)
        <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
            บันทึกโรงพยาบาลก่อน จึงเพิ่มสิทธิ์พอร์ทัล Web ได้
        </p>
    @else
        <div id="portal-access-form" class="rounded-lg border border-gray-200 bg-gray-50/80 p-4 space-y-3">
            <p class="text-sm font-medium text-gray-800">เพิ่มสิทธิ์ Web <span class="font-normal text-gray-500">(กรอกเมื่อต้องการเพิ่มเท่านั้น)</span></p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="{{ $flSm ?? 'block text-xs font-medium text-gray-700 mb-1' }}">อีเมล</label>
                    <input type="email" name="portal_email" id="portal_email"
                           class="{{ $fc }} text-sm" autocomplete="off">
                </div>
                <div>
                    <label class="{{ $flSm ?? 'block text-xs font-medium text-gray-700 mb-1' }}">รหัสผ่าน (อย่างน้อย 8 ตัว)</label>
                    <input type="password" name="portal_password" id="portal_password" minlength="8"
                           class="{{ $fc }} text-sm" autocomplete="new-password">
                </div>
            </div>
            <div>
                <label class="{{ $flSm ?? 'block text-xs font-medium text-gray-700 mb-1' }}">ชื่อแสดง (ไม่บังคับ)</label>
                <input type="text" name="portal_display_name" id="portal_display_name" maxlength="120"
                       class="{{ $fc }} text-sm">
            </div>
            <button type="button" id="portal-access-submit-btn" class="inline-flex items-center rounded-lg bg-primary-600 px-3 py-1.5 text-sm text-white hover:bg-primary-700">
                <i class="fas fa-plus mr-1"></i> เพิ่มสิทธิ์
            </button>
        </div>

        <div id="portal-access-list" class="text-sm text-gray-500">กำลังโหลด...</div>
    @endif
</div>
