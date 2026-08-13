@php
    $fc = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-1.5 block text-sm font-medium text-gray-700';
    $fh = 'mt-1 text-xs leading-relaxed text-gray-500';
@endphp

<x-settings.maintenance-section
    title="กฎการทำงานภาคสนาม"
    description="ใช้กับพนักงานทั่วไปเมื่อไม่ได้ bypass — ฝั่ง server enforce แล้วสำหรับเช็คอินหน้างาน"
    icon="fa-location-crosshairs"
    icon-bg="bg-emerald-100"
    icon-color="text-emerald-600"
>
    <div class="space-y-4">
        <x-settings.toggle-row
            name="mobile_require_gps"
            label="บังคับเปิด GPS ก่อนใช้งาน"
            hint="แอปจะขอเปิด GPS ก่อนเข้าเมนูหลัก"
            :checked="$checked('mobile_require_gps')"
        />

        <x-settings.toggle-row
            name="mobile_block_today_when_backlog_pending"
            label="บังคับเคลียร์งานเก็บขนค้างก่อนทำรายการวันนี้"
            hint="เมื่อเปิด — แอปจะซ่อนรายการวันนี้และแสดงคำเตือนจนกว่าจะปิดงานค้าง (doc_date ก่อนวันนี้) ให้ครบ"
            :checked="$checked('mobile_block_today_when_backlog_pending')"
        />

        <x-settings.toggle-row
            name="mobile_block_today_when_scheduled_due_pending"
            label="บังคับเคลียร์งานต้องเข้าตามกำหนดก่อนทำรายการอื่น"
            hint="เมื่อเปิด — แอปจะซ่อนรายการวันนี้จนกว่าจะปิดงาน「ต้องเข้าตามกำหนด」(งานค้างที่มีตารางเก็บวันนี้) ให้ครบ"
            :checked="$checked('mobile_block_today_when_scheduled_due_pending')"
        />

        <x-settings.toggle-row
            name="mobile_allow_outside_factory_checkin"
            label="อนุญาตเช็คอินเริ่มงานนอกพื้นที่โรงกำจัด (ทั้งแอป)"
            hint="เมื่อเปิด — พนักงานเช็คอินได้แม้อยู่นอกรัศมี แอปจะแสดงคำเตือน — ค่ารายบุคคลในหน้าแก้ไขพนักงานแทนที่ค่านี้ได้"
            :checked="$checked('mobile_allow_outside_factory_checkin')"
        />

        <x-settings.toggle-row
            name="mobile_show_all_start_work_factories"
            label="แสดงโรงกำจัดเริ่มงานทั้งหมดในแอป (ทั้งแอป)"
            hint="เมื่อเปิด — dropdown โรงกำจัดแสดงทุกแห่ง — ปิด = แสดงเฉพาะจากแผน/สายงาน/มอบหมาย — ค่ารายบุคคลแทนที่ได้"
            :checked="$checked('mobile_show_all_start_work_factories')"
        />

        <x-settings.toggle-row
            name="mobile_checkin_prepare_factory_selector_enabled"
            label="แสดงกล่องเลือกโรงกำจัดเริ่มงาน (หน้าสแกนเข้างาน)"
            hint="เมื่อปิด — ซ่อน dropdown โรงกำจัดบนหน้า「สแกนเข้างาน / อุปกรณ์ขึ้นรถ」แอปจะใช้โรงกำจัดหลักจากแผนงานอัตโนมัติ"
            :checked="$checked('mobile_checkin_prepare_factory_selector_enabled')"
        />

        <x-settings.toggle-row
            name="mobile_require_equipment_return_before_end_day"
            label="บังคับสแกนคืนอุปกรณ์ก่อนจบวัน"
            hint="เมื่อเปิด — ต้องสแกนคืนรถ/อุปกรณ์ที่เช็คอินตอนเริ่มงานครบก่อนกด「จบวัน」— ปิด = กดจบวันได้เลย (ระบบเช็คเอาท์อัตโนมัติพร้อมพิกัด)"
            :checked="$checked('mobile_require_equipment_return_before_end_day')"
        />

        <div class="rounded-lg border border-blue-100 bg-blue-50/70 p-4 sm:p-5 space-y-3">
            <div>
                <h4 class="text-sm font-semibold text-gray-900">บังคับสแกนก่อนกด「เดินทาง」</h4>
                <p class="mt-1 text-xs leading-relaxed text-gray-600">
                    เลือกว่าต้องสแกนอะไรที่หน้า「สแกนเข้างาน / อุปกรณ์ขึ้นรถ」ก่อนเริ่มเดินทางไปโรงพยาบาล — แอปและ API จะบล็อกถ้ายังไม่ครบ
                </p>
            </div>
            <x-settings.toggle-row
                name="mobile_require_employee_before_departure"
                label="สแกนบัตรพนักงาน"
                hint="ตรวจจากกฎล็อกเมนูหน้าแรก — ต้องสแกนบัตรพนักงานวันนี้ (หรือภายในเวลาที่กำหนด)"
                :checked="$checked('mobile_require_employee_before_departure')"
            />
            <x-settings.toggle-row
                name="mobile_require_car_before_departure"
                label="สแกนรถเก็บขน"
                hint="ต้องสแกนรถที่หน้าเช็คอินเตรียมงานก่อนกดเดินทาง"
                :checked="$checked('mobile_require_car_before_departure')"
            />
            <x-settings.toggle-row
                name="mobile_require_equipment_before_departure"
                label="สแกนอุปกรณ์ที่นำไป"
                hint="ต้องสแกนอุปกรณ์ (เครื่องชั่ง ปริ๊นเตอร์ ฯลฯ) อย่างน้อย 1 รายการก่อนเดินทาง"
                :checked="$checked('mobile_require_equipment_before_departure')"
            />
            <x-settings.toggle-row
                name="mobile_require_tank_on_truck_before_departure"
                label="สแกนถังขึ้นรถ"
                hint="ต้องสแกนถังขึ้นรถที่หน้าเช็คอินเตรียมงานอย่างน้อย 1 ถังก่อนเดินทาง — ยกเว้นเมื่องานวันนี้ของทีมเป็นห้ามขนย้ายถัง หรือขนย้ายบางส่วน ทั้งหมด"
                :checked="$checked('mobile_require_tank_on_truck_before_departure')"
            />
        </div>

        <div class="rounded-lg border border-slate-200 bg-slate-50/80 p-4 sm:p-5 space-y-4">
            <div>
                <h4 class="text-sm font-semibold text-gray-900">ล็อกเมนูหน้าแรก (บังคับสแกนบัตรพนักงาน)</h4>
                <p class="mt-1 text-xs leading-relaxed text-gray-600">
                    เมื่อเข้าเงื่อนไข แอปจะซ่อนเมนูอื่น เหลือเฉพาะ「สแกนบัตรเข้างาน / นำอุปกรณ์ขึ้นรถ」จนกว่าจะสแกนบัตรพนักงาน (emp) สำเร็จ
                    — ไม่นับการสแกนรถหรืออุปกรณ์ · logout ไม่เกี่ยวกับกฎนี้
                </p>
            </div>

            <div class="rounded-lg border border-amber-100 bg-amber-50 p-3 sm:p-4 text-sm text-amber-950">
                <p class="font-medium text-amber-900">
                    <i class="fas fa-circle-info mr-1" aria-hidden="true"></i>
                    ความต่างของแต่ละโหมด
                </p>
                <ul class="mt-2 space-y-2 text-xs sm:text-sm leading-relaxed list-none pl-0">
                    <li>
                        <span class="font-semibold text-amber-900">เริ่มวันใหม่</span>
                        — ข้ามวันตามปฏิทินไทยแล้วต้องสแกนบัตรก่อนใช้เมนูอื่น
                        <span class="block mt-0.5 text-amber-800/90">
                            ตัวอย่าง: เช็คอินเมื่อวาน 18:00 → วันนี้ 08:00 ยังล็อก (ถือว่าวันใหม่)
                        </span>
                    </li>
                    <li>
                        <span class="font-semibold text-amber-900">ตามการใช้งานล่าสุด</span>
                        — นับจากครั้งที่สแกนบัตรล่าสุด ถ้าเกินจำนวนชั่วโมงที่กำหนดจึงล็อกอีกครั้ง
                        <span class="block mt-0.5 text-amber-800/90">
                            ตัวอย่าง (15 ชม.): เช็คอินเมื่อวาน 18:00 → วันนี้ 08:00 ยังไม่ล็อก · วันนี้ 10:00 ล็อก
                        </span>
                    </li>
                </ul>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="mobile_checkin_gate_mode" class="{{ $fl }}">เลือกโหมด</label>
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
                </div>
                <div>
                    <label for="mobile_checkin_stale_hours" class="{{ $fl }}">ชั่วโมงไม่สแกนบัตร → ล็อกเมนู</label>
                    <input type="number"
                           min="1"
                           max="168"
                           id="mobile_checkin_stale_hours"
                           name="mobile_checkin_stale_hours"
                           value="{{ old('mobile_checkin_stale_hours', $values['mobile_checkin_stale_hours'] ?? '15') }}"
                           class="{{ $fc }}">
                    <p class="{{ $fh }}">ใช้กับโหมด「ตามการใช้งานล่าสุด」เท่านั้น — 1 ถึง 168 ชม. (7 วัน)</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
                <p class="{{ $fh }}">ใช้กับหน้าเช็คอินเริ่มงานในแอปมือถือ</p>
            </div>
        </div>
    </div>
</x-settings.maintenance-section>
