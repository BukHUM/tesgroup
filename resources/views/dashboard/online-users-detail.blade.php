@extends('layouts.app')

@section('title', 'ผู้ใช้งานออนไลน์ - TES Group')

@section('content')
<div class="p-6 max-w-7xl mx-auto">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900">ผู้ใช้งานออนไลน์</h2>
            <p class="text-gray-600 mt-1">
                แสดงเซสชันเว็บและโทเคนแอปที่มีกิจกรรมภายใน <strong>{{ $detail['idle_minutes'] }}</strong> นาทีล่าสุด
                <span class="text-gray-400">(อัปเดต {{ $detail['generated_at']->format('H:i:s') }})</span>
            </p>
        </div>
        <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i>กลับแดชบอร์ด
        </a>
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

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 flex items-center justify-between {{ $focus === 'web' ? 'ring-2 ring-blue-400' : '' }}" id="section-web-summary">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center"><i class="fas fa-desktop text-blue-600"></i></div>
                <div>
                    <p class="text-sm font-medium text-gray-900">ผู้ใช้งานเว็บ</p>
                    <p class="text-xs text-gray-500">นับตามคน (ไม่ซ้ำ)</p>
                </div>
            </div>
            <p class="text-2xl font-bold text-blue-600">{{ $snapshot['web_users'] }}</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 flex items-center justify-between {{ $focus === 'mobile' ? 'ring-2 ring-green-400' : '' }}" id="section-mobile-summary">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center"><i class="fas fa-mobile-alt text-green-600"></i></div>
                <div>
                    <p class="text-sm font-medium text-gray-900">ผู้ใช้งานมือถือ</p>
                    <p class="text-xs text-gray-500">นับตามคน (ไม่ซ้ำ)</p>
                </div>
            </div>
            <p class="text-2xl font-bold text-green-600">{{ $snapshot['mobile_users'] }}</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center"><i class="fas fa-users text-gray-600"></i></div>
                <div>
                    <p class="text-sm font-medium text-gray-900">รวม (เว็บ + มือถือ)</p>
                    <p class="text-xs text-gray-500">อาจนับซ้ำถ้าคนเดียวใช้ทั้งสองช่องทาง</p>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-800">{{ $snapshot['total_users'] }}</p>
        </div>
    </div>

    <div id="section-web" class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8 scroll-mt-24">
        <div class="p-6 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-900">รายการเซสชันเว็บ</h3>
            <span class="text-sm text-gray-500">{{ $detail['web_sessions']->count() }} เซสชัน</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[800px]">
                <thead class="bg-gray-50 text-xs font-medium text-gray-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3 text-left">ผู้ใช้</th>
                        <th class="px-4 py-3 text-left">อีเมล / ยูสเซอร์</th>
                        <th class="px-4 py-3 text-left">ที่อยู่ IP</th>
                        <th class="px-4 py-3 text-left">อุปกรณ์ / เบราว์เซอร์</th>
                        <th class="px-4 py-3 text-left">ใช้งานล่าสุด</th>
                        <th class="px-4 py-3 text-left">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    @forelse($detail['web_sessions'] as $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900">{{ $row['display_name'] }}</div>
                                <div class="text-xs text-gray-500">รหัสผู้ใช้ #{{ $row['user_id'] }}</div>
                            </td>
                            <td class="px-4 py-3 text-gray-700">
                                <div>{{ $row['email'] ?: '—' }}</div>
                                <div class="text-xs text-gray-500">{{ $row['uname'] }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-gray-800">{{ $row['ip_address'] ?: '—' }}</td>
                            <td class="px-4 py-3 text-gray-600 max-w-xs" title="{{ $row['user_agent'] }}">{{ $row['user_agent_short'] }}</td>
                            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">
                                {{ $row['last_activity_at']->format('d/m/Y H:i:s') }}
                                <div class="text-xs text-gray-500">{{ $row['last_activity_at']->diffForHumans() }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <a href="{{ route('users.show', $row['user_id']) }}" class="text-primary-600 hover:underline">โปรไฟล์</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">ไม่มีเซสชันเว็บที่ตรงเงื่อนไข</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="px-6 py-3 text-xs text-gray-500 border-t border-gray-100 bg-gray-50 rounded-b-lg">
            แต่ละแถวคือหนึ่งเซสชัน (เบราว์เซอร์/แท็บ) — ผู้ใช้คนเดียวอาจมีหลายแถว
        </p>
    </div>

    <div id="section-mobile" class="bg-white rounded-lg shadow-sm border border-gray-200 mb-8 scroll-mt-24">
        <div class="p-6 border-b border-gray-200">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <h3 class="text-lg font-semibold text-gray-900">รายการโทเคนแอปมือถือ (API)</h3>
                <span class="text-sm text-gray-500">{{ $detail['mobile_tokens']->count() }} โทเคน</span>
            </div>
            <p class="text-xs text-gray-500 mt-2">
                พิกัดล่าสุดมาจาก <strong>การเช็คอิน QR (พนักงาน)</strong> ใน <code class="bg-gray-100 px-1 rounded">tb_checkin</code>
                — คลิกพิกัดเพื่อเปิด Google Maps หากยังไม่เคยเช็คอินพร้อม GPS จะไม่มีพิกัด
            </p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[960px]">
                <thead class="bg-gray-50 text-xs font-medium text-gray-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3 text-left">ผู้ใช้</th>
                        <th class="px-4 py-3 text-left">อีเมล / ยูสเซอร์</th>
                        <th class="px-4 py-3 text-left">ช่องทาง</th>
                        <th class="px-4 py-3 text-left">พิกัดล่าสุด</th>
                        <th class="px-4 py-3 text-left">ใช้งาน API ล่าสุด</th>
                        <th class="px-4 py-3 text-left">สร้างโทเคน</th>
                        <th class="px-4 py-3 text-left">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    @forelse($detail['mobile_tokens'] as $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900">{{ $row['display_name'] }}</div>
                                <div class="text-xs text-gray-500">รหัสผู้ใช้ #{{ $row['user_id'] }} · โทเคน #{{ $row['token_id'] }}</div>
                            </td>
                            <td class="px-4 py-3 text-gray-700">
                                <div>{{ $row['email'] ?: '—' }}</div>
                                <div class="text-xs text-gray-500">{{ $row['uname'] }}</div>
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">{{ $row['channel_label'] }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-700">
                                @if(!empty($row['maps_url']) && $row['latest_lat'] !== null && $row['latest_lng'] !== null)
                                    <a href="{{ $row['maps_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-mono text-sm text-primary-600 hover:text-primary-800 hover:underline">
                                        {{ number_format($row['latest_lat'], 6, '.', '') }}, {{ number_format($row['latest_lng'], 6, '.', '') }}
                                        <i class="fas fa-external-link-alt text-xs"></i>
                                    </a>
                                    @if(!empty($row['latest_geo_label']))
                                        <p class="text-xs text-gray-600 mt-1 max-w-xs" title="{{ $row['latest_geo_label'] }}">{{ \Illuminate\Support\Str::limit($row['latest_geo_label'], 80) }}</p>
                                    @endif
                                    @if(!empty($row['latest_geo_at']))
                                        <p class="text-xs text-gray-400 mt-0.5">บันทึกพิกัด: {{ $row['latest_geo_at']->format('d/m/Y H:i:s') }}</p>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                    <p class="text-xs text-gray-400 mt-1">ยังไม่มีเช็คอินพร้อมพิกัด</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-700 whitespace-nowrap">
                                @if($row['last_active_at'])
                                    {{ $row['last_active_at']->format('d/m/Y H:i:s') }}
                                    <div class="text-xs text-gray-500">{{ $row['last_active_at']->diffForHumans() }}</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                @if($row['created_at'])
                                    {{ $row['created_at']->format('d/m/Y H:i') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <a href="{{ route('users.show', $row['user_id']) }}" class="text-primary-600 hover:underline">โปรไฟล์</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">ไม่มีโทเคนมือถือที่ตรงเงื่อนไข</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="px-6 py-3 text-xs text-gray-500 border-t border-gray-100 bg-gray-50 rounded-b-lg">
            หนึ่งคนอาจมีหลายโทเคนหากล็อกอินหลายครั้งหรือหลายอุปกรณ์ · พิกัดเป็นข้อมูลล่าสุดต่อผู้ใช้ (ไม่ใช่ต่อโทเคน)
        </p>
    </div>
</div>
@endsection
