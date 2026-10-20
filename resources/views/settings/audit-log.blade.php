<x-layouts.app title="Audit Log - TES Group">
<div class="p-4 sm:p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-4">
        <a href="{{ route('settings.index') }}" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 mb-3">
            <i class="fas fa-arrow-left mr-2 text-xs"></i>กลับไปตั้งค่าระบบ
        </a>
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Audit Log</h2>
        <p class="text-gray-600">ประวัติการใช้งาน (ฐานข้อมูล) และ log แอปพลิเคชัน (ไฟล์ .log)</p>
    </div>

    @php
        $auditTab = $tab ?? 'usage';
        $auditTabs = $auditTabs ?? ['usage' => 'ประวัติการใช้งาน', 'app' => 'Log แอปพลิเคชัน'];
    @endphp

    <div class="sticky top-[calc(var(--tes-header-h,4rem)+0.5rem)] z-30 mb-4 rounded-lg border border-gray-200 bg-white px-2 pt-2 shadow-sm">
        <x-ui.tabs :tabs="$auditTabs" :current="$auditTab" label="แท็บ Audit Log" class="scrollbar-none" />
    </div>

    @if($auditTab === 'usage')

    <!-- Audit log retention -->
    <div class="mb-6">
        <x-ui.panel
            key="settings.audit-log.retention"
            title="การเก็บประวัติ Audit Log"
            description="ระบบลบรายการที่เก่ากว่ากำหนดโดยอัตโนมัติ ทุกวันเวลา 02:00 และเมื่อเปิดหน้านี้"
        >
            <x-slot:status><span class="badge badge-muted">เก็บ {{ (int) $auditRetentionDays }} วัน</span></x-slot:status>

            <x-ui.hint>
                <x-slot:why>ประวัติใช้สืบค้นว่าใครทำอะไรในระบบ ถ้าเก็บนานเกินไปตารางจะโตและค้นหาช้าลง ค่าเริ่มต้น 7 วัน</x-slot:why>
            </x-ui.hint>

            <div class="mt-4 flex flex-col sm:flex-row sm:flex-wrap sm:items-end gap-4">
                <div class="w-full sm:w-56">
                    <label for="auditRetentionDays" class="block text-sm font-medium text-gray-700 mb-1">เก็บประวัติ</label>
                    <select id="auditRetentionDays" class="form-control">
                        @foreach($auditRetentionOptions as $days)
                            <option value="{{ $days }}" {{ (int) $auditRetentionDays === (int) $days ? 'selected' : '' }}>
                                {{ $days }} วัน
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="button" onclick="saveAuditLogRetention()" class="btn btn-primary">
                    <i class="fas fa-save"></i>บันทึกการตั้งค่า
                </button>
                <p class="text-sm text-gray-500 sm:ml-auto">
                    เก็บตั้งแต่ <strong>{{ \App\Support\ThaiDate::shortDateTime($auditRetentionCutoff) }}</strong> เป็นต้นไป
                    (ปัจจุบัน {{ $auditRetentionDays }} วัน)
                </p>
            </div>
        </x-ui.panel>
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
                               class="form-control pr-10"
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
                    <select name="action" class="form-control">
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
                               class="form-control pr-10"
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
                               class="form-control pr-10"
                               readonly>
                        <input type="hidden" name="date_to" id="date_to_hidden" value="{{ request('date_to') }}">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                            <i class="fas fa-calendar-alt text-gray-400"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end space-x-3 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search mr-2"></i>
                    ค้นหา
                </button>
                <a href="{{ route('settings.audit-log', ['tab' => 'usage']) }}" class="btn btn-secondary">
                    <i class="fas fa-times mr-2"></i>
                    ล้างตัวกรอง
                </a>
            </div>
        </form>
    </div>

    <!-- Audit Logs Table -->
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
        $actionBadge = fn ($action) => match ($action) {
            'login' => 'bg-green-100 text-green-800',
            'logout', 'access' => 'bg-gray-100 text-gray-800',
            'login_failed', 'delete' => 'bg-red-100 text-red-800',
            'create' => 'bg-blue-100 text-blue-800',
            'update' => 'bg-yellow-100 text-yellow-800',
            'view' => 'bg-indigo-100 text-indigo-800',
            'export' => 'bg-cyan-100 text-cyan-800',
            'bulk' => 'bg-orange-100 text-orange-800',
            'backup' => 'bg-purple-100 text-purple-800',
            'password_change' => 'bg-rose-100 text-rose-800',
            default => 'bg-gray-100 text-gray-800',
        };
        $auditUserName = function ($log) use ($users) {
            if (! $log->user_id) {
                return 'ระบบ';
            }
            $user = $users->firstWhere('id', $log->user_id);
            if (! $user) {
                return 'ไม่พบผู้ใช้';
            }
            $name = $user->full_name ?? $user->uname;

            return in_array($name, ['ผู้ใช้งาน', 'user', 'User', 'ผู้ใช้', ''], true) ? 'User #'.$user->id : $name;
        };
    @endphp
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-4 sm:p-6 border-b border-gray-200">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">ประวัติการใช้งาน</h3>
                    <p class="text-sm text-gray-500 mt-1">
                        ตรงตัวกรอง {{ number_format($auditLogs->total()) }} รายการ
                        @if($auditLogs->total() !== $auditLogTotal)
                            (จากทั้งหมด {{ number_format($auditLogTotal) }} รายการในระบบ)
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button"
                            onclick="clearAuditLogs('filtered')"
                            class="btn btn-secondary"
                            @if(!request()->filled('user_id') && !request()->filled('action') && !request()->filled('date_from') && !request()->filled('date_to') || $auditLogs->total() === 0) disabled title="ใช้ตัวกรองด้านบนก่อน หรือไม่มีรายการที่ตรงเงื่อนไข" @endif>
                        <i class="fas fa-filter"></i>ล้างตามตัวกรอง
                    </button>
                    <button type="button"
                            onclick="clearAuditLogs('all')"
                            class="btn btn-danger"
                            @if($auditLogTotal === 0) disabled @endif>
                        <i class="fas fa-trash-alt"></i>ล้างทั้งหมด
                    </button>
                </div>
            </div>
        </div>

        <x-ui.table :empty="$auditLogs->isEmpty()" emptyText="ไม่มีข้อมูล Audit Log — ยังไม่มีประวัติการใช้งานในระบบ">
            <x-slot:head>
                <x-ui.th>วันที่/เวลา</x-ui.th>
                <x-ui.th>ผู้ใช้</x-ui.th>
                <x-ui.th>การกระทำ</x-ui.th>
                <x-ui.th priority="secondary">โมเดล</x-ui.th>
                <x-ui.th priority="secondary">คำอธิบาย</x-ui.th>
                <x-ui.th priority="tertiary">IP Address</x-ui.th>
            </x-slot:head>

            @foreach($auditLogs as $log)
                <tr class="hover:bg-gray-50">
                    <x-ui.td class="whitespace-nowrap">
                        <div class="font-medium text-ink-900">{{ \App\Support\ThaiDate::short($log->created_at) }}</div>
                        <div class="text-ink-500 tabular-nums">{{ \App\Support\ThaiDate::time($log->created_at) }}</div>
                    </x-ui.td>
                    <x-ui.td class="whitespace-nowrap">
                        @if($log->user_id && ($auditUser = $users->firstWhere('id', $log->user_id)))
                            <a href="{{ route('users.show', $auditUser->id) }}" class="flex items-center gap-2.5 hover:underline">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                                    <i class="fas fa-user text-xs"></i>
                                </span>
                                <span>
                                    <span class="block font-medium text-ink-900">{{ $auditUserName($log) }}</span>
                                    <span class="block text-xs text-ink-500">ID: {{ $auditUser->id }}</span>
                                </span>
                            </a>
                        @else
                            <span class="text-ink-500">{{ $auditUserName($log) }}</span>
                        @endif
                    </x-ui.td>
                    <x-ui.td class="whitespace-nowrap">
                        <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $actionBadge($log->action) }}">
                            {{ $actionLabels[$log->action] ?? $log->action }}
                        </span>
                    </x-ui.td>
                    <x-ui.td priority="secondary" class="whitespace-nowrap">
                        @if($log->model_type && $log->model_id)
                            <div>{{ class_basename($log->model_type) }}</div>
                            <div class="text-ink-500">ID: {{ $log->model_id }}</div>
                        @else
                            <span class="text-ink-500">-</span>
                        @endif
                    </x-ui.td>
                    <x-ui.td priority="secondary">
                        <div class="max-w-xs truncate">{{ $log->description ?? '-' }}</div>
                    </x-ui.td>
                    <x-ui.td priority="tertiary" class="whitespace-nowrap text-ink-500">
                        {{ $log->ip_address ?? '-' }}
                    </x-ui.td>
                </tr>
            @endforeach

            <x-slot:mobile>
                @foreach($auditLogs as $log)
                    <li class="px-4 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-ink-900">{{ $auditUserName($log) }}</p>
                                <p class="text-xs text-ink-500">{{ \App\Support\ThaiDate::short($log->created_at) }} · <span class="tabular-nums">{{ \App\Support\ThaiDate::time($log->created_at) }}</span></p>
                            </div>
                            <span class="shrink-0 px-2 py-1 text-xs font-semibold rounded-full {{ $actionBadge($log->action) }}">
                                {{ $actionLabels[$log->action] ?? $log->action }}
                            </span>
                        </div>
                        @if($log->description)
                            <p class="mt-1.5 text-sm text-ink-600">{{ $log->description }}</p>
                        @endif
                        <p class="mt-1 text-xs text-ink-400">
                            @if($log->model_type && $log->model_id){{ class_basename($log->model_type) }} #{{ $log->model_id }} · @endif{{ $log->ip_address ?? '' }}
                        </p>
                    </li>
                @endforeach
            </x-slot:mobile>

            <x-slot:footer>
                <x-ui.pagination :paginator="$auditLogs" />
            </x-slot:footer>
        </x-ui.table>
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
                        <select id="appLogFileSelect" name="log_file" class="form-control">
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
                        <select id="appLogTailKb" name="log_tail_kb" class="form-control">
                            @foreach([256, 512, 1024, 2048] as $kb)
                                <option value="{{ $kb }}" {{ (int) request('log_tail_kb', 512) === $kb ? 'selected' : '' }}>{{ $kb }} KB</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-file-alt"></i>แสดง log
                        </button>
                        <button type="button" id="appLogFileViewReset" class="btn btn-secondary">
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
        <x-csp-script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.AppLogModal && typeof window.AppLogModal.openLogFileTail === 'function') {
                window.AppLogModal.openLogFileTail(
                    @json(request('log_file')),
                    @json((string) request('log_tail_kb', 512))
                );
            }
        });
        </x-csp-script>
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
<x-csp-script src="https://cdn.jsdelivr.net/npm/flatpickr" />
<x-csp-script>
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
                        <div class="w-9 h-9 bg-brand-50 rounded-full flex items-center justify-center mr-3">
                            <i class="fas fa-user text-brand-700 text-sm"></i>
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
</x-csp-script>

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
</x-layouts.app>
