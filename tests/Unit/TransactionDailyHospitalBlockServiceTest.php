<?php

namespace Tests\Unit;

use App\Services\TransactionDailyHospitalBlockService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionDailyHospitalBlockServiceTest extends TestCase
{
    #[Test]
    public function returns_empty_for_blank_date(): void
    {
        $service = app(TransactionDailyHospitalBlockService::class);

        $this->assertSame([], $service->hospitalIdsWithActiveJobOnDate(''));
        $this->assertFalse($service->hospitalHasActiveJobOnDate(1, ''));
    }

    #[Test]
    public function returns_false_for_invalid_hospital_id(): void
    {
        $service = app(TransactionDailyHospitalBlockService::class);

        $this->assertFalse($service->hospitalHasActiveJobOnDate(0, '2026-06-18'));
    }
}
