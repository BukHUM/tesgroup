<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Portal\PortalAuthService;
use App\Support\PortalMessages;
use App\Support\PortalRedirects;
use App\Support\PortalSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalAuthController extends Controller
{
    public function __construct(
        private readonly PortalAuthService $auth,
    ) {}

    public function showLogin(Request $request): View|RedirectResponse
    {
        if (PortalSession::isAuthenticated()) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.login', [
            'lineConfigured' => $this->auth->lineLogin()->isConfigured(),
            'liffId' => $this->auth->lineLogin()->liffId(),
            'devLogin' => config('portal.dev_login') && config('app.debug'),
        ]);
    }

    public function redirectLine(Request $request): RedirectResponse
    {
        if (! $this->auth->lineLogin()->isConfigured()) {
            return redirect()->route('portal.login')
                ->with('error', 'ยังไม่ได้ตั้งค่า LINE Login — ไปที่ ตั้งค่าระบบ → การแจ้งเตือน → แท็บ LINE OA (ส่วนพอร์ทัลลูกค้า)');
        }

        $state = $this->auth->lineLogin()->generateState();
        session(['portal.oauth_state' => $state]);

        return redirect()->away($this->auth->lineLogin()->authorizeUrl($state));
    }

    public function callbackLine(Request $request): RedirectResponse
    {
        $expectedState = session('portal.oauth_state');
        session()->forget('portal.oauth_state');

        if (! $expectedState || $request->input('state') !== $expectedState) {
            return redirect()->route('portal.login')->with('error', PortalMessages::oauthSessionInterrupted());
        }

        if ($request->filled('error')) {
            return redirect()->route('portal.login')->with('error', 'ยกเลิกการเข้าสู่ระบบ LINE');
        }

        $code = (string) $request->input('code', '');
        if ($code === '') {
            return redirect()->route('portal.login')->with('error', 'ไม่ได้รับรหัสจาก LINE');
        }

        $profile = $this->auth->lineLogin()->exchangeCode($code);
        if (! $profile || empty($profile['line_user_id'])) {
            return redirect()->route('portal.login')->with('error', 'ไม่สามารถยืนยันตัวตน LINE ได้');
        }

        if (! $this->auth->loginLine($profile)) {
            return PortalRedirects::loginNoHospitalAccess();
        }

        return $this->afterLogin();
    }

    public function loginLiff(Request $request): RedirectResponse
    {
        $request->validate([
            'id_token' => 'required|string',
        ]);

        $profile = $this->auth->lineLogin()->verifyIdToken($request->input('id_token'));
        if (! $profile || empty($profile['line_user_id'])) {
            return redirect()->route('portal.login')->with('error', 'ไม่สามารถยืนยัน LIFF token ได้');
        }

        if (! $this->auth->loginLine($profile)) {
            return PortalRedirects::loginNoHospitalAccess();
        }

        return $this->afterLogin();
    }

    public function loginWeb(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email|max:120',
            'password' => 'required|string|max:255',
        ]);

        if (! $this->auth->loginWeb($request->input('email'), $request->input('password'))) {
            return back()
                ->withInput($request->only('email'))
                ->with('error', 'อีเมลหรือรหัสผ่านไม่ถูกต้อง หรือยังไม่ได้รับสิทธิ์จากผู้ดูแลระบบ');
        }

        return $this->afterLogin();
    }

    public function devLogin(Request $request): RedirectResponse
    {
        if (! config('portal.dev_login') || ! config('app.debug')) {
            abort(404);
        }

        $request->validate([
            'line_user_id' => ['required', 'string', 'regex:/^U[a-zA-Z0-9]+$/', 'max:64'],
        ]);

        if (! $this->auth->loginLine([
            'line_user_id' => $request->input('line_user_id'),
            'display_name' => 'Dev',
        ])) {
            return PortalRedirects::loginNoHospitalAccess();
        }

        return $this->afterLogin();
    }

    public function denied(): RedirectResponse
    {
        return PortalRedirects::loginNoHospitalAccess();
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->auth->logout();

        return redirect()->route('portal.login');
    }

    private function afterLogin(): RedirectResponse
    {
        if ($this->auth->applyRememberedHospital()) {
            return redirect()->route('portal.dashboard');
        }

        if (count(PortalSession::allowedHospitalIds()) > 1) {
            return redirect()->route('portal.hospitals.select');
        }

        return redirect()->route('portal.dashboard');
    }
}
