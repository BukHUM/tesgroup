<div id="tx-series-edit-modal" class="fixed inset-0 z-50 hidden" aria-modal="true" role="dialog">
    <div class="absolute inset-0 bg-gray-900/50" data-tx-series-modal-dismiss></div>
    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="w-full max-w-lg rounded-xl bg-white shadow-xl ring-1 ring-gray-200">
            <div class="border-b border-gray-100 px-5 py-4">
                <h3 class="text-lg font-semibold text-gray-900">เลือกขอบเขตการแก้ไข</h3>
                <p class="mt-1 text-sm text-gray-600">รายการนี้อยู่ในชุดสร้างล่วงหน้า — ต้องการแก้ไขอย่างไร?</p>
            </div>
            <div class="space-y-3 px-5 py-4">
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-3 hover:border-primary-300 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50/50">
                    <input type="radio" name="tx_series_scope_choice" value="single" class="mt-1 text-primary-600" checked>
                    <span>
                        <span class="block text-sm font-medium text-gray-900">แก้ไขเฉพาะรายการนี้</span>
                        <span class="block text-xs text-gray-500">ไม่กระทบรายการอื่นในชุด</span>
                    </span>
                </label>
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-3 hover:border-violet-300 has-[:checked]:border-violet-500 has-[:checked]:bg-violet-50/50">
                    <input type="radio" name="tx_series_scope_choice" value="this_and_following" class="mt-1 text-violet-600">
                    <span>
                        <span class="block text-sm font-medium text-gray-900">แก้ไขรายการนี้และที่เหลือทั้งหมด</span>
                        <span class="block text-xs text-gray-500">อัปเดตคนขับ พนักงาน รถ เวลา — รายการที่เสร็จแล้วจะถูกข้าม</span>
                    </span>
                </label>
                <div id="tx-series-preview" class="hidden rounded-lg border border-gray-100 bg-gray-50 px-3 py-2 text-sm text-gray-700"></div>
                <p id="tx-series-preview-loading" class="hidden text-xs text-gray-500">
                    <i class="fas fa-spinner fa-spin mr-1"></i>กำลังคำนวณจำนวนรายการ...
                </p>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-gray-100 px-5 py-4 sm:flex-row sm:justify-end">
                <button type="button" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50" data-tx-series-modal-dismiss>
                    ยกเลิก
                </button>
                <button type="button" id="tx-series-confirm-btn" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                    ยืนยันและบันทึก
                </button>
            </div>
        </div>
    </div>
</div>
