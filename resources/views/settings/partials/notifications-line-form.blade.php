@php
    $portalLineSettings = $portalLineSettings ?? [];
    $lineEnabled = (bool) ($lineSettings['enabled'] ?? true);
    $webhookEnabled = (bool) ($lineSettings['webhook_enabled'] ?? true);
    $skipVerify = (bool) ($lineSettings['webhook_skip_signature_verify'] ?? false);
    $hasSecret = !empty($lineSettings['channel_secret_has_value']);
    $hasToken = !empty($lineSettings['channel_access_token_has_value']);
    $secretFromDb = !empty($lineSettings['channel_secret_from_db']);
    $tokenFromDb = !empty($lineSettings['channel_access_token_from_db']);
    $maskedPlaceholder = '••••••••••••••••••••';
@endphp

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 space-y-6">
        <form method="POST" action="{{ route('settings.notifications.line') }}" class="bg-white rounded-lg shadow-sm border border-gray-200">
            @csrf
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">การตั้งค่า LINE Messaging API</h3>
                <p class="text-sm text-gray-600 mt-1">
                    ค่าลับเก็บในฐานข้อมูลแบบเข้ารหัส — เว้นช่องรหัสว่างเมื่อบันทึก = ไม่เปลี่ยนค่าเดิม
                </p>
            </div>
            <div class="mx-6 mt-4 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                <p class="font-medium flex items-center gap-2 mb-2">
                    <i class="fas fa-circle-info text-blue-600"></i>
                    เอา Channel secret / Access token จากไหน?
                </p>
                <ol class="list-decimal list-inside space-y-1.5 text-blue-900/90 text-xs sm:text-sm leading-relaxed">
                    <li>
                        เข้า
                        <a href="https://developers.line.biz/console/" target="_blank" rel="noopener noreferrer" class="text-blue-700 underline font-medium hover:text-blue-900">
                            LINE Developers Console
                            <i class="fas fa-external-link-alt text-[10px] ml-0.5"></i>
                        </a>
                        → เลือก Provider → เลือก Channel ประเภท <strong>Messaging API</strong> (Official Account)
                    </li>
                    <li>
                        <strong>Channel secret</strong> — แท็บ <strong>Basic settings</strong> → หัวข้อ <em>Channel secret</em> → กด Issue หรือ Copy
                        (<a href="https://developers.line.biz/en/docs/basics/channel-access-token/#channel-secret" target="_blank" rel="noopener noreferrer" class="text-blue-700 underline hover:text-blue-900">คำอธิบายจาก LINE</a>)
                    </li>
                    <li>
                        <strong>Channel access token</strong> — แท็บ <strong>Messaging API</strong> → <em>Channel access token</em> → Issue → เลือก <strong>Long-lived</strong> แล้ว Copy
                        (<a href="https://developers.line.biz/en/docs/basics/channel-access-token/#using-channel-access-token" target="_blank" rel="noopener noreferrer" class="text-blue-700 underline hover:text-blue-900">คำอธิบายจาก LINE</a>)
                    </li>
                </ol>
                <p class="mt-3 text-xs text-blue-800 border-t border-blue-200/80 pt-2">
                    หลังบันทึก ให้ตั้ง <strong>Webhook URL</strong> (กล่องด้านขวา) ใน Console → Messaging API → Webhook settings ด้วย
                    · คู่มือทีมในโปรเจกต์: <code class="bg-blue-100/80 px-1 rounded text-[11px]">docs/LINE_TEAM_SETUP.md</code>
                </p>
            </div>
            <div class="p-6 space-y-5">
                @if($errors->any())
                    <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="hidden" name="enabled" value="0">
                    <input type="checkbox" name="enabled" value="1" class="rounded border-gray-300 text-primary-600"
                           {{ $lineEnabled ? 'checked' : '' }}>
                    <span class="text-sm font-medium text-gray-900">เปิดใช้งาน LINE Official Account</span>
                </label>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="channel_secret" class="block text-sm font-medium text-gray-700 mb-1">
                            Channel secret
                            @if($hasSecret)
                                <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-emerald-100 text-emerald-800">ตั้งค่าแล้ว</span>
                            @endif
                        </label>
                        @if($hasSecret)
                            <div class="mb-2 flex items-center gap-2 px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-200" aria-hidden="true">
                                <i class="fas fa-lock text-emerald-600 text-xs shrink-0"></i>
                                <span class="font-mono text-sm text-emerald-900 tracking-widest select-none">{{ $maskedPlaceholder }}</span>
                            </div>
                            <p class="text-xs text-emerald-700 mb-1.5">
                                มีค่าบันทึกแล้ว{{ $secretFromDb ? ' (ฐานข้อมูล)' : ' (.env / config)' }} — ไม่แสดงค่าจริงเพื่อความปลอดภัย
                            </p>
                        @endif
                        <input type="password" id="channel_secret" name="channel_secret" autocomplete="new-password"
                               placeholder="{{ $hasSecret ? 'กรอกค่าใหม่เฉพาะเมื่อต้องการเปลี่ยน (เว้นว่าง = ใช้ค่าเดิม)' : 'จาก LINE Developers Console' }}"
                               class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 {{ $hasSecret ? 'border-emerald-300 bg-white' : 'border-gray-300' }}">
                        <p class="text-xs text-gray-500 mt-1">
                            <i class="fas fa-map-pin text-gray-400 mr-0.5"></i>
                            Console → Channel → <strong>Basic settings</strong> → Channel secret
                        </p>
                    </div>
                    <div>
                        <label for="channel_access_token" class="block text-sm font-medium text-gray-700 mb-1">
                            Channel access token
                            @if($hasToken)
                                <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-emerald-100 text-emerald-800">ตั้งค่าแล้ว</span>
                            @endif
                        </label>
                        @if($hasToken)
                            <div class="mb-2 flex items-center gap-2 px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-200" aria-hidden="true">
                                <i class="fas fa-lock text-emerald-600 text-xs shrink-0"></i>
                                <span class="font-mono text-sm text-emerald-900 tracking-widest select-none">{{ $maskedPlaceholder }}</span>
                            </div>
                            <p class="text-xs text-emerald-700 mb-1.5">
                                มีค่าบันทึกแล้ว{{ $tokenFromDb ? ' (ฐานข้อมูล)' : ' (.env / config)' }} — ไม่แสดงค่าจริงเพื่อความปลอดภัย
                            </p>
                        @endif
                        <input type="password" id="channel_access_token" name="channel_access_token" autocomplete="new-password"
                               placeholder="{{ $hasToken ? 'กรอกค่าใหม่เฉพาะเมื่อต้องการเปลี่ยน (เว้นว่าง = ใช้ค่าเดิม)' : 'Long-lived token' }}"
                               class="w-full px-3 py-2 text-sm border rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 {{ $hasToken ? 'border-emerald-300 bg-white' : 'border-gray-300' }}">
                        <p class="text-xs text-gray-500 mt-1">
                            <i class="fas fa-map-pin text-gray-400 mr-0.5"></i>
                            Console → Channel → <strong>Messaging API</strong> → Issue token (Long-lived)
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="near_distance_km" class="block text-sm font-medium text-gray-700 mb-1">ระยะ «ใกล้ถึง» เริ่มต้น (กม.)</label>
                        <input type="number" id="near_distance_km" name="near_distance_km" step="0.1" min="0.1" max="100" required
                               value="{{ old('near_distance_km', $lineSettings['near_distance_km'] ?? 3) }}"
                               class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500">
                        <p class="text-xs text-gray-500 mt-1">โรงพยาบาลสามารถ override รายแห่งได้ที่หน้า master โรงพยาบาล</p>
                    </div>
                </div>

                <div class="border-t border-gray-100 pt-4 space-y-3">
                    <p class="text-sm font-medium text-gray-800">Webhook</p>
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="hidden" name="webhook_enabled" value="0">
                        <input type="checkbox" name="webhook_enabled" value="1" class="rounded border-gray-300 text-primary-600"
                               {{ $webhookEnabled ? 'checked' : '' }}>
                        <span class="text-sm text-gray-700">รับ webhook จาก LINE (ผูกบัญชีผู้รับ)</span>
                    </label>
                    @if($appDebug)
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="hidden" name="webhook_skip_signature_verify" value="0">
                            <input type="checkbox" name="webhook_skip_signature_verify" value="1" class="rounded border-gray-300 text-amber-600"
                                   {{ $skipVerify ? 'checked' : '' }}>
                            <span class="text-sm text-amber-800">ข้ามตรวจ signature (เฉพาะ APP_DEBUG)</span>
                        </label>
                    @endif
                </div>

                <div class="border-t border-gray-100 pt-4 space-y-4">
                    <div>
                        <p class="text-sm font-medium text-gray-800 mb-1">พอร์ทัลลูกค้า — LINE Login + LIFF</p>
                        <p class="text-xs text-gray-500 mb-3">
                            Channel ประเภท <strong>LINE Login</strong> (ไม่ใช่ Messaging API ด้านบน) · ดู <code class="text-[11px]">docs/PLAN_CUSTOMER_PORTAL_LINE.md</code>
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="login_channel_id" class="block text-sm font-medium text-gray-700 mb-1">Login Channel ID</label>
                                <input type="text" id="login_channel_id" name="login_channel_id" autocomplete="off"
                                       value="{{ old('login_channel_id', $portalLineSettings['login_channel_id'] ?? '') }}"
                                       class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg font-mono">
                            </div>
                            <div>
                                <label for="liff_id" class="block text-sm font-medium text-gray-700 mb-1">LIFF ID</label>
                                <input type="text" id="liff_id" name="liff_id" autocomplete="off"
                                       value="{{ old('liff_id', $portalLineSettings['liff_id'] ?? '') }}"
                                       placeholder="เช่น 1234567890-AbCdEfGh"
                                       class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg font-mono">
                            </div>
                            <div class="md:col-span-2">
                                <label for="login_channel_secret" class="block text-sm font-medium text-gray-700 mb-1">Login Channel secret</label>
                                @if(!empty($portalLineSettings['login_channel_secret_has_value']))
                                    <p class="text-xs text-emerald-700 mb-1.5">มีค่าบันทึกแล้ว — เว้นว่างเมื่อบันทึก = ไม่เปลี่ยน</p>
                                @endif
                                <input type="password" id="login_channel_secret" name="login_channel_secret" autocomplete="new-password"
                                       placeholder="{{ !empty($portalLineSettings['login_channel_secret_has_value']) ? 'กรอกเฉพาะเมื่อเปลี่ยน' : 'จาก LINE Login channel' }}"
                                       class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">
                            Callback URL สำหรับ OAuth: <code class="bg-gray-100 px-1 rounded">{{ url('/portal/auth/line/callback') }}</code>
                        </p>
                    </div>
                </div>

                <div class="border-t border-gray-100 pt-4">
                    <p class="text-sm font-medium text-gray-800 mb-2">พิกัดทดสอบ «กำลังเดินทาง» จากเว็บ</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="web_test_driver_lat" class="block text-xs text-gray-600 mb-1">Latitude</label>
                            <input type="text" id="web_test_driver_lat" name="web_test_driver_lat"
                                   value="{{ old('web_test_driver_lat', $lineSettings['web_test_driver_lat'] ?? '') }}"
                                   class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label for="web_test_driver_lng" class="block text-xs text-gray-600 mb-1">Longitude</label>
                            <input type="text" id="web_test_driver_lng" name="web_test_driver_lng"
                                   value="{{ old('web_test_driver_lng', $lineSettings['web_test_driver_lng'] ?? '') }}"
                                   class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                        </div>
                    </div>
                </div>
            </div>
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex flex-wrap gap-3">
                <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-primary-600 text-white hover:bg-primary-700">
                    <i class="fas fa-save mr-1"></i>บันทึกการตั้งค่า LINE
                </button>
            </div>
        </form>
    </div>

    <div class="space-y-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-sm font-semibold text-gray-900 mb-2">Webhook URL</h3>
            <p class="text-xs text-gray-500 mb-2">
                วาง URL นี้ใน
                <a href="https://developers.line.biz/console/" target="_blank" rel="noopener noreferrer" class="text-primary-600 hover:underline">LINE Developers Console</a>
                → Channel → <strong>Messaging API</strong> → Webhook settings → เปิด Use webhook
            </p>
            <div class="flex gap-2">
                <input type="text" readonly id="lineWebhookUrlField" value="{{ $lineWebhookUrl }}"
                       class="flex-1 text-xs font-mono bg-gray-50 border border-gray-200 rounded px-2 py-2">
                <button type="button" onclick="copyLineWebhookUrl()"
                        class="shrink-0 px-3 py-2 text-xs rounded-lg border border-gray-300 hover:bg-gray-50">
                    <i class="fas fa-copy"></i>
                </button>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <h3 class="text-sm font-semibold text-gray-900 mb-2">ทดสอบส่งข้อความ</h3>
            <p class="text-xs text-gray-500 mb-4">เลือกโรงพยาบาลที่มีผู้รับ LINE แล้วกดทดสอบ</p>

            @if($hospitalsForLineTest->isEmpty())
                <p class="text-sm text-gray-500">ยังไม่มีโรงพยาบาลที่ผูกผู้รับ LINE —
                    <a href="{{ route('hospitals.index') }}" class="text-primary-600 hover:underline">ไปที่โรงพยาบาล</a>
                </p>
            @else
                <div class="space-y-3">
                    <div>
                        <label for="lineTestHospital" class="block text-xs font-medium text-gray-700 mb-1">โรงพยาบาล</label>
                        <select id="lineTestHospital" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                            @foreach($hospitalsForLineTest as $hospital)
                                <option value="{{ $hospital->id }}"
                                        data-recipients="{{ $hospital->activeLineRecipients->map(fn ($r) => ['id' => $r->line_user_id, 'label' => ($r->display_name ?: $r->line_user_id).' ('.$r->role.')'])->values()->toJson() }}">
                                    {{ $hospital->hospital_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="lineTestUserId" class="block text-xs font-medium text-gray-700 mb-1">ผู้รับ (ไม่เลือก = ใช้ primary)</label>
                        <select id="lineTestUserId" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                            <option value="">— ผู้รับหลัก (primary) —</option>
                        </select>
                    </div>
                    <button type="button" id="lineTestPushBtn"
                            class="w-full px-4 py-2 text-sm rounded-lg bg-green-600 text-white hover:bg-green-700 disabled:opacity-50">
                        <i class="fas fa-paper-plane mr-1"></i>ส่งข้อความทดสอบ
                    </button>
                    <p id="lineTestPushResult" class="text-sm hidden"></p>
                </div>
            @endif
        </div>

        <div class="bg-blue-50 border border-blue-100 rounded-lg p-4 text-sm text-blue-900">
            <p class="font-medium mb-1">ผู้รับต่อโรงพยาบาล</p>
            <p class="text-blue-800 text-xs">จัดการรายชื่อและ opt-in ที่หน้าแก้ไขโรงพยาบาล แท็บ LINE</p>
            <a href="{{ route('hospitals.index') }}" class="inline-flex items-center mt-2 text-blue-700 hover:underline text-xs font-medium">
                ไปหน้าโรงพยาบาล <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
    </div>
</div>

@push('scripts')
<script>
function copyLineWebhookUrl() {
    const el = document.getElementById('lineWebhookUrlField');
    if (!el) return;
    navigator.clipboard.writeText(el.value).then(() => {
        alert('คัดลอก Webhook URL แล้ว');
    }).catch(() => {
        el.select();
        document.execCommand('copy');
        alert('คัดลอก Webhook URL แล้ว');
    });
}

(function () {
    const hospitalSelect = document.getElementById('lineTestHospital');
    const userSelect = document.getElementById('lineTestUserId');
    const btn = document.getElementById('lineTestPushBtn');
    const resultEl = document.getElementById('lineTestPushResult');

    if (!hospitalSelect || !btn) return;

    function fillRecipients() {
        const opt = hospitalSelect.options[hospitalSelect.selectedIndex];
        let recipients = [];
        try {
            recipients = JSON.parse(opt.dataset.recipients || '[]');
        } catch (e) {}
        userSelect.innerHTML = '<option value="">— ผู้รับหลัก (primary) —</option>';
        recipients.forEach(r => {
            const o = document.createElement('option');
            o.value = r.id;
            o.textContent = r.label;
            userSelect.appendChild(o);
        });
    }

    hospitalSelect.addEventListener('change', fillRecipients);
    fillRecipients();

    btn.addEventListener('click', async function () {
        resultEl.classList.add('hidden');
        btn.disabled = true;
        const body = new FormData();
        body.append('_token', '{{ csrf_token() }}');
        body.append('hospital_id', hospitalSelect.value);
        if (userSelect.value) {
            body.append('line_user_id', userSelect.value);
        }
        try {
            const res = await fetch('{{ route('settings.notifications.line-test-push') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body,
            });
            const data = await res.json();
            resultEl.textContent = data.message || (data.success ? 'สำเร็จ' : 'ล้มเหลว');
            resultEl.className = 'text-sm ' + (data.success ? 'text-green-700' : 'text-red-700');
            resultEl.classList.remove('hidden');
        } catch (e) {
            resultEl.textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';
            resultEl.className = 'text-sm text-red-700';
            resultEl.classList.remove('hidden');
        } finally {
            btn.disabled = false;
        }
    });
})();
</script>
@endpush
