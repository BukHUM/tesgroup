<?php

namespace Tests\Unit;

use App\Support\PortalSession;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PortalHospitalScopeTest extends TestCase
{
    #[Test]
    public function assert_hospital_allowed_passes_for_listed_id(): void
    {
        session([
            PortalSession::KEY_HOSPITAL_IDS => [10, 20],
        ]);

        PortalSession::assertHospitalAllowed(10);

        $this->assertTrue(true);
    }

    #[Test]
    public function assert_hospital_allowed_aborts_for_foreign_id(): void
    {
        session([
            PortalSession::KEY_HOSPITAL_IDS => [10, 20],
        ]);

        $this->expectException(HttpException::class);
        PortalSession::assertHospitalAllowed(99);
    }
}
