<x-settings.maintenance-section
    title="เมนูและองค์ประกอบ (ทั้งระบบ)"
    description="สวิตช์ master — ปิดที่นี่แล้วทุกบทบาทจะไม่เห็น · ปรับรายละเอียดต่อบทบาทที่แท็บ «Home ตามบทบาท»"
    icon="fa-table-cells-large"
    icon-bg="bg-sky-100"
    icon-color="text-sky-600"
>
    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
        @foreach([
            'mobile_menu_collection_enabled' => ['รวมรายการเก็บขนมูลฝอย', 'fa-hospital', 'text-purple-600', 'bg-purple-100'],
            'mobile_menu_factory_enabled' => ['รายการส่งมูลฝอยโรงงานเผา', 'fa-industry', 'text-orange-600', 'bg-orange-100'],
            'mobile_menu_checkin_prepare_enabled' => ['สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ', 'fa-id-card', 'text-blue-600', 'bg-blue-100'],
            'mobile_menu_tank_change_enabled' => ['ร้องขอเปลี่ยนข้อมูลถัง', 'fa-pen-to-square', 'text-teal-600', 'bg-teal-100'],
            'mobile_menu_first_weight_enabled' => ['เก็บน้ำหนักถังครั้งแรก', 'fa-weight-scale', 'text-emerald-600', 'bg-emerald-100'],
        ] as $field => [$label, $icon, $iconColor, $iconBg])
            <label class="group flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 bg-white p-4 transition hover:border-primary-200 hover:shadow-sm">
                <input type="hidden" name="{{ $field }}" value="0">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $iconBg }}">
                    <i class="fas {{ $icon }} {{ $iconColor }}"></i>
                </div>
                <span class="min-w-0 flex-1 text-sm font-medium text-gray-900 leading-snug">{{ $label }}</span>
                <input type="checkbox"
                       name="{{ $field }}"
                       value="1"
                       class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                       @checked($checked($field))>
            </label>
        @endforeach
    </div>

    <div class="mt-6 border-t border-gray-200 pt-5">
        <p class="mb-3 text-xs font-medium uppercase tracking-wide text-gray-500">องค์ประกอบหน้าแรก</p>
        <label class="group flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 bg-white p-4 transition hover:border-primary-200 hover:shadow-sm">
            <input type="hidden" name="mobile_home_employee_profile_enabled" value="0">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-100">
                <i class="fas fa-id-badge text-indigo-600"></i>
            </div>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-medium text-gray-900 leading-snug">แสดงรายละเอียดพนักงาน</span>
                <span class="mt-0.5 block text-xs leading-relaxed text-gray-500">การ์ดรหัสพนักงาน ชื่อ ตำแหน่ง และสายงานบนหน้า Home</span>
            </span>
            <input type="checkbox"
                   name="mobile_home_employee_profile_enabled"
                   value="1"
                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                   @checked($checked('mobile_home_employee_profile_enabled'))>
        </label>
    </div>

    <p class="mt-4 text-xs text-gray-500">
        ตั้งค่า widget / เมนูแยกต่อบทบาท:
        <a href="{{ route('settings.mobile.index', ['tab' => 'home_roles']) }}" class="font-medium text-primary-600 hover:underline">แท็บ Home ตามบทบาท</a>
    </p>
</x-settings.maintenance-section>
