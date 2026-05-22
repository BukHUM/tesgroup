<div id="addRouteModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="addRouteModalTitle">
    <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-[2px]" data-dismiss-route-modal></div>
    <div class="flex min-h-full items-center justify-center p-4 sm:p-6 md:p-8">
        <div class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
            <div class="border-b border-gray-200 bg-gradient-to-r from-primary-50 to-white px-6 py-5 sm:px-7">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <h3 id="addRouteModalTitle" class="flex items-center gap-2.5 text-lg font-semibold text-gray-900">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-100 text-primary-600">
                                <i class="fas fa-route"></i>
                            </span>
                            เพิ่มสายงาน
                        </h3>
                        <p class="mt-2 pl-11 text-sm leading-relaxed text-gray-500">
                            สร้างสายงานใหม่ภายใต้ภูมิภาคที่เลือก — รหัสสายต้องไม่ซ้ำทั้งระบบ
                        </p>
                    </div>
                    <button type="button"
                            class="shrink-0 rounded-lg p-2 text-gray-400 transition hover:bg-white/80 hover:text-gray-600"
                            data-dismiss-route-modal
                            aria-label="ปิด">
                        <i class="fas fa-times text-lg"></i>
                    </button>
                </div>
            </div>

            <div id="addRouteForm">
                <div class="space-y-5 px-6 py-6 sm:px-7 sm:py-7">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">ภูมิภาค</label>
                        <div id="modal_region_readonly_wrap">
                            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-slate-50 px-4 py-3.5">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-primary-600 shadow-sm">
                                    <i class="fas fa-map-marked-alt text-sm"></i>
                                </span>
                                <p id="modal_region_label" class="min-w-0 text-sm font-medium leading-snug text-gray-900">—</p>
                            </div>
                        </div>
                        <div id="modal_region_pick_wrap" class="hidden">
                            <select id="modal_region_select"
                                    class="tes-input w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500">
                                <option value="">-- เลือกภูมิภาค --</option>
                                @foreach($regions ?? [] as $region)
                                    <option value="{{ $region->id }}">{{ $region->parent_zone_name }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1.5 text-xs text-gray-500">เลือกภูมิภาคที่จะเพิ่มสายงานใหม่</p>
                        </div>
                        <input type="hidden" id="modal_parent_id" value="">
                    </div>

                    <div>
                        <label for="modal_parent_zone_code" class="mb-2 block text-sm font-medium text-gray-700">
                            รหัสสาย <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="modal_parent_zone_code" maxlength="50" autocomplete="off"
                               class="tes-input w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
                               placeholder="เช่น 001, LINE-A">
                        <p id="modal_code_error" class="mt-2 hidden text-sm text-red-600"></p>
                    </div>

                    <div>
                        <label for="modal_parent_zone_name" class="mb-2 block text-sm font-medium text-gray-700">
                            รายละเอียดสายงาน <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="modal_parent_zone_name" maxlength="255" autocomplete="off"
                               class="tes-input w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
                               placeholder="เช่น สายเก็บกลางเมือง">
                        <p id="modal_name_error" class="mt-2 hidden text-sm text-red-600"></p>
                    </div>

                    <p id="modal_form_error" class="hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"></p>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50/90 px-6 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-7 sm:py-5">
                    <button type="button" data-dismiss-route-modal
                            class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
                        ยกเลิก
                    </button>
                    <button type="button" id="modal_route_submit"
                            class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-primary-700 disabled:opacity-50">
                        <i class="fas fa-save mr-2"></i>บันทึกสายงาน
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
