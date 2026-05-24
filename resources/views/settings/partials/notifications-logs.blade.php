@php
    $logSource = $logSource ?? 'email';
@endphp

<div class="mb-4 flex flex-wrap gap-2 border-b border-gray-200 pb-2">
    <a href="{{ route('settings.notifications.index', ['tab' => 'logs', 'log_source' => 'email']) }}"
       class="px-3 py-2 text-sm rounded-lg font-medium {{ $logSource === 'email' ? 'bg-primary-600 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
        อีเมล (delivery log)
    </a>
    <a href="{{ route('settings.notifications.index', ['tab' => 'logs', 'log_source' => 'line']) }}"
       class="px-3 py-2 text-sm rounded-lg font-medium {{ $logSource === 'line' ? 'bg-primary-600 text-white' : 'text-gray-700 hover:bg-gray-100' }}">
        LINE (message log)
    </a>
    <a href="{{ route('line-message-log.index') }}" class="ml-auto text-sm text-primary-600 hover:underline self-center">
        เปิดหน้า LINE log เต็มรูปแบบ <i class="fas fa-external-link-alt text-xs"></i>
    </a>
</div>

@if($logSource === 'email')
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-4 p-4">
        <form method="POST" action="{{ route('settings.notifications.delivery-log-retention') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label class="block text-xs text-gray-600 mb-1">เก็บประวัติอีเมล (วัน)</label>
                <input type="number" name="days" min="7" max="365" value="{{ $deliveryLogRetentionDays }}"
                       class="w-24 px-2 py-1.5 text-sm border border-gray-300 rounded-lg">
            </div>
            <button type="submit" class="px-3 py-1.5 text-sm rounded-lg bg-gray-800 text-white hover:bg-gray-900">บันทึก</button>
            <p class="text-xs text-gray-500">ลบอัตโนมัติทุกวัน 03:00 — <code class="bg-gray-100 px-1 rounded">notification:prune-delivery-logs</code></p>
        </form>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">ประวัติส่งอีเมล</h3>
                <p class="text-sm text-gray-600 mt-1"><code class="text-xs bg-gray-100 px-1 rounded">tb_notification_delivery_log</code></p>
            </div>
            <form method="GET" action="{{ route('settings.notifications.index') }}" class="flex flex-wrap gap-2 items-end">
                <input type="hidden" name="tab" value="logs">
                <input type="hidden" name="log_source" value="email">
                <div>
                    <label class="block text-xs text-gray-600 mb-1">สถานะ</label>
                    <select name="log_status" class="px-2 py-1.5 text-sm border border-gray-300 rounded-lg">
                        <option value="">ทั้งหมด</option>
                        <option value="sent" {{ request('log_status') === 'sent' ? 'selected' : '' }}>sent</option>
                        <option value="failed" {{ request('log_status') === 'failed' ? 'selected' : '' }}>failed</option>
                    </select>
                </div>
                <button type="submit" class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 hover:bg-gray-50">กรอง</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">เวลา</th>
                        <th class="px-4 py-3 text-left">เหตุการณ์</th>
                        <th class="px-4 py-3 text-left">ผู้รับ</th>
                        <th class="px-4 py-3 text-left">หัวข้อ</th>
                        <th class="px-4 py-3 text-center">สถานะ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($deliveryLogs as $log)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i') : '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $log->event_key ?? '—' }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $log->recipient }}</td>
                            <td class="px-4 py-3 text-gray-600 max-w-xs truncate" title="{{ $log->subject }}">{{ $log->subject ?? '—' }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($log->status === 'sent')
                                    <span class="text-green-600 font-medium">sent</span>
                                @elseif($log->status === 'failed')
                                    <span class="text-red-600 font-medium" title="{{ $log->error_message }}">failed</span>
                                @else
                                    <span class="text-gray-500">{{ $log->status }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">ยังไม่มีประวัติ</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($deliveryLogs->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">{{ $deliveryLogs->links() }}</div>
        @endif
    </div>
@else
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200 flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">ประวัติส่ง LINE</h3>
                <p class="text-sm text-gray-600 mt-1"><code class="text-xs bg-gray-100 px-1 rounded">tb_line_message_log</code></p>
            </div>
            <form method="GET" action="{{ route('settings.notifications.index') }}" class="flex flex-wrap gap-2 items-end">
                <input type="hidden" name="tab" value="logs">
                <input type="hidden" name="log_source" value="line">
                <div>
                    <label class="block text-xs text-gray-600 mb-1">โรงพยาบาล</label>
                    <select name="line_hospital_id" class="px-2 py-1.5 text-sm border border-gray-300 rounded-lg min-w-[160px]">
                        <option value="">ทั้งหมด</option>
                        @foreach($logHospitals as $h)
                            <option value="{{ $h->id }}" {{ (int) request('line_hospital_id') === (int) $h->id ? 'selected' : '' }}>{{ $h->hospital_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-600 mb-1">สถานะ</label>
                    <select name="log_status" class="px-2 py-1.5 text-sm border border-gray-300 rounded-lg">
                        <option value="">ทั้งหมด</option>
                        <option value="sent" {{ request('log_status') === 'sent' ? 'selected' : '' }}>sent</option>
                        <option value="failed" {{ request('log_status') === 'failed' ? 'selected' : '' }}>failed</option>
                        <option value="skipped" {{ request('log_status') === 'skipped' ? 'selected' : '' }}>skipped</option>
                    </select>
                </div>
                <button type="submit" class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 hover:bg-gray-50">กรอง</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">เวลา</th>
                        <th class="px-4 py-3 text-left">ประเภท</th>
                        <th class="px-4 py-3 text-left">โรงพยาบาล</th>
                        <th class="px-4 py-3 text-left">รายการ</th>
                        <th class="px-4 py-3 text-center">สถานะ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($lineMessageLogs as $log)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $log->sent_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $log->message_type }}</td>
                            <td class="px-4 py-3">{{ $log->hospital?->hospital_name ?? '—' }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $log->transaction?->ref_no ?? ($log->transaction_id ? '#'.$log->transaction_id : '—') }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="{{ $log->status === 'sent' ? 'text-green-600' : ($log->status === 'failed' ? 'text-red-600' : 'text-gray-500') }} font-medium">{{ $log->status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">ยังไม่มีประวัติ LINE</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($lineMessageLogs->hasPages())
            <div class="px-6 py-4 border-t border-gray-200">{{ $lineMessageLogs->links() }}</div>
        @endif
    </div>
@endif
