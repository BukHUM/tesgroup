@php
    $fc = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-1.5 block text-sm font-medium text-gray-700';
    $fh = 'mt-1 text-xs leading-relaxed text-gray-500';
    $demoOn = $checked('mobile_demo_mode_enabled');

    $withScope = static function (string $label, string $scope): string {
        return $label.' · '.($scope === 'server' ? 'Server+App' : 'App');
    };

    $anchorSections = [
        ['id' => 'demo-mode', 'label' => 'โหมดทดสอบ', 'icon' => 'fa-flask'],
        ['id' => 'demo-bypass-device', 'label' => 'อุปกรณ์ & ตำแหน่ง', 'icon' => 'fa-mobile-screen'],
        ['id' => 'demo-bypass-workflow', 'label' => 'ลำดับงาน & รายการ', 'icon' => 'fa-list-check'],
        ['id' => 'demo-bypass-ops', 'label' => 'สแกน / ยืนยัน / จบวัน', 'icon' => 'fa-truck'],
        ['id' => 'demo-banner', 'label' => 'Banner บนแอป', 'icon' => 'fa-message'],
    ];
@endphp

<x-settings.mobile-settings-tab-layout
    :anchor-sections="$anchorSections"
    nav-id="mobile-settings-demo-nav"
    storage-key="tes.mobile-settings.demo.sections"
    aside-label="เมนูย่อยทดสอบและขั้นสูง"
    banner="ใช้บน staging หรือฝึกอบรม — โหมดฝึกอบรมรายคนและ Admin ยัง bypass ได้ตามนโยบาย · ห้ามใช้ข้ามโหมดปิดปรับปรุง · ป้าย Server+App = enforce ทั้ง API และแอป · App = ฝั่งแอปเป็นหลัก"
    banner-class="border-amber-100 bg-amber-50 text-amber-900"
