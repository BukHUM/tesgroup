@php
    $fc = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-1.5 block text-sm font-medium text-gray-700';
    $fh = 'mt-1 text-xs leading-relaxed text-gray-500';
@endphp

<x-settings.field-subsection
    id="rules-checkin-gate"
    title="เช็คอิน & ล็อกเมนู"
    description="บังคับสแกนบัตรพนักงานก่อนใช้เมนูอื่น · รัศมีเช็คอิน"
    icon="fa-id-card"
    icon-bg="bg-blue-100"
    icon-color="text-blue-600"
>
    <div class="rounded-lg border border-amber-100 bg-amber-50 p-3 text-sm text-amber-950">
        <p class="text-xs leading-relaxed">
            เมื่อเข้าเงื่อนไข แอปเหลือเฉพาะ「สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ」จนกว่าจะสแกนบัตรพนักงาน (emp) สำเร็จ — logout ไม่เกี่ยวกับกฎนี้
        </p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="mobile_checkin_gate_mode" class="{{ $fl }}">โหมดล็อกเมนู</label>
            @php
                $gateMode = old('mobile_checkin_gate_mode', $values['mobile_checkin_gate_mode'] ?? 'last_active_hours');
            @endphp
            <select id="mobile_checkin_gate_mode"
                    name="mobile_checkin_gate_mode"
                    class="{{ $fc }}">
                <option value="first_checkin_today" @selected($gateMode === 'first_checkin_today')>
                    เริ่มวันใหม่ — ล็อกจนกว่าสแกนบัตรพนักงานวันนี้ (ปฏิทินไทย)
                </option>
                <option value="last_active_hours" @selected($gateMode === 'last_active_hours')>
                    ตามการใช้งานล่าสุด — ล็อกเมื่อไม่สแกนบัตรเกินกำหนด (ชั่วโมง)
                </option>
            </select>
            <details class="mt-2">
                <summary class="cursor-pointer text-xs font-medium text-primary-600 hover:text-primary-700">เปรียบเทียบโหมด</summary>
                <ul class="mt-2 space-y-2 text-xs leading-relaxed text-gray-600 list-none pl-0">
                    <li>
                        <span class="font-semibold text-gray-800">เริ่มวันใหม่</span>
                        — เช็คอินเมื่อวาน 18:00 → วันนี้ 08:00 ยังล็อก
                    </li>
                    <li>
                        <span class="font-semibold text-gray-800">ตามการใช้งานล่าสุด (15 ชม.)</span>
                        — เช็คอินเมื่อวาน 18:00 → วันนี้ 08:00 ยังไม่ล็อก · วันนี้ 10:00 ล็อก
                    </li>
                </ul>
            </details>
        </div>
        <div id="mobile-checkin-stale-hours-wrap">
            <label for="mobile_checkin_stale_hours" class="{{ $fl }}">ชั่วโมงไม่สแกนบัตร → ล็อกเมนู</label>
            <input type="number"
                   min="1"
                   max="168"
                   id="mobile_checkin_stale_hours"
                   name="mobile_checkin_stale_hours"
                   value="{{ old('mobile_checkin_stale_hours', $values['mobile_checkin_stale_hours'] ?? '15') }}"
                   class="{{ $fc }}">
            <p class="{{ $fh }}">ใช้กับโหมด「ตามการใช้งานล่าสุด」เท่านั้น — 1 ถึง 168 ชม.</p>
        </div>
    </div>

    <x-settings.toggle-row
        name="mobile_factory_ops_require_employee_checkin"
        label="ฝ่ายปฏิบัติการโรงกำจัด — บังคับสแกนบัตรพนักงาน"
        hint="ปิด (ค่าเริ่มต้น) = แสดงปุ่มบน Dashboard ตามที่กำหนดโดยไม่ต้องสแกนบัตร · เปิด = ใช้กฎล็อกเมนูเดียวกับพนักงานภาคสนาม (แผนก EQM รหัส 201)"
        hint-in-details
        :checked="$checked('mobile_factory_ops_require_employee_checkin')"
    />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="mobile_hospital_checkin_radius_km" class="{{ $fl }}">รัศมีเช็คอิน รพ. (กม.)</label>
            <input type="number"
                   step="0.1"
                   min="0.1"
                   max="50"
                   id="mobile_hospital_checkin_radius_km"
                   name="mobile_hospital_checkin_radius_km"
                   value="{{ old('mobile_hospital_checkin_radius_km', $values['mobile_hospital_checkin_radius_km'] ?? '1.0') }}"
                   class="{{ $fc }}">
            <p class="{{ $fh }}">0.1 – 50 กม.</p>
        </div>
        <div>
            <label for="mobile_factory_checkin_radius_km" class="{{ $fl }}">รัศมีเช็คอินเริ่มงานที่โรงกำจัด (กม.)</label>
            <input type="number"
                   step="0.1"
                   min="0.1"
                   max="50"
                   id="mobile_factory_checkin_radius_km"
                   name="mobile_factory_checkin_radius_km"
                   value="{{ old('mobile_factory_checkin_radius_km', $values['mobile_factory_checkin_radius_km'] ?? '1.0') }}"
                   class="{{ $fc }}">
            <p class="{{ $fh }}">หน้าเช็คอินเริ่มงานในแอปมือถือ</p>
        </div>
    </div>
