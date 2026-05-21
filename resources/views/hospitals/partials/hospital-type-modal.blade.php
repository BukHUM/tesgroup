<div id="addHospitalTypeModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="addHospitalTypeModalTitle">
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-[2px]" data-dismiss-hospital-type-modal></div>
    <div class="flex min-h-full items-center justify-center p-4 sm:p-6 md:p-8">
        <div class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
            <div class="border-b border-gray-200 bg-gradient-to-r from-primary-50 to-white px-6 py-5 sm:px-7">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h3 id="addHospitalTypeModalTitle" class="flex items-center gap-2.5 text-lg font-semibold text-gray-900">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-100 text-primary-600">
                                <i class="fas fa-hospital"></i>
                            </span>
                            เพิ่มประเภทโรงพยาบาล
                        </h3>
                        <p class="mt-2 pl-11 text-sm leading-relaxed text-gray-500">
                            กำหนดชื่อประเภทใหม่สำหรับเลือกในฟอร์ม — ชื่อต้องไม่ซ้ำกับที่มีอยู่
                        </p>
                    </div>
                    <button type="button"
                            class="shrink-0 rounded-lg p-2 text-gray-400 transition hover:bg-white/80 hover:text-gray-600"
                            data-dismiss-hospital-type-modal
                            aria-label="ปิด">
                        <i class="fas fa-times text-lg"></i>
                    </button>
                </div>
            </div>

            <div id="addHospitalTypeForm">
                <div class="space-y-5 px-6 py-6 sm:px-7 sm:py-7">
                    <div>
                        <label for="modal_type_name" class="mb-2 block text-sm font-medium text-gray-700">
                            ชื่อประเภท <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="modal_type_name" maxlength="50" autocomplete="off"
                               class="tes-input w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
                               placeholder="เช่น คลินิก, ศูนย์การแพทย์">
                        <p id="modal_type_name_error" class="mt-2 hidden text-sm text-red-600"></p>
                    </div>

                    <p id="modal_hospital_type_form_error" class="hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"></p>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50/90 px-6 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-7 sm:py-5">
                    <button type="button" data-dismiss-hospital-type-modal
                            class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
                        ยกเลิก
                    </button>
                    <button type="button" id="modal_hospital_type_submit"
                            class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-primary-700 disabled:opacity-50">
                        <i class="fas fa-save mr-2"></i>บันทึกประเภท
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
