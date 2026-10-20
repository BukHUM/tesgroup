@php
    $globalMenuItems = [
        'mobile_menu_checkin_prepare_enabled' => ['สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ', 'fa-id-card', 'text-blue-600', 'bg-blue-100', 'checkin_prepare'],
        'mobile_menu_collection_enabled' => ['รวมรายการเก็บขนมูลฝอย', 'fa-hospital', 'text-purple-600', 'bg-purple-100', 'collection'],
        'mobile_menu_factory_enabled' => ['รายการส่งมูลฝอยโรงงานเผา', 'fa-industry', 'text-orange-600', 'bg-orange-100', 'factory'],
        'mobile_menu_factory_visit_enabled' => ['รายการที่โรงกำจัด', 'fa-industry', 'text-rose-600', 'bg-rose-100', 'factory_visit'],
        'mobile_menu_transfer_hub_enabled' => ['คิวศูนย์พัก / ถ่ายขึ้นทบ.', 'fa-warehouse', 'text-violet-600', 'bg-violet-100', 'transfer_hub'],
        'mobile_menu_transfer_haul_enabled' => ['เที่ยวส่งต่อ (ทีมลาก)', 'fa-truck', 'text-sky-600', 'bg-sky-100', 'transfer_haul'],
        'mobile_menu_tank_change_enabled' => ['ร้องขอเปลี่ยนข้อมูลถัง', 'fa-pen-to-square', 'text-teal-600', 'bg-teal-100', 'tank_change'],
        'mobile_menu_first_weight_enabled' => ['เก็บน้ำหนักถังครั้งแรก', 'fa-weight-scale', 'text-emerald-600', 'bg-emerald-100', 'first_weight'],
        'mobile_menu_end_of_day_enabled' => ['ปิดงาน / คืนอุปกรณ์', 'fa-moon', 'text-indigo-600', 'bg-indigo-100', 'end_of_day'],
    ];

    $menuKeyToGlobal = collect($globalMenuItems)->mapWithKeys(fn ($meta, $field) => [$meta[4] => $field])->all();

    $anchorSections = [
        ['id' => 'home-global-menus', 'label' => 'เมนูทั้งระบบ', 'icon' => 'fa-table-cells-large'],
        ['id' => 'home-by-role', 'label' => 'Home ต่อบทบาท', 'icon' => 'fa-users-gear'],
    ];
@endphp

<x-settings.mobile-settings-tab-layout
    :anchor-sections="$anchorSections"
    nav-id="mobile-settings-home-nav"
    storage-key="tes.mobile-settings.home.sections"
    aside-label="เมนูย่อยหน้าแรกและเมนู"
    banner="ชั้นที่ 1 = master เปิด/ปิดทั้งองค์กร · ชั้นที่ 2 = ปรับ widget และเมนูต่อบทบาท (แสดงได้เฉพาะเมนูที่เปิดในชั้น 1)"
    banner-class="border-sky-100 bg-sky-50 text-sky-900"
