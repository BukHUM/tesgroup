<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CollectionSatisfactionReportService;
use Illuminate\Http\Request;
use Tests\TestCase;

final class CollectionSatisfactionReportServiceTest extends TestCase
{
    public function test_known_list_total_reuses_summary_for_rated_tab(): void
    {
        $service = new CollectionSatisfactionReportService;
        $request = Request::create('/collection-satisfaction', 'GET', [
            'survey_status' => 'rated',
        ]);

        $total = $service->knownListTotal(
            $request,
            ['total_rated' => 12, 'low_count' => 3],
            ['pending' => 4, 'rated' => 12, 'low' => 2]
        );

        $this->assertSame(12, $total);
    }

    public function test_known_list_total_uses_pending_survey_count(): void
    {
        $service = new CollectionSatisfactionReportService;
        $request = Request::create('/collection-satisfaction', 'GET', [
            'survey_status' => 'survey_pending',
        ]);

        $total = $service->knownListTotal(
            $request,
            ['total_rated' => 12, 'low_count' => 3],
            ['pending' => 4, 'rated' => 12, 'low' => 2]
        );

        $this->assertSame(4, $total);
    }

    public function test_known_list_total_null_when_score_filter_applied(): void
    {
        $service = new CollectionSatisfactionReportService;
        $request = Request::create('/collection-satisfaction', 'GET', [
            'survey_status' => 'rated',
            'score_min' => 3,
        ]);

        $total = $service->knownListTotal(
            $request,
            ['total_rated' => 12, 'low_count' => 3],
            ['pending' => 4, 'rated' => 12, 'low' => 2]
        );

        $this->assertNull($total);
    }
}