</x-settings.field-subsection>

<x-settings.field-subsection
    id="rules-collection"
    title="งานเก็บขน"
    description="บังคับเคลียร์งานค้างก่อนทำรายการวันนี้"
    icon="fa-hospital"
    icon-bg="bg-purple-100"
    icon-color="text-purple-600"
>
    <x-settings.toggle-row
        name="mobile_block_today_when_backlog_pending"
        label="บังคับเคลียร์งานเก็บขนค้างก่อนทำรายการวันนี้"
        hint="ซ่อนรายการวันนี้จนกว่าจะปิดงานค้าง (doc_date ก่อนวันนี้) ให้ครบ"
        hint-in-details
        :checked="$checked('mobile_block_today_when_backlog_pending')"
    />

    <x-settings.toggle-row
        name="mobile_block_today_when_scheduled_due_pending"
        label="บังคับเคลียร์งานต้องเข้าตามกำหนดก่อนทำรายการอื่น"
        hint="ซ่อนรายการวันนี้จนกว่าจะปิดงาน「ต้องเข้าตามกำหนด」ให้ครบ"
        hint-in-details
        :checked="$checked('mobile_block_today_when_scheduled_due_pending')"
    />

    <x-settings.toggle-row
        name="mobile_skip_hospital_tank_qr_check"
        label="ทดสอบ: สแกนถังที่ไม่ได้วางไว้ที่โรงพยาบาลนี้ได้"
        hint-in-details
        :checked="$checked('mobile_skip_hospital_tank_qr_check')"
    >
        <x-slot:details>
            <p><span class="font-medium text-gray-800">หมายความว่า</span> — ปกติตอนชั่ง ขึ้นรถ หรือนำถังลงโรงพยาบาล ระบบจะตรวจว่าถังตรง รพ. และยังไม่ถูกสแกนลงซ้ำ เปิดข้อนี้เพื่อข้ามการตรวจนี้ตอนทดสอบ</p>
            <p><span class="font-medium text-gray-800">ปิด (ค่าเริ่มต้น)</span> — ชั่งหรือขึ้นรถได้เฉพาะถังที่เคยวางไว้ที่ รพ. นี้แล้ว และนำลงซ้ำไม่ได้</p>
            <p><span class="font-medium text-gray-800">เปิด</span> — ทดสอบนอกหน้างานได้ สแกนถังที่มีในระบบใบไหนก็ได้ รวมสแกนลงซ้ำ · อย่าเปิดบนงานจริง</p>
        </x-slot:details>
    </x-settings.toggle-row>

    <x-settings.toggle-row
        name="mobile_require_prev_day_tank_on_truck"
        label="วันนี้ขึ้นรถได้เฉพาะถังที่รถคันนี้ใช้เมื่อวาน"
        hint-in-details
        :checked="$checked('mobile_require_prev_day_tank_on_truck')"
    >
        <x-slot:details>
            <p><span class="font-medium text-gray-800">หมายความว่า</span> — ให้รถคันเดิมหมุนใช้ถังชุดเดิม ไม่ให้นำถังชุดใหม่ขึ้นรถจนกว่าจะเป็นชุดที่รถคันนี้ใช้เมื่อวาน</p>
            <p><span class="font-medium text-gray-800">ปิด (ค่าเริ่มต้น)</span> — ขึ้นรถได้ตามเกณฑ์ปกติ</p>
            <p><span class="font-medium text-gray-800">เปิด</span> — เช้าวันใหม่ต้องเอาถังชุดเดียวกับที่รถคันนี้ขึ้นรถเมื่อวาน</p>
            <p><span class="font-medium text-gray-800">ไม่บังคับเมื่อ</span> — วันแรกของรถที่ยังไม่มีประวัติ · หรือเปิดโหมดฝึก · หรือเปิดข้อทดสอบด้านบน</p>
        </x-slot:details>
    </x-settings.toggle-row>

    <x-settings.toggle-row
        name="mobile_allow_cross_route_equipment"
        label="อนุญาตใช้รถ / อุปกรณ์ / ถัง ข้ามสายงาน"
        hint="ปิด (ค่าเริ่มต้น) = สแกนได้เฉพาะรายการที่ผูกสายตรงกับพนักงาน · รายการที่ไม่ได้ผูกสายใช้ได้ทุกคน · เปิด = ไม่บังคับสายงาน (รถเก็บขน, เครื่องชั่ง, ปริ๊นเตอร์, อินเวอร์เตอร์, ถังขยะ)"
        hint-in-details
        :checked="$checked('mobile_allow_cross_route_equipment')"
    />

    <x-settings.toggle-row
        name="mobile_allow_outside_hospital_checkin"
        label="อนุญาตให้เช็คอินนอกรัศมีโรงพยาบาล"
        hint-in-details
        :checked="$checked('mobile_allow_outside_hospital_checkin')"
    >
        <x-slot:details>
            <p><span class="font-medium text-gray-800">หมายความว่า</span> — ปกติต้องอยู่ในรัศมีเช็คอิน รพ. ถึงจะเช็คอินหน้างานได้</p>
            <p><span class="font-medium text-gray-800">ปิด (ค่าเริ่มต้น)</span> — บังคับเช็คอินภายในรัศมีที่ตั้งไว้ (เช่น 0.2 กม.)</p>
            <p><span class="font-medium text-gray-800">เปิด</span> — เช็คอิน / เช็คเอาท์ได้ทุกที่ ไม่บังคับระยะจากโรงพยาบาล (ยังบันทึกพิกัด GPS ตามปกติ)</p>
        </x-slot:details>
    </x-settings.toggle-row>

    <x-settings.toggle-row
        name="mobile_show_line_customer_notices"
        label="แจ้งพนักงานในแอปเมื่อส่ง LINE ถึงลูกค้า"
        hint-in-details
        :checked="$checked('mobile_show_line_customer_notices')"
    >
        <x-slot:details>
            <p><span class="font-medium text-gray-800">หมายความว่า</span> — หลังแจ้งเดินทาง / เช็คเอาท์ แอปจะโชว์กรอบหรือข้อความเรื่องการส่ง LINE ถึงลูกค้าให้พนักงานเห็น</p>
            <p><span class="font-medium text-gray-800">ปิด (ค่าเริ่มต้น)</span> — ไม่โชว์กรอบแจ้งเตือนหลังแจ้งเดินทาง และไม่แสดงข้อความเรื่อง LINE ในแอป (ระบบยังส่ง LINE ถึงลูกค้าตามปกติ)</p>
            <p><span class="font-medium text-gray-800">เปิด</span> — โชว์กรอบยืนยันหลังแจ้งเดินทาง พร้อมข้อความยืนยัน / คำเตือนเกี่ยวกับ LINE</p>
        </x-slot:details>
    </x-settings.toggle-row>

    @php
        $signModeLabels = (array) config('mobile.sign_mode_labels', []);
        $signModeSections = [
            'mobile_sign_mode_tes' => [
                'label' => config('mobile.settings_labels.mobile_sign_mode_tes', 'พนักงานเก็บขน (TES)'),
                'hint' => 'ขั้นตอนหลังลูกค้ายืนยัน — บันทึกพนักงานขับรถ/เก็บขน',
                'options' => (array) config('mobile.sign_modes.tes', ['signature', 'none']),
            ],
            'mobile_sign_mode_customer' => [
                'label' => config('mobile.settings_labels.mobile_sign_mode_customer', 'ลูกค้า/โรงพยาบาล'),
                'hint' => 'หลังถ่ายรูปหลักฐาน — PIN ใช้รหัสที่ตั้งในโรงพยาบาล · ไม่ลงชื่อ = บันทึกผู้ใช้ที่ login',
                'options' => (array) config('mobile.sign_modes.customer', ['signature', 'pin', 'none']),
            ],
            'mobile_sign_mode_fac' => [
                'label' => config('mobile.settings_labels.mobile_sign_mode_fac', 'เจ้าหน้าที่โรงกำจัด'),
                'hint' => 'ขั้นตอนส่งมอบที่โรงกำจัด',
                'options' => (array) config('mobile.sign_modes.fac', ['signature', 'none']),
            ],
        ];
    @endphp

    <div class="mt-6 border-t border-gray-100 pt-5">
        <h4 class="mb-1 text-sm font-semibold text-gray-900">วิธียืนยันตัวตนในแอปมือถือ</h4>
        <p class="mb-4 text-xs text-gray-500">กำหนดว่าแต่ละจุดใช้ลายเซ็นหน้าจอ, PIN ลูกค้า หรือข้าม (บันทึกผู้ใช้ที่ login)</p>
        <div class="space-y-4">
            @foreach($signModeSections as $fieldName => $section)
                @php
                    $current = old($fieldName, $values[$fieldName] ?? config('mobile.defaults.'.$fieldName, 'signature'));
                @endphp
                <div>
                    <label for="{{ $fieldName }}" class="{{ $fl }}">{{ $section['label'] }}</label>
                    <select id="{{ $fieldName }}" name="{{ $fieldName }}" class="{{ $fc }}">
                        @foreach($section['options'] as $option)
                            <option value="{{ $option }}" @selected($current === $option)>
                                {{ $signModeLabels[$option] ?? $option }}
                            </option>
                        @endforeach
                    </select>
                    <p class="{{ $fh }}">{{ $section['hint'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</x-settings.field-subsection>

<x-settings.field-subsection
    id="rules-start-work"
    title="เริ่มงาน & โรงกำจัด"
    description="GPS, พื้นที่เช็คอิน และการเลือกโรงกำจัด"
    icon="fa-industry"
    icon-bg="bg-orange-100"
    icon-color="text-orange-600"
>
    <x-settings.toggle-row
        name="mobile_require_gps"
        label="บังคับเปิด GPS ก่อนใช้งาน"
        hint="แอปจะขอเปิด GPS ก่อนเข้าเมนูหลัก"
        hint-in-details
        :checked="$checked('mobile_require_gps')"
    />

    <x-settings.toggle-row
        name="mobile_allow_outside_factory_checkin"
        label="อนุญาตเช็คอินเริ่มงานนอกพื้นที่โรงกำจัด (ทั้งแอป)"
        hint="เช็คอินได้แม้อยู่นอกรัศมี — แสดงคำเตือน · ค่ารายบุคคลแทนที่ได้"
        hint-in-details
        :checked="$checked('mobile_allow_outside_factory_checkin')"
    />

    <x-settings.toggle-row
        name="mobile_show_all_start_work_factories"
        label="แสดงโรงกำจัดเริ่มงานทั้งหมดในแอป"
        hint="เปิด = dropdown ทุกแห่ง · ปิด = เฉพาะจากแผน/สายงาน"
        hint-in-details
        :checked="$checked('mobile_show_all_start_work_factories')"
    />

    <x-settings.toggle-row
        name="mobile_checkin_prepare_factory_selector_enabled"
        label="แสดงกล่องเลือกโรงกำจัด (หน้าสแกนเข้างาน)"
        hint="ปิด = ใช้โรงกำจัดหลักจากแผนงานอัตโนมัติ"
        hint-in-details
        :checked="$checked('mobile_checkin_prepare_factory_selector_enabled')"
    />
</x-settings.field-subsection>

        <x-settings.field-subsection
            id="rules-departure"
            title="ก่อนเดินทาง"
            description="เงื่อนไขสแกนก่อนกด「เดินทาง」ไปโรงพยาบาล"
            icon="fa-truck-fast"
            icon-bg="bg-blue-100"
            icon-color="text-blue-600"
        >
    <x-settings.toggle-row
        name="mobile_require_employee_before_departure"
        label="บังคับสแกนบัตรพนักงาน"
        hint="ต้องสแกนบัตรพนักงานตามกฎล็อกเมนูหน้าแรกก่อนเดินทาง"
        hint-in-details
        :checked="$checked('mobile_require_employee_before_departure')"
    />
    <x-settings.toggle-row
        name="mobile_require_car_before_departure"
        label="บังคับสแกนรถเก็บขน"
        hint="ต้องสแกนรถที่หน้าเช็คอินเตรียมงานก่อนเดินทาง"
        hint-in-details
        :checked="$checked('mobile_require_car_before_departure')"
    />
    <x-settings.toggle-row
        name="mobile_require_equipment_before_departure"
        label="บังคับสแกนอุปกรณ์ที่นำไป"
        hint="ต้องสแกนอุปกรณ์อย่างน้อย 1 รายการก่อนเดินทาง"
        hint-in-details
        :checked="$checked('mobile_require_equipment_before_departure')"
    />
    <x-settings.toggle-row
        name="mobile_require_tank_on_truck_before_departure"
        label="บังคับสแกนถังขึ้นรถ"
        hint="ต้องสแกนถังขึ้นรถอย่างน้อย 1 ถังก่อนเดินทาง — ยกเว้นเมื่องานวันนี้ของทีมเป็นขยะโยน หรือขนย้ายบางส่วน ทั้งหมด"
        hint-in-details
        :checked="$checked('mobile_require_tank_on_truck_before_departure')"
    />
</x-settings.field-subsection>
