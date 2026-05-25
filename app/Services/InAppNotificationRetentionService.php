<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InAppNotificationRetentionService
{
    private ?int $cachedCurrentDays = null;

    public function __construct(
        private readonly AppSettingService $settings,
    ) {}

    /**
     * @return list<int>
     */
    public function allowedDays(): array
    {
        $options = config('notification.in_app.retention_days_options', [7, 14, 30, 60, 90, 180, 365]);

        return array_values(array_map('intval', $options));
    }

    public function defaultDays(): int
    {
        return (int) config('notification.in_app.retention_days_default', 30);
    }

    public function currentDays(): int
    {
        if ($this->cachedCurrentDays !== null) {
            return $this->cachedCurrentDays;
        }

        $days = $this->settings->getInt(
            (string) config('notification.in_app.setting_key', 'in_app_notification_retention_days'),
            $this->defaultDays()
        );

        return $this->cachedCurrentDays = in_array($days, $this->allowedDays(), true)
            ? $days
            : $this->defaultDays();
    }

    public function setDays(int $days): void
    {
        if (! in_array($days, $this->allowedDays(), true)) {
            throw new \InvalidArgumentException('Invalid in-app notification retention days: '.$days);
        }

        $this->settings->set(
            (string) config('notification.in_app.setting_key', 'in_app_notification_retention_days'),
            (string) $days
        );

        $this->cachedCurrentDays = null;
    }

    public function cutoffDate(?int $days = null): Carbon
    {
        return Carbon::now()->subDays($days ?? $this->currentDays());
    }

    /**
     * ลบการแจ้งเตือนในกระดิ่ง (tb_notifications) ที่เก่ากว่าจำนวนวันที่กำหนด
     */
    public function pruneExpired(?int $days = null): int
    {
        $days = $days ?? $this->currentDays();

        if ($days <= 0) {
            return 0;
        }

        $cutoff = $this->cutoffDate($days);

        return (int) DB::table('tb_notifications')
            ->where('created_at', '<', $cutoff)
            ->delete();
    }
}
