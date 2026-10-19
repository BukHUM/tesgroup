<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use App\Services\AppSettingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only security posture for settings/security status tab.
 *
 * @phpstan-type SecurityCheck array{key: string, label: string, status: 'pass'|'warn'|'fail'|'info', detail: string, settings_panel: ?string}
 */
final class SecurityStatusReport
{
    public function __construct(
        private readonly AppSettingService $settings,
    ) {}

    /**
     * @return array{
     *     checks: list<SecurityCheck>,
     *     kpis: array{pass: int, warn: int, fail: int, info: int, login_failed_24h: int, account_locked_24h: int},
     *     charts: array{status_counts: array{pass: int, warn: int, fail: int, info: int}, login_events_14d: list<array{date: string, label: string, login_failed: int, account_locked: int}>},
     *     settings: array{max_login_attempts: int, lockout_minutes: int, session_timeout_minutes: int, login_notifications: bool, mfa_enforce_mode: string, mfa_grace_days: int}
     * }
     */
    public function build(): array
    {
        SecuritySettings::warmUp($this->settings);
        $policy = app(MfaPolicy::class);

        $checks = $this->checks($policy);
        $kpis = [
            'pass' => 0,
            'warn' => 0,
            'fail' => 0,
            'info' => 0,
            'login_failed_24h' => 0,
            'account_locked_24h' => 0,
        ];
        foreach ($checks as $check) {
            $kpis[$check['status']]++;
        }

        $events24h = $this->countActionsSince(['login_failed', 'account_locked'], now()->subDay());
        $kpis['login_failed_24h'] = $events24h['login_failed'] ?? 0;
        $kpis['account_locked_24h'] = $events24h['account_locked'] ?? 0;

        return [
            'checks' => $checks,
            'kpis' => $kpis,
            'charts' => [
                'status_counts' => [
                    'pass' => $kpis['pass'],
                    'warn' => $kpis['warn'],
                    'fail' => $kpis['fail'],
                    'info' => $kpis['info'],
                ],
                'login_events_14d' => $this->loginEventsLastDays(14),
            ],
            'settings' => [
                'max_login_attempts' => SecuritySettings::maxLoginAttempts($this->settings),
                'lockout_minutes' => SecuritySettings::lockoutMinutes($this->settings),
                'session_timeout_minutes' => SecuritySettings::sessionTimeoutMinutes($this->settings),
                'login_notifications' => SecuritySettings::loginNotificationsEnabled($this->settings),
                'mfa_enforce_mode' => $policy->enforceMode(),
                'mfa_grace_days' => $policy->graceDays(),
            ],
        ];
    }

