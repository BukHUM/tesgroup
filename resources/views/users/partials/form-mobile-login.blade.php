@php
    use App\Support\MobileLoginMode;
    $mobileUser = $user ?? null;
    $mobileMode = old('mobile_login_mode', $mobileUser?->resolvedMobileLoginMode() ?? MobileLoginMode::BOTH);
    $mobileDeviceId = old('mobile_device_id', $mobileUser?->mobile_device_id ?? '');
    $mobileDeviceNote = old('mobile_device_note', $mobileUser?->mobile_device_note ?? '');
    $pendingDeviceRequest = $pendingDeviceRequest ?? null;
@endphp

@component('users.partials.form-section', [
    'id' => 'section-mobile-login',
    'title' => 'มือถือ / ล็อกอินแอป',
    'icon' => 'fas fa-mobile-screen-button',
    'accent' => 'cyan',
])
    @if($pendingDeviceRequest)
        <div class="mb-4 rounded-lg border border-cyan-200 bg-cyan-50 px-4 py-3 text-sm text-cyan-900">
            <p class="font-semibold mb-1">มีคำขอลงทะเบียนเครื่องจากแอป</p>
            <p class="mb-2">
                รหัสเครื่อง:
                <code class="text-xs bg-white px-1 py-0.5 rounded border border-cyan-100">{{ $pendingDeviceRequest->device_id }}</code>
                @if($pendingDeviceRequest->device_note)
                    · หมายเหตุ: {{ $pendingDeviceRequest->device_note }}
                @endif
                · ส่งเมื่อ {{ $pendingDeviceRequest->created_at?->format('d/m/Y H:i') }}
            </p>
            <button type="button"
                    class="inline-flex items-center rounded-md bg-cyan-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-cyan-800"
                    onclick="document.getElementById('mobile_device_id').value = @json($pendingDeviceRequest->device_id)">
                ใช้รหัสเครื่องจากคำขอ
            </button>
        </div>
    @endif
    <div class="grid grid-cols-1 {{ $fg ?? 'gap-5' }} sm:grid-cols-2">
        <div>
            <label for="mobile_device_id" class="{{ $fl ?? 'mb-2 block text-sm font-medium text-gray-700' }}">
                IMEI / รหัสเครื่อง
            </label>
            <input type="text"
                   id="mobile_device_id"
                   name="mobile_device_id"
                   value="{{ $mobileDeviceId }}"
                   maxlength="32"
                   autocomplete="off"
                   class="{{ $fc ?? 'w-full rounded-md border border-gray-300 px-3 py-2 text-sm' }} @error('mobile_device_id') border-red-500 @enderror"
                   placeholder="เช่น 353456789012345">
            <p class="{{ $fh ?? 'mt-2 text-xs text-gray-500' }}">
                รหัสที่แอปมือถือส่งขึ้น server — Android ใช้ serial/รหัสเครื่อง (เช่น BE4B.251210.005), iOS ใช้รหัสที่แอปแสดงให้ copy
            </p>
            @error('mobile_device_id')
                <p class="{{ $fe ?? 'mt-1 text-sm text-red-600' }}">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="mobile_device_note" class="{{ $fl ?? 'mb-2 block text-sm font-medium text-gray-700' }}">
                หมายเหตุเครื่อง
            </label>
            <input type="text"
                   id="mobile_device_note"
                   name="mobile_device_note"
                   value="{{ $mobileDeviceNote }}"
                   maxlength="255"
                   class="{{ $fc ?? 'w-full rounded-md border border-gray-300 px-3 py-2 text-sm' }} @error('mobile_device_note') border-red-500 @enderror"
                   placeholder="เช่น Samsung A54 รถสาย 3">
            @error('mobile_device_note')
                <p class="{{ $fe ?? 'mt-1 text-sm text-red-600' }}">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <p class="{{ $fl ?? 'mb-2 block text-sm font-medium text-gray-700' }}">ช่องทางล็อกอินแอป</p>
            <div class="space-y-2">
                @foreach(MobileLoginMode::labels() as $value => $label)
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 bg-gray-50/50 px-3 py-2.5 transition hover:border-gray-300 hover:bg-white">
                        <input type="radio"
                               name="mobile_login_mode"
                               value="{{ $value }}"
                               @checked($mobileMode === $value)
                               class="mt-0.5 border-gray-300 text-primary-600 focus:ring-primary-500">
                        <span>
                            <span class="block text-sm font-medium text-gray-900">{{ $label }}</span>
                            @if($value === MobileLoginMode::IMEI)
                                <span class="mt-0.5 block text-xs text-gray-500">เปิดแอปแล้วเข้าใช้งานด้วยเครื่องที่ลงทะเบียน — ไม่รับ username/password</span>
                            @elseif($value === MobileLoginMode::USERNAME)
                                <span class="mt-0.5 block text-xs text-gray-500">ต้องกรอกรหัสพนักงานและรหัสผ่านเท่านั้น</span>
                            @else
                                <span class="mt-0.5 block text-xs text-gray-500">เริ่มต้นด้วยเครื่อง — มีปุ่มสลับไป username/password ได้</span>
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>
            @error('mobile_login_mode')
                <p class="{{ $fe ?? 'mt-1 text-sm text-red-600' }}">{{ $message }}</p>
            @enderror
        </div>
    </div>
@endcomponent
