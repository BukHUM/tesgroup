@extends('layouts.app')

@section('title', 'แก้ไขข้อมูลเครื่องแปลงไฟ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขข้อมูลเครื่องแปลงไฟ</h2>
                <p class="text-gray-600">แก้ไขข้อมูลเครื่องแปลงไฟ: {{ $inverter->model }}</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('inverters.show', $inverter) }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-eye mr-2"></i>
                    ดูข้อมูล
                </a>
                <a href="{{ route('inverters.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <!-- Form -->
    <div class="max-w-4xl mx-auto">
        <form action="{{ route('inverters.update', $inverter) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')
            
            <!-- Basic Information -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-info-circle text-primary-600 mr-2"></i>
                    ข้อมูลพื้นฐาน
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Brand -->
                    <div>
                        <label for="brand" class="block text-sm font-medium text-gray-700 mb-2">
                            ยี่ห้อ <span class="text-red-500">*</span>
                        </label>
                        <select name="brand" id="brand" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">เลือกยี่ห้อ</option>
                            <option value="schneider" {{ old('brand', $inverter->brand) == 'schneider' ? 'selected' : '' }}>Schneider Electric</option>
                            <option value="abb" {{ old('brand', $inverter->brand) == 'abb' ? 'selected' : '' }}>ABB</option>
                            <option value="siemens" {{ old('brand', $inverter->brand) == 'siemens' ? 'selected' : '' }}>Siemens</option>
                            <option value="mitsubishi" {{ old('brand', $inverter->brand) == 'mitsubishi' ? 'selected' : '' }}>Mitsubishi Electric</option>
                            <option value="omron" {{ old('brand', $inverter->brand) == 'omron' ? 'selected' : '' }}>Omron</option>
                            <option value="delta" {{ old('brand', $inverter->brand) == 'delta' ? 'selected' : '' }}>Delta Electronics</option>
                            <option value="yaskawa" {{ old('brand', $inverter->brand) == 'yaskawa' ? 'selected' : '' }}>Yaskawa</option>
                            <option value="fuji" {{ old('brand', $inverter->brand) == 'fuji' ? 'selected' : '' }}>Fuji Electric</option>
                        </select>
                        @error('brand')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Model -->
                    <div>
                        <label for="model" class="block text-sm font-medium text-gray-700 mb-2">
                            รุ่น <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               name="model" 
                               id="model" 
                               value="{{ old('model', $inverter->model) }}"
                               placeholder="เช่น ATV320U15N4C, ACS550-01-03A3-4"
                               required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('model')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Serial Number -->
                    <div>
                        <label for="serial_number" class="block text-sm font-medium text-gray-700 mb-2">
                            หมายเลขซีเรียล <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               name="serial_number" 
                               id="serial_number" 
                               value="{{ old('serial_number', $inverter->serial_number) }}"
                               placeholder="เช่น SCH320001"
                               required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('serial_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Inverter Type -->
                    <div>
                        <label for="inverter_type" class="block text-sm font-medium text-gray-700 mb-2">
                            ประเภทเครื่องแปลงไฟ <span class="text-red-500">*</span>
                        </label>
                        <select name="inverter_type" id="inverter_type" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">เลือกประเภท</option>
                            <option value="ac_drive" {{ old('inverter_type', $inverter->inverter_type) == 'ac_drive' ? 'selected' : '' }}>AC Drive (VFD)</option>
                            <option value="dc_drive" {{ old('inverter_type', $inverter->inverter_type) == 'dc_drive' ? 'selected' : '' }}>DC Drive</option>
                            <option value="servo_drive" {{ old('inverter_type', $inverter->inverter_type) == 'servo_drive' ? 'selected' : '' }}>Servo Drive</option>
                            <option value="frequency_converter" {{ old('inverter_type', $inverter->inverter_type) == 'frequency_converter' ? 'selected' : '' }}>Frequency Converter</option>
                            <option value="power_inverter" {{ old('inverter_type', $inverter->inverter_type) == 'power_inverter' ? 'selected' : '' }}>Power Inverter</option>
                            <option value="ups_inverter" {{ old('inverter_type', $inverter->inverter_type) == 'ups_inverter' ? 'selected' : '' }}>UPS Inverter</option>
                        </select>
                        @error('inverter_type')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Technical Specifications -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-cogs text-primary-600 mr-2"></i>
                    ข้อมูลเทคนิค
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Power Rating -->
                    <div>
                        <label for="power_rating" class="block text-sm font-medium text-gray-700 mb-2">
                            กำลังไฟ (kW) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" 
                               name="power_rating" 
                               id="power_rating" 
                               value="{{ old('power_rating', $inverter->power_rating) }}"
                               placeholder="เช่น 1.5"
                               min="0.1"
                               step="0.1"
                               required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('power_rating')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Input Voltage -->
                    <div>
                        <label for="input_voltage" class="block text-sm font-medium text-gray-700 mb-2">
                            แรงดันเข้า (V) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" 
                               name="input_voltage" 
                               id="input_voltage" 
                               value="{{ old('input_voltage', $inverter->input_voltage) }}"
                               placeholder="เช่น 380"
                               min="0"
                               step="0.1"
                               required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('input_voltage')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Output Voltage -->
                    <div>
                        <label for="output_voltage" class="block text-sm font-medium text-gray-700 mb-2">
                            แรงดันออก (V) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" 
                               name="output_voltage" 
                               id="output_voltage" 
                               value="{{ old('output_voltage', $inverter->output_voltage) }}"
                               placeholder="เช่น 380"
                               min="0"
                               step="0.1"
                               required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('output_voltage')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Frequency -->
                    <div>
                        <label for="frequency" class="block text-sm font-medium text-gray-700 mb-2">
                            ความถี่ (Hz)
                        </label>
                        <input type="number" 
                               name="frequency" 
                               id="frequency" 
                               value="{{ old('frequency', $inverter->frequency) }}"
                               placeholder="เช่น 50"
                               min="0"
                               step="0.1"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('frequency')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Efficiency -->
                    <div>
                        <label for="efficiency" class="block text-sm font-medium text-gray-700 mb-2">
                            ประสิทธิภาพ (%)
                        </label>
                        <input type="number" 
                               name="efficiency" 
                               id="efficiency" 
                               value="{{ old('efficiency', $inverter->efficiency) }}"
                               placeholder="เช่น 95.5"
                               min="0"
                               max="100"
                               step="0.01"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('efficiency')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Location Information -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-map-marker-alt text-primary-600 mr-2"></i>
                    ข้อมูลตำแหน่งที่ตั้ง
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Hospital -->
                    <div>
                        <label for="hospital_id" class="block text-sm font-medium text-gray-700 mb-2">
                            โรงพยาบาล <span class="text-red-500">*</span>
                        </label>
                        <select name="hospital_id" id="hospital_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">เลือกโรงพยาบาล</option>
                            @foreach($hospitals as $hospital)
                                <option value="{{ $hospital->id }}" {{ old('hospital_id', $inverter->hospital_id) == $hospital->id ? 'selected' : '' }}>
                                    {{ $hospital->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('hospital_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Department -->
                    <div>
                        <label for="department" class="block text-sm font-medium text-gray-700 mb-2">
                            แผนก/หน่วยงาน
                        </label>
                        <input type="text" 
                               name="department" 
                               id="department" 
                               value="{{ old('department', $inverter->department) }}"
                               placeholder="เช่น แผนกวิศวกรรม, ห้องเครื่อง"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('department')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Location Detail -->
                    <div class="md:col-span-2">
                        <label for="location_detail" class="block text-sm font-medium text-gray-700 mb-2">
                            รายละเอียดตำแหน่งที่ตั้ง
                        </label>
                        <textarea name="location_detail" 
                                  id="location_detail" 
                                  rows="3"
                                  placeholder="เช่น ห้องเครื่อง ชั้น 1 อาคาร A"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">{{ old('location_detail', $inverter->location_detail) }}</textarea>
                        @error('location_detail')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Status and QR Code -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-qrcode text-primary-600 mr-2"></i>
                    สถานะและ QR Code
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Status -->
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                            สถานะ <span class="text-red-500">*</span>
                        </label>
                        <select name="status" id="status" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">เลือกสถานะ</option>
                            <option value="active" {{ old('status', $inverter->status) == 'active' ? 'selected' : '' }}>ใช้งาน</option>
                            <option value="maintenance" {{ old('status', $inverter->status) == 'maintenance' ? 'selected' : '' }}>ซ่อมบำรุง</option>
                            <option value="inactive" {{ old('status', $inverter->status) == 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
                        </select>
                        @error('status')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Generate QR Code -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            QR Code
                        </label>
                        <div class="flex items-center">
                            @if($inverter->qr_code)
                                <div class="flex items-center text-sm text-green-600">
                                    <i class="fas fa-check-circle mr-2"></i>
                                    <span>มี QR Code: {{ $inverter->qr_code }}</span>
                                </div>
                            @else
                                <div class="flex items-center">
                                    <input type="checkbox" 
                                           name="generate_qr" 
                                           id="generate_qr" 
                                           value="1"
                                           {{ old('generate_qr') ? 'checked' : '' }}
                                           class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded">
                                    <label for="generate_qr" class="ml-2 text-sm text-gray-700">
                                        สร้าง QR Code อัตโนมัติ
                                    </label>
                                </div>
                            @endif
                        </div>
                        @if(!$inverter->qr_code)
                            <p class="text-xs text-gray-500 mt-1">ระบบจะสร้าง QR Code สำหรับเครื่องแปลงไฟนี้โดยอัตโนมัติ</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                @include('partials.equipment-photo-upload', [
                    'heading' => 'รูปเครื่องแปลงไฟ',
                    'uid' => 'inverter-edit',
                    'currentPhotoPath' => $inverter->photo_path,
                    'currentPhotoAlt' => 'รูปเครื่องแปลงไฟ ' . $inverter->model,
                    'tallZone' => (bool) $inverter->photo_path,
                ])
            </div>

            <!-- Notes -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                    <i class="fas fa-sticky-note text-primary-600 mr-2"></i>
                    หมายเหตุ
                </h3>
                
                <div>
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                        หมายเหตุเพิ่มเติม
                    </label>
                    <textarea name="notes" 
                              id="notes" 
                              rows="4"
                              placeholder="เช่น ข้อมูลการติดตั้ง, การซ่อมบำรุง, การใช้งานพิเศษ, หรือหมายเหตุอื่นๆ"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">{{ old('notes', $inverter->notes) }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-end space-x-4">
                <a href="{{ route('inverters.show', $inverter) }}" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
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
@endsection
