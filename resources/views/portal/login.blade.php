@extends('layouts.portal')

@section('title', 'เข้าสู่ระบบ')

@section('content')
<div class="overflow-hidden rounded-xl bg-white shadow-sm border border-gray-200">
    <div class="bg-blue-800 px-5 py-4 text-white">
        <h1 class="text-lg font-semibold">พอร์ทัลลูกค้า TES</h1>
        <p class="mt-1 text-sm text-blue-100">ดูสัญญาและรายการเก็บขนของโรงพยาบาล</p>
    </div>
    <div class="space-y-6 p-5">
        @if($lineConfigured)
            <div class="space-y-3">
                <p class="text-sm font-medium text-gray-700">เข้าสู่ระบบด้วย LINE</p>
                @if($liffId)
                    <button type="button" id="btn-liff-login"
                            class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#06C755] px-4 py-3 text-sm font-medium text-white hover:bg-[#05b34c]">
                        <i class="fab fa-line text-lg"></i>
                        เข้าผ่านแอป LINE
                    </button>
                @endif
                <a href="{{ route('portal.auth.line.redirect') }}"
                   class="flex w-full items-center justify-center gap-2 rounded-lg border border-[#06C755] bg-white px-4 py-3 text-sm font-medium text-[#06C755] hover:bg-green-50">
                    <i class="fas fa-external-link-alt"></i>
                    เข้าผ่านเบราว์เซอร์ (OAuth)
                </a>
            </div>
            <div class="relative">
                <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-200"></div></div>
                <div class="relative flex justify-center text-xs"><span class="bg-white px-2 text-gray-500">หรือ</span></div>
            </div>
        @else
            <p class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-sm text-amber-900">
                ยังไม่ตั้งค่า LINE Login — ใช้บัญชีอีเมลที่ Admin อนุมัติ หรือตั้งที่
                <strong>ตั้งค่าระบบ → การแจ้งเตือน → LINE OA</strong> (ส่วนพอร์ทัลลูกค้า)
            </p>
        @endif

        <form method="POST" action="{{ route('portal.auth.web') }}" class="space-y-3">
            @csrf
            <p class="text-sm font-medium text-gray-700">เข้าสู่ระบบด้วยอีเมล (ทีมหลังบ้าน)</p>
            <div>
                <label class="mb-1 block text-xs text-gray-600">อีเมล</label>
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>
            <div>
                <label class="mb-1 block text-xs text-gray-600">รหัสผ่าน</label>
                <input type="password" name="password" required autocomplete="current-password"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            </div>
            <button type="submit"
                    class="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-800">
                เข้าสู่ระบบ
            </button>
        </form>

        @if($devLogin)
            <form method="POST" action="{{ route('portal.auth.dev') }}" class="mt-4 space-y-2 rounded-lg border border-dashed border-gray-300 bg-gray-50 p-3">
                @csrf
                <p class="text-xs font-medium text-gray-500">Dev login (local)</p>
                <input type="text" name="line_user_id" placeholder="Uxxxxxxxx" required
                       class="w-full rounded border border-gray-300 px-2 py-1 text-sm font-mono">
                <button type="submit" class="w-full rounded bg-gray-700 py-1.5 text-xs text-white">Dev LINE login</button>
            </form>
        @endif
    </div>
    <p class="border-t border-gray-100 px-5 py-3 text-center text-xs text-gray-500">
        การเข้าสู่ระบบถือว่าท่านยอมรับ
        <a href="{{ route('portal.pdpa.policy') }}" class="text-blue-700 hover:underline">นโยบายความเป็นส่วนตัว (PDPA)</a>
    </p>
</div>
@endsection

@push('scripts')
@if($liffId)
<script src="https://static.line-scdn.net/liff/edge/2/sdk.js"></script>
<script>
(function () {
    const liffId = @json($liffId);
    const btn = document.getElementById('btn-liff-login');
    if (!btn || !liffId) return;

    btn.addEventListener('click', async function () {
        btn.disabled = true;
        btn.textContent = 'กำลังเชื่อมต่อ LINE...';
        try {
            await liff.init({ liffId });
            if (!liff.isLoggedIn()) {
                liff.login({ redirectUri: window.location.href });
                return;
            }
            const idToken = liff.getIDToken();
            if (!idToken) {
                alert('ไม่ได้รับ ID token จาก LINE');
                return;
            }
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = @json(route('portal.auth.line.liff'));
            const csrf = document.querySelector('meta[name="csrf-token"]');
            if (csrf) {
                const t = document.createElement('input');
                t.type = 'hidden';
                t.name = '_token';
                t.value = csrf.content;
                form.appendChild(t);
            }
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'id_token';
            inp.value = idToken;
            form.appendChild(inp);
            document.body.appendChild(form);
            form.submit();
        } catch (e) {
            console.error(e);
            alert('เปิด LIFF ไม่สำเร็จ — ลองใช้ปุ่ม OAuth แทน');
            btn.disabled = false;
            btn.innerHTML = '<i class="fab fa-line text-lg"></i> เข้าผ่านแอป LINE';
        }
    });
})();
</script>
@endif
@endpush
