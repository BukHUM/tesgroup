@php
    $fc = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-1.5 block text-sm font-medium text-gray-700';
    $fh = 'mt-1 text-xs leading-relaxed text-gray-500';

    $anchorSections = [
        ['id' => 'demo-mode', 'label' => 'โหมดทดสอบ', 'icon' => 'fa-flask'],
        ['id' => 'demo-bypass', 'label' => 'ตัวเลือก bypass', 'icon' => 'fa-shield-halved'],
        ['id' => 'demo-banner', 'label' => 'Banner บนแอป', 'icon' => 'fa-message'],
    ];
@endphp

<x-settings.mobile-settings-tab-layout
    :anchor-sections="$anchorSections"
    nav-id="mobile-settings-demo-nav"
    storage-key="tes.mobile-settings.demo.sections"
    aside-label="เมนูย่อยทดสอบและขั้นสูง"
    banner="ใช้บน staging หรือฝึกอบรม — Admin และโหมดฝึกอบรมรายคนยัง bypass ได้ตามนโยบาย"
    banner-class="border-amber-100 bg-amber-50 text-amber-900"
>
    <x-settings.field-subsection
        id="demo-mode"
        title="โหมดทดสอบ (ทั้งระบบ)"
        description="เปิด/ปิดโหมดทดสอบ global"
        icon="fa-flask"
        icon-bg="bg-amber-100"
        icon-color="text-amber-600"
    >
        <x-settings.toggle-row
            name="mobile_demo_mode_enabled"
            label="เปิดโหมดทดสอบ (ทั้งระบบ)"
            hint="เมื่อเปิด — ใช้ตัวเลือก bypass และ banner ด้านล่าง"
            hint-in-details
            :checked="$checked('mobile_demo_mode_enabled')"
            accent="amber"
            input-id="mobile-demo-master-toggle"
        />
    </x-settings.field-subsection>

    <x-settings.field-subsection
        id="demo-bypass"
        title="ตัวเลือก bypass"
        description="ใช้เมื่อเปิดโหมดทดสอบ — enforce ฝั่ง server"
        icon="fa-shield-halved"
        icon-bg="bg-orange-100"
        icon-color="text-orange-600"
    >
        <div id="mobile-demo-bypass-panel"
             class="space-y-2 rounded-lg border border-amber-100 bg-amber-50/60 p-3 {{ $checked('mobile_demo_mode_enabled') ? '' : 'opacity-60' }}">
            @foreach([
                'mobile_demo_bypass_gps' => ['ข้ามบังคับ GPS', 'ไม่บังคับเปิด GPS ก่อนใช้งาน'],
                'mobile_demo_bypass_proximity' => ['ข้ามตรวจระยะห่างจาก รพ.', 'เช็คอินได้แม้อยู่นอกรัศมี'],
                'mobile_demo_bypass_checkin_gate' => ['ข้ามล็อกเมนูเมื่อไม่เช็คอิน', 'เข้าเมนูหลักได้โดยไม่สแกนบัตรเข้างาน'],
                'mobile_demo_bypass_backlog_gate' => ['ข้ามบังคับเคลียร์งานค้าง', 'ทำรายการวันนี้ได้แม้ยังมีงานเก็บขนค้าง'],
                'mobile_demo_bypass_scheduled_due_gate' => ['ข้ามบังคับเคลียร์ตามกำหนด', 'ทำรายการวันนี้ได้แม้ยังมีงานต้องเข้าตามกำหนด'],
                'mobile_demo_bypass_work_route_scope' => ['เห็นรายการ รพ. ทุกสายงาน', 'ไม่กรองตามสายงานของพนักงาน'],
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
            $demoOn = $checked('mobile_demo_mode_enabled');
            $bannerChecked = $demoOn && $checked('mobile_show_environment_banner');
        @endphp
        <div id="mobile-demo-banner-panel"
             class="grid grid-cols-1 gap-3 sm:grid-cols-2 {{ $demoOn ? '' : 'opacity-60' }}">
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
