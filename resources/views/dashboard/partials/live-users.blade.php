@php $onlineDetailUrl = route('dashboard.online-users.detail'); @endphp
<div class="dashboard-panel bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
    <div class="p-6 border-b border-gray-200">
        <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-900">ผู้ใช้งานออนไลน์</h3>
            <div class="flex items-center space-x-2">
                <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                <span class="text-xs text-gray-500">Live</span>
            </div>
        </div>
        <a href="{{ $onlineDetailUrl }}" class="mt-3 inline-flex items-center text-sm font-medium text-primary-600 hover:text-primary-800 hover:underline">
            <i class="fas fa-list-ul mr-2"></i>ดูรายละเอียดผู้ใช้ออนไลน์
        </a>
    </div>
    <div class="p-6">
        <div class="space-y-6">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">ระบบพนักงาน (WTMS)</p>

            <a href="{{ $onlineDetailUrl }}?focus=web#section-web" class="flex items-center justify-between p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors group">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center group-hover:bg-blue-200">
                        <i class="fas fa-desktop text-blue-600"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-900">ผู้ใช้งานเว็บ</p>
                        <p class="text-xs text-gray-500">เข้าสู่ระบบผ่านเว็บไซต์</p>
                    </div>
                </div>
                <div class="text-right flex items-center gap-3">
                    <div>
                        <p class="text-2xl font-bold text-blue-600" id="web-users-count">{{ $live_stats['web_users'] ?? 0 }}</p>
                        <p class="text-xs text-gray-500">คน</p>
                    </div>
                    <i class="fas fa-chevron-right text-blue-300 text-sm"></i>
                </div>
            </a>

            <a href="{{ $onlineDetailUrl }}?focus=mobile#section-mobile" class="flex items-center justify-between p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors group">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center group-hover:bg-green-200">
                        <i class="fas fa-mobile-alt text-green-600"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-900">ผู้ใช้งานมือถือ</p>
                        <p class="text-xs text-gray-500">เข้าสู่ระบบผ่านแอปมือถือ</p>
                    </div>
                </div>
                <div class="text-right flex items-center gap-3">
                    <div>
                        <p class="text-2xl font-bold text-green-600" id="mobile-users-count">{{ $live_stats['mobile_users'] ?? 0 }}</p>
                        <p class="text-xs text-gray-500">คน</p>
                    </div>
                    <i class="fas fa-chevron-right text-green-300 text-sm"></i>
                </div>
            </a>

            <a href="{{ $onlineDetailUrl }}" class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors group">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center group-hover:bg-gray-200">
                        <i class="fas fa-users text-gray-600"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-900">รวมพนักงาน</p>
                        <p class="text-xs text-gray-500">เว็บ + แอปมือถือ</p>
                    </div>
                </div>
                <div class="text-right flex items-center gap-3">
                    <div>
                        <p class="text-2xl font-bold text-gray-700" id="total-users-count">{{ $live_stats['total_users'] ?? 0 }}</p>
                        <p class="text-xs text-gray-500">คน</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-300 text-sm"></i>
                </div>
            </a>

            <div class="border-t border-gray-200 pt-5 space-y-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">พอร์ทัลลูกค้า</p>
                </div>
                @if(!($live_stats['available'] ?? true))
                    <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                        รัน <code class="bg-amber-100 px-1 rounded">php artisan migrate</code> เพื่อสร้างตารางติดตามพอร์ทัลลูกค้า
                    </p>
                @endif
                <a href="{{ $onlineDetailUrl }}?focus=portal#section-portal" class="flex items-center justify-between p-4 bg-violet-50 rounded-lg hover:bg-violet-100 transition-colors group">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-violet-100 rounded-lg flex items-center justify-center group-hover:bg-violet-200">
                            <i class="fab fa-line text-violet-600"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">ลูกค้าออนไลน์</p>
                            <p class="text-xs text-gray-500">ใช้พอร์ทัล TES อยู่ขณะนี้</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-2xl font-bold text-violet-600" id="portal-customers-count">{{ $live_stats['portal_customers'] ?? 0 }}</p>
                    </div>
                </a>
            </div>

            <div class="text-center">
                <p class="text-xs text-gray-400">
                    อัปเดตล่าสุด: <span id="last-updated">{{ $live_stats['time_th'] ?? now()->format('H:i:s') }}</span>
                </p>
            </div>
        </div>
    </div>
</div>
