@php
    $selectClass = 'w-full h-10 px-3 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500/40';
@endphp

<x-print-qr-modal
    entity="user"
    title="พิมพ์ QR Code พนักงาน (PDF)"
    :action="route('users.print-qr-pdf')"
>
    <p class="text-sm text-gray-600">
        เลือกแผนก/ตำแหน่งและสถานะ — ไฟล์ PDF ขนาด A4 จัดสติกเกอร์ 4×6 ต่อหน้า (เฉพาะพนักงานที่มี QR แล้ว)
    </p>

    <div>
        <label for="user_print_department" class="block text-sm font-medium text-gray-700 mb-1">
            แผนก/ตำแหน่ง <span class="text-gray-400 font-normal">(ไม่บังคับ)</span>
        </label>
        <select id="user_print_department"
                name="department"
                class="{{ $selectClass }}">
            <option value="">— ทุกแผนก/ตำแหน่ง —</option>
            @foreach($departments as $department)
                <option value="{{ $department->dep_id }}" @selected(request('department') == $department->dep_id)>
                    {{ $department->dep_id }} - {{ $department->dep_name }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="user_print_status" class="block text-sm font-medium text-gray-700 mb-1">สถานะบัญชี</label>
        <select id="user_print_status"
                name="status"
                class="{{ $selectClass }}">
            <option value="active" selected>ใช้งานอยู่</option>
            <option value="inactive">ระงับ</option>
            <option value="all">ทุกสถานะ</option>
        </select>
    </div>

    <div>
        <input type="hidden" name="mobile_only" value="0">
        <label class="flex cursor-pointer items-start gap-3 rounded-md border border-gray-200 bg-slate-50/80 px-3 py-3">
            <input type="checkbox"
                   name="mobile_only"
                   value="1"
                   checked
                   class="mt-0.5 rounded border-gray-300 text-primary-600">
            <span>
                <span class="block text-sm font-medium text-gray-900">เฉพาะบทบาทที่ login มือถือได้</span>
                <span class="mt-0.5 block text-xs text-gray-500">กรองตาม allow_mobile_login ของบทบาท</span>
            </span>
        </label>
    </div>
</x-print-qr-modal>