>
    <x-settings.field-subsection
        id="demo-mode"
        title="โหมดทดสอบ (ทั้งระบบ)"
        description="เปิด/ปิดโหมดทดสอบ global — Advanced bypass ด้านล่างใช้ได้เมื่อเปิด"
        icon="fa-flask"
        icon-bg="bg-amber-100"
        icon-color="text-amber-600"
    >
        <x-settings.toggle-row
            name="mobile_demo_mode_enabled"
            label="เปิดโหมดทดสอบ (ทั้งระบบ)"
            hint="เมื่อเปิด — ใช้ตัวเลือก Advanced bypass และ banner ด้านล่าง"
            hint-in-details
            :checked="$demoOn"
            accent="amber"
            input-id="mobile-demo-master-toggle"
        />

        <div class="mt-3 flex flex-wrap gap-2" id="mobile-demo-presets" data-demo-gated>
            <button type="button"
                    class="demo-preset-btn inline-flex items-center rounded-md border border-amber-200 bg-white px-3 py-1.5 text-xs font-medium text-amber-900 hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-50"
                    data-preset="emulator"
                    @disabled(! $demoOn)>
                Preset: Demo emulator
            </button>
            <button type="button"
                    class="demo-preset-btn inline-flex items-center rounded-md border border-amber-200 bg-white px-3 py-1.5 text-xs font-medium text-amber-900 hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-50"
                    data-preset="field"
                    @disabled(! $demoOn)>
                Preset: Demo ภาคสนาม
            </button>
            <p class="w-full text-[11px] text-amber-800/80">
                Emulator = อุปกรณ์+ตำแหน่ง+ล็อกเมนู+ก่อนเดินทาง · ภาคสนาม = เฉพาะ GPS และระยะ
            </p>
        </div>
    </x-settings.field-subsection>

    <x-settings.field-subsection
        id="demo-bypass-device"
        title="Advanced — อุปกรณ์ & ตำแหน่ง"
        description="สำคัญบน emulator / ทดสอบนอกสถานที่"
        icon="fa-mobile-screen"
        icon-bg="bg-orange-100"
        icon-color="text-orange-600"
    >
        <div class="space-y-2 rounded-lg border border-amber-100 bg-amber-50/60 p-3 {{ $demoOn ? '' : 'opacity-60' }}" data-demo-gated>
            @foreach([
                'mobile_demo_bypass_gps' => [$withScope('ข้ามบังคับ GPS', 'server'), 'ไม่บังคับเปิด GPS ก่อนใช้งาน'],
                'mobile_demo_bypass_proximity' => [$withScope('ข้ามตรวจระยะ รพ. และโรงกำจัด', 'server'), 'เช็คอินได้แม้อยู่นอกรัศมีทั้งโรงพยาบาลและโรงกำจัด'],
                'mobile_demo_bypass_hardware_scan' => [$withScope('ข้ามสแกนกล้อง / ใช้ mock QR', 'app'), 'ไม่เปิดกล้อง — ใช้รหัสจำลอง (เช่นโหมดฝึกอบรม)'],
                'mobile_demo_bypass_manual_weight' => [$withScope('อนุญาตกรอกน้ำหนักมือ', 'app'), 'ไม่ต้องมีเครื่องชั่ง Bluetooth'],
            ] as $field => [$label, $hint])
                <x-settings.toggle-row
                    :name="$field"
                    :label="$label"
                    :hint="$hint"
                    hint-in-details
                    :checked="$checked($field)"
                    accent="amber"
                    class="border-amber-100 bg-white/80 demo-bypass-toggle"
                />
            @endforeach
        </div>
    </x-settings.field-subsection>

    <x-settings.field-subsection
        id="demo-bypass-workflow"
        title="Advanced — ลำดับงาน & รายการ"
        description="ล็อกหน้าแรกและเกตงานเก็บขน"
        icon="fa-list-check"
        icon-bg="bg-violet-100"
        icon-color="text-violet-600"
    >
        <div class="space-y-2 rounded-lg border border-amber-100 bg-amber-50/60 p-3 {{ $demoOn ? '' : 'opacity-60' }}" data-demo-gated>
            @foreach([
                'mobile_demo_bypass_checkin_gate' => [$withScope('ข้ามล็อกเมนูเมื่อไม่เช็คอิน', 'app'), 'เข้าเมนูหลักได้โดยไม่สแกนบัตรเข้างาน'],
                'mobile_demo_bypass_backlog_gate' => [$withScope('ข้ามบังคับเคลียร์งานค้าง', 'app'), 'ทำรายการวันนี้ได้แม้ยังมีงานเก็บขนค้าง'],
                'mobile_demo_bypass_scheduled_due_gate' => [$withScope('ข้ามบังคับเคลียร์ตามกำหนด', 'app'), 'ทำรายการวันนี้ได้แม้ยังมีงานต้องเข้าตามกำหนด'],
                'mobile_demo_bypass_work_route_scope' => [$withScope('เห็นรายการ รพ. ทุกสายงาน', 'server'), 'ไม่กรองตามสายงานของพนักงาน'],
            ] as $field => [$label, $hint])
                <x-settings.toggle-row
                    :name="$field"
                    :label="$label"
                    :hint="$hint"
                    hint-in-details
                    :checked="$checked($field)"
                    accent="amber"
                    class="border-amber-100 bg-white/80 demo-bypass-toggle"
                />
            @endforeach
        </div>
    </x-settings.field-subsection>

    <x-settings.field-subsection
        id="demo-bypass-ops"
        title="Advanced — สแกน / ยืนยัน / จบวัน"
        description="แยกจากล็อกเมนู — ไม่แตะค่าในแท็บกฎการใช้งาน"
        icon="fa-truck"
        icon-bg="bg-rose-100"
        icon-color="text-rose-600"
    >
        <div class="space-y-2 rounded-lg border border-amber-100 bg-amber-50/60 p-3 {{ $demoOn ? '' : 'opacity-60' }}" data-demo-gated>
            @foreach([
                'mobile_demo_bypass_departure_prereqs' => [$withScope('ข้ามเงื่อนไขก่อนเดินทาง', 'server'), 'ไม่บังคับสแกนพนักงาน/รถ/อุปกรณ์/ถังก่อนกดเดินทาง'],
                'mobile_demo_bypass_tank_qr' => [$withScope('ข้ามตรวจ QR ถังที่ รพ.', 'app'), 'override ชั่วคราวของกฎ「ข้าม QR ถัง」เมื่อโหมดทดสอบเปิด'],
                'mobile_demo_force_sign_modes_none' => [$withScope('บังคับยืนยันแบบ auto (sign = none)', 'app'), 'ไม่แตะค่า production ในแท็บกฎ — ตอน demo ข้ามลายเซ็น/PIN'],
                'mobile_demo_bypass_end_day_equipment' => [$withScope('ข้ามบังคับคืนอุปกรณ์ก่อนจบวัน', 'server'), 'ปลดเงื่อนไขคืนอุปกรณ์ทั้งแอปและ API จบวัน'],
            ] as $field => [$label, $hint])
                <x-settings.toggle-row
                    :name="$field"
                    :label="$label"
                    :hint="$hint"
                    hint-in-details
                    :checked="$checked($field)"
                    accent="amber"
                    class="border-amber-100 bg-white/80 demo-bypass-toggle"
                />
            @endforeach
        </div>
    </x-settings.field-subsection>

    <x-settings.field-subsection
        id="demo-banner"
        title="Banner บนแอป"
        description="แสดงข้อความเตือนบนแอปเมื่อโหมดทดสอบเปิด"
        icon="fa-message"
        icon-bg="bg-yellow-100"
        icon-color="text-yellow-700"
    >
        @php
            $bannerChecked = $demoOn && $checked('mobile_show_environment_banner');
        @endphp
        <div id="mobile-demo-banner-panel"
             class="grid grid-cols-1 gap-3 sm:grid-cols-2 {{ $demoOn ? '' : 'opacity-60' }}"
             data-demo-gated>
            <x-settings.toggle-row
                name="mobile_show_environment_banner"
                label="แสดง banner บนแอป"
                hint="ใช้ได้เมื่อเปิดโหมดทดสอบ (ทั้งระบบ) เท่านั้น"
                hint-in-details
                :checked="$bannerChecked"
                accent="amber"
                input-id="mobile-demo-banner-toggle"
                class="border-amber-100 bg-white/80 demo-banner-toggle sm:col-span-2"
            />
            <div class="sm:col-span-2">
                <label for="mobile_environment_banner_text" class="{{ $fl }}">ข้อความ banner</label>
                <input type="text"
                       id="mobile_environment_banner_text"
                       name="mobile_environment_banner_text"
                       value="{{ old('mobile_environment_banner_text', $values['mobile_environment_banner_text'] ?? 'โหมดทดสอบ') }}"
                       maxlength="120"
                       class="{{ $fc }} demo-banner-text"
                       placeholder="โหมดทดสอบ"
                       @disabled(! $demoOn)>
                <p class="{{ $fh }}">สูงสุด 120 ตัวอักษร</p>
            </div>
        </div>
    </x-settings.field-subsection>
</x-settings.mobile-settings-tab-layout>
