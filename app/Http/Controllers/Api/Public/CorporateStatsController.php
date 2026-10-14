<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicApi\CorporateOperationsDashboardService;
use App\Services\PublicApi\CorporatePublicStatsService;
use Illuminate\Http\JsonResponse;

class CorporateStatsController extends Controller
{
    public function summary(CorporatePublicStatsService $stats): JsonResponse
    {
        return response()->json([
            'data' => $stats->summary(),
        ]);
    }

    public function operations(CorporateOperationsDashboardService $dashboard): JsonResponse
    {
        return response()->json([
            'data' => $dashboard->forPublicPage(),
        ]);
    }
}
