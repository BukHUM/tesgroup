<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\UserMfaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class MfaChallengeController extends Controller
{
    public function show(Request $request)
    {
        if (Auth::check()) {
            return redirect()->intended(Auth::user()->defaultWebHome());
        }

        $userId = (int) $request->session()->get(UserMfaService::PENDING_USER_KEY, 0);
        if ($userId < 1) {
            return redirect()->route('login')->with('error', 'เข้าสู่ระบบใหม่');
        }

        return view('auth.mfa-challenge');
    }

    public function verify(Request $request, UserMfaService $mfa)
    {
        $userId = (int) $request->session()->get(UserMfaService::PENDING_USER_KEY, 0);
        $user = $userId > 0 ? User::query()->find($userId) : null;
        if ($user === null || ! $user->hasMfaEnabled()) {
            $request->session()->forget([
                UserMfaService::PENDING_USER_KEY,
                UserMfaService::PENDING_REMEMBER_KEY,
            ]);

            return redirect()->route('login')->with('error', 'เข้าสู่ระบบใหม่');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ], [
            'code.required' => 'กรอกรหัสจากแอป หรือรหัสกู้คืน',
        ]);

        if (! $mfa->verifyLoginCode($user, $validated['code'])) {
            throw ValidationException::withMessages([
                'code' => 'รหัสไม่ถูกต้อง',
            ]);
        }

        $remember = (bool) $request->session()->get(UserMfaService::PENDING_REMEMBER_KEY, false);
        $request->session()->forget([
            UserMfaService::PENDING_USER_KEY,
            UserMfaService::PENDING_REMEMBER_KEY,
        ]);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $this->storeLegacySession($user);
        AuditLog::logLogin($user->id, 'เข้าสู่ระบบสำเร็จ (MFA)');

        return redirect()->intended($user->defaultWebHome());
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
