@extends('layouts.portal')

@section('title', 'ขอแก้ไขข้อมูลติดต่อ')

@section('header')
    @include('portal.partials.header', [
        'hospital' => $hospital,
        'displayName' => $displayName,
        'allowedHospitalCount' => $allowedHospitalCount,
        'currentRoute' => 'contact',
    ])
@endsection

@section('content')
<div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
    <h1 class="text-lg font-semibold text-gray-900">ขอแก้ไขข้อมูลติดต่อ</h1>
    <p class="mt-1 text-sm text-gray-600">{{ $hospital->hospital_name }}</p>
    <p class="mt-2 text-xs text-gray-500">ทีม TES จะตรวจสอบและติดต่อกลับ — ไม่มีการแก้ไขข้อมูลในระบบโดยตรงจากฟอร์มนี้</p>

    <form method="POST" action="{{ route('portal.contact.store') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="contact_name" class="mb-1 block text-xs text-gray-600">ชื่อผู้ติดต่อ *</label>
            <input type="text" name="contact_name" id="contact_name" value="{{ old('contact_name', $displayName) }}" required maxlength="120"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            @error('contact_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="contact_phone" class="mb-1 block text-xs text-gray-600">เบอร์โทร</label>
            <input type="tel" name="contact_phone" id="contact_phone" value="{{ old('contact_phone') }}" maxlength="40"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="contact_email" class="mb-1 block text-xs text-gray-600">อีเมล</label>
            <input type="email" name="contact_email" id="contact_email" value="{{ old('contact_email') }}" maxlength="120"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="message" class="mb-1 block text-xs text-gray-600">รายละเอียดที่ต้องการแก้ไข *</label>
            <textarea name="message" id="message" rows="4" required maxlength="2000"
                      class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">{{ old('message') }}</textarea>
            @error('message')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-800">
            ส่งคำขอ
        </button>
    </form>

    <p class="mt-4 text-center">
        <a href="{{ route('portal.dashboard') }}" class="text-sm text-gray-500 hover:text-gray-800">กลับภาพรวม</a>
    </p>
</div>
@endsection
