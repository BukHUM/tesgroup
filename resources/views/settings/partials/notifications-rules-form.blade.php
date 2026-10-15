@php
    $groupedEvents = [];
    foreach ($events as $eventKey => $event) {
        $groupedEvents[$event['group'] ?? 'other'][$eventKey] = $event;
    }
    $channelLabels = ['web' => 'กระดิ่งเว็บ', 'email' => 'อีเมล'];
@endphp

<form method="POST" action="{{ route('settings.notifications.rules') }}" id="notificationRulesForm">
    @csrf
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-gray-600">
            เปิด/ปิดแต่ละช่องทางและกำหนดผู้รับ — เมื่อเปิด <strong>ตัวกลางแจ้งเตือน</strong> ระบบจะใช้กฎนี้แทนการส่งแบบเดิม
        </p>
        <div class="flex flex-wrap gap-2 shrink-0">
            <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-primary-600 text-white hover:bg-primary-700">
                <i class="fas fa-save mr-1"></i>บันทึกกฎทั้งหมด
            </button>
        </div>
    </div>

    @foreach($groupedEvents as $groupKey => $groupEvents)
        @php $groupTitle = $eventGroups[$groupKey] ?? $groupKey; @endphp
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6 overflow-hidden">
            <div class="px-6 py-3 bg-gray-50 border-b border-gray-200">
                <h3 class="font-semibold text-gray-900">{{ $groupTitle }}</h3>
                @if($groupKey === 'feedback')
                    <p class="text-xs text-amber-800 mt-1">
                        อีเมลจะส่งไปเฉพาะผู้ใช้ที่มีอีเมลในข้อมูลบัญชี — ทีมจัดการ Feedback ที่ไม่มีอีเมลจะไม่ได้รับ (ดูประวัติการส่ง → อีเมล สถานะ skipped)
                    </p>
                @endif
            </div>
            <div class="divide-y divide-gray-100">
                @foreach($groupEvents as $eventKey => $event)
                    <div class="p-6">
                        <h4 class="text-sm font-medium text-gray-900 mb-4">{{ $event['label'] ?? $eventKey }}</h4>
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            @foreach($event['channels'] ?? [] as $channel)
                                @php
                                    $rule = $rulesMatrix[$eventKey][$channel] ?? null;
                                    $enabled = (bool) ($rule->enabled ?? ($event['default'][$channel]['enabled'] ?? false));
                                    $mode = $rule->recipient_mode ?? ($event['default'][$channel]['recipient_mode'] ?? 'none');
                                    $payload = $rule ? app(\App\Services\NotificationRuleService::class)->decodePayload($rule) : ($event['default'][$channel]['recipient_payload'] ?? []);
                                    $prefix = "rules[{$eventKey}][{$channel}]";
                                    $isFeedback = ($event['group'] ?? '') === 'feedback';
                                @endphp
                                <div class="border border-gray-200 rounded-lg p-4 rule-channel-box"
                                     data-channel="{{ $channel }}">
                                    <div class="flex items-center justify-between mb-3">
                                        <span class="text-sm font-medium text-gray-800">{{ $channelLabels[$channel] ?? $channel }}</span>
                                        <label class="inline-flex items-center gap-2 text-sm">
                                            <input type="checkbox"
                                                   name="{{ $prefix }}[enabled]"
                                                   value="1"
                                                   class="rounded border-gray-300 rule-enabled"
                                                   {{ $enabled ? 'checked' : '' }}>
                                            เปิดใช้
                                        </label>
                                    </div>
                                    <div class="space-y-2">
                                        <label class="block text-xs text-gray-600">โหมดผู้รับ</label>
                                        <select name="{{ $prefix }}[recipient_mode]"
                                                class="rule-mode w-full px-2 py-1.5 text-sm border border-gray-300 rounded-lg">
                                            @foreach($recipientModes as $modeKey => $modeLabel)
                                                @if($modeKey === 'external_emails' && $channel !== 'email')
                                                    @continue
                                                @endif
                                                @if(in_array($modeKey, ['feedback_managers', 'reporter'], true) && ! $isFeedback)
                                                    @continue
                                                @endif
                                                <option value="{{ $modeKey }}" {{ $mode === $modeKey ? 'selected' : '' }}>{{ $modeLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="rule-payload mt-3 space-y-2" data-mode="roles" style="{{ $mode === 'roles' ? '' : 'display:none' }}">
                                        <label class="block text-xs text-gray-600">Role</label>
                                        <select name="{{ $prefix }}[role_ids][]" multiple class="w-full text-sm border border-gray-300 rounded-lg min-h-[80px]">
                                            @foreach($rolesForRules as $role)
                                                <option value="{{ $role->id }}" {{ in_array($role->id, $payload['role_ids'] ?? [], true) ? 'selected' : '' }}>{{ $role->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="rule-payload mt-3 space-y-2" data-mode="users" style="{{ $mode === 'users' ? '' : 'display:none' }}">
                                        <label class="block text-xs text-gray-600">ผู้ใช้</label>
                                        <select name="{{ $prefix }}[user_ids][]" multiple class="w-full text-sm border border-gray-300 rounded-lg min-h-[80px]">
                                            @foreach($usersForRules as $user)
                                                <option value="{{ $user->id }}" {{ in_array($user->id, $payload['user_ids'] ?? [], true) ? 'selected' : '' }}>
                                                    {{ $user->display_name ?: $user->uname }} @if($user->email)({{ $user->email }})@endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="rule-payload mt-3 space-y-2" data-mode="permission" style="{{ $mode === 'permission' ? '' : 'display:none' }}">
                                        <label class="block text-xs text-gray-600">สิทธิ์เมนู</label>
                                        <select name="{{ $prefix }}[permissions][]" multiple class="w-full text-sm border border-gray-300 rounded-lg min-h-[80px]">
                                            @foreach($permissionOptions as $permKey => $permMeta)
                                                <option value="{{ $permKey }}" {{ in_array($permKey, $payload['permissions'] ?? [], true) ? 'selected' : '' }}>
                                                    {{ $permMeta['label'] ?? $permKey }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @if($channel === 'email')
                                        <div class="rule-payload mt-3 space-y-2" data-mode="external_emails" style="{{ $mode === 'external_emails' ? '' : 'display:none' }}">
                                            <label class="block text-xs text-gray-600">อีเมลภายนอก (คั่นบรรทัดหรือ comma)</label>
                                            <textarea name="{{ $prefix }}[emails_text]" rows="2"
                                                      class="w-full text-sm border border-gray-300 rounded-lg">{{ implode("\n", $payload['emails'] ?? []) }}</textarea>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</form>

@push('scripts')
<x-csp-script>
document.querySelectorAll('.rule-channel-box').forEach(box => {
    const select = box.querySelector('.rule-mode');
    const payloads = box.querySelectorAll('.rule-payload');
    const sync = () => {
        const mode = select.value;
        payloads.forEach(el => {
            el.style.display = el.dataset.mode === mode ? '' : 'none';
        });
    };
    select.addEventListener('change', sync);
});
</x-csp-script>
@endpush
