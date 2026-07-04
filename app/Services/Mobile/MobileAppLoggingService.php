<?php

namespace App\Services\Mobile;

use App\Services\ApplicationLogRetentionService;
use App\Services\AppSettingService;

/**
 * Mobile client logs: daily files mobile-app-YYYY-MM-DD.log + retention from admin.
 */
class MobileAppLoggingService
{
    public function __construct(
        private readonly AppSettingService $settings,
        private readonly ApplicationLogRetentionService $appLogRetention,
    ) {}

    public function clientLoggingEnabled(): bool
    {
        return filter_var(
            $this->settings->get('mobile_client_logging_enabled', '1'),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    /**
     * จำนวนวันเก็บไฟล์ — ใช้ค่าเดียวกับตั้งค่า Log ระบบ (7 / 14 / 30 … วัน)
     */
    public function retentionDays(): int
    {
        return $this->appLogRetention->currentDays();
    }

    /**
     * ให้ Monolog daily channel ใช้ retention ตรงกับหลังบ้าน
     */
    public function applyMonologRetention(): void
    {
        config([
            'logging.channels.mobile_app.days' => $this->retentionDays(),
        ]);
    }
}
