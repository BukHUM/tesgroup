@extends('layouts.app')

@section('title', 'เพิ่มปริ๊นเตอร์ใหม่ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">เพิ่มปริ๊นเตอร์ใหม่</h2>
                <p class="text-gray-600">เพิ่มข้อมูลปริ๊นเตอร์และสร้าง QR Code</p>
            </div>
            <a href="{{ route('printers.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                กลับ
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="max-w-4xl mx-auto">
        <form action="{{ route('printers.store') }}" method="POST" class="space-y-6">
            @csrf
            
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
                            <option value="hp" {{ old('brand') == 'hp' ? 'selected' : '' }}>HP</option>
                            <option value="canon" {{ old('brand') == 'canon' ? 'selected' : '' }}>Canon</option>
                            <option value="epson" {{ old('brand') == 'epson' ? 'selected' : '' }}>Epson</option>
                            <option value="brother" {{ old('brand') == 'brother' ? 'selected' : '' }}>Brother</option>
                            <option value="samsung" {{ old('brand') == 'samsung' ? 'selected' : '' }}>Samsung</option>
                            <option value="xerox" {{ old('brand') == 'xerox' ? 'selected' : '' }}>Xerox</option>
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
                               value="{{ old('model') }}"
                               placeholder="เช่น LaserJet Pro M404dn"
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
                               value="{{ old('serial_number') }}"
                               placeholder="เช่น CN78K9J123"
                               required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('serial_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Printer Type -->
                    <div>
                        <label for="printer_type" class="block text-sm font-medium text-gray-700 mb-2">
                            ประเภทปริ๊นเตอร์ <span class="text-red-500">*</span>
                        </label>
                        <select name="printer_type" id="printer_type" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">เลือกประเภท</option>
                            <option value="laser" {{ old('printer_type') == 'laser' ? 'selected' : '' }}>Laser Printer</option>
                            <option value="inkjet" {{ old('printer_type') == 'inkjet' ? 'selected' : '' }}>Inkjet Printer</option>
                            <option value="dot_matrix" {{ old('printer_type') == 'dot_matrix' ? 'selected' : '' }}>Dot Matrix Printer</option>
                            <option value="thermal" {{ old('printer_type') == 'thermal' ? 'selected' : '' }}>Thermal Printer</option>
                            <option value="multifunction" {{ old('printer_type') == 'multifunction' ? 'selected' : '' }}>Multifunction Printer</option>
                        </select>
                        @error('printer_type')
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
                            @foreach($hospitals ?? [] as $hospital)
                                <option value="{{ $hospital->id }}" {{ old('hospital_id') == $hospital->id ? 'selected' : '' }}>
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
                               value="{{ old('department') }}"
                               placeholder="เช่น แผนกการเงิน, ห้องเก็บอุปกรณ์"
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
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">{{ old('location_detail') }}</textarea>
                        @error('location_detail')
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
                    <!-- Print Speed -->
                    <div>
                        <label for="print_speed" class="block text-sm font-medium text-gray-700 mb-2">
                            ความเร็วในการพิมพ์
                        </label>
                        <input type="text" 
                               name="print_speed" 
                               id="print_speed" 
                               value="{{ old('print_speed') }}"
                               placeholder="เช่น 30 หน้า/นาที"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('print_speed')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Resolution -->
                    <div>
                        <label for="resolution" class="block text-sm font-medium text-gray-700 mb-2">
                            ความละเอียด
                        </label>
                        <input type="text" 
                               name="resolution" 
                               id="resolution" 
                               value="{{ old('resolution') }}"
                               placeholder="เช่น 1200 x 1200 dpi"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('resolution')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Paper Size -->
                    <div>
                        <label for="paper_size" class="block text-sm font-medium text-gray-700 mb-2">
                            ขนาดกระดาษรองรับ
                        </label>
                        <input type="text" 
                               name="paper_size" 
                               id="paper_size" 
                               value="{{ old('paper_size') }}"
                               placeholder="เช่น A4, A3, Letter"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        @error('paper_size')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Connectivity -->
                    <div>
                        <label for="connectivity" class="block text-sm font-medium text-gray-700 mb-2">
                            การเชื่อมต่อ
                        </label>
                        <select name="connectivity" id="connectivity" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">เลือกการเชื่อมต่อ</option>
                            <option value="usb" {{ old('connectivity') == 'usb' ? 'selected' : '' }}>USB</option>
                            <option value="wifi" {{ old('connectivity') == 'wifi' ? 'selected' : '' }}>WiFi</option>
                            <option value="ethernet" {{ old('connectivity') == 'ethernet' ? 'selected' : '' }}>Ethernet</option>
                            <option value="bluetooth" {{ old('connectivity') == 'bluetooth' ? 'selected' : '' }}>Bluetooth</option>
                            <option value="multiple" {{ old('connectivity') == 'multiple' ? 'selected' : '' }}>หลายแบบ</option>
                        </select>
                        @error('connectivity')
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
                            <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>ใช้งาน</option>
                            <option value="maintenance" {{ old('status') == 'maintenance' ? 'selected' : '' }}>ซ่อมบำรุง</option>
                            <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>หยุดใช้งาน</option>
                        </select>
                        @error('status')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Generate QR Code -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            สร้าง QR Code
                        </label>
                        <div class="flex items-center">
                            <input type="checkbox" 
                                   name="generate_qr" 
                                   id="generate_qr" 
                                   value="1"
                                   {{ old('generate_qr') ? 'checked' : 'checked' }}
                                   class="h-4 w-4 text-primary-600 focus:ring-primary-500 border-gray-300 rounded">
                            <label for="generate_qr" class="ml-2 text-sm text-gray-700">
                                สร้าง QR Code อัตโนมัติ
                            </label>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">ระบบจะสร้าง QR Code สำหรับปริ๊นเตอร์นี้โดยอัตโนมัติ</p>
                    </div>
                </div>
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
                              placeholder="เช่น ข้อมูลการซ่อมบำรุง, การใช้งานพิเศษ, หรือหมายเหตุอื่นๆ"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-end space-x-4">
                <a href="{{ route('printers.index') }}" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                    ยกเลิก
                </a>
                <button type="submit" class="px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-save mr-2"></i>
                    บันทึกข้อมูล
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Auto-generate QR Code preview
    document.addEventListener('DOMContentLoaded', function() {
        const generateQRCheckbox = document.getElementById('generate_qr');
        const brandSelect = document.getElementById('brand');
        const modelInput = document.getElementById('model');
        
        function updateQRPreview() {
            if (generateQRCheckbox.checked && brandSelect.value && modelInput.value) {
                const qrCode = `QR-P${String(Math.floor(Math.random() * 1000)).padStart(3, '0')}`;
                console.log('QR Code will be generated:', qrCode);
            }
        }
        
        generateQRCheckbox.addEventListener('change', updateQRPreview);
        brandSelect.addEventListener('change', updateQRPreview);
        modelInput.addEventListener('input', updateQRPreview);
    });
</script>
@endpush
