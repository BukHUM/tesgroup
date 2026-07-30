@extends('layouts.app')

@section('title', 'รายงาน - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">รายงาน</h2>
                <p class="text-gray-600">รายงานและสถิติการดำเนินงาน</p>
            </div>
            <button onclick="generateReport()" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                <i class="fas fa-download mr-2"></i>
                สร้างรายงาน
            </button>
        </div>
    </div>

    <!-- Report Types -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Collection weights / tank count (legacy TES reports) -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-weight-hanging text-indigo-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">น้ำหนัก / จำนวนถัง / ตช.</h3>
                        <p class="text-sm text-gray-500">รายงานแบบระบบเก่า — สายอย่างเดียวได้</p>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-4">สรุปน้ำหนัก · ใบตรวจรับ · จำนวนถังตามสถานที่ · พิมพ์เอกสาร ตช. จากรายการเก็บขน</p>
                <a href="{{ route('reports.collection-weights') }}" class="w-full bg-indigo-600 text-white py-2 px-4 rounded-lg hover:bg-indigo-700 transition-colors text-center block">
                    <i class="fas fa-file-alt mr-2"></i>
                    เปิดรายงาน
                </a>
            </div>
        </div>

        <!-- Collection Satisfaction -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-amber-100 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-star text-amber-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">ความพึงพอใจการเก็บขน</h3>
                        <p class="text-sm text-gray-500">แบบประเมินหลังเช็คเอาท์จากลูกค้า รพ.</p>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-4">สรุปคะแนน อัตราตอบกลับ และรายการคะแนนต่ำ — Export CSV</p>
                <a href="{{ route('collection-satisfaction.index') }}" class="w-full bg-amber-600 text-white py-2 px-4 rounded-lg hover:bg-amber-700 transition-colors text-center block">
                    <i class="fas fa-chart-pie mr-2"></i>
                    เปิดรายงาน
                </a>
                <p class="text-xs text-gray-400 mt-2 text-center">หรือเมนู รายการเก็บขน → ความพึงพอใจ</p>
            </div>
        </div>

        <!-- Daily Report -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-calendar-day text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">รายงานประจำวัน</h3>
                        <p class="text-sm text-gray-500">สรุปการขนส่งรายวัน</p>
                    </div>
                </div>
                <div class="space-y-2 mb-4">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">รายการทั้งหมด:</span>
                        <span class="font-medium">23 รายการ</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">น้ำหนักรวม:</span>
                        <span class="font-medium">456 กก.</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">โรงพยาบาล:</span>
                        <span class="font-medium">8 แห่ง</span>
                    </div>
                </div>
                <a href="{{ route('reports.daily') }}" class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors text-center block">
                    <i class="fas fa-chart-line mr-2"></i>
                    ดูรายงาน
                </a>
            </div>
        </div>

        <!-- Monthly Report -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-calendar-alt text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">รายงานประจำเดือน</h3>
                        <p class="text-sm text-gray-500">สถิติและประสิทธิภาพ</p>
                    </div>
                </div>
                <div class="space-y-2 mb-4">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">รายการทั้งหมด:</span>
                        <span class="font-medium">456 รายการ</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">น้ำหนักรวม:</span>
                        <span class="font-medium">12,345 กก.</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">ประสิทธิภาพ:</span>
                        <span class="font-medium text-green-600">95%</span>
                    </div>
                </div>
                <a href="{{ route('reports.monthly') }}" class="w-full bg-green-600 text-white py-2 px-4 rounded-lg hover:bg-green-700 transition-colors text-center block">
                    <i class="fas fa-chart-bar mr-2"></i>
                    ดูรายงาน
                </a>
            </div>
        </div>

        <!-- Waste Type Report -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-chart-pie text-red-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">รายงานประเภทขยะ</h3>
                        <p class="text-sm text-gray-500">แยกตามประเภทมูลฝอย</p>
                    </div>
                </div>
                <div class="space-y-2 mb-4">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">ขยะติดเชื้อ:</span>
                        <span class="font-medium">234 รายการ</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">ขยะอันตราย:</span>
                        <span class="font-medium">123 รายการ</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">ขยะทั่วไป:</span>
                        <span class="font-medium">99 รายการ</span>
                    </div>
                </div>
                <a href="{{ route('reports.waste-type') }}" class="w-full bg-red-600 text-white py-2 px-4 rounded-lg hover:bg-red-700 transition-colors text-center block">
                    <i class="fas fa-chart-pie mr-2"></i>
                    ดูรายงาน
                </a>
            </div>
        </div>

        <!-- Performance Report -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-chart-line text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">รายงานประสิทธิภาพ</h3>
                        <p class="text-sm text-gray-500">การวิเคราะห์ประสิทธิภาพการดำเนินงาน</p>
                    </div>
                </div>
                <div class="space-y-2 mb-4">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">อัตราความสำเร็จ:</span>
                        <span class="font-medium text-green-600">92%</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">เวลาทำงานเฉลี่ย:</span>
                        <span class="font-medium">2.5 ชม.</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">ประสิทธิภาพ:</span>
                        <span class="font-medium text-purple-600">ดีมาก</span>
                    </div>
                </div>
                <a href="{{ route('reports.performance') }}" class="w-full bg-purple-600 text-white py-2 px-4 rounded-lg hover:bg-purple-700 transition-colors text-center block">
                    <i class="fas fa-chart-line mr-2"></i>
                    ดูรายงาน
                </a>
            </div>
        </div>

        <!-- Check-in location report -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-sky-100 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-location-dot text-sky-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">พิกัดเช็คอินเริ่มงาน</h3>
                        <p class="text-sm text-gray-500">จุดสแกนจริง vs โรงกำจัด</p>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-4">ตรวจสอบพนักงานที่เช็คอินนอกพื้นที่โรงกำจัด (สายวิ่งหลายจังหวัด) — มีลิงก์ Google Maps</p>
                <a href="{{ route('reports.checkin-location') }}" class="w-full bg-sky-600 text-white py-2 px-4 rounded-lg hover:bg-sky-700 transition-colors text-center block">
                    <i class="fas fa-map-location-dot mr-2"></i>
                    เปิดรายงาน
                </a>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Transport Status Chart -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">สถานะการขนส่ง</h3>
            </div>
            <div class="p-6">
                <div class="relative h-64">
                    <canvas id="transportStatusChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Waste Type Distribution -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">การกระจายประเภทขยะ</h3>
            </div>
            <div class="p-6">
                <div class="relative h-64">
                    <canvas id="wasteTypeChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Reports -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">รายงานล่าสุด</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อรายงาน</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ประเภท</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่สร้าง</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ขนาดไฟล์</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">รายงานประจำวัน 15 ม.ค. 2567</div>
                            <div class="text-sm text-gray-500">Daily Report</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                ประจำวัน
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">15 ม.ค. 2567</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">2.3 MB</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                <button onclick="downloadReport('daily_2024_01_15.pdf')" class="text-primary-600 hover:text-primary-900">ดาวน์โหลด</button>
                                <button type="button" onclick="viewReport('daily_2024_01_15.pdf')" class="text-primary-600 hover:text-primary-900">ดู</button>
                                <button type="button" onclick="deleteReport('daily_2024_01_15.pdf')" class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </tr>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">รายงานประจำเดือน ม.ค. 2567</div>
                            <div class="text-sm text-gray-500">Monthly Report</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                ประจำเดือน
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">1 ม.ค. 2567</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">5.7 MB</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                <button onclick="downloadReport('monthly_2024_01.pdf')" class="text-primary-600 hover:text-primary-900">ดาวน์โหลด</button>
                                <button type="button" onclick="viewReport('monthly_2024_01.pdf')" class="text-primary-600 hover:text-primary-900">ดู</button>
                                <button type="button" onclick="deleteReport('monthly_2024_01.pdf')" class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </tr>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">รายงานประเภทขยะ Q4 2566</div>
                            <div class="text-sm text-gray-500">Waste Type Report</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                ประเภทขยะ
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">31 ธ.ค. 2566</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">3.1 MB</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                <button onclick="downloadReport('waste_type_q4_2023.pdf')" class="text-primary-600 hover:text-primary-900">ดาวน์โหลด</button>
                                <button type="button" onclick="viewReport('waste_type_q4_2023.pdf')" class="text-primary-600 hover:text-primary-900">ดู</button>
                                <button type="button" onclick="deleteReport('waste_type_q4_2023.pdf')" class="text-error-600 hover:text-error-900">ลบ</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    /* ===== CHARTS INITIALIZATION ===== */
    function initializeCharts() {
        // Transport Status Chart
        const transportStatusCtx = document.getElementById('transportStatusChart').getContext('2d');
        new Chart(transportStatusCtx, {
            type: 'doughnut',
            data: {
                labels: ['เสร็จสิ้น', 'กำลังขนส่ง', 'รอการขนส่ง'],
                datasets: [{
                    data: [128, 5, 23],
                    backgroundColor: [
                        '#10b981', // green-500
                        '#3b82f6', // blue-500
                        '#f59e0b'  // yellow-500
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Waste Type Chart
        const wasteTypeCtx = document.getElementById('wasteTypeChart').getContext('2d');
        new Chart(wasteTypeCtx, {
            type: 'bar',
            data: {
                labels: ['ขยะติดเชื้อ', 'ขยะอันตราย', 'ขยะทั่วไป', 'ขยะรีไซเคิล'],
                datasets: [{
                    label: 'จำนวนรายการ',
                    data: [234, 123, 99, 45],
                    backgroundColor: [
                        '#ef4444', // red-500
                        '#f59e0b', // yellow-500
                        '#6b7280', // gray-500
                        '#10b981'  // green-500
                    ],
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

    /* ===== REPORT FUNCTIONS ===== */
    function generateReport() {
        Swal.fire({
            title: 'สร้างรายงาน',
            text: 'เลือกประเภทรายงานที่ต้องการสร้าง',
            icon: 'info'
        });
    }

    function generateDailyReport() {
        Swal.fire({
            title: 'กำลังสร้างรายงานประจำวัน',
            text: 'กรุณารอสักครู่...',
            icon: 'info',
            timer: 2000,
            showConfirmButton: false
        }).then(() => {
            Swal.fire({
                title: 'สำเร็จ!',
                text: 'สร้างรายงานประจำวันเรียบร้อยแล้ว',
                icon: 'success'
            });
        });
    }

    function generateMonthlyReport() {
        Swal.fire({
            title: 'กำลังสร้างรายงานประจำเดือน',
            text: 'กรุณารอสักครู่...',
            icon: 'info',
            timer: 2000,
            showConfirmButton: false
        }).then(() => {
            Swal.fire({
                title: 'สำเร็จ!',
                text: 'สร้างรายงานประจำเดือนเรียบร้อยแล้ว',
                icon: 'success'
            });
        });
    }

    function generateWasteTypeReport() {
        Swal.fire({
            title: 'กำลังสร้างรายงานประเภทขยะ',
            text: 'กรุณารอสักครู่...',
            icon: 'info',
            timer: 2000,
            showConfirmButton: false
        }).then(() => {
            Swal.fire({
                title: 'สำเร็จ!',
                text: 'สร้างรายงานประเภทขยะเรียบร้อยแล้ว',
                icon: 'success'
            });
        });
    }

    function downloadReport(filename) {
        Swal.fire({
            title: 'ดาวน์โหลดรายงาน',
            text: 'กำลังดาวน์โหลดไฟล์: ' + filename,
            icon: 'success'
        });
    }

    function viewReport(filename) {
        Swal.fire({
            title: 'ดูรายงาน',
            text: 'กำลังเปิดไฟล์: ' + filename,
            icon: 'info'
        });
    }

    function deleteReport(filename) {
        if (confirm('คุณต้องการลบรายงานนี้หรือไม่?')) {
            Swal.fire({
                title: 'สำเร็จ!',
                text: 'ลบรายงานเรียบร้อยแล้ว',
                icon: 'success'
            });
        }
    }

    /* ===== PAGE INITIALIZATION ===== */
    document.addEventListener('DOMContentLoaded', function() {
        initializeCharts();
    });
</script>
@endpush
