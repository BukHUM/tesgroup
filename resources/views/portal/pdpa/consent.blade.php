@extends('layouts.portal')

@section('title', 'ยินยอมข้อมูลส่วนบุคคล')

@section('content')
<div class="tes-portal-auth-card">
    <div class="tes-portal-auth-card__head !pb-3">
        <img src="{{ asset('logo-removebg-preview.png') }}" alt="TES Group" width="88" height="36">
        <h1 class="text-lg font-semibold">ยินยอมการใช้ข้อมูลส่วนบุคคล</h1>
        @if($displayName)
            <p class="mt-1 text-sm opacity-90">สวัสดี, {{ $displayName }}</p>
        @endif
    </div>
    <div class="tes-portal-auth-card__body">
        <p class="text-sm text-gray-700">
            ก่อนใช้งานพอร์ทัลลูกค้า TES กรุณาอ่านและยอมรับนโยบายความเป็นส่วนตัว (เวอร์ชัน {{ $version }})
        </p>

        <div class="portal-alert mt-4 mb-0 text-sm">
            <i class="fas fa-shield-halved shrink-0 text-primary-600"></i>
            <div>
                <p>เราใช้ข้อมูลเพื่อแสดงสัญญา รายการเก็บขน และสถิติของโรงพยาบาลที่ท่านมีสิทธิ์เข้าถึงเท่านั้น</p>
                <p class="mt-2">
                    <a href="{{ $policyUrl ?: route('portal.pdpa.policy') }}" target="_blank" rel="noopener noreferrer"
                       class="font-medium text-primary-600 hover:underline">
                        อ่านนโยบายฉบับเต็ม <i class="fas fa-external-link-alt text-xs"></i>
                    </a>
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('portal.pdpa.accept') }}" class="mt-6 space-y-4">
            @csrf
            <label class="flex items-start gap-2 text-sm text-gray-800">
                <input type="checkbox" name="accept" value="1" required
                       class="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                <span>ข้าพเจ้าได้อ่านและยินยอมให้เก็บ ใช้ และเปิดเผยข้อมูลตามนโยบายความเป็นส่วนตัวของ TES Group</span>
            </label>
            @error('accept')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror
            <button type="submit" class="portal-btn portal-btn--primary portal-btn--block">
                ยอมรับและดำเนินการต่อ
            </button>
        </form>

        <form method="POST" action="{{ route('portal.logout') }}" class="mt-4 text-center">
            @csrf
            <button type="submit" class="text-sm text-gray-500 hover:text-gray-800">ออกจากระบบ</button>
        </form>
    </div>
</div>
@endsection
