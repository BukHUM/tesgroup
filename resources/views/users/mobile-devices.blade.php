@extends('layouts.app')

@section('title', 'สรุปโทรศัพท์มือถือ - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">สรุปโทรศัพท์มือถือ</h2>
                <p class="text-gray-600">รุ่น ยี่ห้อ รหัสเครื่อง พนักงาน และ Android จากแอป WTMS — รวมคนที่เข้าด้วยรหัสผ่านแม้ยังไม่ผูก IMEI</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('users.device-registration-requests') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-mobile-screen-button mr-2 text-cyan-600"></i>
                    คำขอลงทะเบียนเครื่อง
                </a>
                <a href="{{ route('users.index') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-users mr-2"></i>
                    พนักงาน
                </a>
            </div>
        </div>
    </div>

    @php
        $statLink = function (string $status) {
            return route('users.mobile-devices', array_filter([
                'search' => $filters['search'] ?? null,
                'status' => $status === 'all' ? null : $status,
            ], fn ($v) => $v !== null && $v !== ''));
        };
        $statCards = [
            ['key' => 'all', 'label' => 'เครื่องทั้งหมด', 'value' => $stats['total'], 'icon' => 'fas fa-mobile-screen'],
            ['key' => 'online', 'label' => 'กำลังล็อกอิน', 'value' => $stats['online'], 'icon' => 'fas fa-signal'],
            ['key' => 'bound', 'label' => 'ผูกในโปรไฟล์', 'value' => $stats['bound'] ?? 0, 'icon' => 'fas fa-fingerprint'],
            ['key' => 'unbound', 'label' => 'เข้าด้วยรหัสผ่าน', 'value' => $stats['unbound'] ?? 0, 'icon' => 'fas fa-unlock-keyhole'],
        ];
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        @foreach($statCards as $card)
            @php $active = ($filters['status'] ?? 'all') === $card['key']; @endphp
            <a href="{{ $statLink($card['key']) }}"
               class="rounded-lg border bg-white p-4 shadow-sm transition hover:border-primary-300 {{ $active ? 'ring-2 ring-primary-500 border-primary-300' : 'border-gray-200' }}">
                <p class="text-sm text-gray-500">{{ $card['label'] }}</p>
                <div class="mt-1 flex items-center justify-between">
                    <p class="text-2xl font-semibold text-gray-900">{{ number_format($card['value']) }}</p>
                    <i class="{{ $card['icon'] }} text-cyan-600"></i>
                </div>
            </a>
        @endforeach
    </div>

    @if(($modelUsage ?? collect())->isNotEmpty())
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
            <h3 class="text-sm font-semibold text-gray-800 mb-3">รุ่นที่ใช้งานได้</h3>
            <div class="flex flex-wrap gap-2">
                @foreach($modelUsage as $usage)
                    <a href="{{ route('users.mobile-devices', array_filter([
                            'search' => $usage['model'] !== 'ไม่ทราบรุ่น' ? $usage['model'] : $usage['brand'],
                            'status' => ($filters['status'] ?? 'all') === 'all' ? null : $filters['status'],
                        ], fn ($v) => $v !== null && $v !== '')) }}"
                       class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-gray-50 px-3 py-1.5 text-sm text-gray-800 hover:border-primary-300 hover:bg-primary-50">
                        <span class="font-medium">{{ $usage['brand'] }}</span>
                        <span>{{ $usage['model'] }}</span>
                        <span class="rounded-full bg-white px-1.5 text-xs text-gray-500">{{ number_format($usage['count']) }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
        <form method="GET" action="{{ route('users.mobile-devices') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-600 mb-1">ค้นหา</label>
                <input type="text" name="search" value="{{ $filters['search'] }}"
                       placeholder="พนักงาน, IMEI, ยี่ห้อ, รุ่น..."
                       class="w-full text-sm border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">สถานะ</label>
                <select name="status" class="w-full text-sm border-gray-300 rounded-lg">
                    <option value="all" @selected(($filters['status'] ?? 'all') === 'all')>ทั้งหมด</option>
                    <option value="online" @selected(($filters['status'] ?? '') === 'online')>กำลังล็อกอิน</option>
                    <option value="bound" @selected(($filters['status'] ?? '') === 'bound')>ผูกในโปรไฟล์</option>
                    <option value="unbound" @selected(in_array($filters['status'] ?? '', ['unbound', 'no_imei'], true))>เข้าด้วยรหัสผ่าน (ยังไม่ผูก)</option>
                    <option value="imei" @selected(($filters['status'] ?? '') === 'imei')>มีรหัสเครื่องจากแอป</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 text-sm bg-primary-600 text-white rounded-lg hover:bg-primary-700">ค้นหา</button>
                <a href="{{ route('users.mobile-devices') }}" class="px-4 py-2 text-sm border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">ล้าง</a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ยี่ห้อ</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">รุ่น</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">IMEI / รหัสเครื่อง</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">พนักงานที่ login</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Android</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">สถานะ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rows as $row)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap font-medium text-gray-900">
                                {{ $row['brand'] ?: '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-gray-900">{{ $row['model'] ?: '—' }}</div>
                                @if(!empty($row['device_note']))
                                    <div class="text-xs text-gray-500 mt-0.5">{{ $row['device_note'] }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($row['imei'])
                                    <code class="text-xs bg-gray-50 border border-gray-200 rounded px-1.5 py-0.5">{{ $row['imei'] }}</code>
                                    @if(empty($row['imei_bound']))
                                        <div class="text-[11px] text-amber-700 mt-0.5">จากแอป — ยังไม่ผูกในโปรไฟล์</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">ยังไม่พบรหัสเครื่อง</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('users.show', $row['user_id']) }}" class="font-medium text-primary-700 hover:underline">
                                    {{ $row['employee_name'] }}
                                </a>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    @if(!empty($row['user_code']))
                                        {{ $row['user_code'] }}
                                    @endif
                                    @if(!empty($row['uname']) && $row['uname'] !== $row['user_code'])
                                        · {{ $row['uname'] }}
                                    @endif
                                </div>
                                @if($row['inactive'])
                                    <span class="inline-flex mt-1 items-center rounded-full bg-red-50 px-2 py-0.5 text-[11px] font-medium text-red-700">ระงับ</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-800">
                                {{ $row['os_label'] }}
                                @if(!empty($row['app_version']))
                                    <div class="text-xs text-gray-500">แอป {{ $row['app_version'] }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($row['is_online'])
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">
                                        <span class="mr-1 h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        กำลังล็อกอิน
                                    </span>
                                @else
                                    <span class="text-xs text-gray-500">ออฟไลน์</span>
                                @endif
                                @if(!empty($row['login_method_label']) && $row['login_method_label'] !== '—')
                                    <div class="text-[11px] text-gray-500 mt-1">เข้าด้วย {{ $row['login_method_label'] }}</div>
                                @endif
                                @if($row['last_active_at'])
                                    <div class="text-[11px] text-gray-400 mt-0.5">ล่าสุด {{ $row['last_active_at']->format('d/m/Y H:i') }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-gray-500">
                                <i class="fas fa-mobile-screen-button text-3xl text-gray-300 mb-3"></i>
                                <p class="font-medium text-gray-800">ยังไม่มีข้อมูลโทรศัพท์มือถือ</p>
                                <p class="text-sm mt-1">เมื่อพนักงานล็อกอินจากแอป WTMS (รหัสผ่านหรือ IMEI) รายการจะแสดงที่นี่</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($rows->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
