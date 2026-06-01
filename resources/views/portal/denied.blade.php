@extends('layouts.portal')

@section('title', 'ไม่มีสิทธิ์เข้าถึง')

@section('content')
<div class="tes-portal-auth-card">
    <div class="tes-portal-auth-card__body text-center py-8">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-red-100 text-red-600">
            <i class="fas fa-user-lock text-2xl"></i>
        </div>
        <h1 class="text-lg font-semibold text-gray-900">ยังไม่มีสิทธิ์เข้าพอร์ทัล</h1>
        <p class="mt-2 text-sm text-gray-600 leading-relaxed">
            บัญชี LINE ของคุณยังไม่ได้รับการผูกกับโรงพยาบาลในระบบ<br>
            กรุณาติดต่อเจ้าหน้าที่ TES หรือให้ Admin ผูก LINE ที่หน้าแก้ไขโรงพยาบาล
        </p>
        <a href="{{ route('portal.login') }}" class="portal-btn portal-btn--primary mt-6">กลับหน้าเข้าสู่ระบบ</a>
    </div>
</div>
@endsection
