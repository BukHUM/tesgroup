<?php

namespace App\Filament\Pages\Auth;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuditLogRecorder;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    /**
     * @var view-string
     */
    protected static string $view = 'filament.pages.auth.login';

    public function getTitle(): string | Htmlable
    {
        return 'เข้าสู่ระบบ — TES Corporate CMS';
    }

    public function getHeading(): string | Htmlable
    {
        return new HtmlString(
            '<div class="space-y-1 text-center">'
            .'<p class="text-xs font-medium uppercase tracking-widest text-gray-500">Energy for Environment</p>'
            .'<p class="text-xl font-semibold text-gray-900">Corporate CMS</p>'
            .'<p class="text-sm font-normal text-gray-600">ใช้บัญชีเดียวกับระบบ WTMS</p>'
            .'</div>'
        );
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $identifier = trim((string) ($data['login'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $remember = (bool) ($data['remember'] ?? false);

        $user = User::findActiveByLoginIdentifier($identifier);

        if (! $user) {
            AuditLogRecorder::recordLoginFailed($identifier, 'CMS: ไม่พบผู้ใช้หรือบัญชีถูกปิดใช้งาน');
            $this->throwFailureValidationException();
        }

        if (! Hash::check($password, $user->password)) {
            AuditLogRecorder::recordLoginFailed($identifier, 'CMS: รหัสผ่านไม่ถูกต้อง');
            $this->throwFailureValidationException();
        }

        if (! $user->canLoginWeb()) {
            AuditLogRecorder::recordLoginFailed($identifier, 'CMS: ไม่ได้รับอนุญาตเข้าใช้งานผ่านเว็บ');
            throw ValidationException::withMessages([
                'data.login' => 'บัญชีนี้ไม่ได้รับอนุญาตให้เข้าสู่ระบบผ่านเว็บ ตามบทบาทที่กำหนด',
            ]);
        }

        if (
            ($user instanceof FilamentUser) &&
            (! $user->canAccessPanel(Filament::getCurrentPanel()))
        ) {
            AuditLogRecorder::recordLoginFailed($identifier, 'CMS: ไม่มีสิทธิ์ cms_access');
            throw ValidationException::withMessages([
                'data.login' => 'บัญชีนี้ไม่มีสิทธิ์เข้า Corporate CMS (ต้องการสิทธิ์ cms_access)',
            ]);
        }

        Filament::auth()->login($user, $remember);
        session()->regenerate();

        session([
            'user_id' => $user->id,
            'user_name' => $user->display_name,
            'user_uname' => $user->uname,
            'user_email' => $user->email,
            'user_phone' => $user->phone,
            'user_code' => $user->user_code,
            'user_level' => $user->user_level,
        ]);

        AuditLog::logLogin($user->id, 'เข้าสู่ระบบ Corporate CMS สำเร็จ');

        return app(LoginResponse::class);
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.login' => 'รหัสพนักงาน/อีเมล หรือรหัสผ่านไม่ถูกต้อง',
        ]);
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('login')
            ->label('รหัสพนักงาน หรือ อีเมล')
            ->placeholder('กรอกรหัสพนักงาน หรือ อีเมล')
            ->required()
            ->autocomplete('username')
            ->autofocus()
            ->extraInputAttributes([
                'tabindex' => 1,
                'autocapitalize' => 'none',
                'spellcheck' => 'false',
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'email' => $data['login'] ?? '',
            'password' => $data['password'] ?? '',
        ];
    }
}
