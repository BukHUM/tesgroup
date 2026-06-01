@extends('layouts.portal')

@section('title', 'เลือกโรงพยาบาล')

@section('content')
<div class="mb-4">
    <h1 class="text-xl font-bold text-gray-900">เลือกโรงพยาบาล</h1>
    @if($displayName)
        <p class="text-sm text-gray-600">สวัสดี, {{ $displayName }}</p>
    @endif
    <p class="mt-1 text-sm text-gray-500">บัญชีของคุณเข้าถึงได้ {{ $hospitals->count() }} แห่ง</p>
</div>

<div class="space-y-3">
    @foreach($hospitals as $h)
        <form method="POST" action="{{ route('portal.hospitals.choose', $h['id']) }}">
            @csrf
            <button type="submit"
                    class="w-full rounded-xl border p-4 text-left shadow-sm transition hover:border-blue-300 hover:shadow-md {{ ($lastHospitalId ?? null) === $h['id'] ? 'border-blue-400 bg-blue-50/50' : 'border-gray-200 bg-white' }}">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-gray-900">
                            {{ $h['name'] }}
                            @if(($lastHospitalId ?? null) === $h['id'])
                                <span class="ml-1 rounded-full bg-blue-100 px-2 py-0.5 text-xs font-normal text-blue-800">ใช้ล่าสุด</span>
                            @endif
                        </p>
                        @if($h['code'])
                            <p class="text-xs text-gray-500">รหัส {{ $h['code'] }}</p>
                        @endif
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 mt-1"></i>
                </div>
                <p class="mt-2 text-xs text-blue-700">
                    งานล่วงหน้าเหลือ <strong>{{ number_format($h['upcoming_count']) }}</strong> รายการ
                </p>
            </button>
        </form>
    @endforeach
</div>

<form method="POST" action="{{ route('portal.logout') }}" class="mt-6 text-center">
    @csrf
    <button type="submit" class="text-sm text-gray-500 hover:text-gray-800">ออกจากระบบ</button>
</form>
@endsection
