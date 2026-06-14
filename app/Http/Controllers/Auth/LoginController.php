<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\AuditLog;
use App\Support\AuditLogRecorder;
use App\Support\UserIdentifierNormalizer;

class LoginController extends Controller
{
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
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string|min:6',
        ], [
            'email.required' => 'กรุณากรอกอีเมลหรือชื่อผู้ใช้',
            'password.required' => 'กรุณากรอกรหัสผ่าน',
            'password.min' => 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');
        $identifier = trim((string) $credentials['email']);
        $unameLookup = UserIdentifierNormalizer::uname($identifier);

        // ค้นหาผู้ใช้ในฐานข้อมูล (รองรับทั้ง email และ uname)
        $user = User::where(function ($query) use ($identifier, $unameLookup) {
            $query->where('email', $identifier)
                ->orWhere('uname', $unameLookup);
        })
                   ->where('inactive', 0)
                   ->first();

        if (! $user) {
            AuditLogRecorder::recordLoginFailed($identifier, 'ไม่พบผู้ใช้หรือบัญชีถูกปิดใช้งาน');

            return back()->withErrors([
                'email' => 'ไม่พบผู้ใช้ในระบบหรือบัญชีถูกปิดใช้งาน',
            ])->withInput($request->only('email', 'remember'));
        }

        // ตรวจสอบรหัสผ่าน
        if (! Hash::check($credentials['password'], $user->password)) {
            AuditLogRecorder::recordLoginFailed($identifier, 'รหัสผ่านไม่ถูกต้อง');

            return back()->withErrors([
                'password' => 'รหัสผ่านไม่ถูกต้อง',
            ])->withInput($request->only('email', 'remember'));
        }

        if (! $user->canLoginWeb()) {
            AuditLogRecorder::recordLoginFailed($identifier, 'ไม่ได้รับอนุญาตเข้าใช้งานผ่านเว็บ');

            return back()->withErrors([
                'email' => 'บัญชีนี้ไม่ได้รับอนุญาตให้เข้าสู่ระบบผ่านเว็บ ตามบทบาทที่กำหนด',
            ])->withInput($request->only('email', 'remember'));
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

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

        AuditLog::logLogin($user->id, 'เข้าสู่ระบบสำเร็จ');

        return redirect()->intended($user->defaultWebHome());
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        
        // บันทึก audit log สำหรับการ logout
        if ($user) {
            AuditLog::logLogout($user->id, 'ออกจากระบบ');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'ออกจากระบบสำเร็จ');
    }
}
