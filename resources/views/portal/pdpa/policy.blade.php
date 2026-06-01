@extends('layouts.portal')

@section('title', 'นโยบายความเป็นส่วนตัว')

@section('content')
<div class="tes-portal-auth-card">
    <div class="tes-portal-auth-card__head !pb-3">
        <img src="{{ asset('logo-removebg-preview.png') }}" alt="TES Group" width="88" height="36">
        <h1 class="text-lg font-semibold">นโยบายความเป็นส่วนตัว (PDPA)</h1>
        <p class="mt-1 text-xs opacity-80">เวอร์ชัน {{ $version }}</p>
    </div>
    <div class="tes-portal-auth-card__body text-sm text-gray-700">
        @if($policyUrl)
            <p class="mb-4">
                <a href="{{ $policyUrl }}" target="_blank" rel="noopener noreferrer" class="font-medium text-primary-600 hover:underline">
                    เปิดนโยบายฉบับเต็ม <i class="fas fa-external-link-alt text-xs"></i>
                </a>
            </p>
        @endif

        <h2 class="font-semibold text-gray-900">ข้อมูลที่เก็บ</h2>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li>ข้อมูลบัญชี LINE ที่ Admin อนุมัติสำหรับเข้าพอร์ทัล</li>
            <li>ข้อมูลงานเก็บขนของโรงพยาบาลที่คุณมีสิทธิ์เข้าถึง (วันที่, สถานะ, ชื่อพนักงานที่เกี่ยวข้อง)</li>
            <li>คะแนนประเมินหลังเก็บขน (ถ้ามีการประเมิน)</li>
        </ul>

        <h2 class="mt-4 font-semibold text-gray-900">วัตถุประสงค์</h2>
        <p class="mt-2">ให้ลูกค้าโรงพยาบาลติดตามสัญญาและรายการเก็บขนผ่านพอร์ทัล TES โดยไม่เปิดเผยข้อมูลภายในองค์กรที่ไม่จำเป็น</p>

        <h2 class="mt-4 font-semibold text-gray-900">ลิงก์ติดตาม / ประเมิน</h2>
        <p class="mt-2">ลิงก์ชั่วคราวใน LINE (ติดตามรถ / ประเมิน) มีอายุจำกัดตามการตั้งค่าระบบ และไม่ถูกจัดทำดัชนีโดย search engine</p>

        <h2 class="mt-4 font-semibold text-gray-900">สิทธิ์ของท่าน</h2>
        <p class="mt-2">สามารถขอให้ปิดการแจ้ง LINE หรือยกเลิกสิทธิ์พอร์ทัลได้ผ่านผู้ดูแลระบบ TES</p>

        <p class="mt-6 text-center border-t border-gray-100 pt-4">
            <a href="{{ route('portal.login') }}" class="text-sm text-primary-600 hover:underline">กลับหน้าเข้าสู่ระบบ</a>
        </p>
    </div>
</div>
@endsection
