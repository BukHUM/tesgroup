{{-- Modal เพิ่มสายงาน --}}
<div id="createRouteModal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
    <div class="absolute inset-0 bg-black/50" data-route-modal-backdrop></div>
    <div class="relative mx-auto mt-8 mb-8 w-full max-w-xl px-4 max-h-[90vh] overflow-y-auto">
        <div class="rounded-xl bg-white shadow-xl border border-gray-200 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 bg-slate-50 sticky top-0 z-10">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">เพิ่มสายงาน</h3>
                    <p class="text-xs text-gray-500 mt-0.5">รหัสสาย → ภูมิภาค → จังหวัด → รายละเอียด</p>
                </div>
                <button type="button" class="text-gray-500 hover:text-gray-700" data-route-modal-close>
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="createRouteForm" action="{{ route('parent-zones.routes.store') }}" method="POST" class="p-5">
                @csrf

                <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <p class="font-medium mb-1"><i class="fas fa-info-circle mr-1"></i> รหัสสายงาน (เช่น 001, 002, 003)</p>
                    <p class="text-xs text-amber-900/90">รหัสสายต้องไม่ซ้ำในภูมิภาคเดียวกัน — เลือกได้หลายภูมิภาคหรือทุกภูมิภาค</p>
                </div>

                <div class="mb-4">
                    <label for="create_parent_zone_code" class="block text-sm font-medium text-gray-700 mb-2">รหัสสาย <span class="text-red-500">*</span></label>
                    <input type="text" id="create_parent_zone_code" name="parent_zone_code" value="{{ old('parent_zone_code') }}" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('parent_zone_code') border-red-500 @enderror"
                           maxlength="50" placeholder="เช่น 001, LINE-A">
                    @error('parent_zone_code')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-4">
                    <label class="inline-flex items-center gap-2 cursor-pointer mb-2">
                        <input type="checkbox" id="create_apply_all_regions" name="apply_all_regions" value="1"
                               @checked(old('apply_all_regions'))
                               class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <span class="text-sm font-medium text-gray-700">เลือกทุกภูมิภาค (1 เรคอร์ด)</span>
                    </label>
                    <label for="create_parent_ids" class="block text-sm font-medium text-gray-700 mb-2">ภูมิภาค <span class="text-red-500">*</span></label>
                    <div id="createRouteRegionAllDisplay" class="@if(old('apply_all_regions')) @else hidden @endif mb-2">
                        <select disabled class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-800">
                            <option selected>ทุกภูมิภาค</option>
                        </select>
                    </div>
                    <select name="parent_ids[]" id="create_parent_ids" multiple required
                            class="w-full min-h-[10rem] px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('parent_ids') border-red-500 @enderror @if(old('apply_all_regions')) hidden @endif">
                        @foreach($regionOptions as $r)
                            <option value="{{ $r->id }}" @selected(collect(old('parent_ids', []))->contains((string) $r->id) || collect(old('parent_ids', []))->contains($r->id))>{{ $r->parent_zone_name }}@if($r->parent_zone_code) ({{ $r->parent_zone_code }})@endif</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">กด Ctrl/Cmd + คลิก เพื่อเลือกหลายภูมิภาค</p>
                    @error('parent_ids')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @include('parent-zones.partials.route-province-fields', [
                    'provinceSelectId' => 'create_thailand_province_ids',
                    'provinceSectionId' => 'createRouteProvinceSection',
                    'selectedProvinceIds' => old('thailand_province_ids', []),
                ])

                @include('parent-zones.partials.route-hospital-types-fields', [
                    'hospitalTypeOptions' => $hospitalTypeOptions,
                    'selectedHospitalTypeIds' => old('hospital_type_ids', []),
                    'showHospitalTypes' => (bool) old('apply_all_regions'),
                    'hospitalTypesSelectId' => 'create_hospital_type_ids',
                    'hospitalTypesSectionId' => 'createRouteHospitalTypesSection',
                ])

                <div class="mb-4">
                    <label for="create_parent_zone_name" class="block text-sm font-medium text-gray-700 mb-2">รายละเอียดสายงาน <span class="text-red-500">*</span></label>
                    <input type="text" id="create_parent_zone_name" name="parent_zone_name" value="{{ old('parent_zone_name') }}" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('parent_zone_name') border-red-500 @enderror"
                           maxlength="255" placeholder="เช่น สายเก็บกลางเมือง">
                    @error('parent_zone_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-4 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 space-y-3">
                    <label class="inline-flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" name="mobile_allow_outside_factory_checkin" value="1"
                               @checked(old('mobile_allow_outside_factory_checkin'))
                               class="mt-1 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <span>
                            <span class="block text-sm font-medium text-gray-800">เช็คอินนอกพื้นที่โรงกำจัดได้ (สายวิ่งหลายจังหวัด)</span>
                            <span class="block text-xs text-gray-600 mt-0.5">พนักงานในสายนี้สแกนเริ่มงานได้แม้อยู่นอกรัศมีโรงกำจัด — ระบบบันทึกพิกัดจริงและเตือนเมื่ออยู่นอกพื้นที่</span>
                        </span>
                    </label>
                    <label class="inline-flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" name="mobile_skip_tank_on_truck" value="1"
                               @checked(old('mobile_skip_tank_on_truck'))
                               class="mt-1 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <span>
                            <span class="block text-sm font-medium text-gray-800">ขยะถุงโยน — ไม่ต้องสแกนถังขึ้นรถ</span>
                            <span class="block text-xs text-gray-600 mt-0.5">พนักงานในสายนี้ข้ามขั้น「ถังมูลฝอยขึ้นรถ」ได้ — ยังต้องสแกนบัตร พนักงาน รถ และอุปกรณ์ตามที่ตั้งค่า</span>
                        </span>
                    </label>
                </div>

                <div class="mb-5">
                    <span class="block text-sm font-medium text-gray-700 mb-2">สถานะ</span>
                    <div class="flex items-center space-x-4">
                        <label class="flex items-center">
                            <input type="radio" name="inactive" value="0" @checked(old('inactive', '0') == '0') class="h-4 w-4 text-primary-600 border-gray-300">
                            <span class="ml-2 text-sm text-gray-700">ใช้งาน</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="inactive" value="1" @checked(old('inactive') == '1') class="h-4 w-4 text-primary-600 border-gray-300">
                            <span class="ml-2 text-sm text-gray-700">หยุดใช้งาน</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50" data-route-modal-close>ยกเลิก</button>
                    <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                        <i class="fas fa-save mr-2"></i>บันทึก
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal แก้ไขสายงาน --}}
<div id="editRouteModal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
    <div class="absolute inset-0 bg-black/50" data-route-modal-backdrop></div>
    <div class="relative mx-auto mt-8 mb-8 w-full max-w-xl px-4 max-h-[90vh] overflow-y-auto">
        <div class="rounded-xl bg-white shadow-xl border border-gray-200 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 bg-slate-50 sticky top-0 z-10">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">แก้ไขสายงาน</h3>
                    <p class="text-xs text-gray-500 mt-0.5">ปรับรหัสสาย ภูมิภาค จังหวัด และรายละเอียด</p>
                </div>
                <button type="button" class="text-gray-500 hover:text-gray-700" data-route-modal-close>
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="editRouteForm" action="#" method="POST" class="p-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="zone_kind" value="route">
                <input type="hidden" name="return_to" id="edit_return_to" value="">

                <div class="mb-4">
                    <label class="inline-flex items-center gap-2 cursor-pointer mb-2">
                        <input type="checkbox" id="edit_applies_all_regions" name="applies_all_regions" value="1"
                               class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <span class="text-sm font-medium text-gray-700">สายงานนี้ใช้ได้ทุกภูมิภาค (1 เรคอร์ด)</span>
                    </label>
                    <label for="edit_parent_id" class="block text-sm font-medium text-gray-700 mb-2">ภูมิภาค <span class="text-red-500">*</span></label>
                    <div id="editRouteRegionAllDisplay" class="hidden mb-2">
                        <select disabled class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-800">
                            <option selected>ทุกภูมิภาค</option>
                        </select>
                    </div>
                    <select name="parent_id" id="edit_parent_id" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">— เลือกภูมิภาค —</option>
                        @foreach($regionOptions as $r)
                            <option value="{{ $r->id }}">{{ $r->parent_zone_name }}@if($r->parent_zone_code) ({{ $r->parent_zone_code }})@endif</option>
                        @endforeach
                    </select>
                </div>

                @include('parent-zones.partials.route-province-fields', [
                    'provinceSelectId' => 'edit_thailand_province_ids',
                    'provinceSectionId' => 'editRouteProvinceSection',
                    'selectedProvinceIds' => [],
                ])

                @include('parent-zones.partials.route-hospital-types-fields', [
                    'hospitalTypeOptions' => $hospitalTypeOptions,
                    'selectedHospitalTypeIds' => [],
                    'showHospitalTypes' => false,
                    'hospitalTypesSelectId' => 'edit_hospital_type_ids',
                    'hospitalTypesSectionId' => 'editRouteHospitalTypesSection',
                ])

                <div class="mb-4">
                    <label for="edit_parent_zone_code" class="block text-sm font-medium text-gray-700 mb-2">รหัสสาย <span class="text-red-500">*</span></label>
                    <input type="text" id="edit_parent_zone_code" name="parent_zone_code" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           maxlength="50" placeholder="เช่น 001, LINE-A">
                </div>

                <div class="mb-4">
                    <label for="edit_parent_zone_name" class="block text-sm font-medium text-gray-700 mb-2">รายละเอียดสายงาน <span class="text-red-500">*</span></label>
                    <input type="text" id="edit_parent_zone_name" name="parent_zone_name" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           maxlength="255" placeholder="เช่น สายเก็บกลางเมือง">
                </div>

                <div class="mb-4 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 space-y-3">
                    <label class="inline-flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" id="edit_mobile_allow_outside_factory_checkin"
                               name="mobile_allow_outside_factory_checkin" value="1"
                               class="mt-1 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <span>
                            <span class="block text-sm font-medium text-gray-800">เช็คอินนอกพื้นที่โรงกำจัดได้ (สายวิ่งหลายจังหวัด)</span>
                            <span class="block text-xs text-gray-600 mt-0.5">บันทึกพิกัดจริงตอนสแกน และเตือนเมื่ออยู่นอกรัศมีโรงกำจัดที่เลือก</span>
                        </span>
                    </label>
                    <label class="inline-flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" id="edit_mobile_skip_tank_on_truck"
                               name="mobile_skip_tank_on_truck" value="1"
                               class="mt-1 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <span>
                            <span class="block text-sm font-medium text-gray-800">ขยะถุงโยน — ไม่ต้องสแกนถังขึ้นรถ</span>
                            <span class="block text-xs text-gray-600 mt-0.5">พนักงานในสายนี้ข้ามขั้น「ถังมูลฝอยขึ้นรถ」ได้ในหน้าเช็คอินเตรียมงาน</span>
                        </span>
                    </label>
                </div>

                <div class="mb-5">
                    <span class="block text-sm font-medium text-gray-700 mb-2">สถานะ</span>
                    <div class="flex items-center space-x-4">
                        <label class="flex items-center">
                            <input type="radio" name="inactive" value="0" class="h-4 w-4 text-primary-600 border-gray-300 edit-inactive-radio">
                            <span class="ml-2 text-sm text-gray-700">ใช้งาน</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="inactive" value="1" class="h-4 w-4 text-primary-600 border-gray-300 edit-inactive-radio">
                            <span class="ml-2 text-sm text-gray-700">หยุดใช้งาน</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50" data-route-modal-close>ยกเลิก</button>
                    <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                        <i class="fas fa-save mr-2"></i>บันทึก
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
