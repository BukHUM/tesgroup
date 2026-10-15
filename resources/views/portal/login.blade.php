@extends('layouts.portal')

@section('title', 'เข้าสู่ระบบ')
@section('body_class', 'tes-portal-login-page')

@section('content')
<div class="tes-portal-auth-card tes-portal-auth-card--login">
    <div class="tes-portal-auth-card__head">
        <img src="{{ asset('logo-removebg-preview.png') }}" alt="TES Group" width="112" height="46">
        <p class="tes-portal-login-kicker">สำหรับโรงพยาบาลคู่สัญญา</p>
        <h1 class="tes-portal-login-title">พอร์ทัลลูกค้า</h1>
        <p class="tes-portal-login-subtitle">ดูสัญญาและรายการเก็บขนของโรงพยาบาล</p>
    </div>
    <div class="tes-portal-auth-card__body">
        <ul class="tes-portal-login-features" aria-label="สิ่งที่ทำได้ในพอร์ทัล">
            <li>
                <span class="tes-portal-login-features__icon" aria-hidden="true"><i class="fas fa-file-contract"></i></span>
                <span>ดูสัญญาและยอดค้างชำระ</span>
            </li>
            <li>
                <span class="tes-portal-login-features__icon" aria-hidden="true"><i class="fas fa-truck-medical"></i></span>
                <span>ติดตามงานเก็บขนและสถานะรถ</span>
            </li>
            <li>
                <span class="tes-portal-login-features__icon" aria-hidden="true"><i class="fas fa-circle-check"></i></span>
                <span>ยืนยันรายการและดูสถิติรายเดือน</span>
            </li>
        </ul>

        @if($lineConfigured)
            <button type="button" id="portal-line-login-btn" class="portal-btn portal-btn--line portal-btn--block tes-portal-login-btn">
                <i class="fab fa-line text-xl"></i>
                <span id="portal-line-login-label">เข้าสู่ระบบด้วย LINE</span>
            </button>
            <p class="tes-portal-login-hint">กดปุ่มแล้วระบบจะเปิด LINE ให้ยืนยันตัวตน</p>
        @else
            <div class="portal-alert portal-alert--warning mb-0">
                <i class="fas fa-triangle-exclamation shrink-0"></i>
                <div class="text-xs">
                    <p class="font-medium">ยังไม่ตั้งค่า LINE Login</p>
                    <p class="mt-1">ผู้ดูแล: <strong>ตั้งค่าระบบ → การแจ้งเตือน → LINE OA</strong> (ส่วนพอร์ทัล)</p>
                </div>
            </div>
        @endif

        @if($devLogin)
            <form method="POST" action="{{ route('portal.auth.dev') }}" class="mt-6 space-y-2 rounded-lg border border-dashed border-gray-300 bg-gray-50 p-3">
                @csrf
                <p class="text-xs font-medium text-gray-500">Dev login (local)</p>
                <input type="text" name="line_user_id" placeholder="Uxxxxxxxx" required class="portal-input font-mono">
                <button type="submit" class="portal-btn portal-btn--secondary portal-btn--block text-xs">Dev LINE login</button>
            </form>
        @endif
    </div>
    <p class="tes-portal-auth-card__foot">
        การเข้าสู่ระบบถือว่าท่านยอมรับ
        <a href="{{ route('portal.pdpa.policy') }}" class="text-primary-600 hover:underline">นโยบายความเป็นส่วนตัว (PDPA)</a>
    </p>
</div>
@endsection

@push('scripts')
@if($lineConfigured)
@if($liffId)
<x-csp-script src="https://static.line-scdn.net/liff/edge/2/sdk.js" />
@endif
<x-csp-script>
(function () {
    const btn = document.getElementById('portal-line-login-btn');
    const label = document.getElementById('portal-line-login-label');
    const oauthUrl = @json(route('portal.auth.line.redirect'));
    const liffPostUrl = @json(route('portal.auth.line.liff'));
    const liffId = @json($liffId);
    if (!btn) return;
    function setLoading(loading) {
        btn.disabled = loading;
        if (label) label.textContent = loading ? 'กำลังเปิด LINE…' : 'เข้าสู่ระบบด้วย LINE';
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
    async function startLineLogin() {
        setLoading(true);
        if (liffId && typeof liff !== 'undefined') {
            try {
                await liff.init({ liffId });
                if (!liff.isLoggedIn()) {
                    liff.login({ redirectUri: window.location.href.split('?')[0] });
                    return;
                }
                const idToken = liff.getIDToken();
                if (idToken) { submitLiffToken(idToken); return; }
            } catch (e) { console.warn('LIFF failed', e); }
        }
        window.location.href = oauthUrl;
    }
    btn.addEventListener('click', startLineLogin);
    if (liffId && typeof liff !== 'undefined') {
        liff.init({ liffId }).then(function () {
            if (!liff.isLoggedIn()) return;
            const idToken = liff.getIDToken();
            if (idToken) { setLoading(true); submitLiffToken(idToken); }
        }).catch(function () {});
    }
})();
</x-csp-script>
@endif
@endpush
