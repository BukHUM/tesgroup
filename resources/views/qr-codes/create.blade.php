@extends('layouts.app')

@section('title', 'สร้าง QR Code - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">สร้าง QR Code</h2>
        <p class="text-gray-600">สร้าง QR Code สำหรับอุปกรณ์ต่างๆ ในการเก็บขนมูลฝอย</p>
    </div>

    <!-- Form -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <form class="space-y-6" id="qrCodeForm">
            <!-- Equipment Type -->
            <div>
                <label for="equipment_type" class="block text-sm font-medium text-gray-700 mb-3">
                    <i class="fas fa-cogs mr-2 text-blue-600"></i>
                    ประเภทอุปกรณ์
                </label>
                <select id="equipment_type" name="equipment_type" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500" onchange="toggleEquipmentFields()">
                    <option value="">เลือกประเภทอุปกรณ์</option>
                    <option value="vehicle">รถเก็บขน</option>
                    <option value="tank">ถังขยะ</option>
                    <option value="printer">ปริ๊นเตอร์</option>
                    <option value="scale">เครื่องชั่งน้ำหนัก</option>
                </select>
            </div>

            <!-- Vehicle Fields -->
            <div id="vehicle_fields" class="hidden space-y-4">
                <div>
                    <label for="vehicle_id" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-truck mr-2 text-green-600"></i>
                        เลือกรถเก็บขน
                    </label>
                    <select id="vehicle_id" name="vehicle_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">เลือกรถเก็บขน</option>
                        @foreach($vehicles ?? [] as $vehicle)
                        <option value="{{ $vehicle->id }}">{{ $vehicle->car_no }} - {{ $vehicle->gen_lot ?? 'ไม่ระบุ' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Tank Fields -->
            <div id="tank_fields" class="hidden space-y-4">
                <div>
                    <label for="tank_id" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-drum mr-2 text-green-600"></i>
                        เลือกถังขยะ
                    </label>
                    <select id="tank_id" name="tank_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">เลือกถังขยะ</option>
                        @foreach($tanks ?? [] as $tank)
                        <option value="{{ $tank->id }}">{{ $tank->tank_code ?? 'T' . $tank->id }} - {{ $tank->size ?? 'ไม่ระบุขนาด' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tank_size" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-cube mr-2 text-blue-600"></i>
                        ขนาดถัง
                    </label>
                    <select id="tank_size" name="tank_size" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">เลือกขนาดถัง</option>
                        <option value="small">ถังเล็ก (50 ลิตร)</option>
                        <option value="medium">ถังกลาง (120 ลิตร)</option>
                        <option value="large">ถังใหญ่ (240 ลิตร)</option>
                    </select>
                </div>
            </div>

            <!-- Printer Fields -->
            <div id="printer_fields" class="hidden space-y-4">
                <div>
                    <label for="printer_model" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-print mr-2 text-purple-600"></i>
                        รุ่นปริ๊นเตอร์
                    </label>
                    <input type="text" id="printer_model" name="printer_model" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500" placeholder="กรอกรุ่นปริ๊นเตอร์">
                </div>
                <div>
                    <label for="printer_serial" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-barcode mr-2 text-blue-600"></i>
                        หมายเลขซีเรียล
                    </label>
                    <input type="text" id="printer_serial" name="printer_serial" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500" placeholder="กรอกหมายเลขซีเรียล">
                </div>
            </div>

            <!-- Scale Fields -->
            <div id="scale_fields" class="hidden space-y-4">
                <div>
                    <label for="scale_model" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-weight mr-2 text-orange-600"></i>
                        รุ่นเครื่องชั่ง
                    </label>
                    <input type="text" id="scale_model" name="scale_model" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500" placeholder="กรอกรุ่นเครื่องชั่ง">
                </div>
                <div>
                    <label for="scale_capacity" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-balance-scale mr-2 text-blue-600"></i>
                        ความจุสูงสุด (กก.)
                    </label>
                    <input type="number" id="scale_capacity" name="scale_capacity" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500" placeholder="กรอกความจุสูงสุด">
                </div>
                <div>
                    <label for="scale_serial" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-barcode mr-2 text-blue-600"></i>
                        หมายเลขซีเรียล
                    </label>
                    <input type="text" id="scale_serial" name="scale_serial" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500" placeholder="กรอกหมายเลขซีเรียล">
                </div>
            </div>

            <!-- Common Fields -->
            <div class="space-y-4">
                <div>
                    <label for="location" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-map-marker-alt mr-2 text-red-600"></i>
                        ตำแหน่งที่ตั้ง
                    </label>
                    <input type="text" id="location" name="location" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500" placeholder="กรอกตำแหน่งที่ตั้งอุปกรณ์">
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-comment mr-2 text-gray-600"></i>
                        หมายเหตุ
                    </label>
                    <textarea id="description" name="description" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500" placeholder="กรอกหมายเหตุเพิ่มเติม"></textarea>
                </div>
            </div>

            <!-- Generate Button -->
            <div class="flex justify-end space-x-4">
                <a href="{{ route('qr-codes.index') }}" class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                    ยกเลิก
                </a>
                <button type="submit" class="px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                    <i class="fas fa-qrcode mr-2"></i>
                    สร้าง QR Code
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function toggleEquipmentFields() {
        const equipmentType = document.getElementById('equipment_type').value;
        
        // Hide all equipment-specific fields
        document.getElementById('vehicle_fields').classList.add('hidden');
        document.getElementById('tank_fields').classList.add('hidden');
        document.getElementById('printer_fields').classList.add('hidden');
        document.getElementById('scale_fields').classList.add('hidden');
        
        // Show relevant fields based on selection
        if (equipmentType === 'vehicle') {
            document.getElementById('vehicle_fields').classList.remove('hidden');
        } else if (equipmentType === 'tank') {
            document.getElementById('tank_fields').classList.remove('hidden');
        } else if (equipmentType === 'printer') {
            document.getElementById('printer_fields').classList.remove('hidden');
        } else if (equipmentType === 'scale') {
            document.getElementById('scale_fields').classList.remove('hidden');
        }
    }

    // Form submission
    document.getElementById('qrCodeForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const equipmentType = formData.get('equipment_type');
        
        // Validate required fields based on equipment type
        if (!equipmentType) {
            alert('กรุณาเลือกประเภทอุปกรณ์');
            return;
        }
        
        if (equipmentType === 'vehicle' && !formData.get('vehicle_id')) {
            alert('กรุณาเลือกรถเก็บขน');
            return;
        }
        
        if (equipmentType === 'tank' && !formData.get('tank_id')) {
            alert('กรุณาเลือกถังขยะ');
            return;
        }
        
        if (equipmentType === 'printer' && !formData.get('printer_model')) {
            alert('กรุณากรอกรุ่นปริ๊นเตอร์');
            return;
        }
        
        if (equipmentType === 'scale' && !formData.get('scale_model')) {
            alert('กรุณากรอกรุ่นเครื่องชั่ง');
            return;
        }
        
        // Show success message
        Swal.fire({
            title: 'สำเร็จ!',
            text: 'สร้าง QR Code เรียบร้อยแล้ว',
            icon: 'success',
            confirmButtonText: 'ตกลง'
        }).then(() => {
            window.location.href = '{{ route("qr-codes.index") }}';
        });
    });
</script>
@endpush
