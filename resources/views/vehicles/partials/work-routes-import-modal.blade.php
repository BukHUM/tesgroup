@php
    $vehiclesListExportQuery = request()->only(['search', 'status', 'factory']);
@endphp
<div id="vehicle-work-routes-import-modal"
     class="fixed inset-0 z-[70] hidden overflow-y-auto"
     aria-hidden="true"
     role="dialog"
     aria-labelledby="vehicle-work-routes-import-modal-title">
    <div class="fixed inset-0 bg-gray-900/50" data-dismiss-vehicle-work-routes-import></div>
    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-2xl rounded-xl bg-white shadow-xl border border-gray-200">
            <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                <h3 id="vehicle-work-routes-import-modal-title" class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-file-import text-primary-600 mr-2"></i>นำเข้าสายงานรถ
                </h3>
                <button type="button"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        data-dismiss-vehicle-work-routes-import
                        aria-label="ปิด">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="px-5 py-4 space-y-4">
                <p class="text-sm text-gray-600">
                    อัปโหลดไฟล์ Excel จาก
                    <a href="{{ route('vehicles.export', $vehiclesListExportQuery) }}"
                       class="font-medium text-primary-600 hover:text-primary-800 underline">
                        ส่งออก
                    </a>
                    — ระบบจับคู่ด้วย「ป้ายทะเบียน」หรือ「ID」และอัปเดต「สายงาน」เฉพาะรายการที่เปลี่ยน
                </p>

                <div>
                    <label for="vehicle_work_routes_import_file" class="block text-sm font-medium text-gray-700 mb-1">
                        ไฟล์ Excel (.xlsx)
                    </label>
                    <input type="file"
                           id="vehicle_work_routes_import_file"
                           accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                           class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-700 hover:file:bg-primary-100">
                </div>

                <div id="vehicle-work-routes-import-preview" class="hidden rounded-lg border border-gray-200 bg-slate-50 p-4 space-y-3">
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm">
                        <div class="rounded-md bg-white border border-gray-200 px-3 py-2">
                            <div class="text-xs text-gray-500">จะอัปเดต</div>
                            <div id="vehicle-work-routes-import-update-count" class="text-lg font-semibold text-primary-700">0</div>
                        </div>
                        <div class="rounded-md bg-white border border-gray-200 px-3 py-2">
                            <div class="text-xs text-gray-500">ข้าม (ตรงแล้ว)</div>
                            <div id="vehicle-work-routes-import-skipped-count" class="text-lg font-semibold text-gray-700">0</div>
                        </div>
                        <div class="rounded-md bg-white border border-gray-200 px-3 py-2">
                            <div class="text-xs text-gray-500">ไม่พบรถ</div>
                            <div id="vehicle-work-routes-import-not-found-count" class="text-lg font-semibold text-amber-700">0</div>
                        </div>
                        <div class="rounded-md bg-white border border-gray-200 px-3 py-2">
                            <div class="text-xs text-gray-500">ไม่มีสายในไฟล์</div>
                            <div id="vehicle-work-routes-import-no-routes-count" class="text-lg font-semibold text-gray-700">0</div>
                        </div>
                        <div class="rounded-md bg-white border border-gray-200 px-3 py-2">
                            <div class="text-xs text-gray-500">สายไม่ตรงในระบบ</div>
                            <div id="vehicle-work-routes-import-unresolved-count" class="text-lg font-semibold text-amber-700">0</div>
                        </div>
                    </div>

                    <div id="vehicle-work-routes-import-preview-table-wrap" class="hidden">
                        <p class="text-xs font-medium text-gray-600 mb-2">ตัวอย่างรายการที่จะอัปเดต (สูงสุด 25 รายการ)</p>
                        <div class="overflow-x-auto rounded-md border border-gray-200 bg-white">
                            <table class="min-w-full text-xs">
                                <thead class="bg-gray-50 text-gray-600">
                                    <tr>
                                        <th class="px-3 py-2 text-left">ป้ายทะเบียน</th>
                                        <th class="px-3 py-2 text-left">เดิม</th>
                                        <th class="px-3 py-2 text-left">ใหม่</th>
                                    </tr>
                                </thead>
                                <tbody id="vehicle-work-routes-import-preview-body" class="divide-y divide-gray-100"></tbody>
                            </table>
                        </div>
                    </div>

                    <p id="vehicle-work-routes-import-empty-note" class="hidden text-sm text-gray-600">
                        ไม่มีรายการที่ต้องอัปเดต — ข้อมูลสายงานตรงกับระบบแล้ว
                    </p>
                </div>

                <p id="vehicle-work-routes-import-error" class="hidden text-sm text-red-600"></p>
            </div>

            <form id="vehicle-work-routes-import-form"
                  method="POST"
                  action="{{ route('vehicles.import') }}"
                  enctype="multipart/form-data"
                  class="flex flex-wrap gap-2 justify-end border-t border-gray-100 px-5 py-4">
                @csrf
                <input type="file" name="file" id="vehicle_work_routes_import_form_file" class="hidden">
                <button type="button"
                        data-dismiss-vehicle-work-routes-import
                        class="inline-flex h-10 items-center px-4 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">
                    ยกเลิก
                </button>
                <button type="button"
                        id="vehicle-work-routes-import-check-btn"
                        class="inline-flex h-10 items-center px-4 text-sm font-medium text-primary-700 bg-primary-50 rounded-lg hover:bg-primary-100">
                    <i class="fas fa-search mr-2"></i>ตรวจสอบไฟล์
                </button>
                <button type="submit"
                        id="vehicle-work-routes-import-submit-btn"
                        disabled
                        class="inline-flex h-10 items-center px-4 text-sm font-medium text-white bg-primary-600 rounded-lg hover:bg-primary-700 disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fas fa-file-import mr-2"></i>ยืนยันนำเข้า
                </button>
            </form>
        </div>
    </div>
</div>
