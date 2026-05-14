@extends('layouts.app')

@section('title', 'แก้ไขข้อมูลถังขยะ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขข้อมูลถังขยะ</h2>
                <p class="text-gray-600">รหัสถัง: {{ $tank->tank_code }}</p>
            </div>
            <a href="{{ route('tanks.show', $tank) }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                กลับ
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <form action="{{ route('tanks.update', $tank) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')
            
            <!-- Basic Information -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="tank_code" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-hashtag mr-2 text-blue-600"></i>
                        รหัสถัง *
                    </label>
                    <input type="text" id="tank_code" name="tank_code" value="{{ old('tank_code', $tank->tank_code) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('tank_code') border-red-500 @enderror"
                           placeholder="รหัสถังขยะ" required>
                    @error('tank_code')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="tank_name" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-tag mr-2 text-blue-600"></i>
                        ชื่อถัง *
                    </label>
                    <input type="text" id="tank_name" name="tank_name" value="{{ old('tank_name', $tank->tank_name) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('tank_name') border-red-500 @enderror"
                           placeholder="ชื่อถังขยะ" required>
                    @error('tank_name')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Tank Details -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="qrcode" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-qrcode mr-2 text-blue-600"></i>
                        QR Code
                    </label>
                    <div class="flex gap-2">
                        <input type="text" id="qrcode" name="qrcode" value="{{ old('qrcode', $tank->qrcode) }}"
                               class="flex-1 px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('qrcode') border-red-500 @enderror"
                               placeholder="รหัส QR Code" readonly>
                        <button type="button" onclick="generateQRCode()" class="px-4 py-2 bg-primary-600 text-white rounded-xl hover:bg-primary-700 transition-colors">
                            <i class="fas fa-sync-alt mr-2"></i>
                            Generate
                        </button>
                    </div>
                    @error('qrcode')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                    
                    <!-- QR Code Preview -->
                    <div id="qr-preview" class="mt-4 hidden">
                        <div class="bg-white p-4 rounded-lg border border-gray-200 text-center">
                            <div id="qr-code-display" class="inline-block"></div>
                            <p class="text-sm text-gray-600 mt-2">QR Code Preview</p>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="capacity" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-expand-arrows-alt mr-2 text-blue-600"></i>
                        ความจุ (ลิตร) *
                    </label>
                    <input type="number" id="capacity" name="capacity" value="{{ old('capacity', $tank->capacity) }}" min="0" step="0.01"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('capacity') border-red-500 @enderror"
                           placeholder="ความจุถัง" required>
                    @error('capacity')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Material and Color -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="material" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-cube mr-2 text-blue-600"></i>
                        วัสดุ *
                    </label>
                    <input type="text" id="material" name="material" value="{{ old('material', $tank->material) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('material') border-red-500 @enderror"
                           placeholder="วัสดุถัง" required>
                    @error('material')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="color" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-palette mr-2 text-blue-600"></i>
                        สี *
                    </label>
                    <input type="text" id="color" name="color" value="{{ old('color', $tank->color) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('color') border-red-500 @enderror"
                           placeholder="สีถัง" required>
                    @error('color')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Weight, hospital, location, photo -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="tank_weight" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-weight-hanging mr-2 text-blue-600"></i>
                        น้ำหนักถัง (กก.)
                    </label>
                    <input type="number" id="tank_weight" name="tank_weight" min="0" step="0.01"
                           value="{{ old('tank_weight', $tank->tank_weight) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('tank_weight') border-red-500 @enderror"
                           placeholder="เช่น 12.5">
                    @error('tank_weight')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="hospital_id" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-hospital mr-2 text-blue-600"></i>
                        โรงพยาบาล / สถานที่ตั้งถัง
                    </label>
                    <select id="hospital_id" name="hospital_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('hospital_id') border-red-500 @enderror">
                        <option value="">— ไม่ระบุ —</option>
                        @foreach($hospitals as $h)
                            <option value="{{ $h->id }}" {{ (string) old('hospital_id', $tank->hospital_id) === (string) $h->id ? 'selected' : '' }}>{{ $h->hospital_name }}</option>
                        @endforeach
                    </select>
                    @error('hospital_id')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2">
                    <label for="location_note" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-map-pin mr-2 text-blue-600"></i>
                        ตำแหน่ง / พื้นที่ตั้งถัง
                    </label>
                    <textarea id="location_note" name="location_note" rows="2"
                              class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('location_note') border-red-500 @enderror"
                              placeholder="อาคาร ชั้น จุดตั้งถัง ฯลฯ">{{ old('location_note', $tank->location_note) }}</textarea>
                    @error('location_note')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="latitude" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-globe mr-2 text-blue-600"></i>
                        ละติจูด
                    </label>
                    <input type="text" inputmode="decimal" id="latitude" name="latitude" value="{{ old('latitude', $tank->latitude) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('latitude') border-red-500 @enderror"
                           placeholder="เช่น 13.7563">
                    @error('latitude')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="longitude" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-globe mr-2 text-blue-600"></i>
                        ลองติจูด
                    </label>
                    <input type="text" inputmode="decimal" id="longitude" name="longitude" value="{{ old('longitude', $tank->longitude) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('longitude') border-red-500 @enderror"
                           placeholder="เช่น 100.5018">
                    @error('longitude')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="photo" class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-camera mr-2 text-blue-600"></i>
                    รูปถัง (อัปโหลดใหม่แทนที่รูปเดิม)
                </label>
                @if($tank->photo_path)
                    <div class="mb-3 flex items-center gap-4">
                        <img src="{{ asset('storage/' . $tank->photo_path) }}" alt="รูปถัง" class="h-24 w-24 rounded-lg border border-gray-200 object-cover">
                        <label class="inline-flex items-center text-sm text-gray-700">
                            <input type="checkbox" name="remove_tank_photo" value="1" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 mr-2">
                            ลบรูปถังออกจากระบบ
                        </label>
                    </div>
                @endif
                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                       class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('photo') border-red-500 @enderror">
                @error('photo')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Status and Notes -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="inactive" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-info-circle mr-2 text-blue-600"></i>
                        สถานะ *
                    </label>
                    <select id="inactive" name="inactive" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('inactive') border-red-500 @enderror" required>
                        <option value="0" {{ old('inactive', $tank->inactive) == 0 ? 'selected' : '' }}>ใช้งาน</option>
                        <option value="1" {{ old('inactive', $tank->inactive) == 1 ? 'selected' : '' }}>หยุดใช้งาน</option>
                        <option value="2" {{ old('inactive', $tank->inactive) == 2 ? 'selected' : '' }}>ซ่อมบำรุง</option>
                        <option value="3" {{ old('inactive', $tank->inactive) == 3 ? 'selected' : '' }}>เสียหาย</option>
                    </select>
                    @error('inactive')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="note" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-file-alt mr-2 text-blue-600"></i>
                        หมายเหตุ
                    </label>
                    <textarea id="note" name="note" rows="3" 
                              class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('note') border-red-500 @enderror"
                              placeholder="หมายเหตุเพิ่มเติม">{{ old('note', $tank->note) }}</textarea>
                    @error('note')
                        <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end space-x-4">
                <a href="{{ route('tanks.show', $tank) }}" class="bg-white text-gray-700 px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-times mr-2"></i>
                    ยกเลิก
                </a>
                <button type="submit" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-save mr-2"></i>
                    บันทึกการแก้ไข
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function generateQRCode() {
        const tankCode = document.getElementById('tank_code').value;
        if (!tankCode) {
            alert('กรุณาใส่รหัสถังก่อน');
            return;
        }
        
        // Generate QR Code based on tank code and timestamp
        const timestamp = Date.now();
        const qrData = `QR-T${tankCode}_${timestamp}`;
        
        // Set QR code value
        document.getElementById('qrcode').value = qrData;
        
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
    
    // Auto-generate QR code when tank_code changes
    document.getElementById('tank_code').addEventListener('input', function() {
        if (this.value && !document.getElementById('qrcode').value) {
            generateQRCode();
        }
    });
</script>
@endpush
