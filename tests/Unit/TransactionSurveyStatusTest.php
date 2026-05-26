<?php

namespace Tests\Unit;

use App\Models\CollectionSatisfaction;
use App\Support\TransactionSurveyStatus;
use Tests\TestCase;

class TransactionSurveyStatusTest extends TestCase
{
    public function test_resolve_pending_when_completed_without_rating(): void
    {
        $row = (object) ['inactive' => 0, 'hospital_checked_out_at' => now()->toDateTimeString()];

        $status = TransactionSurveyStatus::resolve($row, null);

        $this->assertSame('pending', $status['key']);
        $this->assertSame('รอประเมิน', $status['label']);
    }

    public function test_resolve_rated_with_score_badge(): void
    {
        $row = (object) ['inactive' => 0, 'completed_at' => now()];
        $sat = new CollectionSatisfaction(['score' => 5]);

        $status = TransactionSurveyStatus::resolve($row, $sat);

        $this->assertSame('rated', $status['key']);
        $this->assertSame('5/5', $status['label']);
        $this->assertStringContainsString('emerald', $status['badge_class']);
    }

    public function test_resolve_na_when_not_checked_out_from_hospital(): void
    {
        $row = (object) ['inactive' => 0, 'hospital_checked_out_at' => null, 'completed_at' => null];

        $status = TransactionSurveyStatus::resolve($row, null);

        $this->assertSame('na', $status['key']);
        $this->assertSame('—', $status['label']);
    }

    public function test_low_score_uses_red_badge(): void
    {
        $this->assertStringContainsString('red', TransactionSurveyStatus::scoreBadgeClass(2));
    }
}
