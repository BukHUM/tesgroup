@php
    $wp = old('web_permissions', $role?->web_permissions ?? []);
    $hierarchyPresets = config('role_hierarchy.presets', []);
    $presetLevels = collect($hierarchyPresets)->pluck('level')->map(fn ($v) => (int) $v)->all();
    $hl = (int) old('hierarchy_level', $role?->hierarchy_level ?? config('role_hierarchy.default_new_role_level', 1000));
    $hierarchyUseCustom = ! in_array($hl, $presetLevels, true);
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อบทบาท <span class="text-red-500">*</span></label>
        <input type="text" name="name" value="{{ old('name', $role?->name ?? '') }}" required maxlength="100"
               class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">คำอธิบาย</label>
        <input type="text" name="description" value="{{ old('description', $role?->description ?? '') }}" maxlength="255"
               class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
    </div>
</div>

<div class="mt-6 rounded-lg border border-gray-200 bg-gray-50/80 p-4 md:p-5">
    <label for="role-hierarchy-preset" class="block text-sm font-medium text-gray-800 mb-1">
        ระดับสิทธิ์ (ลำดับชั้น) <span class="text-red-500">*</span>
    </label>
    <p class="text-sm text-gray-600 mb-3">
        เลือกว่าบทบาทนี้<strong>สำคัญแค่ไหนเมื่อเทียบกับบทบาทอื่น</strong> — ใช้กำหนดว่าใครแก้ไขข้อมูลผู้ใช้หรือมอบบทบาทให้ใครได้
        (ผู้ลงมือต้องมีระดับ <span class="font-mono">≥</span> ระดับของคนที่จะแก้)
    </p>

    <input type="hidden" name="hierarchy_level" id="role-hierarchy-level" value="{{ $hl }}" required>

    <select id="role-hierarchy-preset"
            class="w-full max-w-2xl rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
        @foreach($hierarchyPresets as $p)
            @php $pl = (int) ($p['level'] ?? 0); @endphp
            <option value="{{ $pl }}" title="{{ $p['hint'] ?? '' }}" @selected(! $hierarchyUseCustom && $hl === $pl)>
                {{ $p['label'] ?? 'ระดับ '.$pl }}
            </option>
        @endforeach
        <option value="__custom__" @selected($hierarchyUseCustom)>กำหนดเอง (ระบุตัวเลข)</option>
    </select>

    <div id="role-hierarchy-custom-wrap" class="mt-3 @if(! $hierarchyUseCustom) hidden @endif">
        <label for="role-hierarchy-custom" class="block text-xs font-medium text-gray-600 mb-1">ระดับเป็นตัวเลข (สำหรับกรณีพิเศษ)</label>
        <input type="number" id="role-hierarchy-custom" min="0" max="2147483647" step="1"
               value="{{ $hl }}"
               class="w-full max-w-xs rounded-lg border border-gray-300 bg-white px-3 py-2 font-mono text-sm focus:border-primary-500 focus:ring-1 focus:ring-primary-500">
        <p class="mt-1 text-xs text-gray-500">ใช้เมื่อต้องการค่าที่ไม่ตรงกับตัวเลือกด้านบน ระบบยังบันทึกเป็นตัวเลขใน DB เหมือนเดิม</p>
    </div>

    <p class="mt-3 text-xs text-gray-500">
        ระดับที่บันทึก: <span class="font-mono font-semibold text-gray-800" id="role-hierarchy-preview">{{ $hl }}</span>
    </p>
    @error('hierarchy_level')
        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<script>
(function () {
    var preset = document.getElementById('role-hierarchy-preset');
    var customWrap = document.getElementById('role-hierarchy-custom-wrap');
    var customInput = document.getElementById('role-hierarchy-custom');
    var hidden = document.getElementById('role-hierarchy-level');
    var preview = document.getElementById('role-hierarchy-preview');
    if (!preset || !hidden) return;

    function setPreview(v) {
        if (preview) preview.textContent = String(v);
    }

    function sync() {
        if (preset.value === '__custom__') {
            customWrap.classList.remove('hidden');
            var n = parseInt(customInput.value, 10);
            if (isNaN(n) || n < 0) n = 0;
            hidden.value = String(n);
            setPreview(hidden.value);
        } else {
            customWrap.classList.add('hidden');
            hidden.value = preset.value;
            setPreview(hidden.value);
        }
    }

    preset.addEventListener('change', sync);
    if (customInput) {
        customInput.addEventListener('input', function () {
            if (preset.value !== '__custom__') return;
            var n = parseInt(customInput.value, 10);
            if (isNaN(n) || n < 0) n = 0;
            if (n > 2147483647) n = 2147483647;
            hidden.value = String(n);
            setPreview(hidden.value);
        });
    }

    sync();
})();
</script>

<div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
    <label class="flex items-center gap-2 cursor-pointer">
        <input type="hidden" name="allow_web_login" value="0">
        <input type="checkbox" name="allow_web_login" value="1" class="rounded border-gray-300 text-primary-600" @checked((int) old('allow_web_login', ($role?->allow_web_login ?? true) ? 1 : 0) === 1)>
        <span class="text-sm text-gray-800">อนุญาตเข้าสู่ระบบเว็บ (session)</span>
    </label>
    <label class="flex items-center gap-2 cursor-pointer">
        <input type="hidden" name="allow_mobile_login" value="0">
        <input type="checkbox" name="allow_mobile_login" value="1" class="rounded border-gray-300 text-primary-600" @checked((int) old('allow_mobile_login', ($role?->allow_mobile_login ?? true) ? 1 : 0) === 1)>
        <span class="text-sm text-gray-800">อนุญาตเข้าสู่ระบบแอปมือถือ (API token)</span>
    </label>
