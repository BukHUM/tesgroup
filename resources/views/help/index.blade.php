@extends('layouts.app')

@section('title', 'ช่วยเหลือ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ช่วยเหลือ</h2>
                <p class="text-gray-600">คู่มือการใช้งานและข้อมูลการสนับสนุน</p>
            </div>
            <a href="mailto:support@tesgroup.com" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                <i class="fas fa-envelope mr-2"></i>
                ติดต่อสนับสนุน
            </a>
        </div>
    </div>

    <div class="mb-8 rounded-lg border border-rose-200 bg-rose-50 p-4 sm:p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">แจ้งปัญหา / ขอฟีเจอร์</h3>
                <p class="mt-1 text-sm text-gray-600">ส่งคำขอถึงทีมพัฒนา แนบสกรีนช็อตหรือ PDF ได้ ติดตามสถานะได้ที่ “คำขอของฉัน”</p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <a href="{{ route('feedback.create') }}" class="inline-flex items-center justify-center rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700">
                    <i class="fas fa-bug mr-2"></i>แจ้งใหม่
                </a>
                <a href="{{ route('feedback.mine') }}" class="inline-flex items-center justify-center rounded-lg border border-rose-300 bg-white px-4 py-2 text-sm font-medium text-rose-800 hover:bg-rose-100">
                    <i class="fas fa-clipboard-list mr-2"></i>คำขอของฉัน
                </a>
            </div>
        </div>
    </div>

    <!-- Quick Help -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- User Guide -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-book text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">คู่มือผู้ใช้</h3>
                        <p class="text-sm text-gray-500">คู่มือการใช้งานระบบ</p>
                    </div>
                </div>
                <button onclick="openUserGuide()" class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-download mr-2"></i>
                    ดาวน์โหลด
                </button>
            </div>
        </div>

        <!-- FAQ -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-question-circle text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">คำถามที่พบบ่อย</h3>
                        <p class="text-sm text-gray-500">FAQ และคำตอบ</p>
                    </div>
                </div>
                <button onclick="openFAQ()" class="w-full bg-green-600 text-white py-2 px-4 rounded-lg hover:bg-green-700 transition-colors">
                    <i class="fas fa-search mr-2"></i>
                    ดู FAQ
                </button>
            </div>
        </div>

        <!-- Video Tutorials -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-play-circle text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">วิดีโอสอนใช้งาน</h3>
                        <p class="text-sm text-gray-500">คลิปสอนการใช้งาน</p>
                    </div>
                </div>
                <button onclick="openVideoTutorials()" class="w-full bg-purple-600 text-white py-2 px-4 rounded-lg hover:bg-purple-700 transition-colors">
                    <i class="fas fa-play mr-2"></i>
                    ดูวิดีโอ
                </button>
            </div>
        </div>

        <!-- Contact Support -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
            <div class="p-6">
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-headset text-red-600 text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">ติดต่อสนับสนุน</h3>
                        <p class="text-sm text-gray-500">ทีมสนับสนุน 24/7</p>
                    </div>
                </div>
                <button onclick="contactSupport()" class="w-full bg-red-600 text-white py-2 px-4 rounded-lg hover:bg-red-700 transition-colors">
                    <i class="fas fa-phone mr-2"></i>
                    ติดต่อเรา
                </button>
            </div>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">คำถามที่พบบ่อย</h3>
        </div>
        <div class="p-6">
            <div class="space-y-4">
                <div class="border border-gray-200 rounded-lg">
                    <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50" onclick="toggleFAQ(1)">
                        <span class="font-medium text-gray-900">วิธีการเข้าสู่ระบบ?</span>
                        <i class="fas fa-chevron-down text-gray-400" id="faq-icon-1"></i>
                    </button>
                    <div class="px-6 pb-4 text-gray-600 hidden" id="faq-content-1">
                        <p>ใช้ชื่อผู้ใช้และรหัสผ่านที่ได้รับจากผู้ดูแลระบบ หากลืมรหัสผ่าน สามารถติดต่อผู้ดูแลระบบเพื่อรีเซ็ตรหัสผ่านใหม่</p>
                    </div>
                </div>

                <div class="border border-gray-200 rounded-lg">
                    <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50" onclick="toggleFAQ(2)">
                        <span class="font-medium text-gray-900">วิธีการเพิ่มโรงพยาบาลใหม่?</span>
                        <i class="fas fa-chevron-down text-gray-400" id="faq-icon-2"></i>
                    </button>
                    <div class="px-6 pb-4 text-gray-600 hidden" id="faq-content-2">
                        <p>ไปที่เมนู "โรงพยาบาล" แล้วคลิกปุ่ม "เพิ่มโรงพยาบาล" กรอกข้อมูลที่จำเป็นและบันทึกข้อมูล</p>
                    </div>
                </div>

                <div class="border border-gray-200 rounded-lg">
                    <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50" onclick="toggleFAQ(3)">
                        <span class="font-medium text-gray-900">วิธีการสร้าง QR Code?</span>
                        <i class="fas fa-chevron-down text-gray-400" id="faq-icon-3"></i>
                    </button>
                    <div class="px-6 pb-4 text-gray-600 hidden" id="faq-content-3">
                        <p>ไปที่เมนู "QR Code" แล้วคลิกปุ่ม "สร้าง QR Code ใหม่" เลือกประเภทขยะและโรงพยาบาล แล้วคลิกสร้าง</p>
                    </div>
                </div>

                <div class="border border-gray-200 rounded-lg">
                    <button class="w-full px-6 py-4 text-left flex items-center justify-between hover:bg-gray-50" onclick="toggleFAQ(4)">
                        <span class="font-medium text-gray-900">วิธีการดูรายงาน?</span>
                        <i class="fas fa-chevron-down text-gray-400" id="faq-icon-4"></i>
                    </button>
                    <div class="px-6 pb-4 text-gray-600 hidden" id="faq-content-4">
                        <p>ไปที่เมนู "รายงาน" เลือกประเภทรายงานที่ต้องการ (ประจำวัน, ประจำเดือน, ประเภทขยะ) แล้วคลิกดาวน์โหลด</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contact Information -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Contact Details -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">ข้อมูลการติดต่อ</h3>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-envelope text-blue-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">อีเมล</p>
                            <p class="text-sm text-gray-500">support@tesgroup.com</p>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-phone text-green-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">โทรศัพท์</p>
                            <p class="text-sm text-gray-500">02-123-4567</p>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-clock text-purple-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">เวลาทำการ</p>
                            <p class="text-sm text-gray-500">จันทร์ - ศุกร์ 08:00 - 17:00</p>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-map-marker-alt text-red-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">ที่อยู่</p>
                            <p class="text-sm text-gray-500">123 ถนนสุขุมวิท กรุงเทพฯ 10110</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Information -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">ข้อมูลระบบ</h3>
            </div>
            <div class="p-6">
                <div class="space-y-4">
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-600">เวอร์ชันระบบ:</span>
                        <span class="text-sm font-medium text-gray-900">1.0.0</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-600">อัปเดตล่าสุด:</span>
                        <span class="text-sm font-medium text-gray-900">15 ม.ค. 2567</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-600">สถานะระบบ:</span>
                        <span class="text-sm font-medium text-green-600">ปกติ</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-600">ผู้ใช้ที่เข้าสู่ระบบ:</span>
                        <span class="text-sm font-medium text-gray-900">12 คน</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-gray-600">เวลาทำงาน:</span>
                        <span class="text-sm font-medium text-gray-900">99.9%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function toggleFAQ(id) {
        const content = document.getElementById(`faq-content-${id}`);
        const icon = document.getElementById(`faq-icon-${id}`);
        
        if (content.classList.contains('hidden')) {
            content.classList.remove('hidden');
            icon.style.transform = 'rotate(180deg)';
        } else {
            content.classList.add('hidden');
            icon.style.transform = 'rotate(0deg)';
        }
    }

    function openUserGuide() {
        Swal.fire({
            title: 'คู่มือผู้ใช้',
            text: 'กำลังดาวน์โหลดคู่มือผู้ใช้...',
            icon: 'info'
        });
    }

    function openFAQ() {
        // Scroll to FAQ section
        document.querySelector('.space-y-4').scrollIntoView({ behavior: 'smooth' });
    }

    function openVideoTutorials() {
        Swal.fire({
            title: 'วิดีโอสอนใช้งาน',
            text: 'วิดีโอสอนใช้งานจะเปิดใช้งานในเวอร์ชันถัดไป',
            icon: 'info'
        });
    }

    function contactSupport() {
        Swal.fire({
            title: 'ติดต่อสนับสนุน',
            html: `
                <div class="text-left">
                    <p class="mb-2"><strong>อีเมล:</strong> support@tesgroup.com</p>
                    <p class="mb-2"><strong>โทรศัพท์:</strong> 02-123-4567</p>
                    <p class="mb-2"><strong>เวลาทำการ:</strong> จันทร์ - ศุกร์ 08:00 - 17:00</p>
                </div>
            `,
            icon: 'info'
        });
    }
</script>
@endpush
