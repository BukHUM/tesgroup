@php
    $hospital = $hospital ?? null;
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fg = $fg ?? 'gap-5';
@endphp

<div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2 lg:grid-cols-3">
    <div class="sm:col-span-2 lg:col-span-3">
        <label for="hospital_name" class="{{ $fl }}">
            ชื่อโรงพยาบาล <span class="text-red-500">*</span>
        </label>
        <input type="text" id="hospital_name" name="hospital_name"
               value="{{ old('hospital_name', $hospital->hospital_name ?? '') }}"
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
        <input type="tel" id="tel" name="tel" value="{{ old('tel', $hospital->tel ?? '') }}"
               class="{{ $fc }} @error('tel') border-red-500 @enderror" placeholder="02-123-4567" required>
        @error('tel')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email011" class="{{ $fl }}">
            อีเมลหลัก <span class="text-red-500">*</span>
        </label>
        <input type="email" id="email011" name="email011" value="{{ old('email011', $hospital->email011 ?? '') }}"
               class="{{ $fc }} @error('email011') border-red-500 @enderror" placeholder="info@hospital.com" required>
        @error('email011')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email012" class="{{ $fl }}">อีเมลสำรอง</label>
        <input type="email" id="email012" name="email012" value="{{ old('email012', $hospital->email012 ?? '') }}"
               class="{{ $fc }} @error('email012') border-red-500 @enderror" placeholder="backup@hospital.com">
        @error('email012')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="hospital_code" class="{{ $fl }}">รหัสโรงพยาบาล</label>
        <input type="text" id="hospital_code" name="hospital_code" value="{{ old('hospital_code', $hospital->hospital_code ?? '') }}"
               class="{{ $fc }} @error('hospital_code') border-red-500 @enderror" placeholder="เช่น HOS001">
        @error('hospital_code')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        @include('hospitals.partials.hospital-type-field', [
            'hospitalTypes' => $hospitalTypes,
            'selType' => old('hospital_type', $hospital->hospital_type ?? null),
            'fc' => $fc,
            'fl' => $fl,
            'fe' => $fe,
        ])
    </div>
</div>
