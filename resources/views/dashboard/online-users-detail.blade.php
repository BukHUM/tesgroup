@extends('layouts.app')

@section('title', 'ผู้ใช้งานออนไลน์ - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-8 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">ผู้ใช้งานออนไลน์</h2>
            <p class="text-gray-600">
                พนักงาน (เว็บ/แอป) และลูกค้าพอร์ทัล — กิจกรรมภายใน <strong>{{ $detail['idle_minutes'] }}</strong> นาทีล่าสุด
                <span class="text-gray-400">· อัปเดต {{ $detail['generated_at']->format('d/m/Y H:i:s') }}</span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('dashboard.online-users.detail') }}"
               class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-gray-700 bg-white hover:bg-gray-50 transition-colors text-sm font-medium">
                <i class="fas fa-sync-alt mr-2"></i>รีเฟรช
            </a>
            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center px-4 py-2 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors text-sm font-medium">
                <i class="fas fa-arrow-left mr-2"></i>กลับแดชบอร์ด
            </a>
        </div>
    </div>

    @if(!$snapshot['web_users'] && !$snapshot['mobile_users'])
        <div class="mb-6 bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg text-sm">
            <i class="fas fa-info-circle mr-2"></i>ขณะนี้ไม่พบผู้ใช้ออนไลน์ตามเงื่อนไขด้านบน หรือยังไม่มีผู้ล็อกอินในช่วงเวลานี้
        </div>
    @endif

    @if(!\App\Support\OnlineUserStats::webSessionsAvailable())
        <div class="mb-6 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg text-sm">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            Session driver ไม่ใช่ <code class="bg-red-100 px-1 rounded">database</code> — ระบบไม่สามารถแสดงรายชื่อผู้ใช้เว็บจากตาราง <code class="bg-red-100 px-1 rounded">sessions</code> ได้
            (ค่าปัจจุบัน: <strong>{{ config('session.driver') }}</strong>)
        </div>
    @endif

    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-3">ระบบพนักงาน (WTMS)</p>
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <a href="#section-web"
           class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow block {{ $focus === 'web' ? 'ring-2 ring-primary-400' : '' }}">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ผู้ใช้งานเว็บ</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $snapshot['web_users'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">คน · {{ $detail['web_sessions']->count() }} เซสชัน</p>
                </div>
                <div class="w-12 h-12 bg-primary-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-desktop text-primary-600 text-xl"></i>
                </div>
            </div>
        </a>
        <a href="#section-mobile"
           class="bg-white p-6 rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow block {{ $focus === 'mobile' ? 'ring-2 ring-success-400' : '' }}">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">ผู้ใช้งานมือถือ</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $snapshot['mobile_users'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">คน · {{ $detail['mobile_tokens']->count() }} โทเคน</p>
                </div>
                <div class="w-12 h-12 bg-success-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-mobile-alt text-success-600 text-xl"></i>
                </div>
            </div>
        </a>
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">รวม (เว็บ + มือถือ)</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $snapshot['total_users'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">อาจนับซ้ำถ้าใช้ทั้งสองช่องทาง</p>
                </div>
                <div class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-users text-gray-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    @if($portalDetail['available'] ?? false)
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 mb-3 mt-2">พอร์ทัลลูกค้า</p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <a href="#section-portal"
               class="bg-white p-6 rounded-lg shadow-sm border border-violet-200 hover:shadow-md transition-shadow block {{ $focus === 'portal' ? 'ring-2 ring-violet-400' : '' }}">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">ลูกค้าออนไลน์</p>
                        <p class="text-2xl font-bold text-violet-700">{{ $snapshot['portal_customers'] ?? 0 }}</p>
                        <p class="text-xs text-gray-500 mt-1">คน (LINE / อีเมล)</p>
                    </div>
                    <div class="w-12 h-12 bg-violet-100 rounded-lg flex items-center justify-center">
                        <i class="fab fa-line text-violet-600 text-xl"></i>
                    </div>
                </div>
            </a>
            <div class="bg-white p-6 rounded-lg shadow-sm border border-violet-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">รพ. ที่มีผู้ใช้</p>
                        <p class="text-2xl font-bold text-violet-700">{{ $snapshot['portal_hospitals'] ?? 0 }}</p>
                        <p class="text-xs text-gray-500 mt-1">แห่ง</p>
                    </div>
                    <div class="w-12 h-12 bg-violet-50 rounded-lg flex items-center justify-center">
                        <i class="fas fa-hospital text-violet-500 text-xl"></i>
                    </div>
                </div>
            </div>
            <div class="bg-white p-6 rounded-lg shadow-sm border border-violet-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">เซสชันพอร์ทัล</p>
                        <p class="text-2xl font-bold text-violet-700">{{ $snapshot['portal_sessions'] ?? 0 }}</p>
                        <p class="text-xs text-gray-500 mt-1">แท็บ/เบราว์เซอร์</p>
                    </div>
                    <div class="w-12 h-12 bg-violet-50 rounded-lg flex items-center justify-center">
                        <i class="fas fa-globe text-violet-500 text-xl"></i>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Web sessions table -->
    <div id="section-web" class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8 scroll-mt-24 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">รายการเซสชันเว็บ</h3>
                <p class="text-sm text-gray-500 mt-0.5">แต่ละแถวคือหนึ่งเซสชัน (เบราว์เซอร์/แท็บ)</p>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-primary-100 text-primary-800">
                {{ $detail['web_sessions']->count() }} เซสชัน
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px]">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-20">รูป</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ผู้ใช้</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">อีเมล / ยูสเซอร์</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ที่อยู่ IP</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">อุปกรณ์ / เบราว์เซอร์</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ใช้งานล่าสุด</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($detail['web_sessions'] as $row)
                        @php $user = $usersById->get($row['user_id']); @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-4 whitespace-nowrap text-center align-middle">
                                @if($user)
                                    <div class="inline-flex justify-center">
                                        <x-user-avatar :user="$user" :size="40" shape="rounded-lg" />
                                    </div>
                                @else
                                    <div class="w-10 h-10 mx-auto rounded-lg bg-gray-100 flex items-center justify-center">
                                        <i class="fas fa-user text-gray-400"></i>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-green-500 flex-shrink-0" title="ออนไลน์"></span>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">{{ $row['display_name'] }}</div>
                                        <div class="text-sm text-gray-500">รหัส #{{ $row['user_id'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $row['email'] ?: '—' }}</div>
                                <div class="text-sm text-gray-500">{{ $row['uname'] }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-800">{{ $row['ip_address'] ?: '—' }}</td>
                            <td class="px-6 py-4 text-sm text-gray-600 max-w-xs" title="{{ $row['user_agent'] }}">{{ $row['user_agent_short'] }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $row['last_activity_at']->format('d/m/Y H:i:s') }}</div>
                                <div class="text-sm text-gray-500">{{ $row['last_activity_at']->diffForHumans() }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <a href="{{ route('users.show', $row['user_id']) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                    @if($user && auth()->user()->canWebManageWebUser($user))
                                        <a href="{{ route('users.edit', $row['user_id']) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center text-gray-500">
                                    <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mb-3">
                                        <i class="fas fa-desktop text-2xl text-gray-300"></i>
                                    </div>
                                    <p class="text-sm font-medium">ไม่มีเซสชันเว็บที่ตรงเงื่อนไข</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Mobile tokens table -->
    <div id="section-mobile" class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8 scroll-mt-24 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">รายการโทเคนแอปมือถือ (API)</h3>
                <p class="text-xs text-gray-500 mt-1">
                    แสดงช่องทางเข้าสู่ระบบ (IMEI / ชื่อผู้ใช้) และพิกัดตอน login หรือจากเช็คอิน QR ล่าสุด — คลิกพิกัดเพื่อเปิด Google Maps
                </p>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-success-100 text-success-800">
                {{ $detail['mobile_tokens']->count() }} โทเคน
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[960px]">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider w-20">รูป</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ผู้ใช้</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">อีเมล / ยูสเซอร์</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ช่องทาง</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Android / OS</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">พิกัดล่าสุด</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ใช้งาน API ล่าสุด</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สร้างโทเคน</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($detail['mobile_tokens'] as $row)
                        @php $user = $usersById->get($row['user_id']); @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-4 whitespace-nowrap text-center align-middle">
                                @if($user)
                                    <div class="inline-flex justify-center">
                                        <x-user-avatar :user="$user" :size="40" shape="rounded-lg" />
                                    </div>
                                @else
                                    <div class="w-10 h-10 mx-auto rounded-lg bg-gray-100 flex items-center justify-center">
                                        <i class="fas fa-user text-gray-400"></i>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-green-500 flex-shrink-0" title="ออนไลน์"></span>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">{{ $row['display_name'] }}</div>
                                        <div class="text-sm text-gray-500">รหัส #{{ $row['user_id'] }} · โทเคน #{{ $row['token_id'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $row['email'] ?: '—' }}</div>
                                <div class="text-sm text-gray-500">{{ $row['uname'] }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-success-100 text-success-800">{{ $row['channel_label'] }}</span>
                                @if(!empty($row['login_method_label']) && $row['login_method_label'] !== '—')
                                    <div class="mt-1">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ ($row['login_method'] ?? '') === 'imei' ? 'bg-indigo-100 text-indigo-800' : 'bg-sky-100 text-sky-800' }}">
                                            เข้าสู่ระบบ: {{ $row['login_method_label'] }}
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                @if(($row['os_label'] ?? '—') !== '—')
                                    <div class="font-medium text-gray-900">{{ $row['os_label'] }}</div>
                                    @if(!empty($row['device_model']))
                                        <div class="text-xs text-gray-500 mt-0.5">{{ $row['device_model'] }}</div>
                                    @endif
                                    @if(!empty($row['app_version']))
                                        <div class="text-xs text-gray-400 mt-0.5">แอป v{{ $row['app_version'] }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                    <p class="text-xs text-gray-400 mt-1">รอแอปส่งเวอร์ชัน OS</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700">
                                @if(!empty($row['maps_url']) && $row['latest_lat'] !== null && $row['latest_lng'] !== null)
                                    <a href="{{ $row['maps_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-mono text-primary-600 hover:text-primary-900">
                                        {{ number_format($row['latest_lat'], 6, '.', '') }}, {{ number_format($row['latest_lng'], 6, '.', '') }}
                                        <i class="fas fa-external-link-alt text-xs"></i>
                                    </a>
                                    @if(!empty($row['latest_geo_label']))
                                        <p class="text-xs text-gray-600 mt-1 max-w-xs" title="{{ $row['latest_geo_label'] }}">{{ \Illuminate\Support\Str::limit($row['latest_geo_label'], 80) }}</p>
                                    @endif
                                    @if(!empty($row['latest_geo_at']))
                                        <p class="text-xs text-gray-400 mt-0.5">
                                            บันทึกพิกัด: {{ $row['latest_geo_at']->format('d/m/Y H:i:s') }}
                                            @if(($row['latest_geo_source'] ?? '') === 'login')
                                                · ตอนเข้าสู่ระบบ
                                            @elseif(($row['latest_geo_source'] ?? '') === 'checkin')
                                                · เช็คอิน QR
                                            @endif
                                        </p>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                    <p class="text-xs text-gray-400 mt-1">ยังไม่มีพิกัดตอนเข้าสู่ระบบหรือเช็คอิน QR</p>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($row['last_active_at'])
                                    <div class="text-sm text-gray-900">{{ $row['last_active_at']->format('d/m/Y H:i:s') }}</div>
                                    <div class="text-sm text-gray-500">{{ $row['last_active_at']->diffForHumans() }}</div>
                                @else
                                    <span class="text-sm text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                @if($row['created_at'])
                                    {{ $row['created_at']->format('d/m/Y H:i') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <a href="{{ route('users.show', $row['user_id']) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                    @if($user && auth()->user()->canWebManageWebUser($user))
                                        <a href="{{ route('users.edit', $row['user_id']) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center text-gray-500">
                                    <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mb-3">
                                        <i class="fas fa-mobile-alt text-2xl text-gray-300"></i>
                                    </div>
                                    <p class="text-sm font-medium">ไม่มีโทเคนมือถือที่ตรงเงื่อนไข</p>
                                    <p class="text-xs mt-1">หนึ่งคนอาจมีหลายโทเคนหากล็อกอินหลายครั้งหรือหลายอุปกรณ์</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($portalDetail['available'] ?? false)
        <div id="section-portal" class="bg-white rounded-lg shadow-sm border border-violet-200 mb-8 scroll-mt-24 overflow-hidden">
            <div class="px-6 py-4 border-b border-violet-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">พอร์ทัลลูกค้า — เซสชันออนไลน์</h3>
                    <p class="text-sm text-gray-500 mt-0.5">ลูกค้าโรงพยาบาลที่ล็อกอินพอร์ทัล (ไม่ใช่บัญชีพนักงาน WTMS)</p>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-violet-100 text-violet-800">
                    {{ $portalDetail['portal_sessions']->count() }} เซสชัน
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[800px]">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อที่แสดง</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ช่องทาง</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">โรงพยาบาล</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">อุปกรณ์</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ใช้งานล่าสุด</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($portalDetail['portal_sessions'] as $row)
                            <tr class="hover:bg-violet-50/40">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ $row['display_name'] }}</div>
                                    @if($row['line_user_id'])
                                        <div class="text-xs text-gray-500 font-mono">{{ \Illuminate\Support\Str::limit($row['line_user_id'], 24) }}</div>
                                    @elseif($row['email'])
                                        <div class="text-xs text-gray-500">{{ $row['email'] }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-violet-100 text-violet-800">{{ $row['auth_type_label'] }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $row['hospital_name'] }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-gray-700">{{ $row['ip_address'] ?: '—' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600 max-w-xs" title="{{ $row['user_agent'] }}">{{ $row['user_agent_short'] }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">{{ $row['last_activity_at']->format('d/m/Y H:i:s') }}</div>
                                    <div class="text-sm text-gray-500">{{ $row['last_activity_at']->diffForHumans() }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500">
                                    ไม่มีลูกค้าพอร์ทัลออนไลน์ในช่วงเวลานี้
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
