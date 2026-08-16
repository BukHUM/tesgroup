@extends('layouts.app')

@section('title', 'Audit Log - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-4">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Audit Log</h2>
        <p class="text-gray-600">ประวัติการใช้งาน (ฐานข้อมูล) และ log แอปพลิเคชัน (ไฟล์ .log)</p>
    </div>

    @php
        $auditTab = $tab ?? 'usage';
        $auditTabs = [
            'usage' => ['label' => 'ประวัติการใช้งาน', 'icon' => 'fa-clipboard-list', 'icon_color' => 'text-amber-600'],
            'app' => ['label' => 'Log แอปพลิเคชัน', 'icon' => 'fa-file-code', 'icon_color' => 'text-slate-600'],
        ];
        $appAlertCount = isset($recentLogAlerts) && is_object($recentLogAlerts) && method_exists($recentLogAlerts, 'total')
            ? (int) $recentLogAlerts->total()
            : count($recentLogAlerts ?? []);
    @endphp

    <nav class="mb-6 bg-white rounded-lg shadow-sm border border-gray-200 p-2 overflow-x-auto" aria-label="แท็บ Audit Log">
        <ul class="flex flex-wrap gap-1 min-w-max" role="tablist">
            @foreach($auditTabs as $key => $meta)
                @php
                    $auditTabHref = array_filter(array_merge(
                        ['tab' => $key],
                        $key === 'usage'
                            ? request()->only(['user_id', 'action', 'date_from', 'date_to', 'page'])
                            : request()->only(['log_file', 'log_tail_kb', 'log_source', 'alert_page'])
                    ));
                    $auditTabActive = $auditTab === $key;
                @endphp
                <li role="presentation">
                    <a href="{{ route('settings.audit-log', $auditTabHref) }}"
                       role="tab"
                       aria-selected="{{ $auditTabActive ? 'true' : 'false' }}"
                       class="inline-flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ $auditTabActive ? 'bg-primary-600 text-white shadow-sm' : 'text-gray-700 bg-gray-50 border border-gray-200 hover:bg-gray-100' }}">
                        <i class="fas {{ $meta['icon'] }} {{ $auditTabActive ? 'text-white' : $meta['icon_color'] }}"></i>
                        {{ $meta['label'] }}
                        @if($key === 'app' && $appAlertCount > 0)
                            <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 rounded-full text-[10px] font-bold {{ $auditTabActive ? 'bg-white/25 text-white' : 'bg-amber-100 text-amber-800' }}">
                                {{ $appAlertCount }}
                            </span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    @if($auditTab === 'usage')

    <!-- Audit log retention -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">การเก็บประวัติ Audit Log</h3>
            <p class="text-sm text-gray-600 mt-1">
                ระบบจะลบรายการที่เก่ากว่าจำนวนวันที่กำหนดโดยอัตโนมัติ (ทุกวันเวลา 02:00 และเมื่อเปิดหน้านี้)
                — ค่าเริ่มต้น 7 วัน เพื่อป้องกัน log บวม
            </p>
        </div>
        <div class="p-6 flex flex-col sm:flex-row sm:flex-wrap sm:items-end gap-4">
            <div class="w-full sm:w-56">
                <label for="auditRetentionDays" class="block text-sm font-medium text-gray-700 mb-1">เก็บประวัติ</label>
                <select id="auditRetentionDays"
                        class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    @foreach($auditRetentionOptions as $days)
                        <option value="{{ $days }}" {{ (int) $auditRetentionDays === (int) $days ? 'selected' : '' }}>
                            {{ $days }} วัน
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="button"
                    onclick="saveAuditLogRetention()"
                    class="px-4 py-2 text-sm rounded-lg bg-primary-600 text-white hover:bg-primary-700 transition-colors">
                <i class="fas fa-save mr-1"></i>บันทึกการตั้งค่า
            </button>
            <p class="text-sm text-gray-500 sm:ml-auto">
                เก็บตั้งแต่ <strong>{{ $auditRetentionCutoff->format('d/m/Y H:i') }}</strong> เป็นต้นไป
                (ปัจจุบัน {{ $auditRetentionDays }} วัน)
            </p>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
        <form method="GET" action="{{ route('settings.audit-log') }}" class="p-4">
            <input type="hidden" name="tab" value="usage">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- User Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">ผู้ใช้</label>
                    <div class="relative">
                        <input type="text" 
                               id="user_search" 
                               placeholder="ค้นหาผู้ใช้..." 
                               class="w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               autocomplete="off">
                        <input type="hidden" name="user_id" id="user_id_hidden" value="{{ request('user_id') }}">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                         <div id="user_dropdown" class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg hidden max-h-60 overflow-y-auto">
                             <div class="p-3 text-sm text-gray-600 border-b border-gray-100 bg-gray-50">
                                 <button type="button" class="w-full text-left hover:bg-blue-50 p-2 rounded transition-colors" data-user-id="" data-user-name="ทุกผู้ใช้">
                                     <i class="fas fa-users mr-2 text-blue-500"></i>ทุกผู้ใช้
                                 </button>
                             </div>
                             <div id="user_suggestions">
                                 <!-- Suggestions will be populated here when user types -->
                             </div>
                         </div>
                    </div>
                </div>

                <!-- Action Filter -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">การกระทำ</label>
                    <select name="action" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">ทุกการกระทำ</option>
                        <option value="login" {{ request('action') == 'login' ? 'selected' : '' }}>เข้าสู่ระบบ</option>
                        <option value="logout" {{ request('action') == 'logout' ? 'selected' : '' }}>ออกจากระบบ</option>
                        <option value="create" {{ request('action') == 'create' ? 'selected' : '' }}>สร้าง</option>
                        <option value="update" {{ request('action') == 'update' ? 'selected' : '' }}>แก้ไข</option>
                        <option value="delete" {{ request('action') == 'delete' ? 'selected' : '' }}>ลบ</option>
                        <option value="view" {{ request('action') == 'view' ? 'selected' : '' }}>ดูรายละเอียด</option>
                        <option value="access" {{ request('action') == 'access' ? 'selected' : '' }}>เข้าหน้า</option>
                        <option value="export" {{ request('action') == 'export' ? 'selected' : '' }}>ส่งออก</option>
                        <option value="bulk" {{ request('action') == 'bulk' ? 'selected' : '' }}>จัดการกลุ่ม</option>
                        <option value="login_failed" {{ request('action') == 'login_failed' ? 'selected' : '' }}>เข้าระบบไม่สำเร็จ</option>
                        <option value="password_change" {{ request('action') == 'password_change' ? 'selected' : '' }}>เปลี่ยนรหัสผ่าน</option>
                        <option value="backup" {{ request('action') == 'backup' ? 'selected' : '' }}>สำรองข้อมูล</option>
                        <option value="archive" {{ request('action') == 'archive' ? 'selected' : '' }}>จัดเก็บข้อมูล</option>
                        <option value="script_run" {{ request('action') == 'script_run' ? 'selected' : '' }}>รันสคริปต์</option>
                        <option value="clear_cache" {{ request('action') == 'clear_cache' ? 'selected' : '' }}>ล้างแคช</option>
                    </select>
                </div>

                <!-- Date From -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">วันที่เริ่มต้น</label>
                    <div class="relative">
                        <input type="text" name="date_from_display" id="date_from_display" 
                               value="{{ request('date_from') ? \Carbon\Carbon::parse(request('date_from'))->format('d/m/Y') : '' }}"
                               placeholder="dd/mm/yyyy"
                               class="w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               readonly>
                        <input type="hidden" name="date_from" id="date_from_hidden" value="{{ request('date_from') }}">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <i class="fas fa-calendar-alt text-gray-400"></i>
                        </div>
                    </div>
                </div>

                <!-- Date To -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">วันที่สิ้นสุด</label>
                    <div class="relative">
                        <input type="text" name="date_to_display" id="date_to_display" 
                               value="{{ request('date_to') ? \Carbon\Carbon::parse(request('date_to'))->format('d/m/Y') : '' }}"
                               placeholder="dd/mm/yyyy"
                               class="w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               readonly>
                        <input type="hidden" name="date_to" id="date_to_hidden" value="{{ request('date_to') }}">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <i class="fas fa-calendar-alt text-gray-400"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end space-x-3 mt-4">
                <button type="submit" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-search mr-2"></i>
                    ค้นหา
                </button>
                <a href="{{ route('settings.audit-log', ['tab' => 'usage']) }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-times mr-2"></i>
                    ล้างตัวกรอง
                </a>
            </div>
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">ประวัติการใช้งาน</h3>
                    <p class="text-sm text-gray-500 mt-1">
                        หน้านี้ {{ number_format($auditLogs->total()) }} รายการ
                        @if($auditLogs->total() !== $auditLogTotal)
                            (จากทั้งหมด {{ number_format($auditLogTotal) }} รายการในระบบ)
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button"
                            onclick="clearAuditLogs('filtered')"
                            class="px-3 py-2 text-sm rounded-lg bg-amber-600 text-white hover:bg-amber-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                            @if(!request()->filled('user_id') && !request()->filled('action') && !request()->filled('date_from') && !request()->filled('date_to') || $auditLogs->total() === 0) disabled title="ใช้ตัวกรองด้านบนก่อน หรือไม่มีรายการที่ตรงเงื่อนไข" @endif>
                        <i class="fas fa-filter mr-1"></i>ล้างตามตัวกรอง
                    </button>
                    <button type="button"
                            onclick="clearAuditLogs('all')"
                            class="px-3 py-2 text-sm rounded-lg bg-red-600 text-white hover:bg-red-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                            @if($auditLogTotal === 0) disabled @endif>
                        <i class="fas fa-trash-alt mr-1"></i>ล้างทั้งหมด
                    </button>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่/เวลา</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ผู้ใช้</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การกระทำ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">โมเดล</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">คำอธิบาย</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP Address</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($auditLogs as $log)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <div>{{ \Carbon\Carbon::parse($log->created_at)->format('d/m/Y') }}</div>
                            <div class="text-gray-500">{{ \Carbon\Carbon::parse($log->created_at)->format('H:i:s') }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            @if($log->user_id)
                                @php
                                    $user = $users->firstWhere('id', $log->user_id);
                                @endphp
                                @if($user)
                                    @php
                                        // ตรวจสอบว่าชื่อที่แสดงเป็นข้อมูลที่มีประโยชน์หรือไม่
                                        $displayName = $user->full_name ?? $user->uname;
                                        $isGenericName = in_array($displayName, ['ผู้ใช้งาน', 'user', 'User', 'ผู้ใช้', '']);
                                        
                                        if ($isGenericName) {
                                            // ถ้าเป็นชื่อทั่วไป ให้แสดง User ID แทน
                                            $displayName = 'User #' . $user->id;
                                        }
                                    @endphp
                                    <a href="{{ route('users.show', $user->id) }}" class="group flex items-center hover:bg-blue-50 rounded-lg p-2 -m-2 transition-colors">
                                        <div class="w-8 h-8 bg-gradient-to-br from-blue-100 to-blue-200 rounded-full flex items-center justify-center mr-3 shadow-sm group-hover:shadow-md transition-shadow">
                                            <i class="fas fa-user text-blue-600 text-xs"></i>
                                        </div>
                                        <div>
                                            <div class="font-medium text-gray-800 group-hover:text-blue-600 transition-colors">{{ $displayName }}</div>
                                            <div class="text-gray-500 text-xs">ID: {{ $user->id }}</div>
                                        </div>
                                        <div class="ml-auto opacity-0 group-hover:opacity-100 transition-opacity">
                                            <i class="fas fa-external-link-alt text-blue-500 text-xs"></i>
                                        </div>
                                    </a>
                                @else
                                    <div class="text-gray-500">ไม่พบผู้ใช้</div>
                                @endif
                            @else
                                <div class="text-gray-500">ระบบ</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                @if($log->action == 'login') bg-green-100 text-green-800
                                @elseif($log->action == 'logout') bg-gray-100 text-gray-800
                                @elseif($log->action == 'login_failed') bg-red-100 text-red-800
                                @elseif($log->action == 'create') bg-blue-100 text-blue-800
                                @elseif($log->action == 'update') bg-yellow-100 text-yellow-800
                                @elseif($log->action == 'delete') bg-red-100 text-red-800
                                @elseif($log->action == 'view') bg-indigo-100 text-indigo-800
                                @elseif($log->action == 'access') bg-slate-100 text-slate-800
                                @elseif($log->action == 'export') bg-cyan-100 text-cyan-800
                                @elseif($log->action == 'bulk') bg-orange-100 text-orange-800
                                @elseif($log->action == 'backup') bg-purple-100 text-purple-800
                                @elseif($log->action == 'password_change') bg-rose-100 text-rose-800
                                @else bg-gray-100 text-gray-800 @endif">
                                @php
                                    $actionLabels = [
                                        'login' => 'เข้าสู่ระบบ',
                                        'logout' => 'ออกจากระบบ',
                                        'login_failed' => 'เข้าระบบไม่สำเร็จ',
                                        'create' => 'สร้าง',
                                        'update' => 'แก้ไข',
                                        'delete' => 'ลบ',
                                        'view' => 'ดูรายละเอียด',
                                        'access' => 'เข้าหน้า',
                                        'export' => 'ส่งออก',
                                        'bulk' => 'จัดการกลุ่ม',
                                        'password_change' => 'เปลี่ยนรหัสผ่าน',
                                        'backup' => 'สำรองข้อมูล',
                                        'archive' => 'จัดเก็บ',
                                        'script_run' => 'รันสคริปต์',
                                        'clear_cache' => 'ล้างแคช',
                                        'toggle_status' => 'สลับสถานะ',
                                        'request_edit' => 'ขอแก้ไข',
                                        'approve_edit' => 'อนุมัติแก้ไข',
                                        'complete_edit' => 'แก้ไขเสร็จ',
                                        'settings_update' => 'ตั้งค่าระบบ',
                                        'optimize_clear' => 'ล้างแคช/optimize',
                                        'clear_logs' => 'ล้าง log',
                                        'audit_clear' => 'ล้างประวัติ Audit',
                                        'audit_prune' => 'ล้าง log เก่าอัตโนมัติ',
                                        'archive_transactions' => 'จัดเก็บรายการ',
                                        'document_download' => 'ดาวน์โหลดเอกสาร',
                                        'export_data' => 'ส่งออกข้อมูลผู้ใช้',
                                        'clear_data' => 'ล้างข้อมูลตั้งค่า',
                                        'generate_qr' => 'สร้าง QR',
                                        'print_qr' => 'พิมพ์ QR',
                                        'feedback_create' => 'ส่งข้อเสนอแนะ',
                                        'feedback_update' => 'อัปเดตข้อเสนอแนะ',
                                        'feedback_attachment_delete' => 'ลบไฟล์แนบ',
                                        'region_create' => 'สร้างภูมิภาค',
                                        'route_create' => 'สร้างสายงาน',
                                    ];
                                @endphp
                                {{ $actionLabels[$log->action] ?? $log->action }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            @if($log->model_type && $log->model_id)
                                <div>{{ class_basename($log->model_type) }}</div>
                                <div class="text-gray-500">ID: {{ $log->model_id }}</div>
                            @else
                                <div class="text-gray-500">-</div>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-900">
                            <div class="max-w-xs truncate">{{ $log->description ?? '-' }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $log->ip_address ?? '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                            <div class="py-8">
                                <i class="fas fa-clipboard-list text-4xl text-gray-300 mb-4"></i>
                                <div class="text-lg font-medium text-gray-500 mb-2">ไม่มีข้อมูล Audit Log</div>
                                <div class="text-sm text-gray-400">ยังไม่มีประวัติการใช้งานในระบบ</div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($auditLogs->hasPages())
        <div class="px-6 py-4 border-t border-gray-200">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-700">
                    แสดง <span class="font-medium">{{ $auditLogs->firstItem() }}</span> ถึง <span class="font-medium">{{ $auditLogs->lastItem() }}</span> 
                    จากทั้งหมด <span class="font-medium">{{ $auditLogs->total() }}</span> รายการ
                </div>
                <div class="flex items-center space-x-2">
                    {{ $auditLogs->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
        @endif
    </div>

    @else

    @include('settings.partials.audit-log-auto-feedback')

    @include('settings.partials.application-log-management')

    @include('settings.partials.application-log-alerts', [
        'recentLogAlerts' => $recentLogAlerts ?? [],
        'logSource' => $logSource ?? 'web',
    ])

    <!-- Application / Laravel logs (storage/logs) -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Log แอปพลิเคชัน</h3>
            <p class="text-sm text-gray-600 mt-1">อ่านไฟล์ <code class="text-xs bg-gray-100 px-1 rounded">storage/logs/*.log</code> (เช่น laravel.log) — ระวังข้อมูลอ่อนไหวใน log บน production</p>
        </div>
        <div class="p-6">
            @if(empty($applicationLogFiles))
                <p class="text-sm text-gray-500">ไม่พบไฟล์ .log ในโฟลเดอร์ storage/logs</p>
            @else
                <form id="appLogFileViewForm" class="flex flex-col lg:flex-row lg:flex-wrap lg:items-end gap-4">
                    <div class="flex-1 min-w-[200px]">
                        <label for="appLogFileSelect" class="block text-sm font-medium text-gray-700 mb-1">ไฟล์ log</label>
                        <select id="appLogFileSelect" name="log_file" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">— เลือกไฟล์ —</option>
                            @foreach($applicationLogFiles as $lf)
                                <option value="{{ $lf['name'] }}" {{ request('log_file') === $lf['name'] ? 'selected' : '' }}>
                                    {{ $lf['name'] }} ({{ number_format($lf['size'] / 1024, 1) }} KB{{ ($lf['modified'] ?? 0) > 0 ? ', ' . \App\Helpers\DateTimeHelper::formatUnixTimestamp((int) $lf['modified']) : '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-40">
                        <label for="appLogTailKb" class="block text-sm font-medium text-gray-700 mb-1">โหลดท้ายไฟล์ (KB)</label>
                        <select id="appLogTailKb" name="log_tail_kb" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            @foreach([256, 512, 1024, 2048] as $kb)
                                <option value="{{ $kb }}" {{ (int) request('log_tail_kb', 512) === $kb ? 'selected' : '' }}>{{ $kb }} KB</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors text-sm">
                            <i class="fas fa-file-alt mr-2"></i>แสดง log
                        </button>
                        <button type="button" id="appLogFileViewReset"
                                class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors text-sm inline-flex items-center">
                            ล้างการเลือก
                        </button>
                    </div>
                </form>
                <p class="mt-3 text-xs text-gray-500">เนื้อหา log จะแสดงใน modal — ไม่รีเฟรชหน้า</p>
            @endif
        </div>
    </div>

    @endif

    @if(($auditTab ?? '') === 'app' && request()->filled('log_file'))
        @push('scripts')
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.AppLogModal && typeof window.AppLogModal.openLogFileTail === 'function') {
                window.AppLogModal.openLogFileTail(
                    @json(request('log_file')),
                    @json((string) request('log_tail_kb', 512))
                );
            }
        });
        </script>
        @endpush
    @endif
</div>

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endpush

@push('scripts')
@php
    $auditLogFiltersForJs = [
        'user_id' => request('user_id'),
        'action' => request('action'),
        'date_from' => request('date_from'),
        'date_to' => request('date_to'),
    ];
@endphp
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
const auditLogClearUrl = @json(route('settings.audit-log.clear'));
const auditLogClearAppUrl = @json(route('settings.audit-log.clear-app-log'));
const auditLogClearAllAppUrl = @json(route('settings.audit-log.clear-all-app-logs'));
const auditLogRetentionUrl = @json(route('settings.audit-log.retention'));
const auditLogAppLogRetentionUrl = @json(route('settings.audit-log.app-log-retention'));
const auditLogFilters = @json($auditLogFiltersForJs);

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function humanServerError(payload, resStatus) {
    if (payload && typeof payload.message === 'string' && payload.message.trim()) {
        return payload.message;
    }
    return 'คำขอล้มเหลว (HTTP ' + resStatus + ')';
}

async function postAuditAction(url, title, text, body) {
    const result = await Swal.fire({
        title,
        text,
        icon: title === 'บันทึกการตั้งค่า' ? 'question' : 'warning',
        showCancelButton: true,
        confirmButtonText: title === 'บันทึกการตั้งค่า' ? 'บันทึก' : 'ล้าง',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: title === 'บันทึกการตั้งค่า' ? '#2563eb' : '#dc2626',
        showLoaderOnConfirm: true,
        allowOutsideClick: () => !Swal.isLoading(),
        preConfirm: async () => {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(body),
            });
            const rawText = await res.text();
            let payload = null;
            try {
                payload = rawText ? JSON.parse(rawText) : null;
            } catch (e) {
                throw new Error('เซิร์ฟเวอร์ตอบกลับไม่ใช่ JSON — ลองรีเฟรชหน้าแล้วทำใหม่');
            }
            if (!res.ok || (payload && payload.success === false)) {
                throw new Error(humanServerError(payload, res.status));
            }
            return payload;
        },
    });

    if (!result.isConfirmed || !result.value) {
        return;
    }

    await Swal.fire({
        icon: 'success',
        title: 'สำเร็จ',
        text: result.value.message || 'ดำเนินการเรียบร้อยแล้ว',
        confirmButtonText: 'ตกลง',
    });

    window.location.reload();
}

function clearAuditLogs(scope) {
    const filteredCount = {{ (int) $auditLogs->total() }};
    const totalCount = {{ (int) $auditLogTotal }};

    if (scope === 'filtered') {
        postAuditAction(
            auditLogClearUrl,
            'ล้างตามตัวกรอง',
            'ลบประวัติที่ตรงกับตัวกรองปัจจุบัน ' + filteredCount.toLocaleString() + ' รายการ (ย้อนกลับไม่ได้)',
            { scope: 'filtered', ...auditLogFilters }
        );
        return;
    }

    postAuditAction(
        auditLogClearUrl,
        'ล้างประวัติทั้งหมด',
        'ลบประวัติ Audit Log ทั้งหมด ' + totalCount.toLocaleString() + ' รายการ (ย้อนกลับไม่ได้)',
        { scope: 'all' }
    );
}

function clearApplicationLogFile(filename) {
    postAuditAction(
        auditLogClearAppUrl,
        'ล้างไฟล์ log',
        'ล้างเนื้อหาไฟล์ ' + filename + ' (ไฟล์ยังอยู่แต่เนื้อหาถูกลบ)',
        { log_file: filename }
    );
}

function saveAuditLogRetention() {
    const days = parseInt(document.getElementById('auditRetentionDays').value, 10);
    postAuditAction(
        auditLogRetentionUrl,
        'บันทึกการตั้งค่า',
        'เก็บประวัติ Audit Log ' + days + ' วัน — ระบบจะลบรายการที่เก่ากว่านี้ทันที',
        { retention_days: days }
    );
}

function saveApplicationLogRetention() {
    const el = document.getElementById('appLogRetentionDays');
    if (!el) return;
    const days = parseInt(el.value, 10);
    postAuditAction(
        auditLogAppLogRetentionUrl,
        'บันทึกการตั้งค่า',
        'เก็บไฟล์ log แอป ' + days + ' วัน — ระบบจะลบไฟล์ที่เก่ากว่านี้ทันที',
        { retention_days: days }
    );
}

function clearSelectedApplicationLog() {
    const sel = document.getElementById('appLogFileSelect');
    if (!sel || !sel.value) {
        Swal.fire({ icon: 'info', title: 'เลือกไฟล์ log', text: 'กรุณาเลือกไฟล์ในช่อง「ไฟล์ log」ก่อน' });
        return;
    }
    clearApplicationLogFile(sel.value);
}

function clearAllApplicationLogFiles() {
    postAuditAction(
        auditLogClearAllAppUrl,
        'ลบไฟล์ log ทั้งหมด',
        'ลบทุกไฟล์ .log ใน storage/logs (ย้อนกลับไม่ได้) — แอปจะสร้างไฟล์ใหม่เมื่อมีการเขียน log',
        {}
    );
}

document.addEventListener('DOMContentLoaded', function() {
    // ตั้งค่า Flatpickr สำหรับ date from
    const dateFromInput = document.getElementById('date_from_display');
    const dateFromHidden = document.getElementById('date_from_hidden');
    
    if (dateFromInput) {
        flatpickr(dateFromInput, {
            dateFormat: "d/m/Y",
            altInput: false,
            allowInput: true,
            clickOpens: true,
            locale: "th",
            onChange: function(selectedDates, dateStr, instance) {
                if (selectedDates.length > 0) {
                    // แปลงเป็น Y-m-d สำหรับ hidden input
                    const isoDate = instance.formatDate(selectedDates[0], 'Y-m-d');
                    dateFromHidden.value = isoDate;
                } else {
                    dateFromHidden.value = '';
                }
            }
        });
    }

    // ตั้งค่า Flatpickr สำหรับ date to
    const dateToInput = document.getElementById('date_to_display');
    const dateToHidden = document.getElementById('date_to_hidden');
    
    if (dateToInput) {
        flatpickr(dateToInput, {
            dateFormat: "d/m/Y",
            altInput: false,
            allowInput: true,
            clickOpens: true,
            locale: "th",
            onChange: function(selectedDates, dateStr, instance) {
                if (selectedDates.length > 0) {
                    // แปลงเป็น Y-m-d สำหรับ hidden input
                    const isoDate = instance.formatDate(selectedDates[0], 'Y-m-d');
                    dateToHidden.value = isoDate;
                } else {
                    dateToHidden.value = '';
                }
            }
        });
    }

    // ตั้งค่า User Search Dropdown
    const userSearchInput = document.getElementById('user_search');
    const userDropdown = document.getElementById('user_dropdown');
    const userIdHidden = document.getElementById('user_id_hidden');
    const userSuggestions = document.getElementById('user_suggestions');
    
    // ข้อมูลผู้ใช้ทั้งหมด (จาก PHP)
    const allUsers = {!! json_encode($users->map(function($user) {
        $displayName = $user->full_name ?? $user->uname;
        $isGenericName = in_array($displayName, ['ผู้ใช้งาน', 'user', 'User', 'ผู้ใช้', '']);
        
        if ($isGenericName) {
            $displayName = 'User #' . $user->id;
        }
        
        return [
            'id' => $user->id,
            'display_name' => $displayName,
            'uname' => $user->uname,
            'full_name' => $user->full_name
        ];
    })) !!};

    // แสดง dropdown เมื่อคลิกที่ input (แสดงแค่ "ทุกผู้ใช้")
    userSearchInput.addEventListener('click', function() {
        userDropdown.classList.remove('hidden');
        // ไม่ต้องแสดง suggestions เมื่อคลิกครั้งแรก
    });

    const userKbNav = typeof window.tesAttachDropdownKeyboardNav === 'function'
        ? window.tesAttachDropdownKeyboardNav({
            searchInput: userSearchInput,
            dropdown: userDropdown,
            getOptions: function () {
                const sticky = Array.from(userDropdown.querySelectorAll('.sticky button, .sticky [data-tes-dd-option], [data-user-id=""]'));
                const rows = Array.from(userSuggestions.querySelectorAll(':scope > .cursor-pointer'));
                return sticky.concat(rows);
            },
            isOpen: function () { return !userDropdown.classList.contains('hidden'); },
            onOpen: function () {
                userDropdown.classList.remove('hidden');
                userSearchInput.dispatchEvent(new Event('input'));
            },
            onClose: function () {
                userDropdown.classList.add('hidden');
                userSuggestions.innerHTML = '';
            },
        })
        : null;

    // ซ่อน dropdown เมื่อคลิกข้างนอก
    document.addEventListener('click', function(event) {
        if (!userSearchInput.contains(event.target) && !userDropdown.contains(event.target)) {
            userDropdown.classList.add('hidden');
            userSuggestions.innerHTML = '';
            if (userKbNav) userKbNav.reset();
        }
    });

    // ค้นหาผู้ใช้
    userSearchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase().trim();
        
        // ล้าง suggestions เก่า
        userSuggestions.innerHTML = '';
        
        if (searchTerm.length === 0) {
            // ถ้าไม่มีคำค้นหา ให้ซ่อน suggestions
            if (userKbNav) userKbNav.reset();
            return;
        }
        
        // กรองผู้ใช้ตามคำค้นหา
        const filteredUsers = allUsers.filter(user => {
            const displayName = user.display_name.toLowerCase();
            const uname = user.uname.toLowerCase();
            const fullName = (user.full_name || '').toLowerCase();
            
            return displayName.includes(searchTerm) || 
                   uname.includes(searchTerm) || 
                   fullName.includes(searchTerm) ||
                   user.id.toString().includes(searchTerm);
        });
        
        // แสดง suggestions
        if (filteredUsers.length > 0) {
            filteredUsers.forEach(user => {
                const suggestionDiv = document.createElement('div');
                suggestionDiv.className = 'p-3 hover:bg-blue-50 cursor-pointer border-b border-gray-50 last:border-b-0 transition-colors';
                suggestionDiv.setAttribute('data-user-id', user.id);
                suggestionDiv.setAttribute('data-user-name', user.display_name);
                
                suggestionDiv.innerHTML = `
                    <div class="flex items-center">
                        <div class="w-9 h-9 bg-gradient-to-br from-blue-100 to-blue-200 rounded-full flex items-center justify-center mr-3 shadow-sm">
                            <i class="fas fa-user text-blue-600 text-sm"></i>
                        </div>
                        <div>
                            <div class="font-medium text-gray-800">${user.display_name}</div>
                            <div class="text-xs text-gray-500">${user.uname} (ID: ${user.id})</div>
                        </div>
                    </div>
                `;
                
                // เพิ่ม event listener สำหรับการคลิก
                suggestionDiv.addEventListener('click', function() {
                    const userId = this.getAttribute('data-user-id');
                    const userName = this.getAttribute('data-user-name');
                    
                    // อัปเดต hidden input
                    userIdHidden.value = userId;
                    
                    // อัปเดต display input
                    userSearchInput.value = userName;
                    
                    // ซ่อน dropdown
                    userDropdown.classList.add('hidden');
                    userSuggestions.innerHTML = '';
                });
                
                userSuggestions.appendChild(suggestionDiv);
            });
        } else {
            // แสดงข้อความไม่พบผลลัพธ์
            const noResultsDiv = document.createElement('div');
            noResultsDiv.className = 'p-6 text-center text-gray-500';
            noResultsDiv.innerHTML = `
                <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <div class="text-sm font-medium mb-1">ไม่พบผู้ใช้ที่ค้นหา</div>
                <div class="text-xs">ลองใช้คำค้นหาอื่น</div>
            `;
            userSuggestions.appendChild(noResultsDiv);
        }
        if (userKbNav) userKbNav.reset();
    });

    // เลือก "ทุกผู้ใช้"
    document.querySelector('[data-user-id=""]').addEventListener('click', function() {
        userIdHidden.value = '';
        userSearchInput.value = 'ทุกผู้ใช้';
        userDropdown.classList.add('hidden');
        userSuggestions.innerHTML = '';
    });

    // ตั้งค่าเริ่มต้นหากมีค่าเดิม
    const currentUserId = userIdHidden.value;
    if (currentUserId) {
        const currentUser = allUsers.find(user => user.id == currentUserId);
        if (currentUser) {
            userSearchInput.value = currentUser.display_name;
        }
    }
});
</script>

<style>
/* ปรับแต่ง Flatpickr */
.flatpickr-input {
    cursor: pointer;
}

.flatpickr-calendar {
    font-family: inherit;
    border-radius: 0.5rem;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}

.flatpickr-day.selected {
    background: #3b82f6;
    border-color: #3b82f6;
}

.flatpickr-day.today {
    border-color: #3b82f6;
}

.flatpickr-day.today:hover {
    background: #3b82f6;
    color: white;
}

/* ปรับแต่ง User Dropdown */
#user_dropdown {
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    margin-top: 4px;
}

#user_dropdown .hover\:bg-blue-50:hover {
    background-color: #f0f9ff;
    transform: translateX(2px);
}

#user_dropdown div[data-user-id] {
    transition: all 0.2s ease-in-out;
}

#user_dropdown div[data-user-id]:hover {
    background-color: #f0f9ff;
    transform: translateX(2px);
}

#user_dropdown .border-gray-50 {
    border-color: #f9fafb;
}

#user_dropdown .border-gray-100 {
    border-color: #f3f4f6;
}
</style>
@endpush
@endsection
