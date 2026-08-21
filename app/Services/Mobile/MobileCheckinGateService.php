<?php

namespace App\Services\Mobile;

use App\Models\User;
use App\Services\AppSettingService;
use App\Support\CheckinTimeColumns;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MobileCheckinGateService
{
    public const MODE_FIRST_CHECKIN_TODAY = 'first_checkin_today';

    public const MODE_LAST_ACTIVE_HOURS = 'last_active_hours';

    public function __construct(
        private readonly AppSettingService $settings,
    ) {}

    public function mode(): string
    {
        $raw = (string) $this->settings->get(
            'mobile_checkin_gate_mode',
            (string) config('mobile.defaults.mobile_checkin_gate_mode', self::MODE_LAST_ACTIVE_HOURS),
        );

        return in_array($raw, [self::MODE_FIRST_CHECKIN_TODAY, self::MODE_LAST_ACTIVE_HOURS], true)
            ? $raw
            : self::MODE_LAST_ACTIVE_HOURS;
    }

    public function staleHours(): int
    {
        $defaults = (array) config('mobile.defaults', []);
        $stale = (int) ($this->settings->get('mobile_checkin_stale_hours', $defaults['mobile_checkin_stale_hours'] ?? 15));
        $staleMin = (int) config('mobile.limits.mobile_checkin_stale_hours.min', 1);
        $staleMax = (int) config('mobile.limits.mobile_checkin_stale_hours.max', 168);

        return max($staleMin, min($staleMax, $stale));
    }

    /**
     * บังคับสแกนบัตร+อุปกรณ์ใหม่ทุกเที่ยวหลังปิดงาน — เฉพาะพนักงานขับรถ/เก็บขน (101, 501)
     */
    public function requiresTripCheckinGate(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if (app(MobileFactoryOpsUserPolicy::class)->shouldExemptFromEmployeeCheckinGate($user)) {
            return false;
        }

        $fieldIds = config('user_work_routes.required_department_ids', ['101', '501']);
        if (! is_array($fieldIds) || $fieldIds === []) {
            return false;
        }

        return array_intersect($user->departmentIds(), $fieldIds) !== [];
    }

    public function userRequiresTripCheckinGate(int $userId): bool
    {
        if ($userId < 1 || ! SchemaCache::hasTable('tb_user')) {
            return false;
        }

        return $this->requiresTripCheckinGate(User::query()->find($userId));
    }

    /**
     * พนักงานยังมีกะเข้างานค้าง (เช็คอินแล้วยังไม่เช็คเอาท์วันนี้) หรือไม่
     */
    public function hasOpenEmpShift(int $userId): bool
    {
        if ($userId < 1 || ! SchemaCache::hasTable('tb_checkin')) {
            return false;
        }

        // ไม่มี shift_direction — ไม่แยก in/out ได้ → ใช้โหมดเดิมจาก last check-in เท่านั้น
        if (! SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            return false;
        }

        $timeCol = CheckinTimeColumns::primary();
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            $timeCol = 'checkin_time';
        }

        $today = now()->timezone('Asia/Bangkok')->toDateString();

        // เที่ยวถัดไปวันเดียวกัน: เช็คอิน → เช็คเอาท์ → เช็คอินใหม่
        // ต้องเทียบเวลาล่าสุด ไม่ใช่แค่มี out วันนี้แล้วถือว่าปิดกะ
        $latestIn = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('checkin_type', 'emp')
            ->where('user_id', $userId)
            ->where('shift_direction', 'in')
            ->whereDate($timeCol, $today)
            ->max($timeCol);

        if ($latestIn === null) {
            return false;
        }

        $latestOut = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('checkin_type', 'emp')
            ->where('user_id', $userId)
            ->where('shift_direction', 'out')
            ->whereDate($timeCol, $today)
            ->max($timeCol);

        if ($latestOut === null) {
            return true;
        }

        return Carbon::parse((string) $latestIn)
            ->greaterThan(Carbon::parse((string) $latestOut));
    }

    /**
     * @return array{
     *     needs_checkin: bool,
     *     checkin_diff_hh: int|null,
     *     last_emp_checkin_at: string|null,
     *     last_emp_checkin_date: string|null
     * }
     */
    /**
     * @param  bool|null  $enforceTripRelock  null = ดูจากแผนกผู้ใช้; true/false = บังคับ (เทส)
     * @return array{
     *     needs_checkin: bool,
     *     checkin_diff_hh: int|null,
     *     last_emp_checkin_at: string|null,
     *     last_emp_checkin_date: string|null
     * }
     */
    public function evaluateForUser(int $userId, ?bool $enforceTripRelock = null): array
    {
        if ($userId < 1 || ! SchemaCache::hasTable('tb_checkin')) {
            return [
                'needs_checkin' => true,
                'checkin_diff_hh' => null,
                'last_emp_checkin_at' => null,
                'last_emp_checkin_date' => null,
            ];
        }

        $timeCol = CheckinTimeColumns::primary();
        $lastAtRaw = DB::table('tb_checkin')
            ->where('user_id', $userId)
            ->where('inactive', 0)
            ->where('checkin_type', 'emp')
            ->max($timeCol);

        if ($lastAtRaw === null) {
            return [
                'needs_checkin' => true,
                'checkin_diff_hh' => null,
                'last_emp_checkin_at' => null,
                'last_emp_checkin_date' => null,
            ];
        }

        $lastAt = Carbon::parse((string) $lastAtRaw);
        $bangkok = $lastAt->copy()->timezone('Asia/Bangkok');
        $diffHh = (int) $lastAt->diffInHours(now());
        $lastDate = $bangkok->toDateString();

        $tripRelock = $enforceTripRelock ?? $this->userRequiresTripCheckinGate($userId);

        // พนักงานขับรถ/เก็บขนหลังปิดงาน/เช็คเอาท์ครบ — ต้องสแกนบัตร+อุปกรณ์ใหม่ทุกเที่ยว
        if ($tripRelock
            && SchemaCache::hasColumn('tb_checkin', 'shift_direction')
            && ! $this->hasOpenEmpShift($userId)) {
            return [
                'needs_checkin' => true,
                'checkin_diff_hh' => $diffHh,
                'last_emp_checkin_at' => $lastAt->toIso8601String(),
                'last_emp_checkin_date' => $lastDate,
            ];
        }

        $needs = match ($this->mode()) {
            self::MODE_FIRST_CHECKIN_TODAY => ! $bangkok->isToday(),
            default => $diffHh > $this->staleHours(),
        };

        return [
            'needs_checkin' => $needs,
            'checkin_diff_hh' => $diffHh,
            'last_emp_checkin_at' => $lastAt->toIso8601String(),
            'last_emp_checkin_date' => $lastDate,
        ];
    }
}