</div>

<div class="mt-4">
    <label class="flex items-center gap-2 cursor-pointer">
        <input type="hidden" name="inactive" value="0">
        <input type="checkbox" name="inactive" value="1" class="rounded border-gray-300 text-red-600" @checked((int) old('inactive', $role?->inactive ?? 0) === 1)>
        <span class="text-sm text-gray-800">ระงับบทบาทนี้ (ไม่นำไปคำนวณสิทธิ์)</span>
    </label>
</div>

@php
    $dashboardOptions = $dashboardOptions ?? [];
    $selectedDashboardIds = old('dashboard_ids', $selectedDashboardIds ?? []);
    $defaultDashboardId = (int) old('dashboard_default_id', $defaultDashboardId ?? 0);
@endphp
<div class="mt-8 border-t border-gray-200 pt-6">
    <h3 class="text-lg font-semibold text-gray-900 mb-3">แดชบอร์ด</h3>
    <p class="text-sm text-gray-600 mb-4">เลือกชุดแดชบอร์ดที่บทบาทนี้เข้าถึงได้ และกำหนดชุดหลักเมื่อเปิดเมนูแดชบอร์ด</p>
    @if($dashboardOptions === [])
        <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">รัน <code class="bg-amber-100 px-1 rounded">php artisan db:seed --class=DashboardSeeder</code> เพื่อสร้างชุดแดชบอร์ด</p>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
            @foreach($dashboardOptions as $dash)
                @php $checked = in_array($dash->id, $selectedDashboardIds, true); @endphp
                <label class="flex items-start gap-3 rounded-lg border border-gray-200 p-3 hover:bg-gray-50 cursor-pointer">
                    <input type="checkbox" name="dashboard_ids[]" value="{{ $dash->id }}" class="mt-1 rounded border-gray-300 text-primary-600 dashboard-id-checkbox" @checked($checked)>
                    <span>
                        <span class="text-sm font-medium text-gray-900">{{ $dash->name }}</span>
                        @if($dash->description)
                            <span class="block text-xs text-gray-500 mt-0.5">{{ $dash->description }}</span>
                        @endif
                        <span class="block text-xs text-gray-400 font-mono mt-1">{{ $dash->code }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        <div class="max-w-md">
            <label class="block text-sm font-medium text-gray-700 mb-1">แดชบอร์ดหลัก (default)</label>
            <select name="dashboard_default_id" id="dashboard-default-select" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                @foreach($dashboardOptions as $dash)
                    <option value="{{ $dash->id }}" @selected($defaultDashboardId === (int) $dash->id)>{{ $dash->name }}</option>
                @endforeach
            </select>
        </div>
        @error('dashboard_ids')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        @error('dashboard_default_id')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        <p class="mt-3 text-xs text-gray-500">
            หน้า Home แอป (widget / เมนูต่อบทบาท):
            <a href="{{ $role?->id ? route('settings.mobile.index', ['tab' => 'home_roles', 'role_id' => $role->id]) : route('settings.mobile.index', ['tab' => 'home_roles']) }}" class="text-primary-600 hover:underline">ตั้งค่าแอปมือถือ → Home ตามบทบาท</a>
        </p>
    @endif
</div>

<div class="mt-8 border-t border-gray-200 pt-6">
    <h3 class="text-lg font-semibold text-gray-900 mb-3">สิทธิ์เมนูเว็บ</h3>
    <p class="text-sm text-gray-600 mb-6">เลือกโมดูลที่บทบาทนี้ใช้งานได้ (ผู้ใช้ที่มีหลายบทบาทจะได้สิทธิ์รวมแบบ OR) — จัดกลุ่มตามเมนู sidebar</p>
    @php
        $permissionGroups = $permissionGroups ?? config('web_permissions.groups', []);
        $definitions = $definitions ?? config('web_permissions.definitions', []);
    @endphp
    <div class="space-y-8">
        @foreach($permissionGroups as $group)
            <section>
                <div class="mb-3">
                    <h4 class="text-sm font-semibold text-gray-900">{{ $group['label'] ?? '' }}</h4>
                    @if(!empty($group['description']))
                        <p class="text-xs text-gray-500 mt-0.5">{{ $group['description'] }}</p>
                    @endif
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($group['permissions'] ?? [] as $key)
                        @php
                            $meta = $definitions[$key] ?? [];
                            $checked = !empty($wp[$key]);
                        @endphp
                        <label class="flex items-start gap-2 rounded-lg border border-gray-200 p-3 hover:bg-gray-50 cursor-pointer">
                            <input type="checkbox" name="web_permissions[{{ $key }}]" value="1" class="mt-1 rounded border-gray-300 text-primary-600" @checked($checked)>
                            <span>
                                <span class="text-sm font-medium text-gray-900">{{ $meta['label'] ?? $key }}</span>
                                @if(!empty($meta['hint']))
                                    <span class="block text-xs text-gray-500 mt-0.5">{{ $meta['hint'] }}</span>
                                @endif
                                <span class="block text-xs text-gray-400 font-mono mt-1">{{ $key }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
