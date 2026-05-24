@extends('layouts.app')

@section('title', 'แก้ไขข้อมูลปริ๊นเตอร์ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขข้อมูลปริ๊นเตอร์</h2>
        <p class="text-gray-600">แก้ไขข้อมูลปริ๊นเตอร์: {{ $printer->model }}</p>
    </div>

    <!-- Form -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <form action="{{ route('printers.update', $printer) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @include('partials.form-return-to')
            @method('PUT')
            
            <!-- Basic Information -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Brand -->
                <div>
                    <label for="brand" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-print mr-2 text-blue-600"></i>
                        ยี่ห้อ <span class="text-red-500">*</span>
                    </label>
                    <select name="brand" id="brand" required class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('brand') border-red-500 @enderror">
                        <option value="">เลือกยี่ห้อ</option>
                        <option value="hp" {{ old('brand', $printer->brand) == 'hp' ? 'selected' : '' }}>HP</option>
                        <option value="canon" {{ old('brand', $printer->brand) == 'canon' ? 'selected' : '' }}>Canon</option>
                        <option value="epson" {{ old('brand', $printer->brand) == 'epson' ? 'selected' : '' }}>Epson</option>
                        <option value="brother" {{ old('brand', $printer->brand) == 'brother' ? 'selected' : '' }}>Brother</option>
                        <option value="samsung" {{ old('brand', $printer->brand) == 'samsung' ? 'selected' : '' }}>Samsung</option>
                        <option value="xerox" {{ old('brand', $printer->brand) == 'xerox' ? 'selected' : '' }}>Xerox</option>
                    </select>
                    @error('brand')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Model -->
                <div>
                    <label for="model" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-cog mr-2 text-blue-600"></i>
                        รุ่น <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           name="model" 
                           id="model" 
                           value="{{ old('model', $printer->model) }}"
                           placeholder="เช่น LaserJet Pro M404dn"
                           required
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('model') border-red-500 @enderror">
                    @error('model')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Serial Number -->
                <div>
                    <label for="serial_number" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-barcode mr-2 text-blue-600"></i>
                        หมายเลขซีเรียล <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           name="serial_number" 
                           id="serial_number" 
                           value="{{ old('serial_number', $printer->serial_number) }}"
                           placeholder="เช่น CN78K9J123"
                           required
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('serial_number') border-red-500 @enderror">
                    @error('serial_number')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Printer Type -->
                <div>
                    <label for="printer_type" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-tag mr-2 text-blue-600"></i>
                        ประเภทปริ๊นเตอร์ <span class="text-red-500">*</span>
                    </label>
                    <select name="printer_type" id="printer_type" required class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('printer_type') border-red-500 @enderror">
                        <option value="">เลือกประเภท</option>
                        <option value="laser" {{ old('printer_type', $printer->printer_type) == 'laser' ? 'selected' : '' }}>Laser Printer</option>
                        <option value="inkjet" {{ old('printer_type', $printer->printer_type) == 'inkjet' ? 'selected' : '' }}>Inkjet Printer</option>
                        <option value="dot_matrix" {{ old('printer_type', $printer->printer_type) == 'dot_matrix' ? 'selected' : '' }}>Dot Matrix Printer</option>
                        <option value="thermal" {{ old('printer_type', $printer->printer_type) == 'thermal' ? 'selected' : '' }}>Thermal Printer</option>
                        <option value="multifunction" {{ old('printer_type', $printer->printer_type) == 'multifunction' ? 'selected' : '' }}>Multifunction Printer</option>
                    </select>
                    @error('printer_type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- QR Code Section -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="qr_code" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-qrcode mr-2 text-blue-600"></i>
                        QR Code
                    </label>
                    <div class="flex gap-2">
                        <input type="text" id="qr_code" name="qr_code" 
                               value="{{ old('qr_code', $printer->qr_code) }}"
                               class="flex-1 px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('qr_code') border-red-500 @enderror"
                               placeholder="รหัส QR Code" readonly>
                        <button type="button" onclick="generateQRCode()" class="px-4 py-2 bg-primary-600 text-white rounded-xl hover:bg-primary-700 transition-colors">
                            <i class="fas fa-sync-alt mr-2"></i>
                            Generate
                        </button>
                    </div>
                    @error('qr_code')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    
                    <!-- QR Code Preview -->
                    <div id="qr-preview" class="mt-4 {{ $printer->qr_code ? '' : 'hidden' }}">
                        <div class="bg-white p-4 rounded-lg border border-gray-200 text-center">
                            <div id="qr-code-display" class="inline-block"></div>
                            <p class="text-sm text-gray-600 mt-2">QR Code Preview</p>
                        </div>
                    </div>
                </div>

                <!-- Status -->
                <div>
                    <label for="status" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-info-circle mr-2 text-blue-600"></i>
                        สถานะ <span class="text-red-500">*</span>
                    </label>
                    <select name="status" id="status" required class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('status') border-red-500 @enderror">
                        <option value="">เลือกสถานะ</option>
                        <option value="active" {{ old('status', $printer->status) == 'active' ? 'selected' : '' }}>ใช้งาน</option>
                        <option value="maintenance" {{ old('status', $printer->status) == 'maintenance' ? 'selected' : '' }}>ซ่อมบำรุง</option>
                        <option value="inactive" {{ old('status', $printer->status) == 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
                    </select>
                    @error('status')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Technical Specifications -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Print Speed -->
                <div>
                    <label for="print_speed" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-tachometer-alt mr-2 text-blue-600"></i>
                        ความเร็วในการพิมพ์
                    </label>
                    <input type="text" 
                           name="print_speed" 
                           id="print_speed" 
                           value="{{ old('print_speed', $printer->print_speed) }}"
                           placeholder="เช่น 30 หน้า/นาที"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('print_speed') border-red-500 @enderror">
                    @error('print_speed')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Resolution -->
                <div>
                    <label for="resolution" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-expand-arrows-alt mr-2 text-blue-600"></i>
                        ความละเอียด
                    </label>
                    <input type="text" 
                           name="resolution" 
                           id="resolution" 
                           value="{{ old('resolution', $printer->resolution) }}"
                           placeholder="เช่น 1200 x 1200 dpi"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('resolution') border-red-500 @enderror">
                    @error('resolution')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Paper Size -->
                <div>
                    <label for="paper_size" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-file-alt mr-2 text-blue-600"></i>
                        ขนาดกระดาษรองรับ
                    </label>
                    <input type="text" 
                           name="paper_size" 
                           id="paper_size" 
                           value="{{ old('paper_size', $printer->paper_size) }}"
                           placeholder="เช่น A4, A3, Letter"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('paper_size') border-red-500 @enderror">
                    @error('paper_size')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Connectivity -->
                <div>
                    <label for="connectivity" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-wifi mr-2 text-blue-600"></i>
                        การเชื่อมต่อ
                    </label>
                    <select name="connectivity" id="connectivity" class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('connectivity') border-red-500 @enderror">
                        <option value="">เลือกการเชื่อมต่อ</option>
                        <option value="usb" {{ old('connectivity', $printer->connectivity) == 'usb' ? 'selected' : '' }}>USB</option>
                        <option value="wifi" {{ old('connectivity', $printer->connectivity) == 'wifi' ? 'selected' : '' }}>WiFi</option>
                        <option value="ethernet" {{ old('connectivity', $printer->connectivity) == 'ethernet' ? 'selected' : '' }}>Ethernet</option>
                        <option value="bluetooth" {{ old('connectivity', $printer->connectivity) == 'bluetooth' ? 'selected' : '' }}>Bluetooth</option>
                        <option value="multiple" {{ old('connectivity', $printer->connectivity) == 'multiple' ? 'selected' : '' }}>หลายแบบ</option>
                    </select>
                    @error('connectivity')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                @include('partials.equipment-photo-upload', [
                    'heading' => 'รูปปริ๊นเตอร์',
                    'uid' => 'printer-edit',
                    'currentPhotoPath' => $printer->photo_path,
                    'currentPhotoAlt' => 'รูปปริ๊นเตอร์ ' . $printer->model,
                    'tallZone' => (bool) $printer->photo_path,
                ])
            </div>

            <!-- Notes -->
            <div>
                <label for="notes" class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-file-alt mr-2 text-blue-600"></i>
                    หมายเหตุเพิ่มเติม
                </label>
                <textarea name="notes" 
                          id="notes" 
                          rows="4"
                          placeholder="เช่น ข้อมูลการซ่อมบำรุง, การใช้งานพิเศษ, หรือหมายเหตุอื่นๆ"
                          class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('notes') border-red-500 @enderror">{{ old('notes', $printer->notes) }}</textarea>
                @error('notes')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end space-x-4">
                <a href="{{ route('printers.show', $printer) }}" class="bg-white text-gray-700 px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-times mr-2"></i>
                    ยกเลิก
                </a>
                <button type="submit" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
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
            alert('กรุณาใส่ยี่ห้อและรุ่นก่อน');
            return;
        }
        
        // Generate QR Code based on brand, model and timestamp
        const timestamp = Date.now();
        const qrData = `PRINTER_${brand.toUpperCase()}_${model.replace(/\s+/g, '_')}_${timestamp}`;
        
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
    
    // Auto-generate QR code when brand and model change
    document.getElementById('brand').addEventListener('change', function() {
        if (this.value && document.getElementById('model').value && !document.getElementById('qr_code').value) {
            generateQRCode();
        }
    });
    
    document.getElementById('model').addEventListener('input', function() {
        if (this.value && document.getElementById('brand').value && !document.getElementById('qr_code').value) {
            generateQRCode();
        }
    });
    
    // Load existing QR code if available
    document.addEventListener('DOMContentLoaded', function() {
        const qrCode = document.getElementById('qr_code').value;
        if (qrCode) {
            const qrDisplay = document.getElementById('qr-code-display');
            qrDisplay.innerHTML = '';
            
            try {
                const qrCodeURL = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(qrCode)}`;
                
                const img = document.createElement('img');
                img.src = qrCodeURL;
                img.alt = 'QR Code';
                img.style.width = '200px';
                img.style.height = '200px';
                img.style.border = '1px solid #ddd';
                img.style.borderRadius = '8px';
                
                img.onerror = function() {
                    img.src = `https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=${encodeURIComponent(qrCode)}`;
                };
                
                qrDisplay.appendChild(img);
            } catch (error) {
                console.error('QR Code loading error:', error);
            }
        }
    });
</script>
@endpush
