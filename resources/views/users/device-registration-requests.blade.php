@extends('layouts.app')

@section('title', 'คำขอลงทะเบียนเครื่อง - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">คำขอลงทะเบียนเครื่องมือถือ</h2>
                <p class="text-gray-600">รายการที่พนักงานส่งจากแอป WTMS รอผู้ดูแลระบบผูกรหัสเครื่อง</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('users.mobile-devices') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-mobile-alt mr-2 text-sky-600"></i>
                    สรุปโทรศัพท์มือถือ
                </a>
                <a href="{{ route('users.index') }}"
                   class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-users mr-2"></i>
                    ไปหน้าพนักงาน
                </a>
            </div>
        </div>
    </div>

    @if(($pendingDeviceRequests ?? collect())->isEmpty())
        <div class="rounded-lg border border-gray-200 bg-white p-8 text-center text-gray-600">
            <i class="fas fa-mobile-screen-button text-3xl text-gray-300 mb-3"></i>
            <p class="font-medium text-gray-800">ไม่มีคำขอรอดำเนินการ</p>
            <p class="text-sm mt-1">เมื่อพนักงานกด「ส่งคำขอลงทะเบียนเครื่อง」จากแอป รายการจะแสดงที่นี่และในการแจ้งเตือน</p>
        </div>
    @else
        @include('users.partials.pending-device-requests', [
            'pendingDeviceRequests' => $pendingDeviceRequests,
            'highlightId' => $highlightId ?? 0,
        ])
    @endif
</div>
@endsection
