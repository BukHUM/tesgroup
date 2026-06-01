@extends('layouts.portal')

@section('title', 'เข้าสู่ระบบ')

@section('content')
<div class="overflow-hidden rounded-xl bg-white shadow-sm border border-gray-200">
    <div class="bg-blue-800 px-5 py-4 text-white">
        <h1 class="text-lg font-semibold">พอร์ทัลลูกค้า TES</h1>
        <p class="mt-1 text-sm text-blue-100">ดูสัญญาและรายการเก็บขนของโรงพยาบาล</p>
    </div>
    <div class="p-5">
        @if($lineConfigured)
            <div id="portal-line-login-pending" class="py-6 text-center">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-[#06C755]/10">
                    <i class="fab fa-line text-3xl text-[#06C755]"></i>
                </div>
                <p class="text-sm font-medium text-gray-800">กำลังเข้าสู่ระบบด้วย LINE</p>
                <p class="mt-1 text-xs text-gray-500">กรุณารอสักครู่…</p>
                <div class="mx-auto mt-4 h-8 w-8 animate-spin rounded-full border-2 border-gray-200 border-t-[#06C755]"></div>
            </div>
            <a href="{{ route('portal.auth.line.redirect') }}"
               id="portal-line-login-btn"
               class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#06C755] px-4 py-3.5 text-sm font-semibold text-white shadow-sm hover:bg-[#05b34c] hidden">
                <i class="fab fa-line text-xl"></i>
                เข้าสู่ระบบด้วย LINE
            </a>
        @else
            <div class="rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-900">
                <p class="font-medium">ยังไม่ตั้งค่า LINE Login</p>
                <p class="mt-1 text-xs">ผู้ดูแลระบบ: ตั้งที่ <strong>ตั้งค่าระบบ → การแจ้งเตือน → LINE OA</strong> (ส่วนพอร์ทัลลูกค้า)</p>
            </div>
        @endif

        @if($devLogin)
            <form method="POST" action="{{ route('portal.auth.dev') }}" class="mt-6 space-y-2 rounded-lg border border-dashed border-gray-300 bg-gray-50 p-3">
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
@if($lineConfigured)
<script>
(function () {
    const oauthUrl = @json(route('portal.auth.line.redirect'));
    const liffPostUrl = @json(route('portal.auth.line.liff'));
    const liffId = @json($liffId);
    const pending = document.getElementById('portal-line-login-pending');
    const fallbackBtn = document.getElementById('portal-line-login-btn');

    function showFallback() {
        if (pending) pending.classList.add('hidden');
        if (fallbackBtn) fallbackBtn.classList.remove('hidden');
    }

    function submitLiffToken(idToken) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = liffPostUrl;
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
    }

    function goOAuth() {
        window.location.href = oauthUrl;
    }

    async function startLineLogin() {
        if (!liffId) {
            goOAuth();
            return;
        }

        try {
            const s = document.createElement('script');
            s.src = 'https://static.line-scdn.net/liff/edge/2/sdk.js';
            s.onload = async function () {
                try {
                    await liff.init({ liffId });
                    if (!liff.isLoggedIn()) {
                        liff.login({ redirectUri: window.location.href.split('?')[0] });
                        return;
                    }
                    const idToken = liff.getIDToken();
                    if (idToken) {
                        submitLiffToken(idToken);
                        return;
                    }
                    goOAuth();
                } catch (e) {
                    console.warn('LIFF failed, fallback OAuth', e);
                    goOAuth();
                }
            };
            s.onerror = function () { goOAuth(); };
            document.head.appendChild(s);
        } catch (e) {
            goOAuth();
        }
    }

    if (new URLSearchParams(window.location.search).get('manual') === '1') {
        showFallback();
    } else {
        startLineLogin();
        setTimeout(showFallback, 8000);
    }
})();
</script>
@endif
@endpush
