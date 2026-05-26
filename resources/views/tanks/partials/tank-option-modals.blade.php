<div id="addTankMaterialModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-[2px]" data-dismiss-tank-option-modal="material"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
            <div class="border-b border-gray-200 bg-gradient-to-r from-primary-50 to-white px-6 py-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">เพิ่มวัสดุถัง</h3>
                        <p class="mt-1 text-sm text-gray-500">ชื่อวัสดุต้องไม่ซ้ำกับที่มีอยู่</p>
                    </div>
                    <button type="button" class="rounded-lg p-2 text-gray-400 hover:bg-white/80 hover:text-gray-600" data-dismiss-tank-option-modal="material" aria-label="ปิด">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="space-y-4 px-6 py-6">
                <div>
                    <label for="modal_tank_material_name" class="mb-2 block text-sm font-medium text-gray-700">ชื่อวัสดุ <span class="text-red-500">*</span></label>
                    <input type="text" id="modal_tank_material_name" maxlength="100" autocomplete="off"
                           class="tes-input w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm"
                           placeholder="เช่น พลาสติก HDPE">
                    <p id="modal_tank_material_name_error" class="mt-2 hidden text-sm text-red-600"></p>
                </div>
                <p id="modal_tank_material_form_error" class="hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"></p>
            </div>
            <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50/90 px-6 py-4 sm:flex-row sm:justify-end">
                <button type="button" data-dismiss-tank-option-modal="material" class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">ยกเลิก</button>
                <button type="button" id="modal_tank_material_submit" class="rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-primary-700 disabled:opacity-50">
                    <i class="fas fa-save mr-2"></i>บันทึก
                </button>
            </div>
        </div>
    </div>
</div>

<div id="addTankColorModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-[2px]" data-dismiss-tank-option-modal="color"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
            <div class="border-b border-gray-200 bg-gradient-to-r from-violet-50 to-white px-6 py-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">เพิ่มสีถัง</h3>
                        <p class="mt-1 text-sm text-gray-500">ชื่อสีต้องไม่ซ้ำกับที่มีอยู่</p>
                    </div>
                    <button type="button" class="rounded-lg p-2 text-gray-400 hover:bg-white/80 hover:text-gray-600" data-dismiss-tank-option-modal="color" aria-label="ปิด">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="space-y-4 px-6 py-6">
                <div>
                    <label for="modal_tank_color_name" class="mb-2 block text-sm font-medium text-gray-700">ชื่อสี <span class="text-red-500">*</span></label>
                    <input type="text" id="modal_tank_color_name" maxlength="50" autocomplete="off"
                           class="tes-input w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm"
                           placeholder="เช่น ม่วง">
                    <p id="modal_tank_color_name_error" class="mt-2 hidden text-sm text-red-600"></p>
                </div>
                <p id="modal_tank_color_form_error" class="hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"></p>
            </div>
            <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50/90 px-6 py-4 sm:flex-row sm:justify-end">
                <button type="button" data-dismiss-tank-option-modal="color" class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">ยกเลิก</button>
                <button type="button" id="modal_tank_color_submit" class="rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-primary-700 disabled:opacity-50">
                    <i class="fas fa-save mr-2"></i>บันทึก
                </button>
            </div>
        </div>
    </div>
</div>
