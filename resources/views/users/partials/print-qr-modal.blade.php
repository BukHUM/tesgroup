<div id="user-print-qr-modal"
     class="fixed inset-0 z-[70] hidden overflow-y-auto"
     aria-hidden="true"
     role="dialog"
     aria-labelledby="user-print-qr-modal-title">
    <div class="fixed inset-0 bg-gray-900/50" data-dismiss-user-print-qr></div>
    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-lg rounded-xl bg-white shadow-xl border border-gray-200">
            <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                <h3 id="user-print-qr-modal-title" class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-qrcode text-primary-600 mr-2"></i>พิมพ์ QR Code พนักงาน (PDF)
                </h3>
                <button type="button"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        data-dismiss-user-print-qr
                        aria-label="ปิด">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="user-print-qr-form" class="px-5 py-4 space-y-4" target="_blank" method="GET" action="{{ route('users.print-qr-pdf') }}">
                <p class="text-sm text-gray-600">
                    เลือกแผนก/ตำแหน่งและสถานะ — ไฟล์ PDF ขนาด A4 จัดสติกเกอร์ 4×6 ต่อหน้า (เฉพาะพนักงานที่มี QR แล้ว)
                </p>

                <div>
                    <label for="user_print_department" class="block text-sm font-medium text-gray-700 mb-1">
                        แผนก/ตำแหน่ง <span class="text-gray-400 font-normal">(ไม่บังคับ)</span>
                    </label>
                    <select id="user_print_department"
                            name="department"
                            class="w-full h-10 px-3 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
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
                            class="w-full h-10 px-3 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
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

                <div class="flex flex-wrap gap-2 justify-end border-t border-gray-100 pt-4">
                    <button type="button"
                            data-dismiss-user-print-qr
                            class="inline-flex h-10 items-center px-4 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">
                        ยกเลิก
                    </button>
                    <button type="submit"
                            class="inline-flex h-10 items-center px-4 text-sm font-medium text-white bg-primary-600 rounded-lg hover:bg-primary-700">
                        <i class="fas fa-file-pdf mr-2"></i>ดาวน์โหลด PDF
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