    /**
     * @return list<SecurityCheck>
     */
    private function checks(MfaPolicy $policy): array
    {
        $env = (string) config('app.env');
        $debug = (bool) config('app.debug');
        $csp = strtolower((string) config('security.csp_mode', 'report-only'));
        $encrypt = (bool) config('session.encrypt');
        $secure = (bool) config('session.secure');
        $hasLoginLimiter = RateLimiter::limiter('login') !== null;
        $lockoutConfigured = SchemaCache::hasTable('tb_app_settings');

        $checks = [];

        $checks[] = [
            'key' => 'app_env',
            'label' => 'สภาพแวดล้อมระบบ (APP_ENV)',
            'status' => $env === 'production' ? 'pass' : ($env === 'local' ? 'info' : 'warn'),
            'detail' => $env === 'production'
                ? 'ใช้งานจริง (production)'
                : 'ตอนนี้เป็น '.$env.' — บนเซิร์ฟเวอร์จริงควรเป็น production',
            'settings_panel' => null,
        ];

        if ($env === 'production') {
            $checks[] = [
                'key' => 'app_debug',
                'label' => 'ปิดโหมดดีบักบนเซิร์ฟเวอร์จริง',
                'status' => $debug ? 'fail' : 'pass',
                'detail' => $debug ? 'APP_DEBUG ยังเปิดอยู่ — ต้องปิดบนเซิร์ฟเวอร์จริง' : 'ปิด APP_DEBUG แล้ว',
                'settings_panel' => null,
            ];
        } else {
            $checks[] = [
                'key' => 'app_debug',
                'label' => 'โหมดดีบัก',
                'status' => 'info',
                'detail' => $debug ? 'เปิดอยู่ (เหมาะกับเครื่องพัฒนา)' : 'ปิดอยู่',
                'settings_panel' => null,
            ];
        }

        $cspStatus = match ($csp) {
            'enforce' => 'pass',
            'report-only' => 'pass',
            'off' => 'warn',
            default => 'warn',
        };
        $checks[] = [
            'key' => 'csp_mode',
            'label' => 'Content-Security-Policy (CSP)',
            'status' => $cspStatus,
            'detail' => match ($csp) {
                'enforce' => 'บังคับใช้แล้ว (enforce)',
                'report-only' => 'รายงานอย่างเดียว (report-only) — ใช้ไล่ปัญหาได้ก่อนบังคับเต็มที่',
                'off' => 'ปิดอยู่ — ควรเปิดอย่างน้อยแบบรายงานอย่างเดียว',
                default => $csp,
            },
            'settings_panel' => null,
        ];

        if ($env === 'production') {
            $checks[] = [
                'key' => 'session_encrypt',
                'label' => 'เข้ารหัสข้อมูลที่ค้างอยู่ในระบบ',
                'status' => $encrypt ? 'pass' : 'fail',
                'detail' => $encrypt ? 'เปิด SESSION_ENCRYPT แล้ว' : 'ควรตั้ง SESSION_ENCRYPT=true บนเซิร์ฟเวอร์จริง',
                'settings_panel' => null,
            ];
            $checks[] = [
                'key' => 'session_secure',
                'label' => 'คุกกี้ใช้ได้เฉพาะ HTTPS',
                'status' => $secure ? 'pass' : 'fail',
                'detail' => $secure ? 'เปิด SESSION_SECURE_COOKIE แล้ว' : 'ควรตั้ง SESSION_SECURE_COOKIE=true เมื่อใช้ HTTPS',
                'settings_panel' => null,
            ];
        } else {
            $checks[] = [
                'key' => 'session_encrypt',
                'label' => 'เข้ารหัสข้อมูลที่ค้างอยู่ในระบบ',
                'status' => $encrypt ? 'pass' : 'info',
                'detail' => $encrypt ? 'เปิดแล้ว' : 'ยังปิด — เปิดบนเซิร์ฟเวอร์จริง',
                'settings_panel' => null,
            ];
            $checks[] = [
                'key' => 'session_secure',
                'label' => 'คุกกี้ใช้ได้เฉพาะ HTTPS',
                'status' => $secure ? 'pass' : 'info',
                'detail' => $secure ? 'เปิดแล้ว' : 'ยังปิด — ปกติบนเครื่องพัฒนาที่ใช้ HTTP',
                'settings_panel' => null,
            ];
        }

        $checks[] = [
            'key' => 'login_throttle',
            'label' => 'จำกัดความถี่การล็อกอิน',
            'status' => $hasLoginLimiter ? 'pass' : 'fail',
            'detail' => $hasLoginLimiter ? 'มีตัวจำกัดความถี่แล้ว' : 'ยังไม่มีตัวจำกัดความถี่การล็อกอิน',
            'settings_panel' => null,
        ];

        $checks[] = [
            'key' => 'lockout_settings',
            'label' => 'พักบัญชีเมื่อรหัสผิดหลายครั้ง',
            'status' => $lockoutConfigured ? 'pass' : 'warn',
            'detail' => $lockoutConfigured
                ? 'ผิดได้ '.SecuritySettings::maxLoginAttempts($this->settings).' ครั้ง แล้วพัก '
                    .SecuritySettings::lockoutMinutes($this->settings).' นาที'
                : 'ยังไม่มีตารางตั้งค่า — ใช้ค่าเริ่มต้นในระบบ',
            'settings_panel' => 'lockout',
        ];

        $checks[] = [
            'key' => 'session_timeout_setting',
            'label' => 'ค้างอยู่ในระบบ (นาที)',
            'status' => 'pass',
            'detail' => SecuritySettings::sessionTimeoutMinutes($this->settings).' นาที (ตามที่ตั้งไว้)',
            'settings_panel' => 'session',
        ];

        $mode = $policy->enforceMode();
        $enrolled = $this->countMfaEnrolled();
        if ($mode === MfaPolicy::MODE_OFF) {
            $checks[] = [
                'key' => 'mfa',
                'label' => 'ยืนยันตัวตนสองขั้นตอน (MFA)',
                'status' => $enrolled > 0 ? 'pass' : 'info',
                'detail' => $enrolled > 0
                    ? 'ยังไม่บังคับ — เปิดแล้ว '.$enrolled.' คน'
                    : 'ยังไม่บังคับ — ยังไม่มีใครเปิด (เมนูผู้ใช้ → ความปลอดภัยบัญชี)',
                'settings_panel' => 'mfa',
            ];
        } elseif ($policy->isWithinGrace()) {
            $ends = $policy->graceEndsAt();
            $endsLabel = $ends ? ThaiDate::short($ends) : '—';
            $checks[] = [
                'key' => 'mfa',
                'label' => 'ยืนยันตัวตนสองขั้นตอน (MFA)',
                'status' => 'warn',
                'detail' => 'บังคับผู้มีสิทธิ์ตั้งค่า — ผ่อนผันถึง '.$endsLabel
                    .' · เปิดแล้ว '.$enrolled.' คน',
                'settings_panel' => 'mfa',
            ];
        } else {
            $checks[] = [
                'key' => 'mfa',
                'label' => 'ยืนยันตัวตนสองขั้นตอน (MFA)',
                'status' => 'pass',
                'detail' => 'บังคับผู้มีสิทธิ์ตั้งค่าแล้ว (หมดวันผ่อนผัน) · เปิดแล้ว '.$enrolled.' คน',
                'settings_panel' => 'mfa',
            ];
        }

        return $checks;
    }

