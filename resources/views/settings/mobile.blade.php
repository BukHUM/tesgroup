@extends('layouts.app')

@section('title', 'ตั้งค่าแอปมือถือ - TES Group')

@section('content')
@php
    $checked = static function (string $key) use ($values): bool {
        $v = $values[$key] ?? '0';
        return in_array((string) $v, ['1', 'true', 'yes'], true);
    };
@endphp
<div class="p-6 max-w-3xl">
    <div class="tes-page-header mb-6">
        <a href="{{ route('settings.index') }}" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 mb-3">
            <i class="fas fa-arrow-left mr-2 text-xs"></i>กลับไปตั้งค่าระบบ
        </a>
        <h2 class="text-2xl font-bold text-gray-900 mb-2">ตั้งค่าแอปมือถือ</h2>
        <p class="text-gray-600">Remote config สำหรับ WTMS Mobile — แอปดึงจาก <code class="text-sm bg-gray-100 px-1 rounded">GET /api/mobile/config</code> หลัง login</p>
        <p class="text-xs text-gray-500 mt-2">Config version: <strong>{{ $values['mobile_config_version'] ?? 1 }}</strong></p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-900">
        <i class="fas fa-shield-check mr-1"></i>
        การ bypass โหมดทดสอบ enforce ฝั่ง server แล้วสำหรับเช็คอินหน้างาน — การเปลี่ยนแปลงจะมีผลหลังแอป refresh config
    </div>

    <form method="POST" action="{{ route('settings.mobile.update') }}" class="space-y-6">
        @csrf

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900">โหมดทดสอบ / ฝึกอบรม</h3>
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="hidden" name="mobile_demo_mode_enabled" value="0">
                <input type="checkbox" name="mobile_demo_mode_enabled" value="1" class="mt-1 rounded border-gray-300 text-primary-600"
                    @checked($checked('mobile_demo_mode_enabled'))>
                <span>
                    <span class="font-medium text-gray-900">เปิดโหมดทดสอบ (global)</span>
                    <span class="block text-sm text-gray-500">เมื่อเปิด — ใช้ตัวเลือก bypass ด้านล่าง (Admin ยัง bypass ได้เสมอ)</span>
                </span>
            </label>

            <div class="pl-6 space-y-3 border-l-2 border-primary-100">
                @foreach([
                    'mobile_demo_bypass_gps' => 'ข้ามบังคับ GPS',
                    'mobile_demo_bypass_proximity' => 'ข้ามตรวจระยะห่างจาก รพ.',
                    'mobile_demo_bypass_checkin_gate' => 'ข้ามล็อกเมนูเมื่อไม่เช็คอิน',
                    'mobile_demo_bypass_work_route_scope' => 'เห็นรายการ รพ. ทุกสายงาน',
                ] as $field => $label)
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="hidden" name="{{ $field }}" value="0">
                        <input type="checkbox" name="{{ $field }}" value="1" class="rounded border-gray-300 text-primary-600"
                            @checked($checked($field))>
                        <span class="text-sm text-gray-800">{{ $label }}</span>
                    </label>
                @endforeach
            </div>

            <label class="flex items-start gap-3 cursor-pointer pt-2">
                <input type="hidden" name="mobile_show_environment_banner" value="0">
                <input type="checkbox" name="mobile_show_environment_banner" value="1" class="mt-1 rounded border-gray-300 text-primary-600"
                    @checked($checked('mobile_show_environment_banner'))>
                <span>
                    <span class="font-medium text-gray-900">แสดง banner บนแอป</span>
                    <span class="block text-sm text-gray-500">เมื่อเปิดโหมดทดสอบ หรือเปิดตัวเลือกนี้</span>
                </span>
            </label>
            <div>
                <label for="mobile_environment_banner_text" class="block text-sm font-medium text-gray-700 mb-1">ข้อความ banner</label>
                <input type="text" id="mobile_environment_banner_text" name="mobile_environment_banner_text"
                    value="{{ old('mobile_environment_banner_text', $values['mobile_environment_banner_text'] ?? 'โหมดทดสอบ') }}"
                    maxlength="120"
                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900">กฎการทำงานภาคสนาม</h3>
            <p class="text-sm text-gray-500">ใช้กับพนักงานทั่วไปเมื่อไม่ได้ bypass</p>

            <label class="flex items-center gap-3 cursor-pointer">
                <input type="hidden" name="mobile_require_gps" value="0">
                <input type="checkbox" name="mobile_require_gps" value="1" class="rounded border-gray-300 text-primary-600"
                    @checked($checked('mobile_require_gps'))>
                <span class="text-sm text-gray-800">บังคับเปิด GPS ก่อนใช้งาน</span>
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="mobile_hospital_checkin_radius_km" class="block text-sm font-medium text-gray-700 mb-1">รัศมีเช็คอิน รพ. (กม.)</label>
                    <input type="number" step="0.1" min="0.1" max="50" id="mobile_hospital_checkin_radius_km"
                        name="mobile_hospital_checkin_radius_km"
                        value="{{ old('mobile_hospital_checkin_radius_km', $values['mobile_hospital_checkin_radius_km'] ?? '1.0') }}"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                </div>
                <div>
                    <label for="mobile_checkin_stale_hours" class="block text-sm font-medium text-gray-700 mb-1">ชั่วโมงไม่เช็คอิน → ล็อกเมนู</label>
                    <input type="number" min="1" max="168" id="mobile_checkin_stale_hours"
                        name="mobile_checkin_stale_hours"
                        value="{{ old('mobile_checkin_stale_hours', $values['mobile_checkin_stale_hours'] ?? '15') }}"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900">ปิดปรับปรุงแอป</h3>
            <p class="text-sm text-gray-500">บล็อกการ login มือถือทั้งหมดเมื่อเปิด — แอปแสดงข้อความก่อน login</p>

            <label class="flex items-start gap-3 cursor-pointer">
                <input type="hidden" name="mobile_maintenance_enabled" value="0">
                <input type="checkbox" name="mobile_maintenance_enabled" value="1" class="mt-1 rounded border-gray-300 text-red-600"
                    @checked($checked('mobile_maintenance_enabled'))>
                <span>
                    <span class="font-medium text-gray-900">เปิดโหมดปิดปรับปรุง</span>
                    <span class="block text-sm text-gray-500">ผู้ใช้จะ login ไม่ได้จนกว่าจะปิด</span>
                </span>
            </label>
            <div>
                <label for="mobile_maintenance_message" class="block text-sm font-medium text-gray-700 mb-1">ข้อความแจ้งผู้ใช้</label>
                <textarea id="mobile_maintenance_message" name="mobile_maintenance_message" rows="2" maxlength="500"
                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500">{{ old('mobile_maintenance_message', $values['mobile_maintenance_message'] ?? '') }}</textarea>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 space-y-4">
            <h3 class="text-lg font-semibold text-gray-900">เมนูหน้าแรกแอป</h3>
            <p class="text-sm text-gray-500">ซ่อนเมนูที่ไม่ต้องการให้พนักงานเห็น (Admin ยังเห็นตาม config ปกติ)</p>

            @foreach([
                'mobile_menu_collection_enabled' => 'รวมรายการเก็บขนมูลฝอย',
                'mobile_menu_factory_enabled' => 'รายการส่งมูลฝอยโรงงานเผา',
                'mobile_menu_checkin_prepare_enabled' => 'สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ',
                'mobile_menu_tank_change_enabled' => 'ร้องขอเปลี่ยนข้อมูลถัง',
                'mobile_menu_first_weight_enabled' => 'เก็บน้ำหนักถังครั้งแรก',
            ] as $field => $label)
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="hidden" name="{{ $field }}" value="0">
                    <input type="checkbox" name="{{ $field }}" value="1" class="rounded border-gray-300 text-primary-600"
                        @checked($checked($field))>
                    <span class="text-sm text-gray-800">{{ $label }}</span>
                </label>
            @endforeach
        </div>

        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center px-5 py-2.5 bg-primary-600 text-white rounded-lg hover:bg-primary-700 font-medium">
                <i class="fas fa-save mr-2"></i>บันทึก
            </button>
        </div>
    </form>
</div>
@endsection
