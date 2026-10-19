<?php

namespace App\Http\Controllers\Auth;

use App\Actions\RecordLoginFailure;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\LoginLockoutService;
use App\Services\UserMfaService;
use App\Support\MfaPolicy;
use App\Support\ThaiDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    private const GENERIC_AUTH_ERROR = 'รหัสพนักงานหรือรหัสผ่านไม่ถูกต้อง';

    /**
     * Show the login form.
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->intended(Auth::user()->defaultWebHome());
        }

        return view('welcome');
    }

    /**
     * Handle a login request to the application.
     */
    public function login(LoginRequest $request, LoginLockoutService $lockout, MfaPolicy $mfaPolicy)
    {
        $remember = $request->remember();
        $identifier = $request->loginIdentifier();
        $ip = $request->ip();

        try {
            $lockout->ensureNotLocked($identifier, $ip);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput($request->only('email', 'remember'));
        }

        $user = User::findActiveByLoginIdentifier($identifier);

        if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
            app(RecordLoginFailure::class)->handle(
                $identifier,
                $user ? 'รหัสผ่านไม่ถูกต้อง' : 'ไม่พบผู้ใช้หรือบัญชีถูกปิดใช้งาน'
            );
            $lockout->hitFailure($identifier, $ip);

            return back()->withErrors([
                'email' => self::GENERIC_AUTH_ERROR,
            ])->withInput($request->only('email', 'remember'));
        }

        if (! $user->canLoginWeb()) {
            app(RecordLoginFailure::class)->handle($identifier, 'ไม่ได้รับอนุญาตเข้าใช้งานผ่านเว็บ');
            $lockout->hitFailure($identifier, $ip);

            return back()->withErrors([
                'email' => 'บัญชีนี้ไม่ได้รับอนุญาตให้เข้าสู่ระบบผ่านเว็บ ตามบทบาทที่กำหนด',
            ])->withInput($request->only('email', 'remember'));
        }

        $lockout->clear($identifier, $ip);

        if ($user->hasMfaEnabled()) {
            $request->session()->put([
                UserMfaService::PENDING_USER_KEY => $user->id,
                UserMfaService::PENDING_REMEMBER_KEY => $remember,
            ]);

            return redirect()->route('mfa.challenge');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $this->storeLegacySession($user);
        AuditLog::logLogin($user->id, 'เข้าสู่ระบบสำเร็จ');

        $redirect = redirect()->intended($user->defaultWebHome());
        if ($mfaPolicy->shouldNudge($user)) {
            $ends = $mfaPolicy->graceEndsAt();
            $until = $ends ? ThaiDate::short($ends) : '';
            $redirect->with(
                'warning',
                'บัญชีนี้ควรเปิดยืนยันตัวตนสองขั้นตอน'
                .($until !== '' ? ' ภายใน '.$until : '')
                .' — ไปที่เมนูผู้ใช้ → ความปลอดภัยบัญชี'
            );
        }

        return $redirect;
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            AuditLog::logLogout($user->id, 'ออกจากระบบ');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'ออกจากระบบสำเร็จ');
    }

    private function storeLegacySession(User $user): void
    {
        session([
            'user_id' => $user->id,
            'user_name' => $user->display_name,
            'user_uname' => $user->uname,
            'user_email' => $user->email,
            'user_phone' => $user->phone,
            'user_code' => $user->user_code,
            'user_level' => $user->user_level,
            'user_level_text' => $user->user_level >= 3 ? 'ผู้ดูแลระบบ' :
                                ($user->user_level >= 2 ? 'ผู้จัดการ' :
                                ($user->user_level >= 1 ? 'เจ้าหน้าที่' : 'ผู้ใช้')),
        ]);
    }
}
