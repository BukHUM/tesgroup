@php
    $hospital = $hospital ?? null;
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fg = $fg ?? 'gap-5';
    $globalCustomerSignMode = app(\App\Services\Mobile\MobileSignModeService::class)->customerMode();
    $globalCustomerSignModeLabel = match ($globalCustomerSignMode) {
        'signature' => 'ลายเซ็น',
        'none' => 'ไม่ต้องลงชื่อ',
        default => 'PIN ลูกค้า',
    };
    $currentCustomerSignMode = old('customer_sign_mode', $hospital?->customer_sign_mode ?? 'inherit');
    if ($currentCustomerSignMode === null || $currentCustomerSignMode === '') {
        $currentCustomerSignMode = 'inherit';
    }
@endphp

<div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2 lg:grid-cols-3">
    <div class="sm:col-span-2 lg:col-span-3">
        <label for="hospital_name" class="{{ $fl }}">
            ชื่อโรงพยาบาล <span class="text-red-500">*</span>
        </label>
        <input type="text" id="hospital_name" name="hospital_name"
               value="{{ old('hospital_name', $hospital?->hospital_name ?? '') }}"
               class="{{ $fc }} @error('hospital_name') border-red-500 @enderror"
               placeholder="กรอกชื่อโรงพยาบาล" required>
        @error('hospital_name')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="tel" class="{{ $fl }}">
            เบอร์โทรศัพท์ <span class="text-red-500">*</span>
        </label>
        <input type="tel" id="tel" name="tel" value="{{ old('tel', $hospital?->tel ?? '') }}"
               data-phone-format
               inputmode="numeric" autocomplete="tel" maxlength="12"
               class="{{ $fc }} @error('tel') border-red-500 @enderror" placeholder="02-123-4567" required>
        @error('tel')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email011" class="{{ $fl }}">อีเมลหลัก</label>
        <input type="email" id="email011" name="email011" value="{{ old('email011', $hospital?->resolvedPrimaryEmail() ?? '') }}"
               class="{{ $fc }} @error('email011') border-red-500 @enderror" placeholder="info@hospital.com">
        @error('email011')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="hospital_code" class="{{ $fl }}">รหัสโรงพยาบาล</label>
        <input type="text" id="hospital_code" name="hospital_code" value="{{ old('hospital_code', $hospital?->hospital_code ?? '') }}"
               class="{{ $fc }} @error('hospital_code') border-red-500 @enderror" placeholder="เช่น HOS001">
        @error('hospital_code')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        @include('hospitals.partials.hospital-type-field', [
            'hospitalTypes' => $hospitalTypes,
            'selType' => old('hospital_type', $hospital?->resolvedHospitalType() ?? null),
            'fc' => $fc,
            'fl' => $fl,
            'fe' => $fe,
        ])
    </div>

    <div>
        <label for="customer_sign_mode" class="{{ $fl }}">วิธียืนยันลูกค้าในแอป</label>
        <select id="customer_sign_mode"
                name="customer_sign_mode"
                class="{{ $fc }} @error('customer_sign_mode') border-red-500 @enderror">
            <option value="inherit" @selected($currentCustomerSignMode === 'inherit')>
                ใช้ค่าตั้งค่าระบบ ({{ $globalCustomerSignModeLabel }})
            </option>
            <option value="signature" @selected($currentCustomerSignMode === 'signature')>ลายเซ็น</option>
            <option value="pin" @selected($currentCustomerSignMode === 'pin')>PIN ลูกค้า</option>
            <option value="none" @selected($currentCustomerSignMode === 'none')>ไม่ต้องลงชื่อ (บันทึกผู้ใช้ที่ login)</option>
        </select>
        <p class="mt-1 text-xs text-gray-500">
            กำหนดเฉพาะโรงพยาบาลนี้ — หลังถ่ายรูปหลักฐานบนแอปมือถือ
        </p>
        @error('customer_sign_mode')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="default_tankcar" class="{{ $fl }}">สถานะการขนย้ายถังเริ่มต้น</label>
        @php $currentDefaultTankcar = old('default_tankcar', $hospital?->default_tankcar ?? ''); @endphp
        <select id="default_tankcar"
                name="default_tankcar"
                class="{{ $fc }} @error('default_tankcar') border-red-500 @enderror">
            <option value="" @selected($currentDefaultTankcar === '' || $currentDefaultTankcar === null)>ไม่กำหนด (ใช้ 1. ขยะโยน)</option>
            @foreach(\App\Support\TransactionCollectionMode::tankcarOptions() as $tankcarValue => $tankcarLabel)
                <option value="{{ $tankcarValue }}" @selected($currentDefaultTankcar === $tankcarValue)>{{ $tankcarLabel }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">
            ใช้เป็นค่าเริ่มต้นในช่องสถานะการขนย้ายถัง ตอนเพิ่มรายการเก็บขนของโรงพยาบาลนี้
        </p>
        @error('default_tankcar')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="customer_confirm_pin" class="{{ $fl }}">PIN ยืนยันลูกค้า (6 หลัก)</label>
        <input type="password"
               id="customer_confirm_pin"
               name="customer_confirm_pin"
               value=""
               inputmode="numeric"
               pattern="\d{6}"
               maxlength="6"
               autocomplete="new-password"
               class="{{ $fc }} @error('customer_confirm_pin') border-red-500 @enderror"
               placeholder="{{ ($hospital?->hasCustomerConfirmPin() ?? false) ? 'เว้นว่างเพื่อไม่เปลี่ยน PIN เดิม' : 'เช่น 123456' }}">
        <p class="mt-1 text-xs text-gray-500">
            ลูกค้าใช้ PIN นี้ยืนยันบนแอปหรือพอร์ทัล (โหมด PIN และโหมดลายเซ็นเมื่อไม่อยู่หน้างาน)
            @if($hospital?->hasCustomerConfirmPin())
                <span class="font-medium text-emerald-700">(ตั้งค่าแล้ว)</span>
            @endif
        </p>
        @error('customer_confirm_pin')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>
