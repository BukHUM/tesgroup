@php
    $logSource = $logSource ?? 'email';
    $logsBaseParams = ['tab' => 'logs'];
@endphp

<div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
    <div class="p-6 border-b border-gray-200 flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-gray-900">ประวัติการส่ง</h3>
            <p class="text-sm text-gray-600 mt-1">ดูประวัติการส่งอีเมลและ LINE ในที่เดียว — เลือกช่องทางด้านล่าง</p>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 shrink-0">
            <div class="inline-flex rounded-lg border border-gray-200 p-0.5 bg-gray-50" role="group" aria-label="ช่องทาง">
                <a href="{{ route('settings.notifications.index', array_merge($logsBaseParams, ['log_source' => 'email'])) }}"
                   class="px-4 py-2 text-sm rounded-md font-medium transition-colors {{ $logSource === 'email' ? 'bg-primary-600 text-white shadow-sm' : 'text-gray-600 hover:bg-white' }}">
                    <i class="fas fa-envelope mr-1.5"></i>อีเมล
                </a>
                <a href="{{ route('settings.notifications.index', array_merge($logsBaseParams, ['log_source' => 'line'])) }}"
                   class="px-4 py-2 text-sm rounded-md font-medium transition-colors {{ $logSource === 'line' ? 'bg-primary-600 text-white shadow-sm' : 'text-gray-600 hover:bg-white' }}">
                    <i class="fab fa-line mr-1.5"></i>LINE
                </a>
            </div>
            @if($logSource === 'line')
                <a href="{{ route('line-message-log.index') }}" class="text-sm text-primary-600 hover:underline whitespace-nowrap">
                    เปิดหน้า LINE log เต็มรูปแบบ <i class="fas fa-external-link-alt text-xs"></i>
                </a>
            @endif
        </div>
    </div>

    @if($logSource === 'email')
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/80">
            <form id="deliveryLogRetentionForm" class="flex flex-wrap items-end gap-3" onsubmit="return false;">
                <div>
                    <label for="deliveryLogRetentionDays" class="block text-xs text-gray-600 mb-1">เก็บประวัติอีเมล (วัน)</label>
                    <input type="number" id="deliveryLogRetentionDays" name="days" min="7" max="365" value="{{ $deliveryLogRetentionDays }}"
                           class="w-24 px-2 py-1.5 text-sm border border-gray-300 rounded-lg">
                </div>
                <button type="button" id="deliveryLogRetentionSaveBtn"
                        class="px-3 py-1.5 text-sm rounded-lg bg-gray-800 text-white hover:bg-gray-900 disabled:opacity-50">
                    บันทึก
                </button>
                <p class="text-xs text-gray-500">ลบอัตโนมัติทุกวัน 03:00 — <code class="bg-gray-100 px-1 rounded">notification:prune-delivery-logs</code></p>
            </form>
        </div>

        <div class="px-6 py-3 border-b border-gray-200 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <p class="text-xs text-gray-500"><code class="bg-gray-100 px-1 rounded">tb_notification_delivery_log</code></p>
            <form method="GET" action="{{ route('settings.notifications.index') }}" class="flex flex-wrap gap-2 items-end">
                <input type="hidden" name="tab" value="logs">
                <input type="hidden" name="log_source" value="email">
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
                            <td class="px-4 py-3 font-mono text-xs break-all">{{ $log->recipient }}</td>
                            <td class="px-4 py-3 text-gray-600 max-w-xs truncate" title="{{ $log->subject }}">{{ $log->subject ?? '—' }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($log->status === 'sent')
                                    <span class="text-green-600 font-medium">sent</span>
                                @elseif($log->status === 'failed')
                                    <span class="text-red-600 font-medium" title="{{ $log->error_message }}">failed</span>
                                @elseif($log->status === 'skipped')
                                    <span class="text-amber-700 font-medium" title="{{ $log->error_message }}">skipped</span>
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

        @push('scripts')
        <x-csp-script>
        (function () {
            const saveBtn = document.getElementById('deliveryLogRetentionSaveBtn');
            const daysEl = document.getElementById('deliveryLogRetentionDays');
            if (!saveBtn || !daysEl) return;

            const saveUrl = @json(route('settings.notifications.delivery-log-retention'));
            const csrf = @json(csrf_token());

            saveBtn.addEventListener('click', async function () {
                const days = parseInt(daysEl.value, 10);
                if (!days || days < 7 || days > 365) {
                    Swal.fire({ icon: 'warning', title: 'ค่าไม่ถูกต้อง', text: 'ระบุจำนวนวัน 7–365' });
                    return;
                }

                saveBtn.disabled = true;
                try {
                    const body = new FormData();
                    body.append('_token', csrf);
                    body.append('days', String(days));

                    const res = await fetch(saveUrl, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body,
                    });
                    const data = await res.json().catch(() => ({}));

                    if (!res.ok || !data.success) {
                        Swal.fire({ icon: 'error', title: 'บันทึกไม่สำเร็จ', text: data.message || 'เกิดข้อผิดพลาด' });
                        return;
                    }

                    if (typeof window.showAppToast === 'function') {
                        window.showAppToast({ icon: 'success', title: data.message || 'บันทึกเรียบร้อย', timer: 4000 });
                    } else {
                        Swal.fire({ icon: 'success', title: 'บันทึกเรียบร้อย', text: data.message || '', confirmButtonText: 'ตกลง' });
                    }
                } catch (e) {
                    Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้' });
                } finally {
                    saveBtn.disabled = false;
                }
            });
        })();
        </x-csp-script>
        @endpush
    @else
        <div class="px-6 py-3 border-b border-gray-200 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <p class="text-xs text-gray-500"><code class="bg-gray-100 px-1 rounded">tb_line_message_log</code></p>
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
    @endif
</div>
