<?php

namespace Tests\Unit;

use App\Services\DatabaseSchemaAuditService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DatabaseSchemaAuditServiceTest extends TestCase
{
    #[Test]
    public function has_blocking_issues_when_orphan_fk_error_exists(): void
    {
        $audit = new DatabaseSchemaAuditService;

        $checks = [
            ['key' => 'dtl', 'label' => 'x', 'count' => 1, 'severity' => 'error', 'detail' => null],
        ];

        $this->assertTrue($audit->hasBlockingIssues($checks));
    }

    #[Test]
    public function car_id_zero_warning_does_not_block(): void
    {
        $audit = new DatabaseSchemaAuditService;

        $checks = [
            ['key' => 'tx_car', 'label' => 'x', 'count' => 100, 'severity' => 'warning', 'detail' => null],
        ];

        $this->assertFalse($audit->hasBlockingIssues($checks));
    }

    #[Test]
    public function warnings_do_not_block(): void
    {
        $audit = new DatabaseSchemaAuditService;

        $checks = [
            ['key' => 'dtl_qr_coverage', 'label' => 'x', 'count' => 999, 'severity' => 'warning', 'detail' => null],
        ];

        $this->assertFalse($audit->hasBlockingIssues($checks));
    }
}
