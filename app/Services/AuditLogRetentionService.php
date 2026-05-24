<?php

namespace App\Services;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AuditLogRetentionService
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
        $options = config('audit.retention_days_options', [7, 14, 30, 60, 90]);

        return array_values(array_map('intval', $options));
    }

    public function defaultDays(): int
    {
        return (int) config('audit.retention_days_default', 7);
    }

    public function currentDays(): int
    {
        if ($this->cachedCurrentDays !== null) {
            return $this->cachedCurrentDays;
        }

        $days = $this->settings->getInt(
            (string) config('audit.setting_key', 'audit_log_retention_days'),
            $this->defaultDays()
        );

        return $this->cachedCurrentDays = in_array($days, $this->allowedDays(), true)
            ? $days
            : $this->defaultDays();
    }

    public function setDays(int $days): void
    {
        if (! in_array($days, $this->allowedDays(), true)) {
            throw new \InvalidArgumentException('Invalid audit log retention days: '.$days);
        }

        $this->settings->set(
            (string) config('audit.setting_key', 'audit_log_retention_days'),
            $days
        );

        $this->cachedCurrentDays = null;
    }

    public function cutoffDate(?int $days = null): Carbon
    {
        return Carbon::now()->subDays($days ?? $this->currentDays());
    }

    /**
     * ลบรายการ audit ที่เก่ากว่าจำนวนวันที่กำหนด
     */
    public function pruneExpired(?int $days = null): int
    {
        $days = $days ?? $this->currentDays();

        if ($days <= 0) {
            return 0;
        }

        $cutoff = $this->cutoffDate($days);

        return (int) DB::table('tb_audit_logs')
            ->where('created_at', '<', $cutoff)
            ->delete();
    }

    /**
     * ล้างอัตโนมัติ (throttle) — เรียกเมื่อเปิดหน้า audit log หรือจาก scheduler
     */
    public function pruneIfDue(bool $force = false): int
    {
        $hours = (int) config('audit.auto_prune_interval_hours', 12);
        $lockKey = 'audit_log_auto_prune_lock';

        if (! $force && ! Cache::add($lockKey, 1, now()->addHours(max(1, $hours)))) {
            return 0;
        }

        $deleted = $this->pruneExpired();

        if ($deleted > 0) {
            AuditLog::logActivity(
                'audit_prune',
                'ล้าง Audit Log เก่าอัตโนมัติ '.number_format($deleted).' รายการ (เก็บ '.$this->currentDays().' วัน)',
                [
                    'deleted' => $deleted,
                    'retention_days' => $this->currentDays(),
                    'cutoff' => $this->cutoffDate()->toIso8601String(),
                ]
            );
        }

        return $deleted;
    }
}
