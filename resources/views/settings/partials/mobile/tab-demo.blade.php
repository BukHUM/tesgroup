@php
    $fc = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-1.5 block text-sm font-medium text-gray-700';
    $fh = 'mt-1 text-xs leading-relaxed text-gray-500';
@endphp

<x-settings.maintenance-section
    title="โหมดทดสอบ / ฝึกอบรม"
    description="ใช้บน staging หรือฝึกอบรม — Admin และโหมดฝึกอบรมรายคนยัง bypass ได้ตามนโยบาย"
    icon="fa-flask"
    icon-bg="bg-amber-100"
    icon-color="text-amber-600"
    badge="GLOBAL"
>
    <div class="space-y-3">
        <x-settings.toggle-row
            name="mobile_demo_mode_enabled"
            label="เปิดโหมดทดสอบ (ทั้งระบบ)"
            hint="เมื่อเปิด — ใช้ตัวเลือก bypass ด้านล่าง"
            :checked="$checked('mobile_demo_mode_enabled')"
            accent="amber"
            input-id="mobile-demo-master-toggle"
        />

        <div id="mobile-demo-bypass-panel"
             class="space-y-2 rounded-lg border border-amber-100 bg-amber-50/60 p-3 {{ $checked('mobile_demo_mode_enabled') ? '' : 'opacity-60' }}">
            <p class="text-xs font-medium uppercase tracking-wide text-amber-900">ตัวเลือก bypass (เมื่อโหมดทดสอบเปิด)</p>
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
                    :checked="$checked($field)"
                    accent="amber"
                    class="border-amber-100 bg-white/80 demo-bypass-toggle"
                />
            @endforeach
        </div>

        @php
            $demoOn = $checked('mobile_demo_mode_enabled');
            $bannerChecked = $demoOn && $checked('mobile_show_environment_banner');
        @endphp
        <div id="mobile-demo-banner-panel"
             class="grid grid-cols-1 gap-3 rounded-lg border border-amber-100 bg-amber-50/40 p-3 sm:grid-cols-2 {{ $demoOn ? '' : 'opacity-60' }}">
            <p class="col-span-full text-xs font-medium uppercase tracking-wide text-amber-900">แสดงผลบนแอป (เมื่อโหมดทดสอบเปิด)</p>
            <x-settings.toggle-row
                name="mobile_show_environment_banner"
                label="แสดง banner บนแอป"
                hint="ใช้ได้เมื่อเปิดโหมดทดสอบ (ทั้งระบบ) เท่านั้น"
                :checked="$bannerChecked"
                accent="amber"
                input-id="mobile-demo-banner-toggle"
                class="border-amber-100 bg-white/80 demo-banner-toggle"
            />
            <div>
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
    </div>
</x-settings.maintenance-section>
