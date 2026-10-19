<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\UserMfaService;
use App\Support\MfaPolicy;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class TwoFactorController extends Controller
{
    public function show(Request $request, UserMfaService $mfa, MfaPolicy $policy)
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        return view('auth.two-factor', [
            'user' => $user,
            'enabled' => $user->hasMfaEnabled(),
            'enrollment' => $user->hasMfaEnabled() ? null : $mfa->pendingEnrollment($user),
            'recoveryCodes' => $request->session()->pull('mfa.recovery_codes_plain'),
            'mustSetup' => $policy->mustCompleteSetup($user),
            'shouldNudge' => $policy->shouldNudge($user),
            'graceEndsAt' => $policy->graceEndsAt(),
            'enforceMode' => $policy->enforceMode(),
        ]);
    }

    public function start(Request $request, UserMfaService $mfa)
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        if ($user->hasMfaEnabled()) {
            return redirect()->route('two-factor.show')->with('error', 'เปิดยืนยันตัวตนสองขั้นตอนอยู่แล้ว');
        }

        $mfa->beginEnrollment($user);

        return redirect()->route('two-factor.show');
    }

    public function confirm(Request $request, UserMfaService $mfa)
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:12'],
        ], [
            'code.required' => 'กรอกรหัส 6 หลักจากแอป',
        ]);

        $codes = $mfa->confirmEnrollment($user, $validated['code']);
        $request->session()->flash('mfa.recovery_codes_plain', $codes);

        return redirect()
            ->route('two-factor.show')
            ->with('success', 'เปิดยืนยันตัวตนสองขั้นตอนแล้ว — เก็บรหัสกู้คืนไว้ในที่ปลอดภัย');
    }

    public function disable(Request $request, UserMfaService $mfa, MfaPolicy $policy)
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        if ($policy->appliesTo($user) && ! $policy->isWithinGrace()) {
            throw ValidationException::withMessages([
                'password' => 'ระบบบังคับใช้ MFA อยู่ — ปิดไม่ได้จนกว่าผู้ดูแลจะปิดการบังคับ',
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'กรอกรหัสผ่านเพื่อยืนยัน',
        ]);

        $mfa->disable($user, $validated['password']);

        return redirect()->route('two-factor.show')->with('success', 'ปิดยืนยันตัวตนสองขั้นตอนแล้ว');
    }

    public function regenerateRecovery(Request $request, UserMfaService $mfa)
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'กรอกรหัสผ่านเพื่อยืนยัน',
        ]);

        $codes = $mfa->regenerateRecoveryCodes($user, $validated['password']);
        $request->session()->flash('mfa.recovery_codes_plain', $codes);

        return redirect()
            ->route('two-factor.show')
            ->with('success', 'สร้างรหัสกู้คืนชุดใหม่แล้ว — ชุดเก่าใช้ไม่ได้');
    }
}
