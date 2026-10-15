@php
    $emailEnabled = (bool) ($emailSettings['enabled'] ?? false);
    $hasPassword = !empty($emailSettings['password_has_value']);
    $passwordFromDb = !empty($emailSettings['password_from_db']);
    $maskedPlaceholder = '••••••••••••••••••••';
    $testTo = old('test_to', auth()->user()?->email ?? '');
    $gmailPreset = config('notification.smtp_presets.gmail', [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls',
    ]);
    $currentMailer = old('mailer', $emailSettings['mailer'] ?? 'smtp');
@endphp

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2">
        <form method="POST" action="{{ route('settings.notifications.email') }}" class="bg-white rounded-lg shadow-sm border border-gray-200">
            @csrf
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">เซิร์ฟเวอร์อีเมล (SMTP)</h3>
                <p class="text-sm text-gray-600 mt-1">ใช้แจ้งทีมงาน / เหตุการณ์ระบบ — รหัสผ่านเข้ารหัสในฐานข้อมูล</p>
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
                           {{ $emailEnabled ? 'checked' : '' }}>
                    <span class="text-sm font-medium text-gray-900">เปิดใช้งานการแจ้งเตือนทางอีเมล</span>
                </label>

                <div id="emailGmailHint" class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900 {{ $currentMailer === 'smtp' ? '' : 'hidden' }}">
                    <p class="font-medium flex items-center gap-2 mb-2">
                        <i class="fas fa-circle-info text-blue-600"></i>
                        ค่าเริ่มต้น Gmail (SMTP)
                    </p>
                    <ul class="list-disc list-inside space-y-1 text-xs sm:text-sm text-blue-900/90">
                        <li>Host <code class="bg-blue-100/80 px-1 rounded">{{ $gmailPreset['host'] }}</code> · Port <strong>{{ $gmailPreset['port'] }}</strong> · Encryption <strong>{{ strtoupper($gmailPreset['encryption']) }}</strong></li>
                        <li>Username = อีเมล Gmail เต็ม · Password = <strong>App Password</strong> (ไม่ใช่รหัสเข้า Gmail ปกติ)</li>
                        <li>
                            สร้าง App Password:
                            <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener noreferrer" class="text-blue-700 underline font-medium hover:text-blue-900">
                                Google Account → App passwords
                                <i class="fas fa-external-link-alt text-[10px] ml-0.5"></i>
                            </a>
                            (ต้องเปิด 2-Step Verification ก่อน)
                        </li>
                        <li>From address ควรเป็น Gmail เดียวกับที่ใช้ส่ง</li>
                    </ul>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="mailer" class="block text-sm font-medium text-gray-700 mb-1">Mailer</label>
                        <select id="mailer" name="mailer" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                            <option value="smtp" {{ $currentMailer === 'smtp' ? 'selected' : '' }}>SMTP</option>
                            <option value="log" {{ $currentMailer === 'log' ? 'selected' : '' }}>Log (ทดสอบ — เขียน laravel.log)</option>
                        </select>
                    </div>
                    <div>
                        <label for="encryption" class="block text-sm font-medium text-gray-700 mb-1">Encryption</label>
                        <select id="encryption" name="encryption" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                            @foreach(['tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'ไม่มี'] as $val => $label)
                                <option value="{{ $val }}" {{ old('encryption', $emailSettings['encryption'] ?? 'tls') === $val ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="host" class="block text-sm font-medium text-gray-700 mb-1">Host</label>
                        <input type="text" id="host" name="host"
                               value="{{ old('host', $emailSettings['host'] ?? '') }}"
                               class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg" placeholder="{{ $gmailPreset['host'] }}">
                        <p class="text-xs text-gray-500 mt-1 smtp-field-hint">Gmail: {{ $gmailPreset['host'] }}</p>
                    </div>
                    <div>
                        <label for="port" class="block text-sm font-medium text-gray-700 mb-1">Port</label>
                        <input type="number" id="port" name="port" min="1" max="65535"
                               value="{{ old('port', $emailSettings['port'] ?? 587) }}"
                               class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                        <input type="text" id="username" name="username" autocomplete="off"
                               value="{{ old('username', $emailSettings['username'] ?? '') }}"
                               class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg"
                               placeholder="you@gmail.com">
                        <p class="text-xs text-gray-500 mt-1 smtp-field-hint">อีเมล Gmail เต็ม (ใช้กับ App Password)</p>
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                            Password
                            @if($hasPassword)
                                <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-emerald-100 text-emerald-800">ตั้งค่าแล้ว</span>
                            @endif
                        </label>
                        @if($hasPassword)
                            <div class="mb-2 flex items-center gap-2 px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-200" aria-hidden="true">
                                <i class="fas fa-lock text-emerald-600 text-xs shrink-0"></i>
                                <span class="font-mono text-sm text-emerald-900 tracking-widest select-none">{{ $maskedPlaceholder }}</span>
                            </div>
                            <p class="text-xs text-emerald-700 mb-1.5">
                                มีรหัสผ่านบันทึกแล้ว{{ $passwordFromDb ? ' (ฐานข้อมูล)' : ' (.env)' }}
                            </p>
                        @endif
                        <input type="password" id="password" name="password" autocomplete="new-password"
                               placeholder="{{ $hasPassword ? 'กรอกค่าใหม่เฉพาะเมื่อต้องการเปลี่ยน' : '' }}"
                               class="w-full px-3 py-2 text-sm border rounded-lg {{ $hasPassword ? 'border-emerald-300' : 'border-gray-300' }}">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="from_address" class="block text-sm font-medium text-gray-700 mb-1">From address</label>
                        <input type="email" id="from_address" name="from_address"
                               value="{{ old('from_address', $emailSettings['from_address'] ?? '') }}"
                               class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg"
                               placeholder="you@gmail.com">
                    </div>
                    <div>
                        <label for="from_name" class="block text-sm font-medium text-gray-700 mb-1">From name</label>
                        <input type="text" id="from_name" name="from_name"
                               value="{{ old('from_name', $emailSettings['from_name'] ?? '') }}"
                               class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                    </div>
                </div>
            </div>
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex flex-wrap items-center gap-3">
                <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-primary-600 text-white hover:bg-primary-700">
                    <i class="fas fa-save mr-1"></i>บันทึกการตั้งค่าอีเมล
                </button>
                <button type="button" id="emailTestConnectionBtn"
                        class="px-4 py-2 text-sm rounded-lg border border-gray-300 bg-white text-gray-800 hover:bg-gray-50 disabled:opacity-50">
                    <i class="fas fa-plug mr-1"></i>ทดสอบการเชื่อมต่อ SMTP
                </button>
                <p id="emailTestConnectionResult" class="w-full text-sm hidden"></p>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 h-fit">
        <h3 class="text-sm font-semibold text-gray-900 mb-2">ทดสอบส่งอีเมล</h3>
        <p class="text-xs text-gray-500 mb-4">ทดสอบการเชื่อมต่อ SMTP ได้จากฟอร์มด้านซ้าย — ส่งอีเมลจริงควรบันทึกก่อน</p>
        <div class="space-y-3">
            <div>
                <label for="emailTestTo" class="block text-xs font-medium text-gray-700 mb-1">ส่งถึง</label>
                <input type="email" id="emailTestTo" value="{{ $testTo }}"
                       class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg" placeholder="you@example.com">
            </div>
            <button type="button" id="emailTestBtn"
                    class="w-full px-4 py-2 text-sm rounded-lg bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50">
                <i class="fas fa-envelope mr-1"></i>ส่งอีเมลทดสอบ
            </button>
            <p id="emailTestResult" class="text-sm hidden"></p>
        </div>
        <p class="mt-4 text-xs text-gray-500">บันทึกลง <code class="bg-gray-100 px-1 rounded">tb_notification_delivery_log</code></p>
    </div>
</div>

@push('scripts')
<x-csp-script>
(function () {
    const gmailPreset = @json($gmailPreset);
    const devHosts = ['127.0.0.1', 'localhost', 'mailpit', 'mailhog', '0.0.0.0'];
    const devPorts = ['25', '1025', '2525'];
    const mailerEl = document.getElementById('mailer');
    const hostEl = document.getElementById('host');
    const portEl = document.getElementById('port');
    const encryptionEl = document.getElementById('encryption');
    const gmailHint = document.getElementById('emailGmailHint');
    const smtpHints = document.querySelectorAll('.smtp-field-hint');

    function isDevHost(v) {
        const h = (v || '').trim().toLowerCase();
        if (!h) return true;
        return devHosts.includes(h) || h.endsWith('.local');
    }

    function isDevPort(v) {
        return devPorts.includes(String(v || '').trim());
    }

    function applyGmailPreset(force) {
        if (!hostEl || !portEl || !encryptionEl) return;
        if (force || isDevHost(hostEl.value)) {
            hostEl.value = gmailPreset.host;
        }
        if (force || isDevPort(portEl.value) || !portEl.value) {
            portEl.value = gmailPreset.port;
        }
        if (force || !encryptionEl.value) {
            encryptionEl.value = gmailPreset.encryption;
        }
    }

    const connectionBtn = document.getElementById('emailTestConnectionBtn');

    function toggleSmtpUi() {
        const isSmtp = mailerEl && mailerEl.value === 'smtp';
        if (gmailHint) {
            gmailHint.classList.toggle('hidden', !isSmtp);
        }
        smtpHints.forEach(function (el) {
            el.classList.toggle('hidden', !isSmtp);
        });
        if (connectionBtn) {
            connectionBtn.classList.toggle('hidden', !isSmtp);
        }
    }

    if (mailerEl) {
        mailerEl.addEventListener('change', function () {
            toggleSmtpUi();
            if (mailerEl.value === 'smtp') {
                applyGmailPreset(false);
            }
        });
        toggleSmtpUi();
        if (mailerEl.value === 'smtp') {
            applyGmailPreset(false);
        }
    }

    function collectEmailFormData() {
        const body = new FormData();
        body.append('_token', '{{ csrf_token() }}');
        body.append('mailer', mailerEl ? mailerEl.value : 'smtp');
        body.append('host', hostEl ? hostEl.value : '');
        body.append('port', portEl ? portEl.value : '587');
        body.append('encryption', encryptionEl ? encryptionEl.value : 'tls');
        const usernameEl = document.getElementById('username');
        const passwordEl = document.getElementById('password');
        body.append('username', usernameEl ? usernameEl.value : '');
        body.append('password', passwordEl ? passwordEl.value : '');
        return body;
    }

    const connectionResultEl = document.getElementById('emailTestConnectionResult');

    if (connectionBtn && connectionResultEl) {
        connectionBtn.addEventListener('click', async function () {
            connectionResultEl.classList.add('hidden');
            connectionBtn.disabled = true;
            try {
                const res = await fetch('{{ route('settings.notifications.email-test-connection') }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: collectEmailFormData(),
                });
                const data = await res.json();
                connectionResultEl.textContent = data.message || '';
                connectionResultEl.className = 'w-full text-sm ' + (data.success ? 'text-green-700' : 'text-red-700');
                connectionResultEl.classList.remove('hidden');
            } catch (e) {
                connectionResultEl.textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';
                connectionResultEl.className = 'w-full text-sm text-red-700';
                connectionResultEl.classList.remove('hidden');
            } finally {
                connectionBtn.disabled = false;
            }
        });
    }

    const btn = document.getElementById('emailTestBtn');
    const toInput = document.getElementById('emailTestTo');
    const resultEl = document.getElementById('emailTestResult');
    if (!btn || !toInput) return;

    btn.addEventListener('click', async function () {
        resultEl.classList.add('hidden');
        btn.disabled = true;
        const body = new FormData();
        body.append('_token', '{{ csrf_token() }}');
        body.append('to', toInput.value);
        try {
            const res = await fetch('{{ route('settings.notifications.email-test') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body,
            });
            const data = await res.json();
            resultEl.textContent = data.message || '';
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
</x-csp-script>
@endpush