>
    <x-settings.field-subsection
        id="home-global-menus"
        title="เมนูทั้งระบบ (master)"
        description="ปิดที่นี่แล้วทุกบทบาทจะไม่เห็นเมนูนั้น"
        icon="fa-table-cells-large"
        icon-bg="bg-sky-100"
        icon-color="text-sky-600"
    >
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            @foreach($globalMenuItems as $field => [$label, $icon, $iconColor, $iconBg, $menuKey])
                <label class="group flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 bg-white p-4 transition hover:border-primary-200 hover:shadow-sm">
                    <input type="hidden" name="{{ $field }}" value="0">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $iconBg }}">
                        <i class="fas {{ $icon }} {{ $iconColor }}"></i>
                    </div>
                    <span class="min-w-0 flex-1 text-sm font-medium text-gray-900 leading-snug">{{ $label }}</span>
                    <input type="checkbox"
                           name="{{ $field }}"
                           value="1"
                           class="cursor-pointer rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                           @checked($checked($field))>
                </label>
            @endforeach
        </div>

        <div class="mt-4 border-t border-gray-200 pt-4">
            <p class="mb-3 text-xs font-medium uppercase tracking-wide text-gray-500">องค์ประกอบหน้าแรก (ทั้งระบบ)</p>
            <label class="group flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 bg-white p-4 transition hover:border-primary-200 hover:shadow-sm">
                <input type="hidden" name="mobile_home_employee_profile_enabled" value="0">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-100">
                    <i class="fas fa-id-badge text-indigo-600"></i>
                </div>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium text-gray-900 leading-snug">แสดงรายละเอียดพนักงาน</span>
                    <details class="mt-1">
                        <summary class="cursor-pointer text-xs font-medium text-primary-600">รายละเอียด</summary>
                        <span class="mt-1 block text-xs leading-relaxed text-gray-500">การ์ดรหัสพนักงาน ชื่อ ตำแหน่ง และสายงานบนหน้า Home</span>
                    </details>
                </span>
                <input type="checkbox"
                       name="mobile_home_employee_profile_enabled"
                       value="1"
                       class="cursor-pointer rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                       @checked($checked('mobile_home_employee_profile_enabled'))>
            </label>
        </div>
    </x-settings.field-subsection>

    <x-settings.field-subsection
        id="home-by-role"
        title="Home ตามบทบาท"
        description="Widget และปุ่มเมนูบนหน้าแรก — แยกตามบทบาท"
        icon="fa-users-gear"
        icon-bg="bg-violet-100"
        icon-color="text-violet-600"
    >
        @if(($homeRoles ?? collect())->isEmpty())
            <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                ยังไม่มีบทบาทที่ใช้งาน — สร้างบทบาทที่เมนู ผู้ใช้และสิทธิ์
            </p>
        @else
            <div class="mb-6 max-w-xl">
                <label for="home-role-select" class="mb-1 block text-sm font-medium text-gray-700">เลือกบทบาท</label>
                <select id="home-role-select"
                        class="w-full cursor-pointer rounded-lg border border-gray-300 px-3 py-2 text-sm"
                        onchange="if (this.value) { window.location.href = '{{ route('settings.mobile.index', ['tab' => 'home']) }}&role_id=' + encodeURIComponent(this.value); }">
                    @foreach($homeRoles as $role)
                        <option value="{{ $role->id }}" @selected((int) ($selectedRoleId ?? 0) === (int) $role->id)>
                            {{ $role->name }}
                            @if(!($role->allow_mobile_login ?? true))
                                (ปิดการ login แอป)
                            @endif
                        </option>
                    @endforeach
                </select>
                <input type="hidden" name="role_id" value="{{ (int) ($selectedRoleId ?? 0) }}">
            </div>

            @if($selectedRole)
                @if(empty($mobileDashboard))
                    <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900">
                        บทบาท «{{ $selectedRole->name }}» ยังไม่ได้มอบแดชบอร์ด —
                        <a href="{{ route('roles.edit', $selectedRole) }}" class="font-medium text-amber-950 underline">กำหนดแดชบอร์ดที่หน้าแก้ไขบทบาท</a>
                    </div>
                @else
                    <p class="mb-6 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700">
                        แดชบอร์ดหลัก: <strong>{{ $mobileDashboard->name }}</strong>
                        <span class="font-mono text-xs text-gray-500">({{ $mobileDashboard->code }})</span>
                    </p>
                @endif

                @php
                    $oldMobileMenus = old('mobile_menus', $mobileLayout['menus'] ?? []);
                    $oldMobileWidgets = old('mobile_widgets', $mobileLayout['widgets'] ?? []);
                @endphp

                <div class="mb-6">
                    <p class="mb-3 text-xs font-medium uppercase tracking-wide text-gray-500">Widget บนหน้า Home</p>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        @foreach($mobileWidgetKeys as $widgetKey)
                            @php $wChecked = in_array($widgetKey, (array) $oldMobileWidgets, true); @endphp
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 bg-white p-4 transition hover:border-primary-200 hover:shadow-sm">
                                <input type="checkbox"
                                       name="mobile_widgets[]"
                                       value="{{ $widgetKey }}"
                                       class="mt-1 cursor-pointer rounded border-gray-300 text-primary-600"
                                       @checked($wChecked)>
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-gray-900">{{ $mobileWidgetLabels[$widgetKey] ?? $widgetKey }}</span>
                                    <span class="mt-0.5 block font-mono text-xs text-gray-400">{{ $widgetKey }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <p class="mb-3 text-xs font-medium uppercase tracking-wide text-gray-500">ปุ่มเมนูหลัก (ต่อบทบาท)</p>
                    <p class="mb-3 text-xs text-gray-500">
                        「รายการส่งโรงงานเผา」(<code class="font-mono">factory</code>) กับ「รายการที่โรงกำจัด」(<code class="font-mono">factory_visit</code>) เป็นคนละปุ่ม — เปิดทั้งคู่ได้พร้อมกัน
                        (เจ้าหน้าที่โรงอนุมัติรับมอบ / แก้ไขน้ำหนัก หลังคนขับชั่งทั้งคัน)
                    </p>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        @foreach($mobileMenuKeys as $menuKey)
                            @php
                                $mChecked = !empty($oldMobileMenus[$menuKey]);
                                $globalField = $menuKeyToGlobal[$menuKey] ?? null;
                                $globallyEnabled = $globalField ? $checked($globalField) : true;
                            @endphp
                            <label @class([
                                'flex items-start gap-3 rounded-xl border p-4 transition',
                                'cursor-pointer border-gray-200 bg-white hover:border-primary-200 hover:shadow-sm' => $globallyEnabled,
                                'cursor-not-allowed border-gray-100 bg-gray-50 opacity-70' => !$globallyEnabled,
                            ])>
                                @if($globallyEnabled)
                                    <input type="checkbox"
                                           name="mobile_menus[{{ $menuKey }}]"
                                           value="1"
                                           class="mt-1 cursor-pointer rounded border-gray-300 text-primary-600"
                                           @checked($mChecked)>
                                @else
                                    <input type="hidden" name="mobile_menus[{{ $menuKey }}]" value="0">
                                    <span class="mt-1 flex h-4 w-4 items-center justify-center rounded border border-gray-200 bg-gray-100">
                                        <i class="fas fa-ban text-[10px] text-gray-400"></i>
                                    </span>
                                @endif
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-gray-900">{{ $mobileMenuLabels[$menuKey] ?? $menuKey }}</span>
                                    @if(!$globallyEnabled)
                                        <span class="mt-1 inline-block rounded-full bg-gray-200 px-2 py-0.5 text-[11px] font-medium text-gray-600">ปิดที่ชั้นทั้งระบบ</span>
                                    @else
                                        <span class="mt-0.5 block font-mono text-xs text-gray-400">{{ $menuKey }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                @error('role_id')<p class="mt-3 text-sm text-red-600">{{ $message }}</p>@enderror
            @endif
        @endif

        <p class="mt-4 text-xs text-gray-500">
            มอบแดชบอร์ด (ชุด layout เริ่มต้น) ที่
            <a href="{{ route('roles.index') }}" class="cursor-pointer text-primary-600 hover:underline">ผู้ใช้และสิทธิ์ → บทบาท</a>
        </p>
    </x-settings.field-subsection>
</x-settings.mobile-settings-tab-layout>
