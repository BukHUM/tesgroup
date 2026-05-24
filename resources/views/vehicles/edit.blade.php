@extends('layouts.app')

@section('title', 'แก้ไขข้อมูลรถ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขข้อมูลรถ</h2>
                <p class="text-gray-600">ป้ายทะเบียน: {{ $car->car_no }}</p>
            </div>
            <a href="{{ route('vehicles.show', $car) }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                กลับ
            </a>
        </div>
    </div>
    
    <!-- Success Message -->
    @if(session('success'))
        <div class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
        </div>
    @endif
    
    <!-- Error Message -->
    @if(session('error'))
        <div class="mb-6 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg">
            <i class="fas fa-exclamation-circle mr-2"></i>
            {{ session('error') }}
        </div>
    @endif

    <!-- Form -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <form action="{{ route('vehicles.update', $car) }}" method="POST" class="space-y-6">
            @csrf
            @include('partials.form-return-to')
            @method('PUT')
            
            <!-- Basic Information -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="car_no" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-id-card mr-2 text-blue-600"></i>
                        ป้ายทะเบียน *
                    </label>
                    <input type="text" id="car_no" name="car_no" value="{{ $car->car_no }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('car_no') border-red-500 @enderror"
                           placeholder="ป้ายทะเบียนรถ" required>
                    @error('car_no')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="qrcode" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-qrcode mr-2 text-blue-600"></i>
                        QR Code
                    </label>
                    <div class="flex gap-2">
                        <input type="text" id="qrcode" name="qrcode" value="{{ $car->qrcode }}"
                               class="flex-1 px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('qrcode') border-red-500 @enderror"
                               placeholder="รหัส QR Code" readonly>
                        <button type="button" onclick="generateQRCode()" class="px-4 py-2 bg-primary-600 text-white rounded-xl hover:bg-primary-700 transition-colors">
                            <i class="fas fa-sync-alt mr-2"></i>
                            Generate
                        </button>
                    </div>
                    @error('qrcode')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    
                    <!-- QR Code Preview -->
                    <div id="qr-preview" class="mt-4 {{ $car->qrcode ? '' : 'hidden' }}">
                        <div class="bg-white p-4 rounded-lg border border-gray-200 text-center">
                            <div id="qr-code-display" class="inline-block"></div>
                            <p class="text-sm text-gray-600 mt-2">QR Code Preview</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Vehicle Details -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="brand" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-car mr-2 text-blue-600"></i>
                        ยี่ห้อรถ
                    </label>
                    <input type="text" id="brand" name="brand" value="{{ $car->brand }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('brand') border-red-500 @enderror"
                           placeholder="ยี่ห้อรถ เช่น Toyota, Honda">
                    @error('brand')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="model" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-car-side mr-2 text-blue-600"></i>
                        รุ่นรถ
                    </label>
                    <input type="text" id="model" name="model" value="{{ $car->model }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('model') border-red-500 @enderror"
                           placeholder="รุ่นรถ เช่น Hilux, Civic">
                    @error('model')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Additional Vehicle Details -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="gen_lot" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-cog mr-2 text-blue-600"></i>
                        รุ่น/ล็อต
                    </label>
                    <input type="text" id="gen_lot" name="gen_lot" value="{{ $car->gen_lot }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('gen_lot') border-red-500 @enderror"
                           placeholder="รุ่นหรือล็อตรถ">
                    @error('gen_lot')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="mile_number" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-tachometer-alt mr-2 text-blue-600"></i>
                        ไมล์
                    </label>
                    <input type="number" id="mile_number" name="mile_number" value="{{ $car->mile_number }}" min="0"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('mile_number') border-red-500 @enderror"
                           placeholder="จำนวนไมล์">
                    @error('mile_number')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Additional Information -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="buy_id" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-shopping-cart mr-2 text-blue-600"></i>
                        รหัสซื้อ
                    </label>
                    <input type="number" id="buy_id" name="buy_id" value="{{ $car->buy_id }}" min="0"
                           class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('buy_id') border-red-500 @enderror"
                           placeholder="รหัสการซื้อ">
                    @error('buy_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="inactive" class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-info-circle mr-2 text-blue-600"></i>
                        สถานะ
                    </label>
                    <select id="inactive" name="inactive" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('inactive') border-red-500 @enderror">
                        <option value="0" {{ $car->inactive == 0 ? 'selected' : '' }}>ใช้งาน</option>
                        <option value="1" {{ $car->inactive == 1 ? 'selected' : '' }}>หยุดใช้งาน</option>
                    </select>
                    @error('inactive')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @include('vehicles._route_zones_fields', [
                'routeZones' => $routeZones,
                'selectedRouteZoneIds' => $car->parentZones->pluck('id')->all(),
            ])

            <!-- Notes -->
            <div>
                <label for="note" class="block text-sm font-semibold text-gray-700 mb-3">
                    <i class="fas fa-file-alt mr-2 text-blue-600"></i>
                    หมายเหตุ
                </label>
                <textarea id="note" name="note" rows="3" 
                          class="w-full px-4 py-2 border border-gray-300 rounded-xl text-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('note') border-red-500 @enderror"
                          placeholder="หมายเหตุเพิ่มเติม">{{ $car->note }}</textarea>
                @error('note')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end space-x-4">
                <a href="{{ route('vehicles.show', $car) }}" class="bg-white text-gray-700 px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-times mr-2"></i>
                    ยกเลิก
                </a>
                <button type="button" onclick="confirmUpdate()" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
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
        const carNo = document.getElementById('car_no').value;
        if (!carNo) {
            Swal.fire({
                title: 'ข้อมูลไม่ครบถ้วน',
                text: 'กรุณาใส่ป้ายทะเบียนก่อน',
                icon: 'warning',
                confirmButtonText: 'ตกลง'
            });
            return;
        }
        
        // Generate QR Code based on car number and timestamp
        const timestamp = Date.now();
        const qrData = `CAR_${carNo}_${timestamp}`;
        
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
            
            // Show success message
            Swal.fire({
                title: 'สร้าง QR Code สำเร็จ!',
                text: 'QR Code ถูกสร้างเรียบร้อยแล้ว',
                icon: 'success',
                timer: 2000,
                showConfirmButton: false
            });
        } catch (error) {
            console.error('QR Code generation error:', error);
            Swal.fire({
                title: 'เกิดข้อผิดพลาด',
                text: 'เกิดข้อผิดพลาดในการสร้าง QR Code',
                icon: 'error'
            });
        }
    }
    
    // Load existing QR code on page load
    document.addEventListener('DOMContentLoaded', function() {
        const qrcodeValue = document.getElementById('qrcode').value;
        if (qrcodeValue) {
            const qrDisplay = document.getElementById('qr-code-display');
            
            try {
                // Generate QR Code using QR Server API
                const qrCodeURL = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(qrcodeValue)}`;
                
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
                    img.src = `https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=${encodeURIComponent(qrcodeValue)}`;
                };
                
                qrDisplay.appendChild(img);
            } catch (error) {
                console.error('QR Code display error:', error);
                Swal.fire({
                    title: 'เกิดข้อผิดพลาด',
                    text: 'เกิดข้อผิดพลาดในการแสดง QR Code',
                    icon: 'error'
                });
            }
        }
        
        // Show success message if exists
        @if(session('success'))
            Swal.fire({
                title: 'แก้ไขสำเร็จ!',
                text: '{{ session('success') }}',
                icon: 'success',
                timer: 3000,
                showConfirmButton: false
            });
        @endif
        
        // Show error message if exists
        @if(session('error'))
            Swal.fire({
                title: 'เกิดข้อผิดพลาด',
                text: '{{ session('error') }}',
                icon: 'error',
                confirmButtonText: 'ตกลง'
            });
        @endif
    });
    
    // Confirm update function
    function confirmUpdate() {
        const carNo = document.getElementById('car_no').value;
        
        // Check CSRF token
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (!csrfToken) {
            Swal.fire({
                title: 'เกิดข้อผิดพลาด',
                text: 'ไม่พบ CSRF Token กรุณาโหลดหน้าใหม่',
                icon: 'error',
                confirmButtonText: 'ตกลง'
            }).then(() => {
                location.reload();
            });
            return;
        }
        
        if (!carNo) {
            Swal.fire({
                title: 'ข้อมูลไม่ครบถ้วน',
                text: 'กรุณากรอกป้ายทะเบียนรถก่อนบันทึก',
                icon: 'warning',
                confirmButtonText: 'ตกลง'
            });
            return;
        }
        
        Swal.fire({
            title: 'ยืนยันการแก้ไข',
            text: `คุณต้องการบันทึกการแก้ไขข้อมูลรถป้ายทะเบียน ${carNo} หรือไม่?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'บันทึก',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#6b7280'
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'กำลังบันทึก...',
                    text: 'กรุณารอสักครู่',
                    icon: 'info',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Submit form with delay to ensure loading is shown
                setTimeout(() => {
                    const form = document.querySelector('form');
                    if (form) {
                        // Check if form is still valid before submitting
                        const csrfToken = form.querySelector('input[name="_token"]');
                        if (!csrfToken) {
                            Swal.fire({
                                title: 'เกิดข้อผิดพลาด',
                                text: 'Session หมดอายุ กรุณาเข้าสู่ระบบใหม่',
                                icon: 'error',
                                confirmButtonText: 'ตกลง'
                            }).then(() => {
                                window.location.href = '/login';
                            });
                            return;
                        }
                        form.submit();
                    }
                }, 500);
            }
        });
    }
</script>
@endpush
