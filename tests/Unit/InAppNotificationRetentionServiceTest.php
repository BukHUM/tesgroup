<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\InAppNotificationRetentionService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class InAppNotificationRetentionServiceTest extends TestCase
{
    #[Test]
    public function default_and_options_include_three_days(): void
    {
        $service = app(InAppNotificationRetentionService::class);

        $this->assertSame(3, $service->defaultDays());
        $this->assertContains(3, $service->allowedDays());
        $this->assertLessThanOrEqual(now()->subDays(3)->timestamp + 5, $service->cutoffDate(3)->timestamp);
    }
}
