<x-settings.maintenance-section
    title="หน้า Home ตามบทบาท"
    description="กำหนด widget และปุ่มเมนูบนหน้าแรกแอป — แยกตามบทบาท · การมองเห็นจริง = เปิดที่แท็บ «เมนู (ทั้งระบบ)» และเปิดที่นี่"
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
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"
                    onchange="if (this.value) { window.location.href = '{{ route('settings.mobile.index', ['tab' => 'home_roles']) }}&role_id=' + encodeURIComponent(this.value); }">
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
                    (ใช้แดชบอร์ดหลักเป็นฐาน layout)
                </div>
            @else
                <p class="mb-6 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700">
                    แดชบอร์ดหลัก: <strong>{{ $mobileDashboard->name }}</strong>
                    <span class="font-mono text-xs text-gray-500">({{ $mobileDashboard->code }})</span>
                    · preset เริ่มต้นจากชุดนี้ — ปรับด้านล่างจะ override เฉพาะบทบาทนี้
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
                                   class="mt-1 rounded border-gray-300 text-primary-600"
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
                <p class="mb-3 text-xs font-medium uppercase tracking-wide text-gray-500">ปุ่มเมนูหลัก ({{ count($mobileMenuKeys) }} รายการ)</p>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach($mobileMenuKeys as $menuKey)
                        @php $mChecked = !empty($oldMobileMenus[$menuKey]); @endphp
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 bg-white p-4 transition hover:border-primary-200 hover:shadow-sm">
                            <input type="checkbox"
                                   name="mobile_menus[{{ $menuKey }}]"
                                   value="1"
                                   class="mt-1 rounded border-gray-300 text-primary-600"
                                   @checked($mChecked)>
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-gray-900">{{ $mobileMenuLabels[$menuKey] ?? $menuKey }}</span>
                                <span class="mt-0.5 block font-mono text-xs text-gray-400">{{ $menuKey }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            @error('role_id')<p class="mt-3 text-sm text-red-600">{{ $message }}</p>@enderror
        @endif
    @endif
</x-settings.maintenance-section>

<p class="mt-4 text-xs text-gray-500">
    มอบแดชบอร์ด (ชุด layout เริ่มต้น) ที่
    <a href="{{ route('roles.index') }}" class="text-primary-600 hover:underline">ผู้ใช้และสิทธิ์ → บทบาท</a>
    · สวิตช์ปิดทั้งองค์กรอยู่ที่
    <a href="{{ route('settings.mobile.index', ['tab' => 'menus']) }}" class="text-primary-600 hover:underline">เมนู (ทั้งระบบ)</a>
</p>
