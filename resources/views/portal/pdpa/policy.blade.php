@extends('layouts.portal')

@section('title', 'นโยบายความเป็นส่วนตัว')

@section('content')
<div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
    <h1 class="text-lg font-semibold text-gray-900">นโยบายความเป็นส่วนตัว (PDPA)</h1>
    <p class="mt-1 text-xs text-gray-500">เวอร์ชัน {{ $version }}</p>

    @if($policyUrl)
        <p class="mt-4 text-sm text-gray-700">
            <a href="{{ $policyUrl }}" target="_blank" rel="noopener noreferrer" class="font-medium text-blue-700 hover:underline">
                เปิดนโยบายฉบับเต็ม <i class="fas fa-external-link-alt text-xs"></i>
            </a>
        </p>
    @endif

    <div class="prose prose-sm mt-4 max-w-none text-gray-700">
        <h2 class="text-sm font-semibold text-gray-900">ข้อมูลที่เก็บ</h2>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
            <li>ข้อมูลบัญชี LINE หรืออีเมลที่ Admin อนุมัติสำหรับเข้าพอร์ทัล</li>
            <li>ข้อมูลงานเก็บขนของโรงพยาบาลที่คุณมีสิทธิ์เข้าถึง (วันที่, สถานะ, ชื่อพนักงานที่เกี่ยวข้อง)</li>
            <li>คะแนนประเมินหลังเก็บขน (ถ้ามีการประเมิน)</li>
        </ul>

        <h2 class="mt-4 text-sm font-semibold text-gray-900">วัตถุประสงค์</h2>
        <p class="mt-2 text-sm">ให้ลูกค้าโรงพยาบาลติดตามสัญญาและรายการเก็บขนผ่านพอร์ทัล TES โดยไม่เปิดเผยข้อมูลภายในองค์กรที่ไม่จำเป็น</p>

        <h2 class="mt-4 text-sm font-semibold text-gray-900">ลิงก์ติดตาม / ประเมิน</h2>
        <p class="mt-2 text-sm">ลิงก์ชั่วคราวใน LINE (ติดตามรถ / ประเมิน) มีอายุจำกัดตามการตั้งค่าระบบ และไม่ถูกจัดทำดัชนีโดย search engine</p>

        <h2 class="mt-4 text-sm font-semibold text-gray-900">สิทธิ์ของท่าน</h2>
        <p class="mt-2 text-sm">สามารถขอให้ปิดการแจ้ง LINE หรือยกเลิกสิทธิ์พอร์ทัลได้ผ่านผู้ดูแลระบบ TES</p>
    </div>

    <p class="mt-6 text-center">
        <a href="{{ route('portal.login') }}" class="text-sm text-blue-700 hover:underline">กลับหน้าเข้าสู่ระบบ</a>
    </p>
</div>
@endsection
