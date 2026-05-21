@extends('layouts.app')

@section('title', 'แก้ไขข้อมูลเครื่องชั่งน้ำหนัก - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขข้อมูลเครื่องชั่งน้ำหนัก</h2>
                <p class="text-gray-600">แก้ไขข้อมูลเครื่องชั่ง: {{ $scale->model }}</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('scales.show', $scale) }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-eye mr-2"></i>
                    ดูข้อมูล
                </a>
                <a href="{{ route('scales.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <!-- Form -->
    <div class="max-w-4xl mx-auto">
        <form action="{{ route('scales.update', $scale) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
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
                            <option value="tanita" {{ old('brand', $scale->brand) == 'tanita' ? 'selected' : '' }}>Tanita</option>
                            <option value="omron" {{ old('brand', $scale->brand) == 'omron' ? 'selected' : '' }}>Omron</option>
                            <option value="seca" {{ old('brand', $scale->brand) == 'seca' ? 'selected' : '' }}>Seca</option>
                            <option value="kern" {{ old('brand', $scale->brand) == 'kern' ? 'selected' : '' }}>Kern</option>
                            <option value="avery" {{ old('brand', $scale->brand) == 'avery' ? 'selected' : '' }}>Avery</option>
                            <option value="mettler" {{ old('brand', $scale->brand) == 'mettler' ? 'selected' : '' }}>Mettler Toledo</option>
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
                               value="{{ old('model', $scale->model) }}"
                               placeholder="เช่น HD-350, HBF-375"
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
                               value="{{ old('serial_number', $scale->serial_number) }}"
                               placeholder="เช่น TN350001"
                               required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('serial_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Scale Type -->
                    <div>
                        <label for="scale_type" class="block text-sm font-medium text-gray-700 mb-2">
                            ประเภทเครื่องชั่ง <span class="text-red-500">*</span>
                        </label>
                        <select name="scale_type" id="scale_type" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">เลือกประเภท</option>
                            <option value="digital" {{ old('scale_type', $scale->scale_type) == 'digital' ? 'selected' : '' }}>เครื่องชั่งดิจิทัล</option>
                            <option value="analog" {{ old('scale_type', $scale->scale_type) == 'analog' ? 'selected' : '' }}>เครื่องชั่งอนาล็อก</option>
                            <option value="body_weight" {{ old('scale_type', $scale->scale_type) == 'body_weight' ? 'selected' : '' }}>เครื่องชั่งน้ำหนักตัว</option>
                            <option value="floor_scale" {{ old('scale_type', $scale->scale_type) == 'floor_scale' ? 'selected' : '' }}>เครื่องชั่งพื้น</option>
                            <option value="bench_scale" {{ old('scale_type', $scale->scale_type) == 'bench_scale' ? 'selected' : '' }}>เครื่องชั่งโต๊ะ</option>
                        </select>
                        @error('scale_type')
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
                    <!-- Maximum Capacity -->
                    <div>
                        <label for="max_capacity" class="block text-sm font-medium text-gray-700 mb-2">
                            ความจุสูงสุด (กก.) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" 
                               name="max_capacity" 
                               id="max_capacity" 
                               value="{{ old('max_capacity', $scale->max_capacity) }}"
                               placeholder="เช่น 300"
                               min="1"
                               step="0.1"
                               required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('max_capacity')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Accuracy -->
                    <div>
                        <label for="accuracy" class="block text-sm font-medium text-gray-700 mb-2">
                            ความแม่นยำ (กก.)
                        </label>
                        <input type="text" 
                               name="accuracy" 
                               id="accuracy" 
                               value="{{ old('accuracy', $scale->accuracy) }}"
                               placeholder="เช่น ±0.1"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('accuracy')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Display Type -->
                    <div>
                        <label for="display_type" class="block text-sm font-medium text-gray-700 mb-2">
                            ประเภทหน้าจอ
                        </label>
                        <select name="display_type" id="display_type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">เลือกประเภทหน้าจอ</option>
                            <option value="lcd" {{ old('display_type', $scale->display_type) == 'lcd' ? 'selected' : '' }}>LCD</option>
                            <option value="led" {{ old('display_type', $scale->display_type) == 'led' ? 'selected' : '' }}>LED</option>
                            <option value="oled" {{ old('display_type', $scale->display_type) == 'oled' ? 'selected' : '' }}>OLED</option>
                            <option value="analog" {{ old('display_type', $scale->display_type) == 'analog' ? 'selected' : '' }}>Analog</option>
                        </select>
                        @error('display_type')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Power Source -->
                    <div>
                        <label for="power_source" class="block text-sm font-medium text-gray-700 mb-2">
                            แหล่งพลังงาน
                        </label>
                        <select name="power_source" id="power_source" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">เลือกแหล่งพลังงาน</option>
                            <option value="battery" {{ old('power_source', $scale->power_source) == 'battery' ? 'selected' : '' }}>แบตเตอรี่</option>
                            <option value="ac_adapter" {{ old('power_source', $scale->power_source) == 'ac_adapter' ? 'selected' : '' }}>AC Adapter</option>
                            <option value="both" {{ old('power_source', $scale->power_source) == 'both' ? 'selected' : '' }}>ทั้งสองแบบ</option>
                        </select>
                        @error('power_source')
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
                                <option value="{{ $hospital->id }}" {{ old('hospital_id', $scale->hospital_id) == $hospital->id ? 'selected' : '' }}>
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
                               value="{{ old('department', $scale->department) }}"
                               placeholder="เช่น แผนกตรวจสุขภาพ, ห้องชั่งน้ำหนัก"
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
                                  placeholder="เช่น ห้อง 201 ชั้น 2 อาคาร A"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">{{ old('location_detail', $scale->location_detail) }}</textarea>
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
                            <option value="active" {{ old('status', $scale->status) == 'active' ? 'selected' : '' }}>ใช้งาน</option>
                            <option value="maintenance" {{ old('status', $scale->status) == 'maintenance' ? 'selected' : '' }}>ซ่อมบำรุง</option>
                            <option value="inactive" {{ old('status', $scale->status) == 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
                        </select>
                        @error('status')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- QR Code -->
                    <div>
                        <label for="qr_code" class="block text-sm font-medium text-gray-700 mb-2">
                            QR Code
                        </label>
                        <div class="flex gap-2">
                            <input type="text" id="qr_code" name="qr_code" value="{{ old('qr_code', $scale->qr_code ?? '') }}"
                                   class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('qr_code') border-red-500 @enderror"
                                   placeholder="รหัส QR Code" readonly>
                            <button type="button" onclick="generateQRCode()" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                                <i class="fas fa-sync-alt mr-2"></i>
                                Generate
                            </button>
                        </div>
                        @error('qr_code')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        
                        <!-- QR Code Preview -->
                        <div id="qr-preview" class="mt-4 hidden">
                            <div class="bg-white p-4 rounded-lg border border-gray-200 text-center">
                                <div id="qr-code-display" class="inline-block"></div>
                                <p class="text-sm text-gray-600 mt-2">QR Code Preview</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                @include('partials.equipment-photo-upload', [
                    'heading' => 'รูปเครื่องชั่ง',
                    'uid' => 'scale-edit',
                    'currentPhotoPath' => $scale->photo_path,
                    'currentPhotoAlt' => 'รูปเครื่องชั่ง ' . $scale->model,
                    'tallZone' => (bool) $scale->photo_path,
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
                              placeholder="เช่น ข้อมูลการสอบเทียบ, การซ่อมบำรุง, การใช้งานพิเศษ, หรือหมายเหตุอื่นๆ"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">{{ old('notes', $scale->notes) }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-end space-x-4">
                <a href="{{ route('scales.show', $scale) }}" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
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

@push('scripts')
<script>
    function generateQRCode() {
        const brand = document.getElementById('brand').value;
        const model = document.getElementById('model').value;
        
        if (!brand || !model) {
            alert('กรุณาเลือกยี่ห้อและรุ่นก่อน');
            return;
        }
        
        // Generate QR Code based on brand, model and timestamp
        const timestamp = Date.now();
        const qrData = `QR-S${brand.toUpperCase()}${model.toUpperCase()}_${timestamp}`;
        
        // Set QR code value
        document.getElementById('qr_code').value = qrData;
        
        // Generate QR Code image using qrcode-generator
        const qrDisplay = document.getElementById('qr-code-display');
        qrDisplay.innerHTML = ''; // Clear previous QR code
        
        try {
            // Generate QR Code using QR Server API
            const qrCodeURL = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(qrData)}`;
            
            // Create image element
            const img = document.createElement('img');
            img.src = qrCodeURL;
            img.alt = 'QR Code';
            img.style.width = '200px';
            img.style.height = '200px';
            img.style.border = '1px solid #ddd';
            img.style.borderRadius = '8px';
            
            // Handle image load error
            img.onerror = function() {
                // Fallback to alternative QR service
                img.src = `https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=${encodeURIComponent(qrData)}`;
            };
            
            qrDisplay.appendChild(img);
            
            // Show QR preview
            document.getElementById('qr-preview').classList.remove('hidden');
        } catch (error) {
            console.error('QR Code generation error:', error);
            alert('เกิดข้อผิดพลาดในการสร้าง QR Code');
        }
    }
    
    // Auto-generate QR code when brand and model are selected
    document.getElementById('brand').addEventListener('change', function() {
        if (this.value && document.getElementById('model').value && !document.getElementById('qr_code').value) {
            generateQRCode();
        }
    });
    
    document.getElementById('model').addEventListener('change', function() {
        if (this.value && document.getElementById('brand').value && !document.getElementById('qr_code').value) {
            generateQRCode();
        }
    });
</script>
@endpush