    private function countMfaEnrolled(): int
    {
        if (! SchemaCache::hasTable('tb_user') || ! Schema::hasColumn('tb_user', 'mfa_confirmed_at')) {
            return 0;
        }

        return (int) User::query()->whereNotNull('mfa_confirmed_at')->count();
    }

    /**
     * @param  list<string>  $actions
     * @return array<string, int>
     */
    private function countActionsSince(array $actions, Carbon $since): array
    {
        $out = array_fill_keys($actions, 0);
        if (! SchemaCache::hasTable('tb_audit_logs')) {
            return $out;
        }

        $rows = DB::table('tb_audit_logs')
            ->selectRaw('action, COUNT(*) as c')
            ->whereIn('action', $actions)
            ->where('created_at', '>=', $since)
            ->groupBy('action')
            ->pluck('c', 'action');

        foreach ($actions as $action) {
            $out[$action] = (int) ($rows[$action] ?? 0);
        }

        return $out;
    }

    /**
     * @return list<array{date: string, label: string, login_failed: int, account_locked: int}>
     */
    private function loginEventsLastDays(int $days): array
    {
        $start = now()->startOfDay()->subDays($days - 1);
        $map = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->toDateString();
            $map[$key] = [
                'date' => $key,
                'label' => $day->format('d/m'),
                'login_failed' => 0,
                'account_locked' => 0,
            ];
        }

        if (! SchemaCache::hasTable('tb_audit_logs')) {
            return array_values($map);
        }

        $rows = DB::table('tb_audit_logs')
            ->selectRaw('DATE(created_at) as d, action, COUNT(*) as c')
            ->whereIn('action', ['login_failed', 'account_locked'])
            ->where('created_at', '>=', $start)
            ->groupBy('d', 'action')
            ->get();

        foreach ($rows as $row) {
            $d = (string) $row->d;
            if (! isset($map[$d])) {
                continue;
            }
            if ($row->action === 'login_failed') {
                $map[$d]['login_failed'] = (int) $row->c;
            }
            if ($row->action === 'account_locked') {
                $map[$d]['account_locked'] = (int) $row->c;
            }
        }

        return array_values($map);
    }
}
