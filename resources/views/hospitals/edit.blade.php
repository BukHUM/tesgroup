@extends('layouts.app')

@section('title', 'แก้ไขโรงพยาบาล - TES Group')

@section('content')
@php
    $selRegion = old('region_id', $initialRegionId);
    $selRoute = old('route_id', $initialRouteId);
    $fc = 'w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
@endphp
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขโรงพยาบาล</h2>
                <p class="text-gray-600">แก้ไขข้อมูลโรงพยาบาล: <span class="font-medium text-gray-900">{{ $hospital->hospital_name }}</span></p>
            </div>
            <div class="flex flex-wrap gap-2 sm:justify-end">
                <a href="{{ route('hospitals.show', $hospital->id) }}" class="inline-flex items-center justify-center rounded-lg bg-gray-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-gray-700">
                    <i class="fas fa-eye mr-2"></i>
                    ดูข้อมูล
                </a>
                <a href="{{ route('hospitals.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-gradient-to-r from-slate-50 to-white px-6 py-4">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-100 text-primary-600">
                    <i class="fas fa-hospital"></i>
                </span>
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">แบบฟอร์มแก้ไขข้อมูล</h3>
                    <p class="text-sm text-gray-500">กรอกข้อมูลให้ครบช่องที่มีเครื่องหมาย <span class="text-red-500">*</span></p>
                </div>
            </div>
        </div>

        <form action="{{ route('hospitals.update', $hospital->id) }}" method="POST" enctype="multipart/form-data" class="divide-y divide-gray-100">
            @csrf
            @method('PUT')

            <div class="space-y-10 p-6">
                <!-- ข้อมูลทั่วไป -->
                <section aria-labelledby="section-general">
                    <h4 id="section-general" class="mb-4 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-gray-800">
                        <i class="fas fa-id-card text-primary-600"></i>
                        ข้อมูลทั่วไป
                    </h4>
                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 md:gap-6">
                        <div class="md:col-span-2">
                            <label for="hospital_name" class="mb-1.5 block text-sm font-medium text-gray-700">
                                ชื่อโรงพยาบาล <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="hospital_name" name="hospital_name"
                                   value="{{ old('hospital_name', $hospital->hospital_name) }}"
                                   class="{{ $fc }} @error('hospital_name') border-red-500 ring-red-200 @enderror"
                                   placeholder="กรอกชื่อโรงพยาบาล" required>
                            @error('hospital_name')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="tel" class="mb-1.5 block text-sm font-medium text-gray-700">
                                เบอร์โทรศัพท์ <span class="text-red-500">*</span>
                            </label>
                            <input type="tel" id="tel" name="tel" value="{{ old('tel', $hospital->tel) }}"
                                   class="{{ $fc }} @error('tel') border-red-500 @enderror" placeholder="02-123-4567" required>
                            @error('tel')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="email011" class="mb-1.5 block text-sm font-medium text-gray-700">
                                อีเมลหลัก <span class="text-red-500">*</span>
                            </label>
                            <input type="email" id="email011" name="email011" value="{{ old('email011', $hospital->email011) }}"
                                   class="{{ $fc }} @error('email011') border-red-500 @enderror" placeholder="info@hospital.com" required>
                            @error('email011')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="email012" class="mb-1.5 block text-sm font-medium text-gray-700">อีเมลสำรอง</label>
                            <input type="email" id="email012" name="email012" value="{{ old('email012', $hospital->email012) }}"
                                   class="{{ $fc }} @error('email012') border-red-500 @enderror" placeholder="backup@hospital.com">
                            @error('email012')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="hospital_code" class="mb-1.5 block text-sm font-medium text-gray-700">รหัสโรงพยาบาล</label>
                            <input type="text" id="hospital_code" name="hospital_code" value="{{ old('hospital_code', $hospital->hospital_code) }}"
                                   class="{{ $fc }} @error('hospital_code') border-red-500 @enderror" placeholder="เช่น HOS001">
                            @error('hospital_code')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="hospital_type" class="mb-1.5 block text-sm font-medium text-gray-700">
                                ประเภทโรงพยาบาล <span class="text-red-500">*</span>
                            </label>
                            <select id="hospital_type" name="hospital_type" class="{{ $fc }} @error('hospital_type') border-red-500 @enderror" required>
                                <option value="">เลือกประเภทโรงพยาบาล</option>
                                <option value="รัฐบาล" {{ old('hospital_type', $hospital->hospital_type) == 'รัฐบาล' ? 'selected' : '' }}>รัฐบาล</option>
                                <option value="เอกชน" {{ old('hospital_type', $hospital->hospital_type) == 'เอกชน' ? 'selected' : '' }}>เอกชน</option>
                                <option value="มหาวิทยาลัย" {{ old('hospital_type', $hospital->hospital_type) == 'มหาวิทยาลัย' ? 'selected' : '' }}>มหาวิทยาลัย</option>
                                <option value="ทหาร" {{ old('hospital_type', $hospital->hospital_type) == 'ทหาร' ? 'selected' : '' }}>ทหาร</option>
                            </select>
                            @error('hospital_type')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                <!-- ภูมิภาคและสายงาน -->
                <section aria-labelledby="section-zone" class="rounded-xl border border-gray-200 bg-slate-50/70 p-5 md:p-6">
                    <h4 id="section-zone" class="mb-4 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-gray-800">
                        <i class="fas fa-map-marked-alt text-primary-600"></i>
                        ภูมิภาคและสายงาน
                    </h4>
                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 md:gap-6">
                        <div>
                            <label for="region_id" class="mb-1.5 block text-sm font-medium text-gray-700">
                                ภูมิภาค <span class="text-red-500">*</span>
                            </label>
                            <select id="region_id" name="region_id" class="{{ $fc }} @error('region_id') border-red-500 @enderror" required>
                                <option value="">เลือกภูมิภาค</option>
                                @foreach($regions as $region)
                                    <option value="{{ $region->id }}" {{ (string) $selRegion === (string) $region->id ? 'selected' : '' }}>
                                        {{ $region->parent_zone_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('region_id')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="route_id" class="mb-1.5 block text-sm font-medium text-gray-700">
                                สายงาน <span class="text-red-500" id="route_required_mark">*</span>
                            </label>
                            <select id="route_id" name="route_id" class="{{ $fc }} @error('route_id') border-red-500 @enderror">
                                <option value="">เลือกภูมิภาคก่อน</option>
                            </select>
                            <p id="route_help" class="mt-2 hidden text-xs leading-relaxed text-gray-600">
                                <i class="fas fa-info-circle mr-1 text-primary-500"></i>
                                ภาคนี้ยังไม่มีสายงาน — ระบบจะบันทึกผูกที่ภูมิภาคโดยตรง
                            </p>
                            @error('route_id')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                <!-- เอกสารและตารางเข้าเก็บขน -->
                <section aria-labelledby="section-docs">
                    <h4 id="section-docs" class="mb-4 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-gray-800">
                        <i class="fas fa-file-contract text-primary-600"></i>
                        เอกสารสัญญาและการเข้าเก็บขน
                    </h4>
                    <div class="space-y-5">
                        <div>
                            <label for="contract_document" class="mb-1.5 block text-sm font-medium text-gray-700">แนบเอกสารสัญญา (ถ้ามี)</label>
                            @if($hospital->contract_document_path)
                                <div class="mb-3 flex flex-wrap items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm">
                                    <a href="{{ route('hospitals.contract-document', $hospital) }}" class="font-medium text-primary-600 hover:underline">
                                        <i class="fas fa-file-download mr-1"></i>{{ $hospital->contract_document_original_name ?: 'ดาวน์โหลดเอกสาร' }}
                                    </a>
                                    <label class="inline-flex cursor-pointer items-center gap-2 text-gray-700">
                                        <input type="checkbox" name="remove_contract_document" value="1" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" {{ old('remove_contract_document') ? 'checked' : '' }}>
                                        <span>ลบไฟล์เดิมเมื่อบันทึก</span>
                                    </label>
                                </div>
                            @endif
                            <input type="file" id="contract_document" name="contract_document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                                   class="block w-full text-sm text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-primary-50 file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-primary-700 hover:file:bg-primary-100 @error('contract_document') rounded-lg border border-red-500 @enderror">
                            <p class="mt-2 text-xs leading-relaxed text-gray-500">อัปโหลดไฟล์ใหม่จะแทนที่ไฟล์เดิม — รองรับ PDF, Word, รูปภาพ — ไม่เกิน 10 MB</p>
                            @error('contract_document')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="collection_schedule_note" class="mb-1.5 block text-sm font-medium text-gray-700">
                                รายละเอียดเวลาเข้าเก็บขน <span class="font-normal text-gray-400">(ไม่บังคับ)</span>
                            </label>
                            <textarea id="collection_schedule_note" name="collection_schedule_note" rows="3"
                                      class="{{ $fc }} @error('collection_schedule_note') border-red-500 @enderror"
                                      placeholder="เช่น จันทร์–ศุกร์ 09:00–11:00 หรือติดต่อล่วงหน้า">{{ old('collection_schedule_note', $hospital->collection_schedule_note) }}</textarea>
                            @error('collection_schedule_note')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                <!-- ที่ตั้งและเวลา -->
                <section aria-labelledby="section-location">
                    <h4 id="section-location" class="mb-4 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-gray-800">
                        <i class="fas fa-map-marker-alt text-primary-600"></i>
                        พิกัดและเวลาเปิด–ปิด
                    </h4>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 md:gap-6">
                        <div>
                            <label for="latitude" class="mb-1.5 block text-sm font-medium text-gray-700">ละติจูด</label>
                            <input type="text" id="latitude" name="latitude" value="{{ old('latitude', $hospital->latitude) }}"
                                   class="{{ $fc }} @error('latitude') border-red-500 @enderror" placeholder="13.7563">
                            @error('latitude')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="longitude" class="mb-1.5 block text-sm font-medium text-gray-700">ลองจิจูด</label>
                            <input type="text" id="longitude" name="longitude" value="{{ old('longitude', $hospital->longitude) }}"
                                   class="{{ $fc }} @error('longitude') border-red-500 @enderror" placeholder="100.5018">
                            @error('longitude')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="time_in" class="mb-1.5 block text-sm font-medium text-gray-700">เวลาเปิด</label>
                            <input type="time" id="time_in" name="time_in" value="{{ old('time_in', $hospital->time_in) }}"
                                   class="{{ $fc }} @error('time_in') border-red-500 @enderror">
                            @error('time_in')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="time_out" class="mb-1.5 block text-sm font-medium text-gray-700">เวลาปิด</label>
                            <input type="time" id="time_out" name="time_out" value="{{ old('time_out', $hospital->time_out) }}"
                                   class="{{ $fc }} @error('time_out') border-red-500 @enderror">
                            @error('time_out')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                <!-- หมายเหตุ -->
                <section aria-labelledby="section-note">
                    <h4 id="section-note" class="mb-4 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-gray-800">
                        <i class="fas fa-sticky-note text-primary-600"></i>
                        หมายเหตุ
                    </h4>
                    <div>
                        <label for="note" class="mb-1.5 block text-sm font-medium text-gray-700">ข้อความเพิ่มเติม</label>
                        <textarea id="note" name="note" rows="3" class="{{ $fc }} @error('note') border-red-500 @enderror"
                                  placeholder="หมายเหตุเพิ่มเติม (ถ้ามี)">{{ old('note', $hospital->note) }}</textarea>
                        @error('note')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </section>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50/90 px-6 py-4 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
                <a href="{{ route('hospitals.show', $hospital->id) }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
                    ยกเลิก
                </a>
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-primary-700">
                    <i class="fas fa-save mr-2"></i>
                    บันทึกการเปลี่ยนแปลง
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
