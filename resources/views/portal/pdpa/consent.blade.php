@extends('layouts.portal')

@section('title', 'ยินยอมข้อมูลส่วนบุคคล')

@section('content')
<div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
    <h1 class="text-lg font-semibold text-gray-900">ยินยอมการใช้ข้อมูลส่วนบุคคล</h1>
    @if($displayName)
        <p class="mt-1 text-sm text-gray-600">สวัสดี, {{ $displayName }}</p>
    @endif
    <p class="mt-3 text-sm text-gray-700">
        ก่อนใช้งานพอร์ทัลลูกค้า TES กรุณาอ่านและยอมรับนโยบายความเป็นส่วนตัว (เวอร์ชัน {{ $version }})
    </p>

    <div class="mt-4 rounded-lg bg-gray-50 p-3 text-sm text-gray-700">
        <p>เราใช้ข้อมูลเพื่อแสดงสัญญา รายการเก็บขน และสถิติของโรงพยาบาลที่ท่านมีสิทธิ์เข้าถึงเท่านั้น</p>
        <p class="mt-2">
            <a href="{{ $policyUrl ?: route('portal.pdpa.policy') }}" target="_blank" rel="noopener noreferrer"
               class="font-medium text-blue-700 hover:underline">
                อ่านนโยบายฉบับเต็ม <i class="fas fa-external-link-alt text-xs"></i>
            </a>
        </p>
    </div>

    <form method="POST" action="{{ route('portal.pdpa.accept') }}" class="mt-6 space-y-4">
        @csrf
        <label class="flex items-start gap-2 text-sm text-gray-800">
            <input type="checkbox" name="accept" value="1" required
                   class="mt-0.5 rounded border-gray-300 text-blue-700 focus:ring-blue-500">
            <span>ข้าพเจ้าได้อ่านและยินยอมให้เก็บ ใช้ และเปิดเผยข้อมูลตามนโยบายความเป็นส่วนตัวของ TES Group</span>
        </label>
        @error('accept')
            <p class="text-xs text-red-600">{{ $message }}</p>
        @enderror
        <button type="submit"
                class="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-800">
            ยอมรับและดำเนินการต่อ
        </button>
    </form>

    <form method="POST" action="{{ route('portal.logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-sm text-gray-500 hover:text-gray-800">ออกจากระบบ</button>
    </form>
</div>
@endsection
