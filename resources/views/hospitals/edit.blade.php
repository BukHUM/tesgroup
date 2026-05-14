@extends('layouts.app')

@section('title', 'แก้ไขโรงพยาบาล - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขโรงพยาบาล</h2>
                <p class="text-gray-600">แก้ไขข้อมูลโรงพยาบาล: {{ $hospital->hospital_name }}</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('hospitals.show', $hospital->id) }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-eye mr-2"></i>
                    ดูข้อมูล
                </a>
                <a href="{{ route('hospitals.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <!-- Form -->
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">ข้อมูลโรงพยาบาล</h3>
            </div>
            
            <form action="{{ route('hospitals.update', $hospital->id) }}" method="POST" enctype="multipart/form-data" class="p-6">
                @csrf
                @method('PUT')
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- ชื่อโรงพยาบาล -->
                    <div class="md:col-span-2">
                        <label for="hospital_name" class="block text-sm font-medium text-gray-700 mb-2">
                            ชื่อโรงพยาบาล <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="hospital_name" 
                               name="hospital_name" 
                               value="{{ old('hospital_name', $hospital->hospital_name) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('hospital_name') border-red-500 @enderror"
                               placeholder="กรอกชื่อโรงพยาบาล"
                               required>
                        @error('hospital_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- เบอร์โทรศัพท์ -->
                    <div>
                        <label for="tel" class="block text-sm font-medium text-gray-700 mb-2">
                            เบอร์โทรศัพท์ <span class="text-red-500">*</span>
                        </label>
                        <input type="tel" 
                               id="tel" 
                               name="tel" 
                               value="{{ old('tel', $hospital->tel) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('tel') border-red-500 @enderror"
                               placeholder="02-123-4567"
                               required>
                        @error('tel')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- อีเมลหลัก -->
                    <div>
                        <label for="email011" class="block text-sm font-medium text-gray-700 mb-2">
                            อีเมลหลัก <span class="text-red-500">*</span>
                        </label>
                        <input type="email" 
                               id="email011" 
                               name="email011" 
                               value="{{ old('email011', $hospital->email011) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('email011') border-red-500 @enderror"
                               placeholder="info@hospital.com"
                               required>
                        @error('email011')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- อีเมลสำรอง -->
                    <div>
                        <label for="email012" class="block text-sm font-medium text-gray-700 mb-2">
                            อีเมลสำรอง
                        </label>
                        <input type="email" 
                               id="email012" 
                               name="email012" 
                               value="{{ old('email012', $hospital->email012) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('email012') border-red-500 @enderror"
                               placeholder="backup@hospital.com">
                        @error('email012')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- รหัสโรงพยาบาล -->
                    <div>
                        <label for="hospital_code" class="block text-sm font-medium text-gray-700 mb-2">
                            รหัสโรงพยาบาล
                        </label>
                        <input type="text" 
                               id="hospital_code" 
                               name="hospital_code" 
                               value="{{ old('hospital_code', $hospital->hospital_code) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('hospital_code') border-red-500 @enderror"
                               placeholder="HOS001">
                        @error('hospital_code')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- ประเภทโรงพยาบาล -->
                    <div>
                        <label for="hospital_type" class="block text-sm font-medium text-gray-700 mb-2">
                            ประเภทโรงพยาบาล <span class="text-red-500">*</span>
                        </label>
                        <select id="hospital_type" 
                                name="hospital_type" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('hospital_type') border-red-500 @enderror"
                                required>
                            <option value="">เลือกประเภทโรงพยาบาล</option>
                            <option value="รัฐบาล" {{ old('hospital_type', $hospital->hospital_type) == 'รัฐบาล' ? 'selected' : '' }}>รัฐบาล</option>
                            <option value="เอกชน" {{ old('hospital_type', $hospital->hospital_type) == 'เอกชน' ? 'selected' : '' }}>เอกชน</option>
                            <option value="มหาวิทยาลัย" {{ old('hospital_type', $hospital->hospital_type) == 'มหาวิทยาลัย' ? 'selected' : '' }}>มหาวิทยาลัย</option>
                            <option value="ทหาร" {{ old('hospital_type', $hospital->hospital_type) == 'ทหาร' ? 'selected' : '' }}>ทหาร</option>
                        </select>
                        @error('hospital_type')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    @php
                        $selRegion = old('region_id', $initialRegionId);
                        $selRoute = old('route_id', $initialRouteId);
                    @endphp
                    <!-- ภูมิภาค / สายงาน -->
                    <div>
                        <label for="region_id" class="block text-sm font-medium text-gray-700 mb-2">
                            ภูมิภาค <span class="text-red-500">*</span>
                        </label>
                        <select id="region_id"
                                name="region_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('region_id') border-red-500 @enderror"
                                required>
                            <option value="">เลือกภูมิภาค</option>
                            @foreach($regions as $region)
                                <option value="{{ $region->id }}" {{ (string) $selRegion === (string) $region->id ? 'selected' : '' }}>
                                    {{ $region->parent_zone_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('region_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="route_id" class="block text-sm font-medium text-gray-700 mb-2">
                            สายงาน <span class="text-red-500" id="route_required_mark">*</span>
                        </label>
                        <select id="route_id"
                                name="route_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('route_id') border-red-500 @enderror">
                            <option value="">เลือกภูมิภาคก่อน</option>
                        </select>
                        <p id="route_help" class="mt-1 text-xs text-gray-500 hidden">ภาคนี้ยังไม่มีสายงาน — ระบบจะบันทึกผูกที่ภูมิภาคโดยตรง</p>
                        @error('route_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- เอกสารสัญญา -->
                    <div class="md:col-span-2">
                        <label for="contract_document" class="block text-sm font-medium text-gray-700 mb-2">
                            แนบเอกสารสัญญา (ถ้ามี)
                        </label>
                        @if($hospital->contract_document_path)
                            <div class="mb-2 flex flex-wrap items-center gap-3 text-sm">
                                <a href="{{ route('hospitals.contract-document', $hospital) }}" class="text-primary-600 hover:underline">
                                    <i class="fas fa-file-download mr-1"></i>{{ $hospital->contract_document_original_name ?: 'ดาวน์โหลดเอกสาร' }}
                                </a>
                                <label class="inline-flex items-center gap-2 text-gray-700">
                                    <input type="checkbox" name="remove_contract_document" value="1" class="rounded border-gray-300" {{ old('remove_contract_document') ? 'checked' : '' }}>
                                    <span>ลบไฟล์เดิมเมื่อบันทึก</span>
                                </label>
                            </div>
                        @endif
                        <input type="file"
                               id="contract_document"
                               name="contract_document"
                               accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                               class="w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-gray-100 file:text-gray-700 @error('contract_document') border border-red-500 rounded-lg @enderror">
                        <p class="mt-1 text-xs text-gray-500">อัปโหลดไฟล์ใหม่จะแทนที่ไฟล์เดิม — รองรับ PDF, Word, รูปภาพ — ไม่เกิน 10 MB</p>
                        @error('contract_document')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- เวลาเข้าเก็บขน -->
                    <div class="md:col-span-2">
                        <label for="collection_schedule_note" class="block text-sm font-medium text-gray-700 mb-2">
                            รายละเอียดเวลาเข้าเก็บขน <span class="text-gray-400 font-normal">(ไม่บังคับ)</span>
                        </label>
                        <textarea id="collection_schedule_note"
                                  name="collection_schedule_note"
                                  rows="2"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('collection_schedule_note') border-red-500 @enderror"
                                  placeholder="เช่น จันทร์–ศุกร์ 09:00–11:00 หรือติดต่อล่วงหน้า">{{ old('collection_schedule_note', $hospital->collection_schedule_note) }}</textarea>
                        @error('collection_schedule_note')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- พิกัด GPS -->
                    <div>
                        <label for="latitude" class="block text-sm font-medium text-gray-700 mb-2">
                            ละติจูด
                        </label>
                        <input type="text" 
                               id="latitude" 
                               name="latitude" 
                               value="{{ old('latitude', $hospital->latitude) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('latitude') border-red-500 @enderror"
                               placeholder="13.7563">
                        @error('latitude')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="longitude" class="block text-sm font-medium text-gray-700 mb-2">
                            ลองจิจูด
                        </label>
                        <input type="text" 
                               id="longitude" 
                               name="longitude" 
                               value="{{ old('longitude', $hospital->longitude) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('longitude') border-red-500 @enderror"
                               placeholder="100.5018">
                        @error('longitude')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- เวลาทำการ -->
                    <div>
                        <label for="time_in" class="block text-sm font-medium text-gray-700 mb-2">
                            เวลาเปิด
                        </label>
                        <input type="time" 
                               id="time_in" 
                               name="time_in" 
                               value="{{ old('time_in', $hospital->time_in) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('time_in') border-red-500 @enderror">
                        @error('time_in')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="time_out" class="block text-sm font-medium text-gray-700 mb-2">
                            เวลาปิด
                        </label>
                        <input type="time" 
                               id="time_out" 
                               name="time_out" 
                               value="{{ old('time_out', $hospital->time_out) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('time_out') border-red-500 @enderror">
                        @error('time_out')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- หมายเหตุ -->
                    <div class="md:col-span-2">
                        <label for="note" class="block text-sm font-medium text-gray-700 mb-2">
                            หมายเหตุ
                        </label>
                        <textarea id="note" 
                                  name="note" 
                                  rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('note') border-red-500 @enderror"
                                  placeholder="หมายเหตุเพิ่มเติม">{{ old('note', $hospital->note) }}</textarea>
                        @error('note')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="flex items-center justify-end space-x-4 mt-8 pt-6 border-t border-gray-200">
                    <a href="{{ route('hospitals.show', $hospital->id) }}" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        ยกเลิก
                    </a>
                    <button type="submit" class="px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-save mr-2"></i>
                        บันทึกการเปลี่ยนแปลง
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const routesByRegion = @json($routesByRegionId);
        const regionSelect = document.getElementById('region_id');
        const routeSelect = document.getElementById('route_id');
        const routeHelp = document.getElementById('route_help');
        const routeRequiredMark = document.getElementById('route_required_mark');
        const initialRegionId = @json(old('region_id', $selRegion));
        const initialRouteId = @json(old('route_id', $selRoute));

        function rebuildRouteOptions() {
            const rid = regionSelect.value;
            routeSelect.innerHTML = '<option value="">-- เลือกสายงาน --</option>';
            routeHelp.classList.add('hidden');
            routeSelect.removeAttribute('disabled');
            routeRequiredMark.classList.remove('hidden');
            routeSelect.setAttribute('required', 'required');

            if (!rid) {
                routeSelect.innerHTML = '<option value="">เลือกภูมิภาคก่อน</option>';
                routeSelect.value = '';
                routeSelect.setAttribute('disabled', 'disabled');
                routeSelect.removeAttribute('required');
                return;
            }

            const list = routesByRegion[String(rid)] || [];
            if (list.length === 0) {
                routeSelect.innerHTML = '<option value="">ไม่มีสายในภาคนี้</option>';
                routeSelect.value = '';
                routeSelect.setAttribute('disabled', 'disabled');
                routeSelect.removeAttribute('required');
                routeHelp.classList.remove('hidden');
                routeRequiredMark.classList.add('hidden');
                return;
            }

            list.forEach(function (r) {
                const opt = document.createElement('option');
                opt.value = r.id;
                opt.textContent = r.label + (r.code ? ' (' + r.code + ')' : '');
                routeSelect.appendChild(opt);
            });
            if (initialRouteId && String(initialRegionId) === String(rid)) {
                routeSelect.value = String(initialRouteId);
            }
        }

        regionSelect.addEventListener('change', function () {
            routeSelect.value = '';
            rebuildRouteOptions();
        });
        rebuildRouteOptions();

        const form = document.querySelector('form');
        form.addEventListener('submit', function (e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            requiredFields.forEach(function (field) {
                if (field.disabled) {
                    return;
                }
                if (!String(field.value).trim()) {
                    isValid = false;
                    field.classList.add('border-red-500');
                } else {
                    field.classList.remove('border-red-500');
                }
            });
            if (!isValid) {
                e.preventDefault();
                Swal.fire({
                    title: 'ข้อมูลไม่ครบถ้วน',
                    text: 'กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน',
                    icon: 'warning'
                });
            }
        });
    });
</script>
@endpush
