@php
    $triState = static function (string $field, $user, bool $isCreate): string {
        $old = old($field);
        if ($old !== null) {
            return (string) $old;
        }
        if ($isCreate || $user === null) {
            return 'inherit';
        }
        $value = $user->{$field} ?? null;
        if ($value === null) {
            return 'inherit';
        }

        return $value ? '1' : '0';
    };
    $isCreate = $isCreate ?? false;
    $selectClass = $fc ?? 'w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
@endphp

<div class="mt-4 space-y-4 rounded-lg border border-amber-200/70 bg-amber-50/40 p-3 ring-1 ring-amber-100/60">
    <p class="text-xs font-medium text-amber-900">นโยบายเช็คอินเริ่มงาน (แอปมือถือ)</p>
    <p class="text-[11px] leading-relaxed text-amber-800/90">
        เลือก <strong>ใช้ค่าทั้งระบบ</strong> เพื่อใช้การตั้งค่าจาก
        <a href="{{ route('settings.mobile.index', ['tab' => 'rules']) }}" class="underline" target="_blank" rel="noopener">ตั้งค่าแอปมือถือ → กฎการใช้งาน</a>
        — ค่ารายบุคคลจะแทนที่ค่าทั้งระบบเมื่อไม่ใช่ "ใช้ค่าทั้งระบบ"
    </p>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="mobile_allow_outside_factory_checkin" class="{{ $fl ?? 'mb-1.5 block text-sm font-medium text-gray-700' }}">
                เช็คอินนอกพื้นที่โรงกำจัด
            </label>
            <select id="mobile_allow_outside_factory_checkin"
                    name="mobile_allow_outside_factory_checkin"
                    class="{{ $selectClass }}">
                <option value="inherit" @selected($triState('mobile_allow_outside_factory_checkin', $user ?? null, $isCreate) === 'inherit')>ใช้ค่าทั้งระบบ</option>
                <option value="1" @selected($triState('mobile_allow_outside_factory_checkin', $user ?? null, $isCreate) === '1')>อนุญาต (เตือนเมื่อนอกพื้นที่)</option>
                <option value="0" @selected($triState('mobile_allow_outside_factory_checkin', $user ?? null, $isCreate) === '0')>บังคับอยู่ในรัศมีเท่านั้น</option>
            </select>
            <p class="{{ $fh ?? 'mt-1 text-xs text-gray-500' }}">เมื่ออนุญาต — แอปยังบันทึกได้แต่จะแสดงคำเตือนชัดเจนหากอยู่นอกรัศมี</p>
        </div>

        <div>
            <label for="mobile_show_all_start_work_factories" class="{{ $fl ?? 'mb-1.5 block text-sm font-medium text-gray-700' }}">
                ตัวเลือกโรงกำจัดเริ่มงาน
            </label>
            <select id="mobile_show_all_start_work_factories"
                    name="mobile_show_all_start_work_factories"
                    class="{{ $selectClass }}">
                <option value="inherit" @selected($triState('mobile_show_all_start_work_factories', $user ?? null, $isCreate) === 'inherit')>ใช้ค่าทั้งระบบ</option>
                <option value="1" @selected($triState('mobile_show_all_start_work_factories', $user ?? null, $isCreate) === '1')>แสดงโรงกำจัดทั้งหมด</option>
                <option value="0" @selected($triState('mobile_show_all_start_work_factories', $user ?? null, $isCreate) === '0')>แสดงเฉพาะที่กำหนด (สายงาน/แผน/มอบหมาย)</option>
            </select>
            <p class="{{ $fh ?? 'mt-1 text-xs text-gray-500' }}">ควบคู่กับสายงานและโรงกำจัดที่มอบหมายด้านบน</p>
        </div>
    </div>
</div>
