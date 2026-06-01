@extends('layouts.portal')

@section('title', 'ขอแก้ไขข้อมูลติดต่อ')

@section('header')
    @include('portal.partials.header', compact('hospital', 'displayName', 'allowedHospitalCount') + ['currentRoute' => 'contact'])
@endsection

@section('content')
<a href="{{ route('portal.dashboard') }}" class="portal-back-link">
    <i class="fas fa-arrow-left text-xs"></i> กลับภาพรวม
</a>

<div class="tes-card tes-card-static portal-card">
    <h1 class="portal-card__title"><i class="fas fa-address-card"></i> ขอแก้ไขข้อมูลติดต่อ</h1>
    <p class="text-sm text-gray-600">{{ $hospital->hospital_name }}</p>
    <p class="mt-2 text-xs text-gray-500">ทีม TES จะตรวจสอบและติดต่อกลับ — ไม่มีการแก้ไขข้อมูลในระบบโดยตรงจากฟอร์มนี้</p>

    <form method="POST" action="{{ route('portal.contact.store') }}" class="mt-5 space-y-4 border-t border-gray-100 pt-4">
        @csrf
        <div>
            <label for="contact_name" class="portal-label">ชื่อผู้ติดต่อ *</label>
            <input type="text" name="contact_name" id="contact_name" value="{{ old('contact_name', $displayName) }}" required maxlength="120" class="portal-input">
            @error('contact_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="contact_phone" class="portal-label">เบอร์โทร</label>
            <input type="tel" name="contact_phone" id="contact_phone" value="{{ old('contact_phone') }}" maxlength="40" class="portal-input">
        </div>
        <div>
            <label for="contact_email" class="portal-label">อีเมล</label>
            <input type="email" name="contact_email" id="contact_email" value="{{ old('contact_email') }}" maxlength="120" class="portal-input">
        </div>
        <div>
            <label for="message" class="portal-label">รายละเอียดที่ต้องการแก้ไข *</label>
            <textarea name="message" id="message" rows="4" required maxlength="2000" class="portal-input">{{ old('message') }}</textarea>
            @error('message')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="portal-btn portal-btn--primary portal-btn--block">ส่งคำขอ</button>
    </form>
</div>
@endsection
