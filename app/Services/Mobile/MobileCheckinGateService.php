<?php

namespace App\Services\Mobile;

use App\Services\AppSettingService;
use App\Support\CheckinTimeColumns;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
     * @return array{
     *     needs_checkin: bool,
     *     checkin_diff_hh: int|null,
     *     last_emp_checkin_at: string|null,
     *     last_emp_checkin_date: string|null
     * }
     */
    public function evaluateForUser(int $userId): array
    {
        if ($userId < 1 || ! Schema::hasTable('tb_checkin')) {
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
