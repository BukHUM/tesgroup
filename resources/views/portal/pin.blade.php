@extends('layouts.portal')

@section('title', ($hasPin ?? false) ? 'เปลี่ยน PIN ยืนยัน' : 'ตั้ง PIN ยืนยัน')

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'pin'])
@endsection

@section('content')
<a href="{{ route('portal.dashboard') }}" class="portal-back-link">
    <i class="fas fa-arrow-left text-xs"></i> กลับภาพรวม
</a>

<div class="tes-card tes-card-static portal-card">
    <h1 class="portal-card__title">
        <i class="fas fa-key"></i>
        {{ ($hasPin ?? false) ? 'เปลี่ยน PIN ยืนยัน' : 'ตั้ง PIN ยืนยัน' }}
    </h1>
    <p class="text-sm text-gray-600">{{ $hospital->hospital_name }}</p>
    <p class="mt-2 text-xs text-gray-500">
        PIN นี้ใช้ยืนยันรายการเก็บขนที่โรงพยาบาลนี้ (ตัวเลข 6 หลัก) — แชร์เฉพาะเจ้าหน้าที่ที่ได้รับอนุญาต
    </p>

    @if($hasPin ?? false)
        <p class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-900">
            <i class="fas fa-circle-check mr-1"></i> มี PIN อยู่แล้ว — กรอก PIN ปัจจุบันเพื่อตั้งค่าใหม่
        </p>
    @else
        <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-950">
            <i class="fas fa-circle-info mr-1"></i> ยังไม่มี PIN — ตั้งครั้งแรกได้เลย
        </p>
    @endif

    <form method="POST" action="{{ route('portal.pin.update') }}" class="mt-5 space-y-4 border-t border-gray-100 pt-4" autocomplete="off">
        @csrf
        @if($hasPin ?? false)
            <div>
                <label for="current_pin" class="portal-label">PIN ปัจจุบัน *</label>
                <input type="password"
                       name="current_pin"
                       id="current_pin"
                       value="{{ old('current_pin') }}"
                       required
                       maxlength="6"
                       minlength="6"
                       pattern="\d{6}"
                       inputmode="numeric"
                       autocomplete="current-password"
                       class="portal-input font-mono tracking-widest"
                       placeholder="••••••">
                @error('current_pin')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        @endif
        <div>
            <label for="pin" class="portal-label">PIN ใหม่ (6 หลัก) *</label>
            <input type="password"
                   name="pin"
                   id="pin"
                   value="{{ old('pin') }}"
                   required
                   maxlength="6"
                   minlength="6"
                   pattern="\d{6}"
                   inputmode="numeric"
                   autocomplete="new-password"
                   class="portal-input font-mono tracking-widest"
                   placeholder="••••••">
            @error('pin')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="pin_confirmation" class="portal-label">ยืนยัน PIN ใหม่ *</label>
            <input type="password"
                   name="pin_confirmation"
                   id="pin_confirmation"
                   value="{{ old('pin_confirmation') }}"
                   required
                   maxlength="6"
                   minlength="6"
                   pattern="\d{6}"
                   inputmode="numeric"
                   autocomplete="new-password"
                   class="portal-input font-mono tracking-widest"
                   placeholder="••••••">
        </div>
        <button type="submit" class="portal-btn portal-btn--primary portal-btn--block">
            <i class="fas fa-save"></i>
            {{ ($hasPin ?? false) ? 'บันทึก PIN ใหม่' : 'ตั้ง PIN' }}
        </button>
    </form>
</div>
@endsection
